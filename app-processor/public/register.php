<?php
require_once __DIR__ . '/../shared/Auth.php';

Auth::start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $error = 'Username must contain 3-30 letters, numbers or underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 255) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 12 || strlen($password) > 72) {
        $error = 'Password must contain 12-72 bytes.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = Database::connect();

            $stmt = $pdo->prepare(
                "INSERT INTO users
                    (username, email, password_hash, role)
                 VALUES
                    (:username, :email, :password_hash, 'member')"
            );

            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                )
            ]);

            header('Location: /login.php?registered=1');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                $error = 'Username or email is already registered.';
            } else {
                error_log($e->getMessage());
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Join Papa's Cookeria</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="/css/style.css">
</head>
<body>

<div class="auth-container">

    <div class="text-center mb-4">
        <h1 class="brand">Papa's Cookeria</h1>
        <p class="tagline">Cook. Create. Connect.</p>
    </div>

    <div class="auth-card">

        <h2 class="mb-2">Join the kitchen</h2>

        <p class="text-muted">
            Start your culinary adventure.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars(Auth::csrfToken()) ?>">

            <div class="mb-3">
                <label class="form-label">Username</label>
                <input class="form-control"
                       name="username"
                       autocomplete="username"
                       maxlength="30"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control"
                       type="email"
                       name="email"
                       autocomplete="email"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control"
                       type="password"
                       name="password"
                       autocomplete="new-password"
                       minlength="12"
                       required>
                <small class="text-muted">
                    Use at least 12 characters.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirm password</label>
                <input class="form-control"
                       type="password"
                       name="confirm_password"
                       autocomplete="new-password"
                       required>
            </div>

            <button class="btn btn-primary w-100 py-2">
                Create Account
            </button>

        </form>

        <p class="text-center mt-3 mb-0">
            Already a chef?
            <a href="/login.php">Log in</a>
        </p>

    </div>
</div>

</body>
</html>
