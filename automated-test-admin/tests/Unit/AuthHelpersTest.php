<?php

use PHPUnit\Framework\TestCase;

/**
 * admin/auth.php içindeki yardımcı fonksiyonların birim testleri.
 * Sunucuya istek atmaz, fonksiyonları doğrudan çağırır.
 */
class AuthHelpersTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../src/admin/auth.php';
    }

    protected function setUp(): void
    {
        $_POST = [];
        $_SESSION = ['csrf_token' => str_repeat('ab', 32)];
    }

    // ---------- e() ----------

    public function testEHtmlKarakterleriniEscapeEder(): void
    {
        $this->assertSame('&lt;b&gt;&quot;x&quot; &amp; &#039;y&#039;&lt;/b&gt;', e('<b>"x" & \'y\'</b>'));
    }

    public function testESayilariMetneCevirir(): void
    {
        $this->assertSame('42', e(42));
        $this->assertSame('3.5', e(3.5));
    }

    public function testEDiziVeNullIcinBosMetinDondurur(): void
    {
        $this->assertSame('', e(null));
        $this->assertSame('', e(['<script>']));
    }

    public function testEUtf8KarakterleriBozmaz(): void
    {
        $this->assertSame('Çalışma Größe', e('Çalışma Größe'));
    }

    // ---------- post_str() ----------

    public function testPostStrBosluklariKirpar(): void
    {
        $_POST['title'] = "  Merhaba \n";
        $this->assertSame('Merhaba', post_str('title'));
    }

    public function testPostStrOlmayanAlanIcinBosMetinDondurur(): void
    {
        $this->assertSame('', post_str('yok'));
    }

    public function testPostStrDiziGelirseBosMetinDondurur(): void
    {
        $_POST['title'] = ['a', 'b'];
        $this->assertSame('', post_str('title'));
    }

    // ---------- verify_csrf() ----------

    public function testVerifyCsrfDogruTokenIleTrueDondurur(): void
    {
        $_POST['csrf_token'] = str_repeat('ab', 32);
        $this->assertTrue(verify_csrf());
    }

    public function testVerifyCsrfYanlisTokenIleFalseDondurur(): void
    {
        $_POST['csrf_token'] = str_repeat('cd', 32);
        $this->assertFalse(verify_csrf());
    }

    public function testVerifyCsrfTokenYoksaFalseDondurur(): void
    {
        $this->assertFalse(verify_csrf());
    }

    public function testVerifyCsrfBosTokenIleFalseDondurur(): void
    {
        $_POST['csrf_token'] = '';
        $this->assertFalse(verify_csrf());
    }

    public function testVerifyCsrfDiziTokenIleFalseDondurur(): void
    {
        $_POST['csrf_token'] = [str_repeat('ab', 32)];
        $this->assertFalse(verify_csrf());
    }

    // ---------- set_flash() / get_flash() ----------

    public function testFlashMesajiBirKezOkunurSonraSilinir(): void
    {
        set_flash('success', 'Kaydedildi');

        $this->assertSame(['type' => 'success', 'text' => 'Kaydedildi'], get_flash());
        $this->assertNull(get_flash());
    }

    public function testFlashYoksaNullDondurur(): void
    {
        $this->assertNull(get_flash());
    }

    public function testBozukFlashVerisiNullDondurur(): void
    {
        $_SESSION['flash'] = 'dizi değil';
        $this->assertNull(get_flash());
    }

    public function testYeniFlashEskisininUzerineYazar(): void
    {
        set_flash('error', 'Eski');
        set_flash('success', 'Yeni');

        $this->assertSame('Yeni', get_flash()['text']);
    }
}
