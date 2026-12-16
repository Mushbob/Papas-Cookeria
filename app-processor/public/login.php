<?php
require_once __DIR__ . '/../shared/Auth.php';

Auth::start();

if (Auth::user()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            if (Auth::login(
                $_POST['email'] ?? '',
                $_POST['password'] ?? ''
            )) {
                header('Location: /verify_2fa.php');
                exit;
            }

            $error = 'Invalid email or password.';

        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Login is temporarily unavailable.';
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

    <title>Login - Papa's Cookeria</title>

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

        <h2 class="mb-2">Welcome back, Chef!</h2>

        <p class="text-muted">
            Your kitchen is waiting.
        </p>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">
                Account created successfully. Please log in.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars(Auth::csrfToken()) ?>">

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
                       autocomplete="current-password"
                       required>
            </div>

            <button class="btn btn-primary w-100 py-2">
                Log In
            </button>

        </form>

        <p class="text-center mt-3 mb-0">
            New to the kitchen?
            <a href="/register.php">Create an account</a>
        </p>

    </div>
</div>

</body>
</html>