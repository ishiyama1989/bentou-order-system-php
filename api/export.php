<?php
/**
 * エクスポートAPI
 * GET /api/export.php?type=csv-single&year=xxx&month=xxx&location=xxx - 単一所属CSV
 * GET /api/export.php?type=excel-single&year=xxx&month=xxx&location=xxx - 単一所属Excel
 * GET /api/export.php?type=csv-combined&year=xxx&month=xxx - 全所属合計CSV
 * GET /api/export.php?type=excel-combined&year=xxx&month=xxx - 全所属合計Excel
 * GET /api/export.php?type=csv-separated&year=xxx&month=xxx - 分割CSV（ZIP）
 * GET /api/export.php?type=excel-separated&year=xxx&month=xxx - 分割Excel（ZIP）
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

$type = $_GET['type'] ?? '';
$year = $_GET['year'] ?? '';
$month = $_GET['month'] ?? '';
$location = $_GET['location'] ?? '';

if (empty($year) || empty($month)) {
    errorResponse('年月が指定されていません');
}

// 集計期間計算
$startYear = (int)$year;
$startMonth = (int)$month - 1;
if ($startMonth < 1) {
    $startMonth = 12;
    $startYear -= 1;
}
$startDate = sprintf('%04d-%02d-16', $startYear, $startMonth);
$endDate = sprintf('%s-%s-15', $year, $month);

try {
    $pdo = getDB();

    switch ($type) {
        case 'csv-single':
            exportCsvSingle($pdo, $startDate, $endDate, $location, $year, $month);
            break;

        case 'excel-single':
            exportExcelSingle($pdo, $startDate, $endDate, $location, $year, $month);
            break;

        case 'csv-combined':
            exportCsvCombined($pdo, $startDate, $endDate, $year, $month);
            break;

        case 'excel-combined':
            exportExcelCombined($pdo, $startDate, $endDate, $year, $month);
            break;

        case 'csv-separated':
            exportCsvSeparated($pdo, $startDate, $endDate, $year, $month);
            break;

        case 'excel-separated':
            exportExcelSeparated($pdo, $startDate, $endDate, $year, $month);
            break;

        default:
            errorResponse('無効なエクスポートタイプです');
    }

} catch (Exception $e) {
    errorResponse('エラー: ' . $e->getMessage(), 500);
}

/**
 * 月次集計データ取得
 */
function getMonthlySummary($pdo, $startDate, $endDate, $location = null) {
    $sql = "
        SELECT u.name as user_name, u.delivery_location, u.employment_type,
               COUNT(o.id) as order_count, SUM(o.quantity) as total_quantity,
               SUM(m.price * o.quantity) as total_amount
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN menus m ON o.menu_id = m.id
        WHERE o.order_date >= ? AND o.order_date <= ?
    ";
    $params = [$startDate, $endDate];

    if ($location) {
        $sql .= " AND u.delivery_location = ?";
        $params[] = $location;
    }

    $sql .= " GROUP BY u.id ORDER BY u.delivery_location, u.name";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * 補助金計算
 */
function calculateSubsidy($employmentType, $orderCount) {
    return $employmentType === 'アルバイト' ? 0 : $orderCount * 100;
}

/**
 * 単一所属CSV
 */
function exportCsvSingle($pdo, $startDate, $endDate, $location, $year, $month) {
    if (empty($location)) {
        errorResponse('所属が指定されていません');
    }

    $summary = getMonthlySummary($pdo, $startDate, $endDate, $location);

    $csv = "\xEF\xBB\xBF"; // BOM
    $csv .= "従業員,注文回数,合計個数,合計金額,補助,負担金額\n";

    $totals = [0, 0, 0, 0, 0];

    foreach ($summary as $item) {
        $subsidy = calculateSubsidy($item['employment_type'], $item['order_count']);
        $burden = $item['total_amount'] - $subsidy;

        $csv .= implode(',', [
            $item['user_name'],
            $item['order_count'],
            $item['total_quantity'],
            $item['total_amount'],
            $subsidy,
            $burden
        ]) . "\n";

        $totals[0] += $item['order_count'];
        $totals[1] += $item['total_quantity'];
        $totals[2] += $item['total_amount'];
        $totals[3] += $subsidy;
        $totals[4] += $burden;
    }

    $csv .= "小計," . implode(',', $totals) . "\n";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . rawurlencode($location) . '-' . $year . '-' . $month . '.csv"');
    echo $csv;
    exit;
}

/**
 * 単一所属Excel（CSV形式で代用）
 */
