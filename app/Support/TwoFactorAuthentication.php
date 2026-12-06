<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP setup and verification for user accounts. Secrets and recovery codes are
 * stored encrypted on the user record and never exposed by serialization.
 */
final class TwoFactorAuthentication
{
    public const RECOVERY_CODE_COUNT = 8;

    public function __construct(private readonly Google2FA $engine) {}

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey();
    }

    /**
     * Render the otpauth URL as an inline SVG QR code.
     */
    public function qrCodeSvg(User $user, string $secret): string
    {
        $url = $this->engine->getQRCodeUrl(
            config('app.name', 'UsahaFlow'),
            $user->email,
            $secret,
        );

        $renderer = new ImageRenderer(
            new RendererStyle(220, 2),
            new SvgImageBackEnd,
        );

        $svg = (new Writer($renderer))->writeString($url);
        $svg = (string) preg_replace('/<\?xml.*?\?>/s', '', $svg);

        return str_replace('<svg', '<svg aria-hidden="true"', $svg);
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(): array
    {
        return collect(range(1, self::RECOVERY_CODE_COUNT))
            ->map(fn (): string => Str::upper(Str::random(10)))
            ->values()
            ->all();
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return false;
        }

        return $this->engine->verifyKey($secret, $code, 1);
    }

    /**
     * Consume a recovery code so it cannot be used twice.
     */
    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $candidate = Str::upper(trim($code));
        $codes = $user->twoFactorRecoveryCodes();

        foreach ($codes as $index => $stored) {
            if (! hash_equals(Str::upper($stored), $candidate)) {
                continue;
            }

            unset($codes[$index]);

            $user->forceFill([
                'two_factor_recovery_codes' => array_values($codes),
            ])->save();

            return true;
        }

        return false;
    }
}
