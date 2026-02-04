<?php
/**
 * メニューAPI
 * GET /api/menus.php - 全メニュー取得
 * GET /api/menus.php?action=today - 今日のメニュー
 * GET /api/menus.php?action=available - 利用可能なメニュー
 * POST /api/menus.php - メニュー追加
 * DELETE /api/menus.php?id=xxx - メニュー削除
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $pdo = getDB();

    switch ($method) {
        case 'GET':
            if ($action === 'today') {
                // 今日のメニュー取得
                $today = date('Y-m-d');
                $stmt = $pdo->prepare("SELECT * FROM menus WHERE available_date = ?");
                $stmt->execute([$today]);
                jsonResponse($stmt->fetchAll());

            } elseif ($action === 'available') {
                // 利用可能なメニュー（当日8時以降は翌日から）
                $now = new DateTime();
                $currentHour = (int)$now->format('H');

                $startDate = clone $now;
                if ($currentHour >= 8) {
                    $startDate->modify('+1 day');
                }

                $endDate = clone $now;
                $endDate->modify('+2 months');
                $endDate->setDate($endDate->format('Y'), $endDate->format('m'), 15);

                $stmt = $pdo->prepare("SELECT * FROM menus WHERE available_date >= ? AND available_date <= ? ORDER BY available_date ASC");
                $stmt->execute([$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
                jsonResponse($stmt->fetchAll());

            } else {
                // 全メニュー取得
                $stmt = $pdo->query("SELECT * FROM menus ORDER BY available_date DESC");
                jsonResponse($stmt->fetchAll());
            }
            break;

        case 'POST':
            // メニュー追加
            $input = getJsonInput();
            $name = $input['name'] ?? '';
            $description = $input['description'] ?? '';
            $price = $input['price'] ?? 0;
            $available_date = $input['available_date'] ?? '';
            $image_url = $input['image_url'] ?? null;

            if (empty($name) || empty($available_date)) {
                errorResponse('メニュー名と提供日は必須です');
            }

            $stmt = $pdo->prepare("INSERT INTO menus (name, description, price, available_date, image_url) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $available_date, $image_url]);

            jsonResponse([
                'id' => $pdo->lastInsertId(),
                'message' => 'メニューを追加しました'
            ]);
            break;

        case 'DELETE':
            // メニュー削除
            $id = $_GET['id'] ?? '';
            if (empty($id)) {
                errorResponse('IDが指定されていません');
            }

            $stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                errorResponse('メニューが見つかりません', 404);
            }

            jsonResponse(['message' => 'メニューを削除しました']);
            break;

        default:
            errorResponse('Method not allowed', 405);
    }

} catch (Exception $e) {
    errorResponse('データベースエラー', 500);
}
