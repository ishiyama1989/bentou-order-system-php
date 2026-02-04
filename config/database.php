<?php
/**
 * データベース接続設定
 *
 * 共有サーバーの場合：
 * - DB_HOST: localhost または サーバー指定のホスト名
 * - DB_NAME: コントロールパネルで作成したDB名
 * - DB_USER: コントロールパネルで作成したユーザー名
 * - DB_PASS: 設定したパスワード
 */

// 本番環境用の設定（共有サーバーにアップロード時に変更）
define('DB_HOST', 'localhost');
define('DB_NAME', 'bentou_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * PDO接続を取得
 */
function getDB() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'データベース接続エラー: ' . $e->getMessage()]);
            exit;
        }
    }

    return $pdo;
}

/**
 * JSON レスポンスを返す
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * エラーレスポンスを返す
 */
function errorResponse($message, $status = 400) {
    jsonResponse(['error' => $message], $status);
}

/**
 * リクエストボディをJSONとして取得
 */
function getJsonInput() {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}
