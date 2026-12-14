<?php

use PHPUnit\Framework\TestCase;

/**
 * HTTP testleri için ortak temel sınıf.
 *
 * - Her testten önce veritabanını temizler ve bir test admin kullanıcısı ekler.
 * - Cookie'leri (session) hatırlayan, yönlendirmeleri takip ETMEYEN bir
 *   tarayıcı gibi davranır; böylece 302 yönlendirmelerini kontrol edebiliriz.
 */
abstract class HttpTestCase extends TestCase
{
    protected const ADMIN_USER = 'admin';
    protected const ADMIN_PASS = 'Dogru-Sifre-123!';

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

    /** Cookie'leri boş, yeni bir "tarayıcı" açar (ör. başka bir kullanıcı gibi). */
    protected function newBrowser(): void
    {
        if (isset($this->curl)) {
            curl_close($this->curl);
        }
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_COOKIEFILE     => '',   // cookie'leri bellekte tut
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY          => '',   // localhost'a doğrudan bağlan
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
        $this->assertNotFalse($raw, 'İstek başarısız: ' . curl_error($this->curl));

        $headerSize = curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        $headers = substr($raw, 0, $headerSize);

        preg_match('/^Location:\s*(.+)$/mi', $headers, $m);

        return [
            'status'   => curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE),
            'location' => trim($m[1] ?? ''),
            'body'     => substr($raw, $headerSize),
        ];
    }

    /** Sayfadaki gizli csrf_token alanının değerini okur. */
    protected function csrfFrom(string $html): string
    {
        $found = preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $html, $m);
        $this->assertSame(1, $found, 'Sayfada csrf_token bulunamadı.');
        return $m[1];
    }

    /** Login formunu doldurur ve gönderir. */
    protected function attemptLogin(string $username, string $password): array
    {
        $page = $this->get('/admin/login.php');
        return $this->post('/admin/login.php', [
            'csrf_token' => $this->csrfFrom($page['body']),
            'username'   => $username,
            'password'   => $password,
        ]);
    }

    /** Doğru bilgilerle giriş yapar ve dashboard'un CSRF token'ını döndürür. */
    protected function loginAsAdmin(): string
    {
        $res = $this->attemptLogin(self::ADMIN_USER, self::ADMIN_PASS);
        $this->assertSame(302, $res['status'], 'Admin girişi başarısız oldu.');
        return $this->csrfFrom($this->get('/admin/dashboard.php')['body']);
    }

    /** Tarayıcıda şu an kayıtlı session cookie'sinin değeri. */
    protected function sessionId(): string
    {
        preg_match('/PHPSESSID\t(\S+)/', $this->cookieList(), $m);
        return $m[1] ?? '';
    }

    /** Tarayıcıdaki tüm cookie'ler (Netscape formatında, satır satır). */
    protected function cookieList(): string
    {
        return implode("\n", curl_getinfo($this->curl, CURLINFO_COOKIELIST));
    }

    protected function rowCount(string $table): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
}
