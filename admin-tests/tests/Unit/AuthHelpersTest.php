<?php

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the helper functions in admin/auth.php.
 * These call the functions directly, without sending requests to the server.
 */
class AuthHelpersTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../../src/admin/auth.php';
    }

    protected function setUp(): void
    {
        $_POST = [];
        $_SESSION = ['csrf_token' => str_repeat('ab', 32)];
    }

    // ---------- e() ----------

    public function testEEscapesHtmlCharacters(): void
    {
        $this->assertSame('&lt;b&gt;&quot;x&quot; &amp; &#039;y&#039;&lt;/b&gt;', e('<b>"x" & \'y\'</b>'));
    }

    public function testEConvertsNumbersToText(): void
    {
        $this->assertSame('42', e(42));
        $this->assertSame('3.5', e(3.5));
    }

    public function testEReturnsEmptyStringForArraysAndNull(): void
    {
        $this->assertSame('', e(null));
        $this->assertSame('', e(['<script>']));
    }

    public function testEKeepsUtf8Characters(): void
    {
        $this->assertSame('Größe Çalışma', e('Größe Çalışma'));
    }

    // ---------- post_str() ----------

    public function testPostStrTrimsWhitespace(): void
    {
        $_POST['title'] = "  Hello \n";
        $this->assertSame('Hello', post_str('title'));
    }

    public function testPostStrReturnsEmptyStringForMissingField(): void
    {
        $this->assertSame('', post_str('missing'));
    }

    public function testPostStrReturnsEmptyStringForArray(): void
    {
        $_POST['title'] = ['a', 'b'];
        $this->assertSame('', post_str('title'));
    }

    // ---------- verify_csrf() ----------

    public function testVerifyCsrfReturnsTrueForCorrectToken(): void
    {
        $_POST['csrf_token'] = str_repeat('ab', 32);
        $this->assertTrue(verify_csrf());
    }

    public function testVerifyCsrfReturnsFalseForWrongToken(): void
    {
        $_POST['csrf_token'] = str_repeat('cd', 32);
        $this->assertFalse(verify_csrf());
    }

    public function testVerifyCsrfReturnsFalseWhenTokenIsMissing(): void
    {
        $this->assertFalse(verify_csrf());
    }

    public function testVerifyCsrfReturnsFalseForEmptyToken(): void
    {
        $_POST['csrf_token'] = '';
        $this->assertFalse(verify_csrf());
    }

    public function testVerifyCsrfReturnsFalseForArrayToken(): void
    {
        $_POST['csrf_token'] = [str_repeat('ab', 32)];
        $this->assertFalse(verify_csrf());
    }

    // ---------- set_flash() / get_flash() ----------

    public function testFlashMessageIsReadOnceAndThenRemoved(): void
    {
        set_flash('success', 'Saved');

        $this->assertSame(['type' => 'success', 'text' => 'Saved'], get_flash());
        $this->assertNull(get_flash());
    }

    public function testGetFlashReturnsNullWhenThereIsNoFlash(): void
    {
        $this->assertNull(get_flash());
    }

    public function testGetFlashReturnsNullForBrokenFlashData(): void
    {
        $_SESSION['flash'] = 'not an array';
        $this->assertNull(get_flash());
    }

    public function testNewFlashOverwritesTheOldOne(): void
    {
        set_flash('error', 'Old');
        set_flash('success', 'New');

        $this->assertSame('New', get_flash()['text']);
    }
}
