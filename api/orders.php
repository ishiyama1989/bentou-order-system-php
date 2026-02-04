<?php
/**
 * 注文API
 * POST /api/orders.php - 注文作成・更新
 * GET /api/orders.php - 全注文取得
 * GET /api/orders.php?user_id=xxx - ユーザーの注文履歴
 * GET /api/orders.php?action=daily&date=xxx - 日別注文詳細
 * GET /api/orders.php?action=summary_daily&date=xxx - 日別集計
 * GET /api/orders.php?action=summary_department&date=xxx - 配達場所別集計
 * GET /api/orders.php?action=summary_monthly&year=xxx&month=xxx - 月次集計
 * GET /api/orders.php?action=available_periods - 利用可能な月次集計期間
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
            if ($action === 'daily') {
                // 日別注文詳細
                $date = $_GET['date'] ?? '';
                if (empty($date)) {
                    errorResponse('日付が指定されていません');
                }

                $stmt = $pdo->prepare("
                    SELECT o.*, u.name as user_name, o.delivery_location, m.name as menu_name, m.price
                    FROM orders o
                    JOIN users u ON o.user_id = u.id
                    JOIN menus m ON o.menu_id = m.id
                    WHERE o.order_date = ?
                    ORDER BY o.delivery_location, u.name
                ");
                $stmt->execute([$date]);
                jsonResponse($stmt->fetchAll());

            } elseif ($action === 'summary_daily') {
                // 日別集計
                $date = $_GET['date'] ?? '';
                if (empty($date)) {
                    errorResponse('日付が指定されていません');
                }

                $stmt = $pdo->prepare("
                    SELECT m.name as menu_name, SUM(o.quantity) as total_quantity, COUNT(DISTINCT o.user_id) as user_count
                    FROM orders o
                    JOIN menus m ON o.menu_id = m.id
                    WHERE o.order_date = ?
                    GROUP BY m.id
                ");
                $stmt->execute([$date]);
                jsonResponse($stmt->fetchAll());

            } elseif ($action === 'summary_department') {
                // 配達場所別集計
                $date = $_GET['date'] ?? '';
                if (empty($date)) {
                    errorResponse('日付が指定されていません');
                }

                $stmt = $pdo->prepare("
                    SELECT o.delivery_location, SUM(o.quantity) as total_quantity, COUNT(DISTINCT o.user_id) as user_count, SUM(m.price * o.quantity) as total_amount
                    FROM orders o
                    JOIN menus m ON o.menu_id = m.id
                    WHERE o.order_date = ?
                    GROUP BY o.delivery_location
                ");
                $stmt->execute([$date]);
                jsonResponse($stmt->fetchAll());

            } elseif ($action === 'summary_monthly') {
                // 月次集計
                $year = $_GET['year'] ?? '';
                $month = $_GET['month'] ?? '';
                if (empty($year) || empty($month)) {
                    errorResponse('年月が指定されていません');
                }

                // 集計期間: 前月16日〜当月15日
                $startYear = (int)$year;
                $startMonth = (int)$month - 1;
                if ($startMonth < 1) {
                    $startMonth = 12;
                    $startYear -= 1;
                }
                $startDate = sprintf('%04d-%02d-16', $startYear, $startMonth);
                $endDate = sprintf('%s-%s-15', $year, $month);

                $stmt = $pdo->prepare("
                    SELECT u.name as user_name, u.delivery_location, u.employment_type,
                           COUNT(o.id) as order_count, SUM(o.quantity) as total_quantity,
                           SUM(m.price * o.quantity) as total_amount
                    FROM orders o
                    JOIN users u ON o.user_id = u.id
                    JOIN menus m ON o.menu_id = m.id
                    WHERE o.order_date >= ? AND o.order_date <= ?
                    GROUP BY u.id
                    ORDER BY u.delivery_location, u.name
                ");
                $stmt->execute([$startDate, $endDate]);
                jsonResponse($stmt->fetchAll());

            } elseif ($action === 'available_periods') {
                // 利用可能な月次集計期間
                $stmt = $pdo->query("SELECT DISTINCT order_date FROM orders ORDER BY order_date");
                $rows = $stmt->fetchAll();

                $periods = [];
                foreach ($rows as $row) {
                    $date = new DateTime($row['order_date']);
                    $day = (int)$date->format('d');
                    $year = (int)$date->format('Y');
                    $month = (int)$date->format('m');

                    if ($day >= 16) {
                        $month += 1;
                        if ($month > 12) {
                            $month = 1;
                            $year += 1;
                        }
                    }

                    $key = sprintf('%04d-%02d', $year, $month);
                    $periods[$key] = ['year' => $year, 'month' => sprintf('%02d', $month)];
                }

                $result = array_values($periods);
                usort($result, function($a, $b) {
                    return strcmp($a['year'] . $a['month'], $b['year'] . $b['month']);
                });

                jsonResponse($result);

            } elseif (isset($_GET['user_id'])) {
                // ユーザーの注文履歴
                $userId = $_GET['user_id'];
                $stmt = $pdo->prepare("
                    SELECT o.*, m.name as menu_name, m.price
                    FROM orders o
                    JOIN menus m ON o.menu_id = m.id
                    WHERE o.user_id = ?
                    ORDER BY o.created_at DESC
                ");
                $stmt->execute([$userId]);
                jsonResponse($stmt->fetchAll());

            } else {
                // 全注文取得
                $stmt = $pdo->query("
                    SELECT o.*, u.name as user_name, u.delivery_location, m.name as menu_name, m.price
                    FROM orders o
                    JOIN users u ON o.user_id = u.id
                    JOIN menus m ON o.menu_id = m.id
                    ORDER BY o.created_at DESC
                ");
                jsonResponse($stmt->fetchAll());
            }
            break;

        case 'POST':
            // 注文作成・更新
            $input = getJsonInput();
            $user_id = $input['user_id'] ?? '';
            $menu_id = $input['menu_id'] ?? '';
            $order_date = $input['order_date'] ?? '';
            $quantity = $input['quantity'] ?? 0;
            $delivery_location = $input['delivery_location'] ?? null;

            if (empty($user_id) || empty($menu_id) || empty($order_date)) {
                errorResponse('必須項目が不足しています');
            }

            // 既存の注文を確認
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? AND order_date = ?");
            $stmt->execute([$user_id, $order_date]);
            $existingOrder = $stmt->fetch();

            if ($existingOrder) {
                if ($quantity == 0) {
                    // 個数が0なら削除
                    $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                    $stmt->execute([$existingOrder['id']]);
                    jsonResponse(['message' => '注文をキャンセルしました']);
                } else {
                    // 個数を更新
                    $stmt = $pdo->prepare("UPDATE orders SET quantity = ?, menu_id = ?, delivery_location = ? WHERE id = ?");
                    $stmt->execute([$quantity, $menu_id, $delivery_location, $existingOrder['id']]);
                    jsonResponse(['message' => '注文を更新しました']);
                }
            } else {
                if ($quantity > 0) {
                    // 新規注文
                    $stmt = $pdo->prepare("INSERT INTO orders (user_id, menu_id, order_date, quantity, delivery_location) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $menu_id, $order_date, $quantity, $delivery_location]);
                    jsonResponse([
                        'id' => $pdo->lastInsertId(),
                        'message' => '注文しました'
                    ]);
                } else {
                    jsonResponse(['message' => '注文をスキップしました']);
                }
            }
            break;

        default:
            errorResponse('Method not allowed', 405);
    }

} catch (Exception $e) {
    errorResponse('データベースエラー: ' . $e->getMessage(), 500);
}
