<?php

/**
 * Tests for admin/dashboard.php (logged in as admin)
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

    private function validSeminar(array $changes = []): array
    {
        return array_merge([
            'type'      => 'Oberseminar',
            'title'     => 'Brownian Motion',
            'speaker'   => 'Dr. Example',
            'starts_at' => '2027-03-15T16:30',
            'location'  => 'Frankfurt, Room 711',
            'abstract'  => 'Short abstract',
        ], $changes);
    }

    private function insertSeminar(int $hidden = 0): int
    {
        $this->db->prepare(
            "INSERT INTO seminars (type, title, speaker, starts_at, location, hidden)
             VALUES ('Workshop', 'Existing', 'Prof. X', '2027-05-01 10:00:00', 'Mainz', ?)"
        )->execute([$hidden]);
        return (int) $this->db->lastInsertId();
    }

    private function seminar(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM seminars WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    // ---------- Seminars ----------

    public function testSeminarIsAdded(): void
    {
        $res = $this->action('save_seminar', $this->validSeminar());

        $this->assertSame(302, $res['status']);
        $this->assertSame('dashboard.php?tab=seminars', $res['location']);

        $row = $this->db->query('SELECT * FROM seminars')->fetch();
        $this->assertSame('Brownian Motion', $row['title']);
        $this->assertSame('2027-03-15 16:30:00', $row['starts_at']);
        $this->assertSame(0, (int) $row['hidden']);

        $this->assertStringContainsString('Seminar added.', $this->get('/admin/dashboard.php')['body']);
    }

    public function testFlashMessageIsShownOnlyOnce(): void
    {
        $this->action('save_seminar', $this->validSeminar());

        $this->assertStringContainsString('Seminar added.', $this->get('/admin/dashboard.php')['body']);
        $this->assertStringNotContainsString('Seminar added.', $this->get('/admin/dashboard.php')['body']);
    }

    public function testLeadingAndTrailingSpacesAreTrimmed(): void
    {
        $this->action('save_seminar', $this->validSeminar(['title' => '   With spaces   ']));

        $this->assertSame('With spaces', $this->db->query('SELECT title FROM seminars')->fetchColumn());
    }

    public function testEmptyAbstractIsSavedAsNull(): void
    {
        $this->action('save_seminar', $this->validSeminar(['abstract' => '']));

        $this->assertNull($this->db->query('SELECT abstract FROM seminars')->fetchColumn());
    }

    public function testCheckedHiddenBoxSavesSeminarAsHidden(): void
    {
        $this->action('save_seminar', $this->validSeminar(['hidden' => '1']));

        $this->assertSame(1, (int) $this->db->query('SELECT hidden FROM seminars')->fetchColumn());
    }

    /** @dataProvider missingRequiredFields */
    public function testSeminarIsNotAddedWhenARequiredFieldIsMissing(string $field): void
    {
        $res = $this->action('save_seminar', $this->validSeminar([$field => '']));

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Please fill in all required seminar fields', $res['body']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public static function missingRequiredFields(): array
    {
        return [['type'], ['title'], ['speaker'], ['starts_at'], ['location']];
    }

    /** @dataProvider invalidDates */
    public function testInvalidDateIsRejected(string $date): void
    {
        $res = $this->action('save_seminar', $this->validSeminar(['starts_at' => $date]));

        $this->assertStringContainsString('valid date and time', $res['body']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public static function invalidDates(): array
    {
        return [['tomorrow evening'], ['15.03.2027 16:30'], ['2027-03-15']];
    }

    /** @dataProvider tooLongFields */
    public function testTooLongFieldIsRejected(string $field, int $length): void
    {
        $res = $this->action('save_seminar', $this->validSeminar([$field => str_repeat('ü', $length)]));

        $this->assertStringContainsString('exceed the maximum allowed length', $res['body']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public static function tooLongFields(): array
    {
        return [['type', 51], ['title', 201], ['speaker', 101], ['location', 201]];
    }

    public function testFieldWithExactlyMaximumLengthIsAccepted(): void
    {
        // mb_strlen is used, so 200 characters with umlauts must be accepted
        $this->action('save_seminar', $this->validSeminar(['title' => str_repeat('ü', 200)]));

        $this->assertSame(1, $this->rowCount('seminars'));
    }

    public function testInputIsKeptWhenValidationFails(): void
    {
        $res = $this->action('save_seminar', $this->validSeminar(['location' => '']));

        $this->assertStringContainsString('value="Brownian Motion"', $res['body']);
    }

    public function testSeminarIsUpdated(): void
    {
        $id = $this->insertSeminar();

        $this->action('save_seminar', $this->validSeminar(['id' => $id, 'title' => 'New Title']));

        $this->assertSame(1, $this->rowCount('seminars'));
        $this->assertSame('New Title', $this->seminar($id)['title']);
    }

    public function testEditLinkFillsTheForm(): void
    {
        $id = $this->insertSeminar();

        $res = $this->get("/admin/dashboard.php?tab=seminars&edit=$id");

        $this->assertStringContainsString('Edit Seminar', $res['body']);
        $this->assertStringContainsString('value="Existing"', $res['body']);
        $this->assertStringContainsString('value="2027-05-01T10:00"', $res['body']);
    }

    public function testSeminarCanBeHiddenAndShownAgain(): void
    {
        $id = $this->insertSeminar(0);

        $this->action('toggle_seminar', ['id' => $id]);
        $this->assertSame(1, (int) $this->seminar($id)['hidden']);

        $this->action('toggle_seminar', ['id' => $id]);
        $this->assertSame(0, (int) $this->seminar($id)['hidden']);
    }

    public function testSeminarIsDeleted(): void
    {
        $id = $this->insertSeminar();
        $other = $this->insertSeminar();

        $this->action('delete_seminar', ['id' => $id]);

        $this->assertSame([], $this->seminar($id));
        $this->assertNotSame([], $this->seminar($other), 'Only the chosen seminar may be deleted.');
    }

    public function testDeleteWithInvalidIdDoesNothing(): void
    {
        $this->insertSeminar();

        foreach (['abc', '-1', '0', '1 OR 1=1'] as $id) {
            $this->action('delete_seminar', ['id' => $id]);
        }

        $this->assertSame(1, $this->rowCount('seminars'));
    }

    public function testStatusBadgesAreShownCorrectly(): void
    {
        $this->db->exec("INSERT INTO seminars (type, title, speaker, starts_at, location, hidden) VALUES
            ('W', 'Past',     'S', DATE_SUB(NOW(), INTERVAL 1 DAY), 'L', 0),
            ('W', 'Upcoming', 'S', DATE_ADD(NOW(), INTERVAL 1 DAY), 'L', 0),
            ('W', 'Hidden',   'S', DATE_ADD(NOW(), INTERVAL 1 DAY), 'L', 1)");

        $body = $this->get('/admin/dashboard.php')['body'];

        $this->assertStringContainsString('badge-gray">Past', $body);
        $this->assertStringContainsString('badge-green">Upcoming', $body);
        $this->assertStringContainsString('badge-amber">Hidden', $body);
    }

    // ---------- CSRF ----------

    public function testSeminarIsNotAddedWithoutCsrfToken(): void
    {
        $res = $this->post('/admin/dashboard.php', array_merge(
            ['action' => 'save_seminar'],
            $this->validSeminar()
        ));

        $this->assertSame(302, $res['status']);
        $this->assertSame(0, $this->rowCount('seminars'));
        $this->assertStringContainsString('Invalid security token', $this->get('/admin/dashboard.php')['body']);
    }

    public function testDeleteWithWrongCsrfTokenDoesNothing(): void
    {
        $id = $this->insertSeminar();

        $this->post('/admin/dashboard.php', [
            'csrf_token' => str_repeat('a', 64),
            'action'     => 'delete_seminar',
            'id'         => $id,
        ]);

        $this->assertSame(1, $this->rowCount('seminars'));
    }

    public function testTokenFromBeforeLoginIsInvalidAfterLogin(): void
    {
        // login.php renews the token on successful login; the old token must stop working
        $this->newBrowser();
        $oldToken = $this->csrfFrom($this->get('/admin/login.php')['body']);
        $this->post('/admin/login.php', [
            'csrf_token' => $oldToken,
            'username'   => self::ADMIN_USER,
            'password'   => self::ADMIN_PASS,
        ]);

        $this->post('/admin/dashboard.php', array_merge(
            ['csrf_token' => $oldToken, 'action' => 'save_seminar'],
            $this->validSeminar()
        ));

        $this->assertSame(0, $this->rowCount('seminars'));
    }

    // ---------- XSS ----------

    public function testHtmlInSeminarFieldsIsEscaped(): void
    {
        $xss = '<script>alert("xss")</script>';
        $this->action('save_seminar', $this->validSeminar([
            'title' => $xss, 'speaker' => $xss, 'type' => '<b>x</b>', 'location' => $xss,
        ]));

        $body = $this->get('/admin/dashboard.php')['body'];

        $this->assertStringNotContainsString('<script>alert("xss")</script>', $body);
        $this->assertStringContainsString('&lt;script&gt;', $body);
    }

    public function testQuotesCannotBreakOutOfAttributesInEditForm(): void
    {
        $this->action('save_seminar', $this->validSeminar(['title' => '" onfocus="alert(1)']));
        $id = (int) $this->db->query('SELECT id FROM seminars')->fetchColumn();

        $body = $this->get("/admin/dashboard.php?tab=seminars&edit=$id")['body'];

        $this->assertStringNotContainsString('" onfocus="alert(1)', $body);
        $this->assertStringContainsString('&quot; onfocus=&quot;alert(1)', $body);
    }

    // ---------- People ----------

    public function testPersonIsAdded(): void
    {
        $res = $this->action('save_person', ['name' => 'Anna Schmidt', 'location' => 'Darmstadt']);

        $this->assertSame(302, $res['status']);
        $this->assertSame('dashboard.php?tab=people', $res['location']);

        $row = $this->db->query('SELECT * FROM people')->fetch();
        $this->assertSame('Anna Schmidt', $row['name']);
        $this->assertSame(0, (int) $row['former']);
    }

    public function testPersonWithMissingFieldIsNotAdded(): void
    {
        $res = $this->action('save_person', ['name' => 'Anna', 'location' => '']);

        $this->assertStringContainsString('Please enter both name and location', $res['body']);
        $this->assertSame(0, $this->rowCount('people'));
    }

    public function testPersonWithTooLongNameIsNotAdded(): void
    {
        $res = $this->action('save_person', ['name' => str_repeat('a', 101), 'location' => 'Mainz']);

        $this->assertStringContainsString('100 characters or fewer', $res['body']);
        $this->assertSame(0, $this->rowCount('people'));
    }

    public function testPersonIsUpdatedToggledAndDeleted(): void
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

    public function testPeopleTabOpensAndShowsCorrectCounts(): void
    {
        $this->db->exec("INSERT INTO people (name, location) VALUES ('A', 'Mainz'), ('B', 'Mainz')");
        $this->insertSeminar();

        $body = $this->get('/admin/dashboard.php?tab=people')['body'];

        $this->assertStringContainsString('All People', $body);
        $this->assertMatchesRegularExpression('/Seminars \(1\)/', $body);
        $this->assertMatchesRegularExpression('/People \(2\)/', $body);
    }

    public function testUnknownActionChangesNothing(): void
    {
        $this->insertSeminar();

        $res = $this->action('drop_everything', ['id' => 1]);

        $this->assertSame(200, $res['status']);
        $this->assertSame(1, $this->rowCount('seminars'));
    }
}
