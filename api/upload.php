<?php
/**
 * 画像アップロードAPI
 * POST /api/upload.php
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

// アップロードディレクトリ
$uploadDir = __DIR__ . '/../public/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// ファイルチェック
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    errorResponse('画像ファイルが選択されていません');
}

$file = $_FILES['image'];

// ファイルサイズチェック（5MB）
if ($file['size'] > 5 * 1024 * 1024) {
    errorResponse('ファイルサイズは5MB以下にしてください');
}

// 拡張子チェック
$allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowedTypes)) {
    errorResponse('画像ファイルのみアップロード可能です（JPEG, PNG, GIF, WebP）');
}

// MIMEタイプチェック
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($mimeType, $allowedMimes)) {
    errorResponse('不正なファイル形式です');
}

// ファイル名生成
$filename = 'menu-' . time() . '-' . mt_rand(100000000, 999999999) . '.' . $ext;
$filepath = $uploadDir . $filename;

// ファイル移動
if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    errorResponse('画像アップロードに失敗しました', 500);
}

jsonResponse([
    'imageUrl' => '/uploads/' . $filename,
    'message' => '画像をアップロードしました'
]);
