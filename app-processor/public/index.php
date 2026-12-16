
<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../shared/Database.php';

$databaseStatus = 'Disconnected';
$vectorStatus = 'Unavailable';

try {
    $pdo = Database::connect();
    $pdo->query('SELECT 1');
    $databaseStatus = 'Connected';

    $stmt = $pdo->query(
        "SELECT extversion FROM pg_extension
         WHERE extname = 'vector'"
    );

    $version = $stmt->fetchColumn();

    if ($version !== false) {
        $vectorStatus = 'Enabled - Version ' . $version;
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Papa's Cookeria</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #FFF9EF;
        }
        .brand {
            color: #A34826;
        }
        .status-card {
            border-radius: 16px;
            border: none;
        }
    </style>
</head>
<body>

<div class="container py-5">

    <h1 class="brand fw-bold">Papa's Cookeria</h1>
    <p class="text-muted">Cook. Create. Connect.</p>

    <hr>

    <div class="card status-card shadow-sm p-4">
        <h3>System Status</h3>

        <p>App Processor: Running</p>

        <p>Database:
            <?= htmlspecialchars($databaseStatus) ?>
        </p>

        <p>pgvector:
            <?= htmlspecialchars($vectorStatus) ?>
        </p>

        <p>Environment:
            <?= htmlspecialchars(getenv('ENV_MODE') ?: 'Unknown') ?>
        </p>
    </div>

</div>

</body>
</html>
