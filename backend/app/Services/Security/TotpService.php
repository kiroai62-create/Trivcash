<?php

namespace App\Services\Security;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * RFC 6238 TOTP via pragmarx/google2fa, with replay protection and hashed
 * single-use recovery codes.
 */
class TotpService
{
    public function __construct(private readonly Google2FA $google2fa = new Google2FA) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrSvg(string $issuerLabel, string $account, string $secret): string
    {
        $uri = $this->google2fa->getQRCodeUrl($issuerLabel, $account, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd));

        // Strip the XML prolog so the SVG can be embedded inline in HTML.
        return (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $writer->writeString($uri));
    }

    /**
     * Verify a 6-digit code. A code that has already been accepted for this
     * subject cannot be used again (prevents replay within the window).
     */
    public function verify(string $secret, string $code, string $replayKey): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $timestamp = $this->google2fa->verifyKeyNewer($secret, $code, Cache::get("totp:last:{$replayKey}"), 1);
        if ($timestamp === false) {
            return false;
        }
        Cache::put("totp:last:{$replayKey}", $timestamp === true ? $this->google2fa->getTimestamp() : $timestamp, now()->addMinutes(5));

        return true;
    }

    /** @return array{plain: list<string>, hashed: list<string>} */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        for ($i = 0; $i < $count; $i++) {
            $plain[] = Str::upper(Str::random(5).'-'.Str::random(5));
        }

        return ['plain' => $plain, 'hashed' => array_map(fn ($c) => Hash::make($c), $plain)];
    }

    /**
     * @param  list<string>|null  $hashed
     * @return list<string>|null remaining hashed codes if one matched, null if none matched
     */
    public function consumeRecoveryCode(?array $hashed, string $code): ?array
    {
        $code = Str::upper(trim($code));
        foreach ($hashed ?? [] as $i => $hash) {
            if (Hash::check($code, $hash)) {
                unset($hashed[$i]);

                return array_values($hashed);
            }
        }

        return null;
    }

    public function currentCode(string $secret): string
    {
        return $this->google2fa->getCurrentOtp($secret);
    }
}