function exportExcelSingle($pdo, $startDate, $endDate, $location, $year, $month) {
    // PhpSpreadsheetがない場合はCSVで代用
    if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        exportCsvSingle($pdo, $startDate, $endDate, $location, $year, $month);
        return;
    }

    // PhpSpreadsheet使用時の処理（後でcomposerでインストール）
    // ...
}

/**
 * 全所属合計CSV
 */
function exportCsvCombined($pdo, $startDate, $endDate, $year, $month) {
    $summary = getMonthlySummary($pdo, $startDate, $endDate);

    // 所属ごとにグループ化
    $grouped = [];
    foreach ($summary as $item) {
        $loc = $item['delivery_location'] ?: '未設定';
        if (!isset($grouped[$loc])) {
            $grouped[$loc] = [];
        }
        $grouped[$loc][] = $item;
    }

    $csv = "\xEF\xBB\xBF"; // BOM
    $csv .= "所属,従業員,注文回数,合計個数,合計金額,補助,負担金額\n";

    $grandTotals = [0, 0, 0, 0, 0];

    ksort($grouped);
    foreach ($grouped as $location => $items) {
        $locationTotals = [0, 0, 0, 0, 0];

        foreach ($items as $item) {
            $subsidy = calculateSubsidy($item['employment_type'], $item['order_count']);
            $burden = $item['total_amount'] - $subsidy;

            $csv .= implode(',', [
                $location,
                $item['user_name'],
                $item['order_count'],
                $item['total_quantity'],
                $item['total_amount'],
                $subsidy,
                $burden
            ]) . "\n";

            $locationTotals[0] += $item['order_count'];
            $locationTotals[1] += $item['total_quantity'];
            $locationTotals[2] += $item['total_amount'];
            $locationTotals[3] += $subsidy;
            $locationTotals[4] += $burden;
        }

        $csv .= $location . ",小計," . implode(',', $locationTotals) . "\n";

        for ($i = 0; $i < 5; $i++) {
            $grandTotals[$i] += $locationTotals[$i];
        }
    }

    $csv .= ",合計," . implode(',', $grandTotals) . "\n";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="monthly-summary-' . $year . '-' . $month . '.csv"');
    echo $csv;
    exit;
}

/**
 * 全所属合計Excel（CSV形式で代用）
 */
function exportExcelCombined($pdo, $startDate, $endDate, $year, $month) {
    exportCsvCombined($pdo, $startDate, $endDate, $year, $month);
}

/**
 * 分割CSV（ZIP）
 */
function exportCsvSeparated($pdo, $startDate, $endDate, $year, $month) {
    $summary = getMonthlySummary($pdo, $startDate, $endDate);

    // 所属ごとにグループ化
    $grouped = [];
    foreach ($summary as $item) {
        $loc = $item['delivery_location'] ?: '未設定';
        if (!isset($grouped[$loc])) {
            $grouped[$loc] = [];
        }
        $grouped[$loc][] = $item;
    }

    // ZIPアーカイブ作成
    $zip = new ZipArchive();
    $zipFile = tempnam(sys_get_temp_dir(), 'export_') . '.zip';

    if ($zip->open($zipFile, ZipArchive::CREATE) !== true) {
        errorResponse('ZIPファイルの作成に失敗しました', 500);
    }

    ksort($grouped);
    foreach ($grouped as $location => $items) {
        $csv = "\xEF\xBB\xBF"; // BOM
        $csv .= "従業員,注文回数,合計個数,合計金額,補助,負担金額\n";

        $totals = [0, 0, 0, 0, 0];

        foreach ($items as $item) {
            $subsidy = calculateSubsidy($item['employment_type'], $item['order_count']);
            $burden = $item['total_amount'] - $subsidy;

            $csv .= implode(',', [
                $item['user_name'],
                $item['order_count'],
                $item['total_quantity'],
                $item['total_amount'],
                $subsidy,
                $burden
            ]) . "\n";

            $totals[0] += $item['order_count'];
            $totals[1] += $item['total_quantity'];
            $totals[2] += $item['total_amount'];
            $totals[3] += $subsidy;
            $totals[4] += $burden;
        }

        $csv .= "小計," . implode(',', $totals) . "\n";

        $zip->addFromString($location . '.csv', $csv);
    }

    $zip->close();

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="monthly-summary-' . $year . '-' . $month . '.zip"');
    header('Content-Length: ' . filesize($zipFile));
    readfile($zipFile);
    unlink($zipFile);
    exit;
}

/**
 * 分割Excel（ZIP）- CSVで代用
 */
function exportExcelSeparated($pdo, $startDate, $endDate, $year, $month) {
    exportCsvSeparated($pdo, $startDate, $endDate, $year, $month);
}
