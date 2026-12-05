<?php

namespace App\Auth;

use App\Models\Admin;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Authenticator-app codes and recovery codes for the super admin (D-045, D-084). */
final class TwoFactor
{
    public const RECOVERY_COUNT = 8;

    public function __construct(private readonly Google2FA $google2fa) {}

    public function newSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /** QR code as inline SVG, drawn here without any outside service. */
    public function qrSvg(Admin $admin, string $secret): string
    {
        $url = $this->google2fa->getQRCodeUrl(__('store.name'), $admin->email, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd));

        return preg_replace('/^<\?xml.*?\?>\s*/', '', $writer->writeString($url));
    }

    public function checkCode(string $secret, string $code): bool
    {
        return preg_match('/^\d{6}$/', $code) === 1 && $this->google2fa->verifyKey($secret, $code, 1);
    }

    /** @return list<string> Codes like "7KQ2-9XHM". */
    public function newRecoveryCodes(): array
    {
        $codes = [];
        while (count($codes) < self::RECOVERY_COUNT) {
            $raw = strtoupper(Str::random(8));
            if (preg_match('/^[A-Z0-9]{8}$/', $raw)) {
                $codes[] = substr($raw, 0, 4).'-'.substr($raw, 4);
            }
        }

        return $codes;
    }

    /** Uses one recovery code: true and removed from the list when it matches. */
    public function useRecoveryCode(Admin $admin, string $code): bool
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        $codes = $admin->two_factor_recovery_codes ?? [];
        foreach ($codes as $i => $saved) {
            if (hash_equals(str_replace('-', '', $saved), $code)) {
                unset($codes[$i]);
                $admin->two_factor_recovery_codes = array_values($codes);
                $admin->save();

                return true;
            }
        }

        return false;
    }

    public function enable(Admin $admin, string $secret, array $recovery): void
    {
        $admin->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recovery,
            'two_factor_confirmed_at' => now(),
        ])->save();
    }

    public function disable(Admin $admin): void
    {
        $admin->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }
}
