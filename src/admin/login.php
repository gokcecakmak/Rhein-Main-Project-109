<?php
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? null) == 443);

session_start([
    'cookie_httponly' => true,
    'cookie_secure'   => $isHttps,
    'cookie_samesite' => 'Lax',
]);

require __DIR__ . '/../db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->exec(
        'DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
    );
    $csrfToken = $_POST['csrf_token'] ?? '';
    $username  = $_POST['username'] ?? '';
    $password  = $_POST['password'] ?? '';
    $ip        = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $maxAttempts = 15; 

    // 1. Check how many failed attempts this IP had in the last 10 minutes
    $limitStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip_address = ?
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
    );
    $limitStmt->execute([$ip]);
    $recentAttempts = (int) $limitStmt->fetchColumn();

    if ($recentAttempts >= $maxAttempts) {
        $message = 'Too many failed login attempts. Please try again in 10 minutes.';
    } elseif (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Invalid request. Please refresh the page and try again.';
    } elseif (
        is_string($username) &&
        is_string($password) &&
        $username !== '' &&
        $password !== '' &&
        strlen($username) <= 50 &&
        strlen($password) <= 255
    ) {
        $stmt = $pdo->prepare(
            'SELECT id, password_hash FROM users WHERE username = ?'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // 2. Clear failed attempts on successful login
            $clearStmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ?');
            $clearStmt->execute([$ip]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $message = 'Login successful';
            $isSuccess = true;
        } else {
            // 3. Record failed attempt
            $logStmt = $pdo->prepare(
                'INSERT INTO login_attempts (ip_address, attempted_at) VALUES (?, NOW())'
            );
            $logStmt->execute([$ip]);

            $message = 'Wrong username or password';
        }
    } else {
        $message = 'Wrong username or password';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .login-card {
            background: #ffffff;
            width: 100%;
            max-width: 380px;
            padding: 2.25rem;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06),
                        0 4px 10px -4px rgba(15, 23, 42, 0.04);
        }

        .login-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .login-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0f172a;
        }

        .login-header p {
            font-size: 0.875rem;
            color: #64748b;
            margin-top: 0.35rem;
        }

        .alert {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 1.25rem;
            text-align: center;
        }

        .alert-error {
            background-color: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background-color: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #334155;
            margin-bottom: 0.45rem;
        }

        input {
            width: 100%;
            padding: 0.65rem 0.85rem;
            font-size: 0.95rem;
            font-family: inherit;
            color: #0f172a;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
        }

        button {
            width: 100%;
            margin-top: 0.5rem;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: inherit;
            color: #ffffff;
            background-color: #4f46e5;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.1s ease;
        }

        button:hover {
            background-color: #4338ca;
        }

        button:active {
            transform: scale(0.99);
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <h2>Admin Login</h2>
            <p>Enter your credentials to continue</p>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert <?= $isSuccess ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="50"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    maxlength="255"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit">Sign In</button>
        </form>
    </div>

</body>
</html>