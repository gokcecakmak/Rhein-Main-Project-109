# Otomatik testler

80 test, admin panelinin giriş, çıkış, yetki kontrolü, CSRF, XSS, brute-force
koruması ve seminer/kişi işlemlerini kontrol eder.

| Dosya | Ne test ediyor |
|---|---|
| `Unit/AuthHelpersTest.php` | `auth.php` fonksiyonları: `e()`, `post_str()`, `verify_csrf()`, flash mesajları |
| `Http/LoginTest.php` | Giriş: doğru/yanlış şifre, CSRF, SQL injection, session yenileme, 15 deneme limiti |
| `Http/AccessControlTest.php` | Giriş yapmadan panele erişim, logout |
| `Http/DashboardTest.php` | Seminer ve kişi ekleme/düzenleme/gizleme/silme, doğrulama, CSRF, XSS |

## Nasıl çalışır?

1. `tests/bootstrap.php`, **ayrı bir test veritabanını** `tests/schema.sql` ile
   sıfırdan kurar. Gerçek `seminars` veritabanına dokunulmaz.
2. PHP'nin yerleşik sunucusunu (`php -S`) test veritabanına bağlı olarak başlatır.
3. Testler sayfalara gerçek HTTP istekleri gönderir, sonucu ve veritabanını kontrol eder.
4. Bitince sunucu kapanır.

> `tests/schema.sql` kodda kullanılan sütunlara göre yazıldı. Projede gerçek bir
> şema dosyası (ör. `init.sql`) varsa onun içeriğini buraya kopyala.

## Kurulum (bir kez)

```bash
composer install
```

Test veritabanını ve kullanıcısını oluştur (MySQL'de root olarak):

```sql
CREATE DATABASE seminars_test CHARACTER SET utf8mb4;
CREATE USER 'test'@'%' IDENTIFIED BY 'test';
GRANT ALL ON seminars_test.* TO 'test'@'%';
```

## Çalıştırma

```bash
vendor/bin/phpunit                    # hepsi
vendor/bin/phpunit --testsuite Unit   # sadece birim testleri (hızlı)
vendor/bin/phpunit --filter Login     # sadece adında "Login" geçenler
```

### Docker içinde

Veritabanı `db` adlı container'daysa, PHP container'ının içinde:

```bash
docker compose exec -e TEST_DB_HOST=db <php-servis-adı> vendor/bin/phpunit
```

PHP container'ında `pdo_mysql` ve `curl` eklentileri olmalı.

## GitHub'da otomatik

`.github/workflows/tests.yml` dosyası sayesinde her `git push` sonrası testler
GitHub Actions'ta kendiliğinden çalışır (MySQL dahil). Sonucu repodaki
**Actions** sekmesinde görebilirsin.
