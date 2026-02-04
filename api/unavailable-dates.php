<?php
/**
 * 注文不可日API
 * GET /api/unavailable-dates.php - 全注文不可日
 * GET /api/unavailable-dates.php?year=xxx&month=xxx - 特定月の注文不可日
 * POST /api/unavailable-dates.php - 追加
 * DELETE /api/unavailable-dates.php?date=xxx - 削除
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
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

            if (!empty($year) && !empty($month)) {
                // 特定月の注文不可日
                $startDate = sprintf('%04d-%02d-01', $year, $month);
                $nextMonth = (int)$month === 12 ? 1 : (int)$month + 1;
                $nextYear = (int)$month === 12 ? (int)$year + 1 : (int)$year;
                $endDate = sprintf('%04d-%02d-01', $nextYear, $nextMonth);

                $stmt = $pdo->prepare("SELECT * FROM unavailable_dates WHERE unavailable_date >= ? AND unavailable_date < ? ORDER BY unavailable_date");
                $stmt->execute([$startDate, $endDate]);
            } else {
                // 全注文不可日
                $stmt = $pdo->query("SELECT * FROM unavailable_dates ORDER BY unavailable_date");
            }

            jsonResponse($stmt->fetchAll());
            break;

        case 'POST':
            $input = getJsonInput();
            $date = $input['date'] ?? '';
            $reason = $input['reason'] ?? null;

            if (empty($date)) {
                errorResponse('日付を指定してください');
            }

            try {
                $stmt = $pdo->prepare("INSERT INTO unavailable_dates (unavailable_date, reason) VALUES (?, ?)");
                $stmt->execute([$date, $reason]);

                jsonResponse([
                    'id' => $pdo->lastInsertId(),
                    'message' => '注文不可日を追加しました'
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate entry
                    errorResponse('この日付は既に登録されています');
                }
                throw $e;
            }
            break;

        case 'DELETE':
            $date = $_GET['date'] ?? '';
            if (empty($date)) {
                errorResponse('日付が指定されていません');
            }

            $stmt = $pdo->prepare("DELETE FROM unavailable_dates WHERE unavailable_date = ?");
            $stmt->execute([$date]);

            if ($stmt->rowCount() === 0) {
                errorResponse('指定された日付が見つかりません', 404);
            }

            jsonResponse(['message' => '注文不可日を削除しました']);
            break;

        default:
            errorResponse('Method not allowed', 405);
    }

} catch (Exception $e) {
    errorResponse('データベースエラー', 500);
}
