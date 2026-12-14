<?php

/**
 * Tests for admin/login.php
 */
class LoginTest extends HttpTestCase
{
    public function testLoginPageOpensWithFormAndCsrfToken(): void
    {
        $res = $this->get('/admin/login.php');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('<form method="post">', $res['body']);
        $this->assertStringContainsString('name="username"', $res['body']);
        $this->assertStringContainsString('name="password"', $res['body']);
        $this->csrfFrom($res['body']); // fails here if there is no token
    }

    public function testCorrectCredentialsRedirectToDashboard(): void
    {
        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(302, $res['status']);
        $this->assertSame('dashboard.php', $res['location']);
        $this->assertSame(200, $this->get('/admin/dashboard.php')['status']);
    }

    public function testWrongPasswordShowsErrorMessage(): void
    {
        $res = $this->attemptLogin(self::ADMIN_USER, 'wrong-password');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status'], 'The dashboard must not open with a wrong password.');
    }

    public function testUnknownUserGetsTheSameErrorMessage(): void
    {
        // The message must be the same, so an attacker cannot find out which usernames exist.
        $wrongPassword = $this->attemptLogin(self::ADMIN_USER, 'wrong');
        $unknownUser   = $this->attemptLogin('no-such-user', 'wrong');

        $this->assertStringContainsString('Wrong username or password', $wrongPassword['body']);
        $this->assertStringContainsString('Wrong username or password', $unknownUser['body']);
    }

    public function testEmptyFieldsAreRejected(): void
    {
        $res = $this->attemptLogin('', '');

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
    }

    public function testTooLongUsernameIsRejected(): void
    {
        $res = $this->attemptLogin(str_repeat('a', 51), self::ADMIN_PASS);

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
    }

    public function testFieldsSentAsArraysDoNotCauseServerError(): void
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

    public function testSqlInjectionAttemptDoesNotLogIn(): void
    {
        $res = $this->attemptLogin("admin' OR '1'='1' -- ", "' OR '1'='1");

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Wrong username or password', $res['body']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status']);
    }

    public function testLoginWithoutCsrfTokenIsRejected(): void
    {
        $this->get('/admin/login.php');
        $res = $this->post('/admin/login.php', [
            'username' => self::ADMIN_USER,
            'password' => self::ADMIN_PASS,
        ]);

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Invalid request', $res['body']);
    }

    public function testLoginWithWrongCsrfTokenIsRejected(): void
    {
        $this->get('/admin/login.php');
        $res = $this->post('/admin/login.php', [
            'csrf_token' => str_repeat('0', 64),
            'username'   => self::ADMIN_USER,
            'password'   => self::ADMIN_PASS,
        ]);

        $this->assertStringContainsString('Invalid request', $res['body']);
    }

    public function testLoginWithAnotherSessionsTokenIsRejected(): void
    {
        $otherToken = $this->csrfFrom($this->get('/admin/login.php')['body']);

        $this->newBrowser(); // a different visitor
        $this->get('/admin/login.php');
        $res = $this->post('/admin/login.php', [
            'csrf_token' => $otherToken,
            'username'   => self::ADMIN_USER,
            'password'   => self::ADMIN_PASS,
        ]);

        $this->assertStringContainsString('Invalid request', $res['body']);
    }

    public function testSessionIdChangesAfterSuccessfulLogin(): void
    {
        // Protection against session fixation: session_regenerate_id(true)
        $this->get('/admin/login.php');
        $before = $this->sessionId();

        $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);
        $after = $this->sessionId();

        $this->assertNotSame('', $before);
        $this->assertNotSame($before, $after);
    }

    public function testSessionCookieIsHttpOnly(): void
    {
        $this->get('/admin/login.php');
        // curl lists HttpOnly cookies with the prefix "#HttpOnly_"
        $this->assertStringContainsString('#HttpOnly_', $this->cookieList());
    }

    public function testFailedAttemptsAreRecorded(): void
    {
        $this->attemptLogin(self::ADMIN_USER, 'wrong');
        $this->attemptLogin(self::ADMIN_USER, 'wrong');

        $this->assertSame(2, $this->rowCount('login_attempts'));
    }

    public function testSuccessfulLoginClearsFailedAttempts(): void
    {
        $this->attemptLogin(self::ADMIN_USER, 'wrong');
        $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(0, $this->rowCount('login_attempts'));
    }

    public function testCorrectPasswordIsRejectedAfter15FailedAttempts(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->attemptLogin(self::ADMIN_USER, "wrong-$i");
        }

        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('Too many failed login attempts', $res['body']);
        $this->assertSame(302, $this->get('/admin/dashboard.php')['status']);
    }

    public function testLoginStillWorksAfter14FailedAttempts(): void
    {
        for ($i = 0; $i < 14; $i++) {
            $this->attemptLogin(self::ADMIN_USER, "wrong-$i");
        }

        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);

        $this->assertSame(302, $res['status']);
    }

    public function testAttemptsOlderThanTenMinutesAreNotCounted(): void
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

    public function testHtmlInInputIsEscapedOnTheLoginPage(): void
    {
        // The messages are fixed texts, but make sure no input is printed unescaped
        $res = $this->attemptLogin('<script>alert(1)</script>', 'x');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $res['body']);
    }
}
