<?php

/**
 * Giriş yapmadan panele erişim ve çıkış (logout.php) testleri
 */
class AccessControlTest extends HttpTestCase
{
    public function testGirisYapmadanDashboardaGirilemez(): void
    {
        $res = $this->get('/admin/dashboard.php');

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
        $this->assertStringNotContainsString('Seminars Admin', $res['body']);
    }

    public function testGirisYapmadanPeopleSekmesineGirilemez(): void
    {
        $res = $this->get('/admin/dashboard.php?tab=people');

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
    }

    public function testGirisYapmadanPostIleSeminerEklenemez(): void
    {
        // Login sayfasından geçerli bir CSRF token alınsa bile
        $token = $this->csrfFrom($this->get('/admin/login.php')['body']);

        $res = $this->post('/admin/dashboard.php', [
            'csrf_token' => $token,
            'action'     => 'save_seminar',
            'type'       => 'Workshop',
            'title'      => 'Yetkisiz',
            'speaker'    => 'X',
            'starts_at'  => '2027-01-10T14:00',
            'location'   => 'Y',
        ]);

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public function testGirisYapmadanPostIleKayitSilinemez(): void
    {
        $this->db->exec("INSERT INTO people (name, location) VALUES ('Ayse', 'Mainz')");
        $token = $this->csrfFrom($this->get('/admin/login.php')['body']);

        $this->post('/admin/dashboard.php', [
            'csrf_token' => $token,
            'action'     => 'delete_person',
            'id'         => 1,
        ]);

        $this->assertSame(1, $this->rowCount('people'));
    }

    public function testGirisYapinceDashboardKullaniciAdiniGosterir(): void
    {
        $this->loginAsAdmin();
        $res = $this->get('/admin/dashboard.php');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Signed in as <strong>admin</strong>', $res['body']);
    }

    public function testLogoutSessionuSonlandirir(): void
    {
        $token = $this->loginAsAdmin();

        $res = $this->post('/admin/logout.php', ['csrf_token' => $token]);

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status'], 'Çıkıştan sonra panel açılmamalı.');
    }

    public function testCsrfTokenOlmadanLogoutCalismaz(): void
    {
        // Başka bir sitenin kullanıcıyı zorla çıkış yaptıramaması gerekir
        $this->loginAsAdmin();

        $this->post('/admin/logout.php', []);

        $this->assertSame(200, $this->get('/admin/dashboard.php')['status']);
    }

    public function testGetIstegiIleLogoutCalismaz(): void
    {
        $this->loginAsAdmin();

        $res = $this->get('/admin/logout.php');

        $this->assertSame(302, $res['status']);
        $this->assertSame(200, $this->get('/admin/dashboard.php')['status']);
    }

    public function testEskiSessionIdCikistanSonraGecersizdir(): void
    {
        $token = $this->loginAsAdmin();
        $eskiSession = $this->sessionId();

        $this->post('/admin/logout.php', ['csrf_token' => $token]);

        // Çalınmış eski cookie ile tekrar girmeyi dene
        $this->newBrowser();
        $ch = curl_init(TEST_BASE_URI . '/admin/dashboard.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIE         => 'PHPSESSID=' . $eskiSession,
            CURLOPT_PROXY          => '',
            CURLOPT_NOPROXY        => '*',
        ]);
        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        $this->assertSame(302, $status);
    }
}
