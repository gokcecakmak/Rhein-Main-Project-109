# Automated tests

80 tests check the admin area: login, logout, access control, CSRF, XSS,
the login rate limit and adding, editing, hiding and deleting seminars and people.

| File | What it tests |
|---|---|
| `Unit/AuthHelpersTest.php` | Functions in `auth.php`: `e()`, `post_str()`, `verify_csrf()`, flash messages |
| `Http/LoginTest.php` | Login: correct/wrong password, CSRF, SQL injection, session renewal, 15-attempt limit |
| `Http/AccessControlTest.php` | Access to the dashboard without login, logout |
| `Http/DashboardTest.php` | Adding/editing/hiding/deleting seminars and people, validation, CSRF, XSS |

## How it works

1. `tests/bootstrap.php` creates a **separate test database** from scratch with
   `tests/schema.sql`. The real `seminars` database is never touched.
2. It starts PHP's built-in web server (`php -S`) with `src/` as document root,
   connected to the test database.
3. The tests send real HTTP requests to the pages and check the responses and
   the database.
4. When the tests are finished, the server is stopped.

> `tests/schema.sql` is a copy of the `CREATE TABLE` statements in `init.sql`.
> If a table or column changes there, update it here too.

## On GitHub

`.github/workflows/tests.yml` runs the tests in GitHub Actions on every push and
pull request (including a MySQL database). Results: **Actions** tab of the repository.

## Running locally (optional)

Once:

```bash
composer install
```

Create the test database and user (in MySQL, as root):

```sql
CREATE DATABASE seminars_test CHARACTER SET utf8mb4;
CREATE USER 'test'@'%' IDENTIFIED BY 'test';
GRANT ALL ON seminars_test.* TO 'test'@'%';
```

Run:

```bash
vendor/bin/phpunit                    # all tests
vendor/bin/phpunit --testsuite Unit   # unit tests only (fast)
vendor/bin/phpunit --filter Login     # only tests with "Login" in the name
```

Inside Docker, if the database container is called `db`:

```bash
docker compose exec -e TEST_DB_HOST=db <php-service> vendor/bin/phpunit
```

The PHP container needs the `pdo_mysql` and `curl` extensions.
