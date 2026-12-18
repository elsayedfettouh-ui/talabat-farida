<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Support\Iban;
use Illuminate\Session\EncryptedStore;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The IBAN and the session are encrypted (docs/15-pre-launch.md, part 36, D-481 to D-483). */
class EncryptionTest extends TestCase
{
    use MakesOrders;

    public function test_the_iban_is_encrypted_at_rest_and_read_back_whole(): void
    {
        $merchant = $this->taxedMerchant();
        $merchant->forceFill(['iban' => 'EG380019000500000000263180002'])->save();

        $raw = DB::table('merchants')->where('id', $merchant->id)->value('iban');
        $this->assertStringNotContainsString('EG38', $raw);
        $this->assertSame('EG380019000500000000263180002', Crypt::decryptString($raw));
        $this->assertSame('EG380019000500000000263180002', $merchant->fresh()->iban);
    }

    public function test_the_log_mask_keeps_the_first_and_last_four(): void
    {
        $this->assertSame('EG38•••••0002', Iban::mask('EG380019000500000000263180002'));
        $this->assertSame('EG38•••••0002', Iban::mask('EG38•••••0002'));
        $this->assertNull(Iban::mask(null));
    }

    public function test_the_migration_data_step_encrypts_old_rows_masks_the_log_and_goes_back(): void
    {
        // The column changes run with migrate on local MySQL; here the columns are already text.
        $migration = require database_path('migrations/2026_12_18_000002_encrypt_iban_and_change_requests.php');
        $merchant = $this->taxedMerchant();
        DB::table('merchants')->where('id', $merchant->id)->update(['iban' => 'EG380019000500000000263180002']);
        DB::table('merchant_change_requests')->insert(['merchant_id' => $merchant->id, 'data' => '{"iban":"EG800002000156789012345180002"}', 'documents' => '[]', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $admin = Admin::query()->create(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        DB::table('admin_logs')->insert(['admin_id' => $admin->id, 'action' => 'merchant.change_approve', 'subject_type' => 'merchant', 'subject_id' => $merchant->id, 'changes' => json_encode(['الآيبان' => ['EG380019000500000000263180002', 'EG800002000156789012345180002']], JSON_UNESCAPED_UNICODE), 'created_at' => now()]);

        $migration->encryptRows();
        $this->assertSame('EG380019000500000000263180002', $merchant->fresh()->iban);
        $this->assertStringNotContainsString('EG80', DB::table('merchant_change_requests')->value('data'));
        $this->assertSame(['iban' => 'EG800002000156789012345180002'], $merchant->changeRequests()->sole()->data);
        $this->assertSame(['EG38•••••0002', 'EG80•••••0002'], json_decode(DB::table('admin_logs')->value('changes'), true)['الآيبان']);

        $migration->decryptRows();
        $this->assertSame('EG380019000500000000263180002', DB::table('merchants')->where('id', $merchant->id)->value('iban'));
        $this->assertSame(['iban' => 'EG800002000156789012345180002'], json_decode(DB::table('merchant_change_requests')->value('data'), true));
    }

    public function test_the_session_is_encrypted(): void
    {
        $this->assertTrue(config('session.encrypt'));
        $this->get('/')->assertOk();
        $this->assertInstanceOf(EncryptedStore::class, $this->app['session.store']);
    }
}
