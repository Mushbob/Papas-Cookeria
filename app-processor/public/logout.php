<?php

require_once __DIR__ . '/../shared/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid request.');
}

Auth::logout();

header('Location: /login.php');
exit;
