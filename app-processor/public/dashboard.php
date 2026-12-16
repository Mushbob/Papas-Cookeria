<?php
require_once __DIR__ . '/../shared/Auth.php';

$user = Auth::requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Dashboard - Papa's Cookeria</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="/css/style.css">
</head>
<body>

<nav class="navbar navbar-cookeria px-4 py-3">
    <a class="navbar-brand brand" href="/dashboard.php">
        Papa's Cookeria
    </a>

    <form method="POST" action="/logout.php">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars(Auth::csrfToken()) ?>">

        <button class="btn btn-outline-danger">
            Log Out
        </button>
    </form>
</nav>

<div class="container py-5">

    <h1 class="brand">
        Welcome, Chef <?= htmlspecialchars($user['username']) ?>!
    </h1>

    <p class="text-muted">
        What are we cooking today?
    </p>

    <div class="row g-3 mt-3">

        <div class="col-md-4">
            <div class="dashboard-card">
                <h5>Chef Experience</h5>
                <h2><?= (int) $user['xp'] ?> XP</h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <h5>Chef Coins</h5>
                <h2><?= (int) $user['chef_coins'] ?></h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <h5>Account Role</h5>
                <h2>
                    <?= htmlspecialchars(ucfirst($user['role'])) ?>
                </h2>
            </div>
        </div>

    </div>

    <div class="dashboard-card mt-4">
        <h3>Your Culinary Workspace</h3>
        <p>
            Open your smart asset library to upload media.
            <a href="/assets.php">Smart asset library</a> | <a href="/search.php">Intelligent search</a> | <a href="kitchen.php">My Kitchen</a>
        </p>
    </div>

</div>

<?php if ((Auth::user()['role'] ?? '') === 'admin'): ?><p class="container"><a class="btn btn-outline-primary" href="/admin.php">Administration</a></p><?php endif; ?></body>
</html>

