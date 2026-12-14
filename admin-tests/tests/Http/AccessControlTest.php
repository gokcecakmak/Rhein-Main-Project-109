<?php

/**
 * Tests for access to the dashboard without logging in, and for logout.php
 */
class AccessControlTest extends HttpTestCase
{
    public function testDashboardRedirectsToLoginWhenNotLoggedIn(): void
    {
        $res = $this->get('/admin/dashboard.php');

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
        $this->assertStringNotContainsString('Seminars Admin', $res['body']);
    }

    public function testPeopleTabRedirectsToLoginWhenNotLoggedIn(): void
    {
        $res = $this->get('/admin/dashboard.php?tab=people');

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
    }

    public function testCannotAddSeminarViaPostWhenNotLoggedIn(): void
    {
        // Even with a valid CSRF token taken from the login page
        $token = $this->csrfFrom($this->get('/admin/login.php')['body']);

        $res = $this->post('/admin/dashboard.php', [
            'csrf_token' => $token,
            'action'     => 'save_seminar',
            'type'       => 'Workshop',
            'title'      => 'Unauthorized',
            'speaker'    => 'X',
            'starts_at'  => '2027-01-10T14:00',
            'location'   => 'Y',
        ]);

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
        $this->assertSame(0, $this->rowCount('seminars'));
    }

    public function testCannotDeleteViaPostWhenNotLoggedIn(): void
    {
        $this->db->exec("INSERT INTO people (name, location) VALUES ('Anna', 'Mainz')");
        $token = $this->csrfFrom($this->get('/admin/login.php')['body']);

        $this->post('/admin/dashboard.php', [
            'csrf_token' => $token,
            'action'     => 'delete_person',
            'id'         => 1,
        ]);

        $this->assertSame(1, $this->rowCount('people'));
    }

    public function testDashboardShowsUsernameAfterLogin(): void
    {
        $this->loginAsAdmin();
        $res = $this->get('/admin/dashboard.php');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Signed in as <strong>admin</strong>', $res['body']);
    }

    public function testLogoutEndsTheSession(): void
    {
        $token = $this->loginAsAdmin();

        $res = $this->post('/admin/logout.php', ['csrf_token' => $token]);

        $this->assertSame(302, $res['status']);
        $this->assertSame('login.php', $res['location']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status'], 'The dashboard must not open after logout.');
    }

    public function testLogoutWithoutCsrfTokenDoesNothing(): void
    {
        // Another website must not be able to log the user out
        $this->loginAsAdmin();

        $this->post('/admin/logout.php', []);

        $this->assertSame(200, $this->get('/admin/dashboard.php')['status']);
    }

    public function testLogoutViaGetRequestDoesNothing(): void
    {
        $this->loginAsAdmin();

        $res = $this->get('/admin/logout.php');

        $this->assertSame(302, $res['status']);
        $this->assertSame(200, $this->get('/admin/dashboard.php')['status']);
    }

    public function testOldSessionIdIsInvalidAfterLogout(): void
    {
        $token = $this->loginAsAdmin();
        $oldSession = $this->sessionId();

        $this->post('/admin/logout.php', ['csrf_token' => $token]);

        // Try to get back in with the old (e.g. stolen) cookie
        $this->newBrowser();
        $ch = curl_init(TEST_BASE_URI . '/admin/dashboard.php');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIE         => 'PHPSESSID=' . $oldSession,
            CURLOPT_PROXY          => '',
            CURLOPT_NOPROXY        => '*',
        ]);
        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        $this->assertSame(302, $status);
    }
}
