<?php

namespace Tests\Unit;

use App\Services\Audit\AuditLogger;
use App\Services\Security\SensitiveDataDetector;
use App\Support\CsvSafe;
use PHPUnit\Framework\TestCase;

class SecurityHelpersTest extends TestCase
{
    public function test_detects_card_numbers_cvv_and_otp(): void
    {
        $this->assertTrue(SensitiveDataDetector::containsCardNumber('pay with 4111-1111-1111-1111 now'));
        $this->assertFalse(SensitiveDataDetector::containsCardNumber('order 1234567890123 shipped'), 'Non-Luhn numbers are not flagged');
        $this->assertNotEmpty(SensitiveDataDetector::problems('cvv: 123'));
        $this->assertNotEmpty(SensitiveDataDetector::problems('my OTP is 482913'));
        $this->assertNotEmpty(SensitiveDataDetector::problems('password: hunter2'));
        $this->assertSame([], SensitiveDataDetector::problems('I spent 2500 on dining'));
        $this->assertSame('use [card ••••1111]', SensitiveDataDetector::mask('use 4111111111111111'));
    }

    public function test_audit_redaction(): void
    {
        $out = AuditLogger::redact(['password' => 'x', 'nested' => ['api_key' => 'y', 'note' => 'card 4111111111111111'], 'ok' => 1, 'otp_code' => '1']);
        $this->assertSame('[redacted]', $out['password']);
        $this->assertSame('[redacted]', $out['nested']['api_key']);
        $this->assertSame('[redacted]', $out['otp_code']);
        $this->assertStringNotContainsString('4111111111111111', $out['nested']['note']);
        $this->assertSame(1, $out['ok']);
    }

    public function test_csv_formula_injection_is_neutralised(): void
    {
        foreach (['=1+1', '+1', '-1', '@SUM(A1)', "\tx"] as $v) {
            $this->assertStringStartsWith("'", CsvSafe::cell($v));
        }
        $this->assertSame('plain', CsvSafe::cell('plain'));
        $this->assertSame('-5', CsvSafe::cell(-5), 'Real numbers stay numeric');
    }
}
