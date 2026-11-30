<?php
// public/index.php — Login page as your default

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// If already logged in, redirect to products page
if (is_logged_in()) {
    header('Location: products.php');
    exit;
}

$errors = [];
$email = '';
$csrf = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf($_POST['csrf_token'] ?? '');

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate inputs
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Enter your password.';
    }

    // Attempt login
    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'SELECT customer_id AS id, email, password AS password_hash
             FROM customers
             WHERE email = :e
             LIMIT 1'
        );
        $stmt->execute([':e' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            login_user(['id' => $user['id'], 'email' => $user['email']]);
            $redirect = $_SESSION['return_to'] ?? 'products.php';
            unset($_SESSION['return_to']);
            header("Location: {$redirect}");
            exit;
        }

        $errors['general'] = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1"/>
    <title>Login – SmartRetail</title>
    <link rel="stylesheet" href="css/styles.css"/>
</head>
<body>
<main class="form-container">
    <h1>Login</h1>

    <?php if (!empty($errors['general'])): ?>
        <div class="error-text"><?= htmlspecialchars($errors['general']) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>"/>

        <div class="form-group">
            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($email, ENT_QUOTES) ?>"
                required
            />
            <?php if (!empty($errors['email'])): ?>
                <div class="error-text"><?= htmlspecialchars($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="pwd">Password</label>
            <input
                type="password"
                id="pwd"
                name="password"
                required
            />
            <?php if (!empty($errors['password'])): ?>
                <div class="error-text"><?= htmlspecialchars($errors['password']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn primary">Login</button>
    </form>

    <p class="form-footer">
        Don’t have an account?
        <a href="register.php">Register here</a>.
    </p>
</main>
</body>
</html>
