<?php

namespace Tests\Feature;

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

    public function test_a_failed_backup_sends_an_email(): void
    {
        Mail::fake();
        config(['mail.alert_to' => 'alerts@example.test']);

        event(new BackupHasFailed(new Exception('disk full on backups')));

        // Email only since the text messages went (D-225).
        Mail::assertSent(BackupAlert::class, fn (BackupAlert $mail) => $mail->hasTo('alerts@example.test')
            && $mail->text === __('backup.alert.failed'));
        Mail::assertSent(BackupAlert::class, 1);

        $mail = new BackupAlert(__('backup.alert.failed'));
        $mail->assertHasSubject(__('backup.mail_subject'));
        $mail->assertSeeInHtml(__('backup.alert.failed'));
        $mail->assertDontSeeInHtml('disk full');
    }

    public function test_a_failed_email_is_written_to_the_log(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Postmark is down'));
        config(['mail.alert_to' => 'alerts@example.test']);

        app(AlertOwner::class)->send('cleanup');

        Log::shouldHaveReceived('error')->once()->with('Backup alert email not sent: Postmark is down');
    }

    public function test_without_an_alert_email_the_log_says_why(): void
    {
        Mail::fake();
        Log::spy();
        config(['mail.alert_to' => null]);

        app(AlertOwner::class)->send('stale');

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
