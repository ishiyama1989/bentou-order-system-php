<?php
/**
 * ログインAPI
 * POST /api/login.php
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$input = getJsonInput();
$name = $input['name'] ?? $input['email'] ?? '';
$password = $input['password'] ?? '';

if (empty($name) || empty($password)) {
    errorResponse('名前とパスワードを入力してください');
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (name = ? OR email = ?) AND password = ?");
    $stmt->execute([$name, $name, $password]);
    $user = $stmt->fetch();

    if (!$user) {
        errorResponse('名前またはパスワードが間違っています', 401);
    }

    jsonResponse([
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'employee_number' => $user['employee_number'],
            'delivery_location' => $user['delivery_location'],
            'employment_type' => $user['employment_type'],
            'role' => $user['role']
        ]
    ]);

} catch (Exception $e) {
    errorResponse('データベースエラー', 500);
}
