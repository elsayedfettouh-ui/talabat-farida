<?php

use App\Support\Iban;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Encrypts the IBAN at rest (docs/15-pre-launch.md, part 36, D-481 to D-483):
 * - merchants.iban: AES-256 with APP_KEY, the model's "encrypted" cast reads it.
 * - merchant_change_requests.data: the whole request, the model's "encrypted:array" cast reads it.
 * - admin_logs: the IBAN in approved change requests is masked (EG38•••••0002); down() cannot bring it back.
 * The encrypted text is longer than 34 letters and is not JSON, so both columns become text first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', fn (Blueprint $table) => $table->text('iban')->nullable()->change());
        Schema::table('merchant_change_requests', fn (Blueprint $table) => $table->longText('data')->change());
        $this->encryptRows();
    }

    public function down(): void
    {
        $this->decryptRows();
        Schema::table('merchants', fn (Blueprint $table) => $table->string('iban', 34)->nullable()->change());
        Schema::table('merchant_change_requests', fn (Blueprint $table) => $table->json('data')->change());
    }

    /** The data step of up(), apart from the column changes so a test can run it. */
    public function encryptRows(): void
    {
        DB::table('merchants')->whereNotNull('iban')->orderBy('id')->each(function ($row) {
            DB::table('merchants')->where('id', $row->id)->update(['iban' => Crypt::encryptString($row->iban)]);
        });
        DB::table('merchant_change_requests')->orderBy('id')->each(function ($row) {
            DB::table('merchant_change_requests')->where('id', $row->id)->update(['data' => Crypt::encryptString($row->data)]);
        });

        $label = __('admin.merchants.iban');
        DB::table('admin_logs')->where('action', 'merchant.change_approve')->orderBy('id')->each(function ($row) use ($label) {
            $changes = json_decode((string) $row->changes, true);
            if (! is_array($changes) || ! isset($changes[$label]) || ! is_array($changes[$label])) {
                return;
            }
            $changes[$label] = array_map(fn ($v) => is_string($v) ? Iban::mask($v) : $v, $changes[$label]);
            DB::table('admin_logs')->where('id', $row->id)->update(['changes' => json_encode($changes, JSON_UNESCAPED_UNICODE)]);
        });
    }

    /** The data step of down(): the masked log stays masked. */
    public function decryptRows(): void
    {
        DB::table('merchants')->whereNotNull('iban')->orderBy('id')->each(function ($row) {
            DB::table('merchants')->where('id', $row->id)->update(['iban' => Crypt::decryptString($row->iban)]);
        });
        DB::table('merchant_change_requests')->orderBy('id')->each(function ($row) {
            DB::table('merchant_change_requests')->where('id', $row->id)->update(['data' => Crypt::decryptString($row->data)]);
        });
    }
};
