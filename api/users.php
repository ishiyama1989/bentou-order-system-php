<?php
/**
 * ユーザー一覧API
 * GET /api/users.php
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
    $stmt = $pdo->query("SELECT id, name, email, employee_number, delivery_location, employment_type, role FROM users");
    $users = $stmt->fetchAll();

    jsonResponse($users);

} catch (Exception $e) {
    errorResponse('データベースエラー', 500);
}
