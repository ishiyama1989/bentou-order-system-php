<?php
/**
 * ユーザー登録API
 * POST /api/register.php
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
$name = $input['name'] ?? '';
$password = $input['password'] ?? '';
$employee_number = $input['employee_number'] ?? null;
$delivery_location = $input['delivery_location'] ?? '';
$employment_type = $input['employment_type'] ?? '';

// バリデーション
if (empty($name) || empty($password) || empty($delivery_location) || empty($employment_type)) {
    errorResponse('全ての項目を入力してください');
}

// パスワードは4桁の数字のみ
if (!preg_match('/^\d{4}$/', $password)) {
    errorResponse('パスワードは4桁の数字で入力してください');
}

try {
    $pdo = getDB();

    // 名前の重複チェック
    $stmt = $pdo->prepare("SELECT id FROM users WHERE name = ?");
    $stmt->execute([$name]);
    if ($stmt->fetch()) {
        errorResponse('この名前は既に登録されています');
    }

    // メールアドレスは名前から自動生成
    $email = $name . '@system.local';

    // ユーザー登録
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, employee_number, delivery_location, employment_type, role) VALUES (?, ?, ?, ?, ?, ?, 'user')");
    $stmt->execute([$name, $email, $password, $employee_number, $delivery_location, $employment_type]);

    jsonResponse([
        'message' => 'ユーザー登録が完了しました',
        'userId' => $pdo->lastInsertId()
    ]);

} catch (Exception $e) {
    errorResponse('データベースエラー', 500);
}
