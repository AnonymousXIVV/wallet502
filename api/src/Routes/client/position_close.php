<?php
declare(strict_types=1);

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$user = AuthGuard::requireClient();
$id = trim((string)($_GET['position_id'] ?? ''));
if ($id === '') ciq_error('bad_request', 'position id is required', 400);

$stmt = Db::pdo()->prepare(
    "UPDATE positions SET status = 'Closed', updated_at = :now
       WHERE id = :id AND user_id = :uid AND status = 'Open'"
);
$stmt->execute([':id' => $id, ':uid' => $user['id'], ':now' => gmdate('Y-m-d\TH:i:s\Z')]);
if ($stmt->rowCount() === 0) ciq_error('not_found', 'open position not found', 404);
ciq_json(['closed' => true, 'position_id' => $id]);