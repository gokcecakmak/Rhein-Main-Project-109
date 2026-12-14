<?php

/**
 * admin/dashboard.php testleri (giriş yapılmış admin olarak)
 */
class DashboardTest extends HttpTestCase
{
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->token = $this->loginAsAdmin();
    }

    private function action(string $action, array $data = []): array
    {
        return $this->post('/admin/dashboard.php', array_merge([
            'csrf_token' => $this->token,
            'action'     => $action,
        ], $data));
    }

    private function gecerliSeminer(array $degisiklik = []): array
    {
        return array_merge([
            'type'      => 'Oberseminar',
            'title'     => 'Brownsche Bewegung',
            'speaker'   => 'Dr. Muster',
            'starts_at' => '2027-03-15T16:30',
            'location'  => 'Frankfurt, Raum 711',
            'abstract'  => 'Kurze Zusammenfassung',
        ], $degisiklik);
    }

    private function seminerEkleDb(int $hidden = 0): int
    {
        $this->db->prepare(
            "INSERT INTO seminars (type, title, speaker, starts_at, location, hidden)
             VALUES ('Workshop', 'Var olan', 'Prof. X', '2027-05-01 10:00:00', 'Mainz', ?)"
        )->execute([$hidden]);
        return (int) $this->db->lastInsertId();
    }

    private function seminer(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM seminars WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    // ---------- Seminerler ----------

    public function testSeminerEklenir(): void
    {
        $res = $this->action('save_seminar', $this->gecerliSeminer());

        $this->assertSame(302, $res['status']);
        $this->assertSame('dashboard.php?tab=seminars', $res['location']);

        $row = $this->db->query('SELECT * FROM seminars')->fetch();
        $this->assertSame('Brownsche Bewegung', $row['title']);
        $this->assertSame('2027-03-15 16:30:00', $row['starts_at']);
        $this->assertSame(0, (int) $row['hidden']);

        $this->assertStringContainsString('Seminar added.', $this->get('/admin/dashboard.php')['body']);
    }

    public function testFlashMesajiSadeceBirKezGosterilir(): void
    {
        $this->action('save_seminar', $this->gecerliSeminer());

        $this->assertStringContainsString('Seminar added.', $this->get('/admin/dashboard.php')['body']);
        $this->assertStringNotContainsString('Seminar added.', $this->get('/admin/dashboard.php')['body']);
    }

    public function testAlanlarinBasindakiVeSonundakiBosluklarSilinir(): void
    {
        $this->action('save_seminar', $this->gecerliSeminer(['title' => '   Boşluklu   ']));

        $this->assertSame('Boşluklu', $this->db->query('SELECT title FROM seminars')->fetchColumn());
    }

    public function testBosAbstractNullOlarakKaydedilir(): void
    {
        $this->action('save_seminar', $this->gecerliSeminer(['abstract' => '']));

        $this->assertNull($this->db->query('SELECT abstract FROM seminars')->fetchColumn());
    }

    public function testHiddenKutusuIsaretliyseGizliKaydedilir(): void
    {
        $this->action('save_seminar', $this->gecerliSeminer(['hidden' => '1']));

        $this->assertSame(1, (int) $this->db->query('SELECT hidden FROM seminars')->fetchColumn());
    }

    /** @dataProvider eksikZorunluAlanlar */
    public function testZorunluAlanEksikseSeminerEklenmez(string $alan): void
    {
        $res = $this->action('save_seminar', $this->gecerliSeminer([$alan => '']));

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Please fill in all required seminar fields', $res['body']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public static function eksikZorunluAlanlar(): array
    {
        return [['type'], ['title'], ['speaker'], ['starts_at'], ['location']];
    }

    /** @dataProvider gecersizTarihler */
    public function testGecersizTarihReddedilir(string $tarih): void
    {
        $res = $this->action('save_seminar', $this->gecerliSeminer(['starts_at' => $tarih]));

        $this->assertStringContainsString('valid date and time', $res['body']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public static function gecersizTarihler(): array
    {
        return [['dün akşam'], ['15.03.2027 16:30'], ['2027-03-15']];
    }

    /** @dataProvider cokUzunAlanlar */
    public function testCokUzunAlanReddedilir(string $alan, int $uzunluk): void
    {
        $res = $this->action('save_seminar', $this->gecerliSeminer([$alan => str_repeat('ü', $uzunluk)]));

        $this->assertStringContainsString('exceed the maximum allowed length', $res['body']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public static function cokUzunAlanlar(): array
    {
        return [['type', 51], ['title', 201], ['speaker', 101], ['location', 201]];
    }

    public function testSiniraTamOturanUzunlukKabulEdilir(): void
    {
        // mb_strlen kullanıldığı için 200 Türkçe/Almanca karakter de kabul edilmeli
        $this->action('save_seminar', $this->gecerliSeminer(['title' => str_repeat('ü', 200)]));

        $this->assertSame(1, $this->rowCount('seminars'));
    }

    public function testHataliFormdaGirilenDegerlerKorunur(): void
    {
        $res = $this->action('save_seminar', $this->gecerliSeminer(['location' => '']));

        $this->assertStringContainsString('value="Brownsche Bewegung"', $res['body']);
    }

    public function testSeminerGuncellenir(): void
    {
        $id = $this->seminerEkleDb();

        $this->action('save_seminar', $this->gecerliSeminer(['id' => $id, 'title' => 'Yeni Başlık']));

        $this->assertSame(1, $this->rowCount('seminars'));
        $this->assertSame('Yeni Başlık', $this->seminer($id)['title']);
    }

    public function testEditLinkiFormuDoldurur(): void
    {
        $id = $this->seminerEkleDb();

        $res = $this->get("/admin/dashboard.php?tab=seminars&edit=$id");

        $this->assertStringContainsString('Edit Seminar', $res['body']);
        $this->assertStringContainsString('value="Var olan"', $res['body']);
        $this->assertStringContainsString('value="2027-05-01T10:00"', $res['body']);
    }

    public function testSeminerGizlenirVeTekrarGorunurYapilir(): void
    {
        $id = $this->seminerEkleDb(0);

        $this->action('toggle_seminar', ['id' => $id]);
        $this->assertSame(1, (int) $this->seminer($id)['hidden']);

        $this->action('toggle_seminar', ['id' => $id]);
        $this->assertSame(0, (int) $this->seminer($id)['hidden']);
    }

    public function testSeminerSilinir(): void
    {
        $id = $this->seminerEkleDb();
        $digeri = $this->seminerEkleDb();

        $this->action('delete_seminar', ['id' => $id]);

        $this->assertSame([], $this->seminer($id));
        $this->assertNotSame([], $this->seminer($digeri), 'Sadece seçilen seminer silinmeli.');
    }

    public function testGecersizIdIleSilmeHicbirSeyYapmaz(): void
    {
        $this->seminerEkleDb();

        foreach (['abc', '-1', '0', '1 OR 1=1'] as $id) {
            $this->action('delete_seminar', ['id' => $id]);
        }

        $this->assertSame(1, $this->rowCount('seminars'));
    }

    public function testDurumRozetleriDogruGosterilir(): void
    {
        $this->db->exec("INSERT INTO seminars (type, title, speaker, starts_at, location, hidden) VALUES
            ('W', 'Gecmis',  'S', DATE_SUB(NOW(), INTERVAL 1 DAY), 'L', 0),
            ('W', 'Gelecek', 'S', DATE_ADD(NOW(), INTERVAL 1 DAY), 'L', 0),
            ('W', 'Gizli',   'S', DATE_ADD(NOW(), INTERVAL 1 DAY), 'L', 1)");

        $body = $this->get('/admin/dashboard.php')['body'];

        $this->assertStringContainsString('badge-gray">Past', $body);
        $this->assertStringContainsString('badge-green">Upcoming', $body);
        $this->assertStringContainsString('badge-amber">Hidden', $body);
    }

    // ---------- CSRF ----------

    public function testCsrfTokenOlmadanSeminerEklenmez(): void
    {
        $res = $this->post('/admin/dashboard.php', array_merge(
            ['action' => 'save_seminar'],
            $this->gecerliSeminer()
        ));

        $this->assertSame(302, $res['status']);
        $this->assertSame(0, $this->rowCount('seminars'));
        $this->assertStringContainsString('Invalid security token', $this->get('/admin/dashboard.php')['body']);
    }

    public function testYanlisCsrfTokenIleSilmeYapilamaz(): void
    {
        $id = $this->seminerEkleDb();

        $this->post('/admin/dashboard.php', [
            'csrf_token' => str_repeat('a', 64),
            'action'     => 'delete_seminar',
            'id'         => $id,
        ]);

        $this->assertSame(1, $this->rowCount('seminars'));
    }

    public function testGiristenOnceAlinanTokenGiristenSonraGecersizdir(): void
    {
        // login.php başarılı girişte token'ı yeniliyor; eski token artık çalışmamalı
        $this->newBrowser();
        $eskiToken = $this->csrfFrom($this->get('/admin/login.php')['body']);
        $this->post('/admin/login.php', [
            'csrf_token' => $eskiToken,
            'username'   => self::ADMIN_USER,
            'password'   => self::ADMIN_PASS,
        ]);

        $this->post('/admin/dashboard.php', array_merge(
            ['csrf_token' => $eskiToken, 'action' => 'save_seminar'],
            $this->gecerliSeminer()
        ));

        $this->assertSame(0, $this->rowCount('seminars'));
    }

    // ---------- XSS ----------

    public function testSeminerAlanlarindaHtmlEscapeEdilir(): void
    {
        $xss = '<script>alert("xss")</script>';
        $this->action('save_seminar', $this->gecerliSeminer([
            'title' => $xss, 'speaker' => $xss, 'type' => '<b>x</b>', 'location' => $xss,
        ]));

        $body = $this->get('/admin/dashboard.php')['body'];

        $this->assertStringNotContainsString('<script>alert("xss")</script>', $body);
        $this->assertStringContainsString('&lt;script&gt;', $body);
    }

    public function testEditFormundaTirnakIleAttributeDisinaCikilamaz(): void
    {
        $this->action('save_seminar', $this->gecerliSeminer(['title' => '" onfocus="alert(1)']));
        $id = (int) $this->db->query('SELECT id FROM seminars')->fetchColumn();

        $body = $this->get("/admin/dashboard.php?tab=seminars&edit=$id")['body'];

        $this->assertStringNotContainsString('" onfocus="alert(1)', $body);
        $this->assertStringContainsString('&quot; onfocus=&quot;alert(1)', $body);
    }

    // ---------- Kişiler ----------

    public function testKisiEklenir(): void
    {
        $res = $this->action('save_person', ['name' => 'Anna Schmidt', 'location' => 'Darmstadt']);

        $this->assertSame(302, $res['status']);
        $this->assertSame('dashboard.php?tab=people', $res['location']);

        $row = $this->db->query('SELECT * FROM people')->fetch();
        $this->assertSame('Anna Schmidt', $row['name']);
        $this->assertSame(0, (int) $row['former']);
    }

    public function testKisiEksikBilgiyleEklenmez(): void
    {
        $res = $this->action('save_person', ['name' => 'Anna', 'location' => '']);

        $this->assertStringContainsString('Please enter both name and location', $res['body']);
        $this->assertSame(0, $this->rowCount('people'));
    }

    public function testKisiAdiCokUzunsaEklenmez(): void
    {
        $res = $this->action('save_person', ['name' => str_repeat('a', 101), 'location' => 'Mainz']);

        $this->assertStringContainsString('100 characters or fewer', $res['body']);
        $this->assertSame(0, $this->rowCount('people'));
    }

    public function testKisiGuncellenirDurumuDegisirVeSilinir(): void
    {
        $this->action('save_person', ['name' => 'Anna', 'location' => 'Mainz']);
        $id = (int) $this->db->query('SELECT id FROM people')->fetchColumn();

        $this->action('save_person', ['id' => $id, 'name' => 'Anna B.', 'location' => 'Frankfurt']);
        $this->assertSame('Anna B.', $this->db->query('SELECT name FROM people')->fetchColumn());

        $this->action('toggle_person', ['id' => $id]);
        $this->assertSame(1, (int) $this->db->query('SELECT former FROM people')->fetchColumn());

        $this->action('delete_person', ['id' => $id]);
        $this->assertSame(0, $this->rowCount('people'));
    }

    public function testPeopleSekmesiAcilirVeSayilarDogrudur(): void
    {
        $this->db->exec("INSERT INTO people (name, location) VALUES ('A', 'Mainz'), ('B', 'Mainz')");
        $this->seminerEkleDb();

        $body = $this->get('/admin/dashboard.php?tab=people')['body'];

        $this->assertStringContainsString('All People', $body);
        $this->assertMatchesRegularExpression('/Seminars \(1\)/', $body);
        $this->assertMatchesRegularExpression('/People \(2\)/', $body);
    }

    public function testBilinmeyenActionHicbirSeyDegistirmez(): void
    {
        $this->seminerEkleDb();

        $res = $this->action('drop_everything', ['id' => 1]);

        $this->assertSame(200, $res['status']);
        $this->assertSame(1, $this->rowCount('seminars'));
    }
}
