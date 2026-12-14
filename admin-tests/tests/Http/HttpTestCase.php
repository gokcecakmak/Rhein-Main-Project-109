<?php

use PHPUnit\Framework\TestCase;

/**
 * Shared base class for the HTTP tests.
 *
 * - Before every test it empties the database and adds a test admin user.
 * - It behaves like a browser that keeps cookies (the session) but does NOT
 *   follow redirects, so the tests can check 302 redirects directly.
 */
abstract class HttpTestCase extends TestCase
{
    protected const ADMIN_USER = 'admin';
    protected const ADMIN_PASS = 'Correct-Password-123!';

    protected PDO $db;

    /** @var resource|\CurlHandle */
    private $curl;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=' . getenv('TEST_DB_HOST') . ';dbname=' . getenv('TEST_DB_NAME') . ';charset=utf8mb4',
            getenv('TEST_DB_USER'),
            getenv('TEST_DB_PASS'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        foreach (['login_attempts', 'users', 'seminars', 'people'] as $table) {
            $this->db->exec("TRUNCATE TABLE $table");
        }

        $this->db->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')
            ->execute([self::ADMIN_USER, password_hash(self::ADMIN_PASS, PASSWORD_DEFAULT)]);

        $this->newBrowser();
    }

    protected function tearDown(): void
    {
        curl_close($this->curl);
    }

    /** Opens a new "browser" with no cookies (e.g. to act as a different visitor). */
    protected function newBrowser(): void
    {
        if (isset($this->curl)) {
            curl_close($this->curl);
        }
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_COOKIEFILE     => '',   // keep cookies in memory
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY          => '',   // connect to localhost directly
            CURLOPT_NOPROXY        => '*',
        ]);
    }

    protected function get(string $path): array
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($path);
    }

    protected function post(string $path, array $data): array
    {
        curl_setopt($this->curl, CURLOPT_POST, true);
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($data));
        return $this->send($path);
    }

    /** @return array{status:int, location:string, body:string} */
    private function send(string $path): array
    {
        curl_setopt($this->curl, CURLOPT_URL, TEST_BASE_URI . $path);
        $raw = curl_exec($this->curl);
        $this->assertNotFalse($raw, 'Request failed: ' . curl_error($this->curl));

        $headerSize = curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        $headers = substr($raw, 0, $headerSize);

        preg_match('/^Location:\s*(.+)$/mi', $headers, $m);

        return [
            'status'   => curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE),
            'location' => trim($m[1] ?? ''),
            'body'     => substr($raw, $headerSize),
        ];
    }

    /** Reads the value of the hidden csrf_token field on a page. */
    protected function csrfFrom(string $html): string
    {
        $found = preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $html, $m);
        $this->assertSame(1, $found, 'No csrf_token found on the page.');
        return $m[1];
    }

    /** Fills in and submits the login form. */
    protected function attemptLogin(string $username, string $password): array
    {
        $page = $this->get('/admin/login.php');
        return $this->post('/admin/login.php', [
            'csrf_token' => $this->csrfFrom($page['body']),
            'username'   => $username,
            'password'   => $password,
        ]);
    }

    /** Logs in with the correct credentials and returns the dashboard's CSRF token. */
    protected function loginAsAdmin(): string
    {
        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);
        $this->assertSame(302, $res['status'], 'Admin login failed.');
        return $this->csrfFrom($this->get('/admin/dashboard.php')['body']);
    }

    /** The value of the session cookie currently stored in the browser. */
    protected function sessionId(): string
    {
        preg_match('/PHPSESSID\t(\S+)/', $this->cookieList(), $m);
        return $m[1] ?? '';
    }

    /** All cookies in the browser (Netscape format, one per line). */
    protected function cookieList(): string
    {
        return implode("\n", curl_getinfo($this->curl, CURLINFO_COOKIELIST));
    }

    protected function rowCount(string $table): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
}
