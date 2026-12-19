<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
app_session_start();

http_response_code(403);
header('Content-Type: text/plain; charset=utf-8');
echo 'This attendance endpoint is retired. Use the teacher attendance page.';
exit;
