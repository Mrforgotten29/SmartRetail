<?php
// public/register.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// If already logged in, redirect to products
if (is_logged_in()) {
    header('Location: products.php');
    exit;
}

$errors   = [];
$username = '';
$name     = '';
$email    = '';
$phone    = '';
$address  = '';
$csrfToken = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf($_POST['csrf_token'] ?? '');

    $username = trim($_POST['username'] ?? '');
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $pw1      = $_POST['password'] ?? '';
    $pw2      = $_POST['password_confirm'] ?? '';

    // Validation
    if ($username === '') {
        $errors['username'] = 'Choose a username.';
    }
    if ($name === '') {
        $errors['name'] = 'Enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email.';
    }
    if ($pw1 === '' || strlen($pw1) < 6) {
        $errors['password'] = 'Password must be at least 6 chars.';
    }
    if ($pw1 !== $pw2) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    // Check uniqueness
    if (empty($errors)) {
        $stmt = $pdo->prepare('
            SELECT COUNT(*) 
            FROM customers 
            WHERE username = :u OR email = :e
        ');
        $stmt->execute([':u' => $username, ':e' => $email]);
        if ($stmt->fetchColumn() > 0) {
            $errors['general'] = 'Username or email already taken.';
        }
    }

    // Register user
    if (empty($errors)) {
        $hash = password_hash($pw1, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('
            INSERT INTO customers (username, password, name, email, phone, address)
            VALUES (:u, :p, :n, :e, :ph, :a)
        ');
        $stmt->execute([
            ':u'  => $username,
            ':p'  => $hash,
            ':n'  => $name,
            ':e'  => $email,
            ':ph' => $phone,
            ':a'  => $address,
        ]);

        $newId = (int)$pdo->lastInsertId();
        login_user(['id' => $newId, 'email' => $email]);

        $redirect = $_SESSION['return_to'] ?? 'products.php';
        unset($_SESSION['return_to']);
        header("Location: {$redirect}");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Register – SmartRetail</title>
    <link rel="stylesheet" href="css/styles.css" />
</head>
<body>
<main class="form-container">
    <h1>Create Account</h1>

    <?php if (!empty($errors['general'])): ?>
        <div class="error-text"><?= htmlspecialchars($errors['general']) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>" />

        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= htmlspecialchars($username, ENT_QUOTES) ?>" required />
            <?php if (!empty($errors['username'])): ?>
                <div class="error-text"><?= htmlspecialchars($errors['username']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name"
                   value="<?= htmlspecialchars($name, ENT_QUOTES) ?>" required />
            <?php if (!empty($errors['name'])): ?>
                <div class="error-text"><?= htmlspecialchars($errors['name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($email, ENT_QUOTES) ?>" required />
            <?php if (!empty($errors['email'])): ?>
                <div class="error-text"><?= htmlspecialchars($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone"
                   value="<?= htmlspecialchars($phone, ENT_QUOTES) ?>" />
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address"><?= htmlspecialchars($address, ENT_QUOTES) ?></textarea>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required />
            <?php if (!empty($errors['password'])): ?>
                <div class="error-text"><?= htmlspecialchars($errors['password']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirm Password</label>
            <input type="password" id="password_confirm" name="password_confirm" required />
            <?php if (!empty($errors['password_confirm'])): ?>
                <div class="error-text"><?= htmlspecialchars($errors['password_confirm']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn primary">Register</button>
    </form>

    <p class="form-footer">
        Already have an account? <a href="index.php">Login here</a>.
    </p>
</main>
</body>
</html>
