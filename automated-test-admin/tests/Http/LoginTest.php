<?php

/**
 * admin/login.php testleri
 */
class LoginTest extends HttpTestCase
{
    public function testLoginSayfasiAcilirVeFormVeCsrfTokenIcerir(): void
    {
        $res = $this->get('/admin/login.php');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('<form method="post">', $res['body']);
        $this->assertStringContainsString('name="username"', $res['body']);
        $this->assertStringContainsString('name="password"', $res['body']);
        $this->csrfFrom($res['body']); // token yoksa test burada düşer
    }

    public function testDogruBilgilerleGirisDashboardaYonlendirir(): void
    {
        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(302, $res['status']);
        $this->assertSame('dashboard.php', $res['location']);
        $this->assertSame(200, $this->get('/admin/dashboard.php')['status']);
    }

    public function testYanlisSifreHataMesajiGosterir(): void
    {
        $res = $this->attemptLogin(self::ADMIN_USER, 'yanlis-sifre');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status'], 'Yanlış şifreyle panele girilmemeli.');
    }

    public function testOlmayanKullaniciIleAyniHataMesajiGosterilir(): void
    {
        // Mesaj aynı olmalı ki saldırgan hangi kullanıcı adlarının var olduğunu öğrenemesin.
        $yanlisSifre   = $this->attemptLogin(self::ADMIN_USER, 'yanlis');
        $olmayanKisi   = $this->attemptLogin('boyle-biri-yok', 'yanlis');

        $this->assertStringContainsString('Wrong username or password', $yanlisSifre['body']);
        $this->assertStringContainsString('Wrong username or password', $olmayanKisi['body']);
    }

    public function testBosAlanlarlaGirisYapilamaz(): void
    {
        $res = $this->attemptLogin('', '');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
    }

    public function testCokUzunKullaniciAdiReddedilir(): void
    {
        $res = $this->attemptLogin(str_repeat('a', 51), self::ADMIN_PASS);

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
    }

    public function testDiziOlarakGonderilenAlanlarSunucuHatasiVermez(): void
    {
        $page = $this->get('/admin/login.php');
        $res = $this->post('/admin/login.php', [
            'csrf_token' => $this->csrfFrom($page['body']),
            'username'   => ['admin'],
            'password'   => ['x'],
        ]);

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
    }

    public function testSqlInjectionDenemesiIleGirisYapilamaz(): void
    {
        $res = $this->attemptLogin("admin' OR '1'='1' -- ", "' OR '1'='1");

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status']);
    }

    public function testCsrfTokenOlmadanGirisReddedilir(): void
    {
        $this->get('/admin/login.php');
        $res = $this->post('/admin/login.php', [
            'username' => self::ADMIN_USER,
            'password' => self::ADMIN_PASS,
        ]);

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Invalid request', $res['body']);
    }

    public function testYanlisCsrfTokenIleGirisReddedilir(): void
    {
        $this->get('/admin/login.php');
        $res = $this->post('/admin/login.php', [
            'csrf_token' => str_repeat('0', 64),
            'username'   => self::ADMIN_USER,
            'password'   => self::ADMIN_PASS,
        ]);

        $this->assertStringContainsString('Invalid request', $res['body']);
    }

    public function testBaskaBirSessionunTokeniIleGirisReddedilir(): void
    {
        $baskasininTokeni = $this->csrfFrom($this->get('/admin/login.php')['body']);

        $this->newBrowser(); // farklı bir ziyaretçi
        $this->get('/admin/login.php');
        $res = $this->post('/admin/login.php', [
            'csrf_token' => $baskasininTokeni,
            'username'   => self::ADMIN_USER,
            'password'   => self::ADMIN_PASS,
        ]);

        $this->assertStringContainsString('Invalid request', $res['body']);
    }

    public function testBasariliGiristenSonraSessionIdDegisir(): void
    {
        // Session fixation koruması: session_regenerate_id(true)
        $this->get('/admin/login.php');
        $onceki = $this->sessionId();

        $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);
        $sonraki = $this->sessionId();

        $this->assertNotSame('', $onceki);
        $this->assertNotSame($onceki, $sonraki);
    }

    public function testSessionCookieHttpOnlyOlarakAyarlanir(): void
    {
        $this->get('/admin/login.php');
        // curl, HttpOnly cookie'leri "#HttpOnly_" önekiyle listeler
        $this->assertStringContainsString('#HttpOnly_', $this->cookieList());
    }

    public function testBasarisizDenemeKaydedilir(): void
    {
        $this->attemptLogin(self::ADMIN_USER, 'yanlis');
        $this->attemptLogin(self::ADMIN_USER, 'yanlis');

        $this->assertSame(2, $this->rowCount('login_attempts'));
    }

    public function testBasariliGirisDenemeKayitlariniTemizler(): void
    {
        $this->attemptLogin(self::ADMIN_USER, 'yanlis');
        $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(0, $this->rowCount('login_attempts'));
    }

    public function test15BasarisizDenemedenSonraDogruSifreBileReddedilir(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->attemptLogin(self::ADMIN_USER, "yanlis-$i");
        }

        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Too many failed login attempts', $res['body']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status']);
    }

    public function test14BasarisizDenemedenSonraHalaGirisYapilabilir(): void
    {
        for ($i = 0; $i < 14; $i++) {
            $this->attemptLogin(self::ADMIN_USER, "yanlis-$i");
        }

        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(302, $res['status']);
    }

    public function testOnDakikadanEskiDenemelerSayilmaz(): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO login_attempts (ip_address, attempted_at)
             VALUES ('127.0.0.1', DATE_SUB(NOW(), INTERVAL 11 MINUTE))"
        );
        for ($i = 0; $i < 20; $i++) {
            $stmt->execute();
        }

        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(302, $res['status']);
    }

    public function testHataMesajindaHtmlEscapeEdilir(): void
    {
        // Mesajlar sabit metin ama yine de çıktının escape edildiğinden emin olalım
        $res = $this->attemptLogin('<script>alert(1)</script>', 'x');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $res['body']);
    }
}
