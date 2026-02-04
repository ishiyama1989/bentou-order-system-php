<?php
/**
 * データベースセットアップスクリプト
 * 初回のみ実行してください
 *
 * 使い方：
 * 1. phpMyAdmin等でデータベース「bentou_db」を作成
 * 2. ブラウザで setup.php にアクセス
 */

require_once __DIR__ . '/config/database.php';

// HTMLヘッダー
echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>セットアップ</title></head><body>';
echo '<h1>お弁当注文システム - セットアップ</h1>';

try {
    $pdo = getDB();
    echo '<p style="color: green;">データベース接続成功</p>';

    // テーブル作成
    $tables = [
        // ユーザーテーブル
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(10) NOT NULL,
            delivery_location VARCHAR(100) NOT NULL,
            employment_type VARCHAR(50) DEFAULT '正社員',
            employee_number VARCHAR(50),
            role VARCHAR(20) DEFAULT 'user',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // メニューテーブル
        "CREATE TABLE IF NOT EXISTS menus (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            price INT NOT NULL,
            available_date DATE NOT NULL,
            image_url VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // 注文テーブル
        "CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            menu_id INT NOT NULL,
            order_date DATE NOT NULL,
            quantity INT DEFAULT 1,
            delivery_location VARCHAR(100),
            status VARCHAR(20) DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (menu_id) REFERENCES menus(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // 配達場所テーブル
        "CREATE TABLE IF NOT EXISTS delivery_locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) UNIQUE NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // 月別メニュー画像テーブル
        "CREATE TABLE IF NOT EXISTS monthly_menu_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            year INT NOT NULL,
            month INT NOT NULL,
            image_url VARCHAR(255) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY year_month (year, month)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // 注文不可日テーブル
        "CREATE TABLE IF NOT EXISTS unavailable_dates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            unavailable_date DATE NOT NULL UNIQUE,
            reason TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];

    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
    echo '<p style="color: green;">テーブル作成完了</p>';

    // 管理者が存在するかチェック
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['admin@example.com']);
    $admin = $stmt->fetch();

    if (!$admin) {
        echo '<p>サンプルデータを挿入します...</p>';

        // 配達場所
        $locations = ['乗務員区', '運転指令', '管理駅', '索道', '技術所'];
        $stmt = $pdo->prepare("INSERT IGNORE INTO delivery_locations (name) VALUES (?)");
        foreach ($locations as $loc) {
            $stmt->execute([$loc]);
        }
        echo '<p style="color: green;">配達場所を追加しました</p>';

        // サンプルユーザー
        $users = [
            ['管理者', 'admin@example.com', '1234', '乗務員区', '正社員', 'admin'],
            ['山田一郎', 'yamada@example.com', '1111', '乗務員区', '正社員', 'user'],
            ['田中太郎', 'tanaka@example.com', '5678', '運転指令', '契約社員', 'user'],
            ['鈴木次郎', 'suzuki@example.com', '2222', '運転指令', 'アルバイト', 'user'],
            ['高橋三郎', 'takahashi@example.com', '3333', '管理駅', '正社員', 'user'],
            ['伊藤四郎', 'ito@example.com', '4444', '管理駅', '契約社員', 'user'],
            ['渡辺五郎', 'watanabe@example.com', '5555', '索道', 'アルバイト', 'user'],
            ['中村六郎', 'nakamura@example.com', '6666', '索道', '正社員', 'user'],
            ['佐藤花子', 'sato@example.com', '9012', '技術所', '契約社員', 'user'],
            ['小林七郎', 'kobayashi@example.com', '7777', '技術所', 'アルバイト', 'user'],
        ];

        $stmt = $pdo->prepare("INSERT IGNORE INTO users (name, email, password, delivery_location, employment_type, role) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($users as $user) {
            $stmt->execute($user);
            echo "<p>ユーザー追加: {$user[0]} / {$user[2]}</p>";
        }

        // サンプルメニュー
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("INSERT INTO menus (name, description, price, available_date) VALUES (?, ?, ?, ?)");
        $stmt->execute(['日替わり弁当', '本日のおすすめメニュー', 550, $today]);
        echo '<p style="color: green;">サンプルメニューを追加しました</p>';

        echo '<h2 style="color: green;">セットアップ完了！</h2>';
    } else {
        echo '<p>サンプルデータは既に存在します</p>';
    }

    echo '<h2>テストアカウント</h2>';
    echo '<ul>';
    echo '<li><strong>管理者:</strong> 管理者 / 1234</li>';
    echo '<li><strong>一般ユーザー:</strong> 田中太郎 / 5678</li>';
    echo '</ul>';

    echo '<p><a href="index.php">システムを開く</a></p>';

} catch (Exception $e) {
    echo '<p style="color: red;">エラー: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '</body></html>';
