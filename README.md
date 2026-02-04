# お弁当注文システム - PHP版

共有レンタルサーバー（ロリポップ、さくら等）で動作するPHP版です。

## 必要環境

- PHP 7.4以上
- MySQL 5.7以上
- Apache（mod_rewrite有効）

## セットアップ手順

### 1. データベース作成

サーバーのコントロールパネル（phpMyAdmin等）で以下を実行：

1. 新しいデータベースを作成（例: `bentou_db`）
2. 文字コードは `utf8mb4` を選択

### 2. 設定ファイル編集

`config/database.php` を編集して、データベース情報を設定：

```php
define('DB_HOST', 'localhost');      // サーバー指定のホスト名
define('DB_NAME', 'bentou_db');      // 作成したDB名
define('DB_USER', 'your_username');  // DBユーザー名
define('DB_PASS', 'your_password');  // DBパスワード
```

### 3. ファイルアップロード

FTPで以下のファイル・フォルダをアップロード：

```
bentou-php/
├── api/           ← 全てアップロード
├── config/        ← 全てアップロード
├── fonts/         ← 全てアップロード
├── public/        ← 全てアップロード
├── .htaccess      ← 重要！
├── index.php
└── setup.php
```

### 4. 初期セットアップ

ブラウザで `https://あなたのドメイン/setup.php` にアクセス

これでテーブル作成とサンプルデータが登録されます。

### 5. 動作確認

`https://あなたのドメイン/` にアクセスしてログイン画面が表示されればOK

## テストアカウント

| 役割 | 名前 | パスワード |
|------|------|-----------|
| 管理者 | 管理者 | 1234 |
| 一般ユーザー | 田中太郎 | 5678 |

## ディレクトリ構成

```
bentou-php/
├── api/                    # APIエンドポイント
│   ├── index.php          # ルーター
│   ├── login.php          # ログイン
│   ├── register.php       # 登録
│   ├── users.php          # ユーザー一覧
│   ├── menus.php          # メニュー管理
│   ├── orders.php         # 注文管理
│   ├── pdf.php            # PDF出力
│   ├── export.php         # CSV/Excel出力
│   ├── upload.php         # 画像アップロード
│   ├── monthly-images.php # 月別画像
│   ├── delivery-locations.php  # 配達場所
│   └── unavailable-dates.php   # 注文不可日
├── config/
│   └── database.php       # DB設定
├── fonts/
│   └── NotoSansJP.ttf     # 日本語フォント
├── public/
│   ├── index.html         # メイン画面
│   ├── app.js             # JavaScript
│   ├── style.css          # スタイル
│   └── uploads/           # アップロード画像
├── .htaccess              # Apache設定
├── index.php              # エントリポイント
├── setup.php              # 初期セットアップ
└── README.md              # このファイル
```

## PDF出力について

PDF出力機能を使う場合は、Composerで TCPDF をインストールしてください：

```bash
composer install
```

TCPDFがない場合は、印刷用のHTML画面が表示されます（ブラウザの印刷機能でPDF化可能）。

## トラブルシューティング

### 500エラーが出る場合

1. `.htaccess` がアップロードされているか確認
2. `mod_rewrite` が有効か確認
3. `config/database.php` の設定を確認

### 日本語が文字化けする場合

データベースの文字コードが `utf8mb4` になっているか確認

### 画像がアップロードできない場合

`public/uploads/` ディレクトリのパーミッションを `755` または `777` に設定

## Node.js版との違い

- バックエンドがNode.js → PHP
- データベースがSQLite → MySQL
- 機能は全て同じ

## サポート

問題が発生した場合は、元のNode.js版（`bentou/`）を参照してください。
