<?php
/**
 * APIルーター
 * Node.js版と同じURLパターンでアクセス可能にする
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// リクエストパスを取得
$requestUri = $_SERVER['REQUEST_URI'];
$basePath = '/api';

// クエリストリングを除去
$path = parse_url($requestUri, PHP_URL_PATH);

// ベースパスを除去
if (strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}

// 先頭のスラッシュを除去
$path = ltrim($path, '/');

// パスをセグメントに分割
$segments = explode('/', $path);

// ルーティング
switch ($segments[0]) {
    case 'login':
        require __DIR__ . '/login.php';
        break;

    case 'users':
        if (isset($segments[1]) && $segments[1] === 'register') {
            require __DIR__ . '/register.php';
        } else {
            require __DIR__ . '/users.php';
        }
        break;

    case 'menus':
        if (isset($segments[1])) {
            if ($segments[1] === 'today') {
                $_GET['action'] = 'today';
            } elseif ($segments[1] === 'available') {
                $_GET['action'] = 'available';
            } else {
                // DELETE /api/menus/:id
                $_GET['id'] = $segments[1];
            }
        }
        require __DIR__ . '/menus.php';
        break;

    case 'orders':
        if (isset($segments[1])) {
            if ($segments[1] === 'user' && isset($segments[2])) {
                // /orders/user/:userId
                $_GET['user_id'] = $segments[2];
            } elseif ($segments[1] === 'daily' && isset($segments[2])) {
                // /orders/daily/:date
                $_GET['action'] = 'daily';
                $_GET['date'] = $segments[2];
            } elseif ($segments[1] === 'summary') {
                // /orders/summary/daily, /orders/summary/department, /orders/summary/monthly
                if (isset($segments[2])) {
                    $_GET['action'] = 'summary_' . $segments[2];
                }
            } elseif ($segments[1] === 'available-periods') {
                $_GET['action'] = 'available_periods';
            } elseif ($segments[1] === 'pdf') {
                // /orders/pdf/:date または /orders/pdf/:date/:location
                if (isset($segments[2])) {
                    $_GET['date'] = $segments[2];
                }
                if (isset($segments[3])) {
                    $_GET['location'] = urldecode($segments[3]);
                }
                require __DIR__ . '/pdf.php';
                exit;
            } elseif ($segments[1] === 'export') {
                // /orders/export/monthly-csv-single 等
                if (isset($segments[2])) {
                    $exportType = str_replace('monthly-', '', $segments[2]);
                    $_GET['type'] = $exportType;
                }
                require __DIR__ . '/export.php';
                exit;
            }
        }
        require __DIR__ . '/orders.php';
        break;

    case 'delivery-locations':
        if (isset($segments[1])) {
            $_GET['date'] = $segments[1];
        }
        require __DIR__ . '/delivery-locations.php';
        break;

    case 'upload-image':
        require __DIR__ . '/upload.php';
        break;

    case 'monthly-images':
        if (isset($segments[1]) && isset($segments[2])) {
            $_GET['year'] = $segments[1];
            $_GET['month'] = $segments[2];
        }
        require __DIR__ . '/monthly-images.php';
        break;

    case 'admin':
        if (isset($segments[1]) && $segments[1] === 'unavailable-dates') {
            if (isset($segments[2])) {
                if (isset($segments[3])) {
                    // /admin/unavailable-dates/:year/:month
                    $_GET['year'] = $segments[2];
                    $_GET['month'] = $segments[3];
                } else {
                    // DELETE /admin/unavailable-dates/:date
                    $_GET['date'] = $segments[2];
                }
            }
            require __DIR__ . '/unavailable-dates.php';
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(['error' => 'API endpoint not found: ' . $path]);
        break;
}
