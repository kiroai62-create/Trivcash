<?php

namespace App\Services\Security;

/**
 * Detects and masks data TrivCash must never collect: full card numbers,
 * CVVs, OTPs, PINs and passwords typed into free-text fields.
 */
class SensitiveDataDetector
{
    /** Returns a list of human-readable problems, empty when the text looks safe. */
    public static function problems(string $text): array
    {
        $problems = [];
        if (self::containsCardNumber($text)) {
            $problems[] = 'It looks like you entered a card number. Please remove it. TrivCash never needs your card number.';
        }
        if (preg_match('/\b(cvv|cvc|cvv2)\b\s*[:=\-]?\s*\d{3,4}\b/i', $text)) {
            $problems[] = 'Please remove the CVV. Never share your CVV with anyone, including TrivCash.';
        }
        if (preg_match('/\b(otp|one[\s-]?time[\s-]?password|pin)\b\s*(is|:|=|-)?\s*\d{4,8}\b/i', $text)) {
            $problems[] = 'Please remove the OTP or PIN. TrivCash will never ask for it.';
        }
        if (preg_match('/\b(password|passcode|net\s?banking\s?password)\b\s*(is|:|=)\s*\S+/i', $text)) {
            $problems[] = 'Please remove the password. TrivCash will never ask for your banking password.';
        }

        return $problems;
    }

    public static function containsCardNumber(string $text): bool
    {
        if (! preg_match_all('/(?<!\d)(?:\d[ -]?){13,19}(?!\d)/', $text, $matches)) {
            return false;
        }
        foreach ($matches[0] as $candidate) {
            $digits = preg_replace('/\D/', '', $candidate);
            if (strlen($digits) >= 13 && strlen($digits) <= 19 && self::luhn($digits)) {
                return true;
            }
        }

        return false;
    }

    /** Mask Luhn-valid 13–19 digit sequences, keeping the last four digits. */
    public static function mask(string $text): string
    {
        return preg_replace_callback('/(?<!\d)(?:\d[ -]?){13,19}(?!\d)/', function ($m) {
            $digits = preg_replace('/\D/', '', $m[0]);
            if (strlen($digits) >= 13 && strlen($digits) <= 19 && self::luhn($digits)) {
                return '[card ••••'.substr($digits, -4).']';
            }

            return $m[0];
        }, $text) ?? $text;
    }

    public static function luhn(string $digits): bool
    {
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = (int) $digits[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = ! $alt;
        }

        return $sum % 10 === 0;
    }
}
