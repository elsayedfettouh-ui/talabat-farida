<?php

namespace Tests\Feature;

use App\Auth\SmsSender;
use App\Backups\AlertOwner;
use App\Mail\BackupAlert;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\DemoMerchantsSeeder;
use Database\Seeders\DemoOrdersSeeder;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Spatie\Backup\Events\BackupHasFailed;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Section 11: backup alerts by email and text (D-190), and demo data on staging only (docs/11-deployment.md). */
class DeploymentTest extends TestCase
{
    use MakesOrders;

    public function test_a_failed_backup_sends_an_email_and_a_text(): void
    {
        Mail::fake();
        $sms = $this->fakeSms();
        config(['backup.alert_phone' => '0500000001', 'mail.alert_to' => 'alerts@example.test']);

        event(new BackupHasFailed(new Exception('disk full on backups')));

        $this->assertSame([['0500000001', __('backup.alert.failed')]], $sms->sent);
        Mail::assertSent(BackupAlert::class, fn (BackupAlert $mail) => $mail->hasTo('alerts@example.test')
            && $mail->text === __('backup.alert.failed'));
        Mail::assertSent(BackupAlert::class, 1);

        $mail = new BackupAlert(__('backup.alert.failed'));
        $mail->assertHasSubject('طلبات فريدة: تنبيه النسخ الاحتياطي');
        $mail->assertSeeInHtml('النسخ الاحتياطي ما تم الليلة');
        $mail->assertDontSeeInHtml('disk full');
    }

    public function test_the_email_goes_out_when_the_text_fails(): void
    {
        Mail::fake();
        $this->app->instance(SmsSender::class, new class implements SmsSender
        {
            public function send(string $phone, string $message): void
            {
                throw new RuntimeException('Taqnyat is down');
            }
        });
        config(['backup.alert_phone' => '0500000001', 'mail.alert_to' => 'alerts@example.test']);

        app(AlertOwner::class)->send('stale');

        Mail::assertSent(BackupAlert::class, fn (BackupAlert $mail) => $mail->text === __('backup.alert.stale'));
    }

    public function test_the_text_goes_out_when_the_email_fails(): void
    {
        $sms = $this->fakeSms();
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Postmark is down'));
        config(['backup.alert_phone' => '0500000001', 'mail.alert_to' => 'alerts@example.test']);

        app(AlertOwner::class)->send('cleanup');

        $this->assertSame([['0500000001', __('backup.alert.cleanup')]], $sms->sent);
        Log::shouldHaveReceived('error')->once()->with('Backup alert email not sent: Postmark is down');
    }

    public function test_without_an_alert_email_the_text_still_goes_and_the_log_says_why(): void
    {
        Mail::fake();
        Log::spy();
        $sms = $this->fakeSms();
        config(['backup.alert_phone' => '0500000001', 'mail.alert_to' => null]);

        app(AlertOwner::class)->send('stale');

        $this->assertSame([['0500000001', __('backup.alert.stale')]], $sms->sent);
        Mail::assertNothingSent();
        Log::shouldHaveReceived('error')->with('Backup alert email not sent: ALERT_MAIL_TO is empty or not an email.');
    }

    /** The tests share one seeded database, so this checks which demo seeders each environment calls. */
    public function test_demo_data_goes_to_local_and_staging_and_never_production(): void
    {
        $all = [DemoCatalogSeeder::class, DemoMerchantsSeeder::class, DemoOrdersSeeder::class, AdminSeeder::class];
        foreach (['local' => $all, 'staging' => $all, 'testing' => [DemoCatalogSeeder::class], 'production' => []] as $env => $expected) {
            $this->app['env'] = $env;
            $seeder = new class extends DatabaseSeeder
            {
                /** @var list<string> */
                public array $ran = [];

                public function call($class, $silent = false, array $parameters = [])
                {
                    $this->ran = [...$this->ran, ...(array) $class];

                    return $this;
                }
            };

            $seeder->run();

            $this->assertSame($expected, $seeder->ran, $env);
        }
    }
}
