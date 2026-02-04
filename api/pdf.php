<?php
/**
 * PDF出力API
 * GET /api/pdf.php?date=xxx - 全配達場所のPDF
 * GET /api/pdf.php?date=xxx&location=xxx - 特定配達場所のPDF
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';

// TCPDFがなければシンプルなテキスト出力（後でcomposerでインストール）
$useTcpdf = file_exists(__DIR__ . '/../vendor/autoload.php');

if ($useTcpdf) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

$date = $_GET['date'] ?? '';
$location = $_GET['location'] ?? '';

if (empty($date)) {
    errorResponse('日付が指定されていません');
}

try {
    $pdo = getDB();

    if (!empty($location)) {
        // 特定配達場所の注文
        $stmt = $pdo->prepare("
            SELECT o.*, u.name as user_name, o.delivery_location, m.name as menu_name, m.price
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN menus m ON o.menu_id = m.id
            WHERE o.order_date = ? AND o.delivery_location = ?
            ORDER BY u.name
        ");
        $stmt->execute([$date, $location]);
        $orders = $stmt->fetchAll();

        if (empty($orders)) {
            errorResponse('注文が見つかりません', 404);
        }

        $groupedOrders = [$location => $orders];
    } else {
        // 全配達場所の注文
        $stmt = $pdo->prepare("
            SELECT o.*, u.name as user_name, o.delivery_location, m.name as menu_name, m.price
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN menus m ON o.menu_id = m.id
            WHERE o.order_date = ?
            ORDER BY o.delivery_location, u.name
        ");
        $stmt->execute([$date]);
        $orders = $stmt->fetchAll();

        // 配達場所別にグループ化
        $groupedOrders = [];
        foreach ($orders as $order) {
            $loc = $order['delivery_location'] ?: '未設定';
            if (!isset($groupedOrders[$loc])) {
                $groupedOrders[$loc] = [];
            }
            $groupedOrders[$loc][] = $order;
        }
    }

    if ($useTcpdf) {
        // TCPDF使用
        outputPdfWithTcpdf($date, $groupedOrders, $location);
    } else {
        // シンプルなHTML出力（印刷用）
        outputHtmlForPrint($date, $groupedOrders, $location);
    }

} catch (Exception $e) {
    errorResponse('エラー: ' . $e->getMessage(), 500);
}

/**
 * TCPDFでPDF出力
 */
function outputPdfWithTcpdf($date, $groupedOrders, $specificLocation) {
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

    $pdf->SetCreator('お弁当注文システム');
    $pdf->SetAuthor('管理者');
    $pdf->SetTitle('注文リスト - ' . $date);

    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);

    // フォント設定（日本語対応）
    $fontPath = __DIR__ . '/../fonts/NotoSansJP.ttf';
    if (file_exists($fontPath)) {
        $fontname = TCPDF_FONTS::addTTFfont($fontPath, 'TrueTypeUnicode', '', 96);
        $pdf->SetFont($fontname, '', 12);
    } else {
        $pdf->SetFont('kozgopromedium', '', 12);
    }

    ksort($groupedOrders);
    $isFirst = true;

    foreach ($groupedOrders as $location => $orders) {
        if (!$isFirst) {
            $pdf->AddPage();
        } else {
            $pdf->AddPage();
            $isFirst = false;
        }

        // ヘッダー
        $pdf->SetFont('', 'B', 14);
        $pdf->Cell(0, 10, 'お弁当注文リスト - ' . $date, 0, 1, 'C');
        $pdf->Ln(5);

        // 配達場所タイトル
        $pdf->SetFont('', 'B', 16);
        $pdf->Cell(0, 10, '配達場所: ' . $location, 0, 1, 'L');

        // サマリー
        $totalQuantity = array_sum(array_column($orders, 'quantity'));
        $pdf->SetFont('', '', 11);
        $pdf->Cell(0, 8, '注文人数: ' . count($orders) . '名 / 合計個数: ' . $totalQuantity . '個', 0, 1, 'L');
        $pdf->Ln(5);

        // テーブルヘッダー
        $pdf->SetFont('', 'B', 12);
        $pdf->Cell(80, 8, '氏名', 1, 0, 'C');
        $pdf->Cell(40, 8, '個数', 1, 0, 'C');
        $pdf->Cell(40, 8, '受取', 1, 1, 'C');

        // 注文リスト
        $pdf->SetFont('', '', 12);
        foreach ($orders as $order) {
            $pdf->Cell(80, 8, $order['user_name'], 1, 0, 'L');
            $pdf->Cell(40, 8, $order['quantity'] . '個', 1, 0, 'C');
            $pdf->Cell(40, 8, '□', 1, 1, 'C');
        }

        // 小計
        $pdf->Ln(3);
        $pdf->SetFont('', 'B', 13);
        $pdf->Cell(0, 8, '小計: ' . count($orders) . '名 / ' . $totalQuantity . '個', 0, 1, 'L');
    }

    // 出力
    $filename = $specificLocation
        ? 'orders-' . $date . '-' . $specificLocation . '.pdf'
        : 'orders-' . $date . '.pdf';

    $pdf->Output($filename, 'D');
    exit;
}

/**
 * 印刷用HTML出力（TCPDF非使用時）
 */
function outputHtmlForPrint($date, $groupedOrders, $specificLocation) {
    header('Content-Type: text/html; charset=utf-8');

    echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>注文リスト - ' . htmlspecialchars($date) . '</title>
    <style>
        body { font-family: "Hiragino Kaku Gothic Pro", "Meiryo", sans-serif; margin: 20px; }
        h1 { text-align: center; font-size: 18px; }
        h2 { font-size: 16px; border-bottom: 2px solid #333; padding-bottom: 5px; margin-top: 30px; }
        .summary { margin: 10px 0; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #333; padding: 8px; text-align: center; }
        th { background-color: #f0f0f0; }
        td.name { text-align: left; }
        .subtotal { font-weight: bold; margin-top: 10px; }
        .page-break { page-break-before: always; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()">印刷する</button>
        <button onclick="window.close()">閉じる</button>
    </div>';

    ksort($groupedOrders);
    $isFirst = true;

    foreach ($groupedOrders as $location => $orders) {
        if (!$isFirst) {
            echo '<div class="page-break"></div>';
        }
        $isFirst = false;

        $totalQuantity = array_sum(array_column($orders, 'quantity'));

        echo '<h1>お弁当注文リスト - ' . htmlspecialchars($date) . '</h1>';
        echo '<h2>配達場所: ' . htmlspecialchars($location) . '</h2>';
        echo '<p class="summary">注文人数: ' . count($orders) . '名 / 合計個数: ' . $totalQuantity . '個</p>';

        echo '<table>
            <tr><th style="width:50%">氏名</th><th style="width:25%">個数</th><th style="width:25%">受取</th></tr>';

        foreach ($orders as $order) {
            echo '<tr>';
            echo '<td class="name">' . htmlspecialchars($order['user_name']) . '</td>';
            echo '<td>' . $order['quantity'] . '個</td>';
            echo '<td>□</td>';
            echo '</tr>';
        }

        echo '</table>';
        echo '<p class="subtotal">小計: ' . count($orders) . '名 / ' . $totalQuantity . '個</p>';
    }

    echo '</body></html>';
    exit;
}
