<?php
/**
 * 配達場所API
 * GET /api/delivery-locations.php?date=xxx - 指定日の配達場所一覧
 * GET /api/delivery-locations.php - 全配達場所一覧
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

try {
    $pdo = getDB();
    $date = $_GET['date'] ?? '';

    if (!empty($date)) {
        // 指定日の配達場所（注文がある場所のみ）
        $stmt = $pdo->prepare("
            SELECT DISTINCT o.delivery_location
            FROM orders o
            WHERE o.order_date = ?
            ORDER BY o.delivery_location
        ");
        $stmt->execute([$date]);
        $locations = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $locations = array_filter($locations); // nullを除外
        jsonResponse(array_values($locations));
    } else {
        // 全配達場所
        $stmt = $pdo->query("SELECT name FROM delivery_locations ORDER BY name");
        jsonResponse($stmt->fetchAll(PDO::FETCH_COLUMN));
    }

} catch (Exception $e) {
    errorResponse('データベースエラー', 500);
}
