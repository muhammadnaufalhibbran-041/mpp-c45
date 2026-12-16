<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testEscapeHtmlPreventsXss(): void
    {
        $raw = '<script>alert("x")</script>';
        $escaped = e($raw);

        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringContainsString('&lt;script&gt;', $escaped);
    }

    public function testEscapeNullReturnsEmptyString(): void
    {
        $this->assertSame('', e(null));
    }

    public function testCsrfTokenIsGeneratedAndValidated(): void
    {
        $token = csrfToken();

        $this->assertNotSame('', $token);
        $this->assertTrue(validateCsrf($token));
        $this->assertFalse(validateCsrf('invalid-token'));
        $this->assertFalse(validateCsrf(null));
        $this->assertFalse(validateCsrf(''));
    }

    public function testCsrfTokenIsStableWithinSession(): void
    {
        $first = csrfToken();
        $second = csrfToken();

        $this->assertSame($first, $second);
    }

    public function testFlashMessageIsOneTime(): void
    {
        setFlash('success', 'Berhasil disimpan');

        $first = getFlash();
        $second = getFlash();

        $this->assertNotNull($first);
        $this->assertSame('success', $first['type']);
        $this->assertSame('Berhasil disimpan', $first['message']);
        $this->assertNull($second);
    }
}
