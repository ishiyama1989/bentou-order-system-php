<?php
/**
 * 月別画像API
 * POST /api/monthly-images.php - 画像設定
 * GET /api/monthly-images.php?year=xxx&month=xxx - 画像取得
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDB();

    switch ($method) {
        case 'GET':
            $year = $_GET['year'] ?? '';
            $month = $_GET['month'] ?? '';

            if (empty($year) || empty($month)) {
                errorResponse('年月が指定されていません');
            }

            $stmt = $pdo->prepare("SELECT * FROM monthly_menu_images WHERE year = ? AND month = ?");
            $stmt->execute([$year, $month]);
            $image = $stmt->fetch();

            jsonResponse($image ?: null);
            break;

        case 'POST':
            $input = getJsonInput();
            $year = $input['year'] ?? '';
            $month = $input['month'] ?? '';
            $image_url = $input['image_url'] ?? '';

            if (empty($year) || empty($month) || empty($image_url)) {
                errorResponse('必須項目が不足しています');
            }

            // UPSERT
            $stmt = $pdo->prepare("
                INSERT INTO monthly_menu_images (year, month, image_url, updated_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE image_url = ?, updated_at = NOW()
            ");
            $stmt->execute([$year, $month, $image_url, $image_url]);

            jsonResponse(['message' => '画像を設定しました']);
            break;

        default:
            errorResponse('Method not allowed', 405);
    }

} catch (Exception $e) {
    errorResponse('データベースエラー', 500);
}
