<?php
declare(strict_types=1);

use CIQ\Db;
use CIQ\Middleware\AuthGuard;
use CIQ\Ulid;

$user = AuthGuard::requireClient();
$body = ciq_json_body();
$asset = strtoupper(trim((string)($body['asset'] ?? '')));
$side = ucfirst(strtolower(trim((string)($body['side'] ?? 'Buy'))));
$type = ucfirst(strtolower(trim((string)($body['order_type'] ?? 'Limit'))));
$quantity = (int)($body['quantity_minor'] ?? 0);
$price = isset($body['limit_price_usd']) ? (float)$body['limit_price_usd'] : null;

if ($asset === '' || !in_array($side, ['Buy', 'Sell'], true)
    || !in_array($type, ['Limit', 'Market'], true) || $quantity <= 0) {
    ciq_error('bad_request', 'asset, side, order_type, and positive quantity are required', 400);
}
if ($type === 'Limit' && ($price === null || $price <= 0)) {
    ciq_error('bad_request', 'limit orders require a positive limit_price_usd', 400);
}

$now = gmdate('Y-m-d\TH:i:s\Z');
$id = Ulid::generate();
$pdo = Db::pdo();
$pdo->prepare(
    'INSERT INTO orders
        (id, user_id, symbol, asset, side, order_type, quantity_minor,
         limit_price_usd, status, created_at, updated_at)
     VALUES (:id, :uid, :symbol, :asset, :side, :type, :qty, :price, :status, :now, :now)'
)->execute([
    ':id' => $id, ':uid' => $user['id'], ':symbol' => $asset . 'USD',
    ':asset' => $asset, ':side' => $side, ':type' => $type, ':qty' => $quantity,
    ':price' => $price, ':status' => $type === 'Market' ? 'Filled' : 'Open', ':now' => $now,
]);

ciq_json(['order' => [
    'id' => $id, 'asset' => $asset, 'symbol' => $asset . 'USD', 'side' => $side,
    'order_type' => $type, 'quantity_minor' => $quantity, 'limit_price_usd' => $price,
    'status' => $type === 'Market' ? 'Filled' : 'Open', 'created_at' => $now,
]], 201);