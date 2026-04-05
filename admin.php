<?php
/**
 * れいわCats — 管理コンソール
 * 配置: C:\xampp\htdocs\reiwa-cats\admin.php
 * アクセス: http://localhost/reiwa-cats/admin.php
 */

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// タイムゾーン（日本時間）
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
date_default_timezone_set('Asia/Tokyo');

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// 環境自動判定（ローカル / クラウドを自動で切り替え）
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$_IS_LOCAL = in_array(
    explode(':', $_SERVER['HTTP_HOST'] ?? 'localhost')[0],
    ['localhost', '127.0.0.1', '::1']
) || str_ends_with($_SERVER['HTTP_HOST'] ?? '', '.local');

// ┌─────────────────────────────────────────────────────────
// │ ① ローカル設定（XAMPP用）← ここを書き換える
// └─────────────────────────────────────────────────────────
$LOCAL_CONFIG = [
    'host'             => '127.0.0.1',
    'port'             => 3306,
    'database'         => 'reiwa_cats',
    'username'         => 'root',
    'password'         => '',
    'client_filename'  => 'client.php',
    'api_filename'     => 'api.php',
    'manager_id'       => 'admin',
    'manager_password' => 'manager1234',
    'admin_password'   => 'admin1234',
];

// ┌─────────────────────────────────────────────────────────
// │ ② クラウド設定（InfinityFree等）← ここを書き換える
// └─────────────────────────────────────────────────────────
$CLOUD_CONFIG = [
    'host'             => getenv('DB_HOST')      ?: 'sql123.infinityfree.net', // ← 変更必須
    'port'             => (int)(getenv('DB_PORT') ?: 3306),
    'database'         => getenv('DB_NAME')      ?: 'if0_xxx_reiwa',           // ← 変更必須
    'username'         => getenv('DB_USER')      ?: 'if0_xxx',                 // ← 変更必須
    'password'         => getenv('DB_PASS')      ?: 'your_password',           // ← 変更必須
    'client_filename'  => getenv('CLIENT_FILENAME') ?: 'index.php',
    'api_filename'     => getenv('API_FILENAME')    ?: 'api.php',
    'manager_id'       => getenv('MANAGER_ID')   ?: 'admin',
    'manager_password' => getenv('MANAGER_PASS') ?: 'manager1234',
    'admin_password'   => getenv('APP_ADMIN_PASS') ?: 'admin1234',
];

// ── 共通設定 ───────────────────────────────────────────────
$CONFIG = array_merge(
    ['charset' => 'utf8mb4', 'token_ttl' => 86400,
     'token_secret' => getenv('APP_SECRET') ?: 'reiwa-cats-secret-change-me-2024'],
    $_IS_LOCAL ? $LOCAL_CONFIG : $CLOUD_CONFIG
);

session_name("reiwa_admin");  // client.phpのセッションと分離
session_start();

// ── キャッシュ無効化 ──────────────────────────────────
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// 管理コンソール ログイン認証
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$isManagerLogin = $_SESSION['manager_logged_in'] ?? false;

// ログアウト処理
if (($_GET['action'] ?? '') === 'manager_logout') {
    unset($_SESSION['manager_logged_in']);
    header('Location: ' . $_SERVER['SCRIPT_NAME']); exit;
}

// ログイン処理
if (!$isManagerLogin && ($_POST['_action'] ?? '') === 'manager_login') {
    $inputId   = $_POST['manager_id'] ?? '';
    $inputPass = $_POST['manager_password'] ?? '';
    if ($inputId === $CONFIG['manager_id'] && $inputPass === $CONFIG['manager_password']) {
        $_SESSION['manager_logged_in'] = true;
        $isManagerLogin = true;
    } else {
        $loginError = 'IDまたはパスワードが正しくありません';
    }
}

// 未ログイン → ログイン画面を表示して終了
if (!$isManagerLogin) {
    $loginError = $loginError ?? '';
    ?><!DOCTYPE html><html lang="ja"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>管理コンソール ログイン — れいわCats</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;700&family=Zen+Kaku+Gothic+New:wght@700&display=swap" rel="stylesheet">
    <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{background:#0f1117;color:#e8eaf6;font-family:'Noto Sans JP',sans-serif;min-height:100vh;
      display:flex;align-items:center;justify-content:center;
      background-image:radial-gradient(ellipse 70% 50% at 50% 0%,rgba(233,30,140,.08),transparent)}
    .box{background:#161820;border:1px solid #2d3055;border-radius:14px;padding:36px 32px;width:100%;max-width:380px;
      box-shadow:0 8px 40px rgba(0,0,0,.5)}
    .logo{text-align:center;margin-bottom:28px}
    .logo-icon{font-size:3rem;margin-bottom:8px;filter:drop-shadow(0 0 12px #e91e8c)}
    .logo h1{font-family:'Zen Kaku Gothic New',sans-serif;font-size:1.2rem;color:#ff4db8;margin-bottom:3px}
    .logo p{font-size:.8rem;color:#5a5f85}
    .fg{margin-bottom:14px}
    .fl{display:block;font-size:.82rem;color:#9095c0;margin-bottom:5px;font-weight:500}
    .fc{width:100%;background:#1e2130;border:1px solid #2d3055;border-radius:8px;padding:9px 13px;
      color:#e8eaf6;font-family:'Noto Sans JP',sans-serif;font-size:.9rem;outline:none;transition:border-color .2s}
    .fc:focus{border-color:#e91e8c;box-shadow:0 0 0 3px rgba(233,30,140,.12)}
    .btn{width:100%;padding:11px;background:#e91e8c;color:#fff;border:none;border-radius:8px;
      font-size:.95rem;font-weight:700;font-family:'Noto Sans JP',sans-serif;cursor:pointer;transition:all .2s;margin-top:4px}
    .btn:hover{background:#ff4db8;transform:translateY(-1px)}
    .err{background:rgba(224,85,85,.12);border:1px solid rgba(224,85,85,.3);border-radius:8px;
      padding:10px 14px;color:#f08080;font-size:.86rem;margin-bottom:16px;display:flex;align-items:center;gap:8px}
    .hint{margin-top:14px;padding:11px;background:rgba(233,30,140,.06);border:1px solid rgba(233,30,140,.15);
      border-radius:8px;font-size:.78rem;color:#5a5f85}
    </style></head><body>
    <div class="box">
      <div class="logo">
        <div class="logo-icon"><?php
          // インライン猫SVG（管理者用：片耳シャープ）
          echo '<svg width="56" height="56" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
            <polygon points="10,18 6,3 17,11" fill="#e91e8c"/>
            <path d="M 29,17 C 33,13 35,8 32,9 C 29,9 27,14 29,18 Z" fill="#e91e8c"/>
            <ellipse cx="20" cy="25" rx="14" ry="12" fill="#e91e8c"/>
            <ellipse cx="14" cy="24" rx="2.8" ry="2.2" fill="white" opacity=".92"/>
            <ellipse cx="26" cy="24" rx="2.8" ry="2.2" fill="white" opacity=".92"/>
            <ellipse cx="14" cy="24.4" rx="1.4" ry="1.7" fill="#1a0a10"/>
            <ellipse cx="26" cy="24.4" rx="1.4" ry="1.7" fill="#1a0a10"/>
            <ellipse cx="14.8" cy="23.4" rx=".6" ry=".5" fill="white"/>
            <ellipse cx="26.8" cy="23.4" rx=".6" ry=".5" fill="white"/>
            <polygon points="20,27 18.8,28.5 21.2,28.5" fill="white" opacity=".55"/>
            <path d="M 18.8 28.5 Q 20 30 21.2 28.5" stroke="white" stroke-width=".9" fill="none" opacity=".4"/>
            <line x1="2" y1="24" x2="11" y2="25" stroke="white" stroke-width="1" opacity=".5"/>
            <line x1="2" y1="27" x2="11" y2="26.5" stroke="white" stroke-width="1" opacity=".5"/>
            <line x1="38" y1="24" x2="29" y2="25" stroke="white" stroke-width="1" opacity=".5"/>
            <line x1="38" y1="27" x2="29" y2="26.5" stroke="white" stroke-width="1" opacity=".5"/>
          </svg>';
        ?></div>
        <h1>れいわCats</h1>
        <p>管理コンソール</p>
      </div>
      <?php if ($loginError): ?>
      <div class="err"><span>✕</span><?= htmlspecialchars($loginError) ?></div>
      <?php endif ?>
      <form method="POST">
        <input type="hidden" name="_action" value="manager_login">
        <div class="fg">
          <label class="fl">管理者ID</label>
          <input type="text" name="manager_id" class="fc" placeholder="例: admin" autofocus autocomplete="username">
        </div>
        <div class="fg">
          <label class="fl">パスワード</label>
          <input type="password" name="manager_password" class="fc" placeholder="••••••••" autocomplete="current-password">
        </div>
        <button type="submit" class="btn">ログイン →</button>
      </form>
      <div class="hint">
        💡 デフォルト: ID <strong>admin</strong> / パスワード <strong>manager1234</strong><br>
        変更するにはファイル先頭の <code style="color:#ff4db8">manager_id</code> / <code style="color:#ff4db8">manager_password</code> を編集してください
      </div>
    </div>
    </body></html><?php
    exit;
}

// POSTからCONFIG上書き
foreach (['host','port','database','username','password','admin_password','token_secret','token_ttl'] as $k) {
    if (isset($_POST[$k])) $CONFIG[$k] = $_POST[$k];
}
if (!empty($_SESSION['db_config'])) {
    $CONFIG = array_merge($CONFIG, $_SESSION['db_config']);
}
// 新しいキーのデフォルト保証（古いセッションにない場合）
$CONFIG['client_filename'] = $CONFIG['client_filename'] ?? 'client.php';
$CONFIG['api_filename']    = $CONFIG['api_filename']    ?? 'api.php';

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// テーブル定義
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$TABLES = [
    'users' => "CREATE TABLE IF NOT EXISTS `users` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `user_id` VARCHAR(20) NOT NULL UNIQUE,
        `volunteer_name` VARCHAR(50) NOT NULL UNIQUE,
        `name` VARCHAR(100) NOT NULL,
        `password_hash` VARCHAR(255) NOT NULL,
        `role` ENUM('admin','organizer','participant') NOT NULL DEFAULT 'participant',
        `credit_score` INT NOT NULL DEFAULT 100,
        `rank` VARCHAR(30) NOT NULL DEFAULT 'ビギナー',
        `email` VARCHAR(191) NULL UNIQUE,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `last_login_at` DATETIME NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        `deleted_at` DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'roles' => "CREATE TABLE IF NOT EXISTS `roles` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(50) NOT NULL UNIQUE,
        `label` VARCHAR(100) NOT NULL,
        `description` TEXT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'volunteers' => "CREATE TABLE IF NOT EXISTS `volunteers` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(200) NOT NULL,
        `description` TEXT NOT NULL,
        `meeting_time` DATETIME NOT NULL,
        `meeting_place` VARCHAR(255) NOT NULL,
        `nearest_station` VARCHAR(100) NULL,
        `capacity` INT UNSIGNED NOT NULL DEFAULT 10,
        `organizer_id` BIGINT UNSIGNED NOT NULL,
        `status` ENUM('draft','open','closed','cancelled','completed') NOT NULL DEFAULT 'open',
        `area` VARCHAR(100) NULL,
        `category` VARCHAR(50) NULL,
        `min_credit_score` INT NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        `deleted_at` DATETIME NULL,
        INDEX idx_status_time (status, meeting_time),
        CONSTRAINT fk_vol_organizer FOREIGN KEY (organizer_id) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'participants' => "CREATE TABLE IF NOT EXISTS `participants` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `volunteer_id` BIGINT UNSIGNED NOT NULL,
        `user_id` BIGINT UNSIGNED NOT NULL,
        `display_name` VARCHAR(100) NOT NULL,
        `status` ENUM('pending','confirmed','cancelled','rejected','attended','no_show') NOT NULL DEFAULT 'pending',
        `comment` TEXT NULL,
        `rating` TINYINT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        UNIQUE KEY uniq_vol_user (volunteer_id, user_id),
        CONSTRAINT fk_part_volunteer FOREIGN KEY (volunteer_id) REFERENCES volunteers(id) ON DELETE CASCADE,
        CONSTRAINT fk_part_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'audit_logs' => "CREATE TABLE IF NOT EXISTS `audit_logs` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `user_id` BIGINT UNSIGNED NULL,
        `action` VARCHAR(100) NOT NULL,
        `target_type` VARCHAR(100) NULL,
        `target_id` BIGINT UNSIGNED NULL,
        `before_data` TEXT NULL,
        `after_data` TEXT NULL,
        `ip_address` VARCHAR(45) NULL,
        `user_agent` VARCHAR(255) NULL,
        `result` ENUM('success','failure') NOT NULL DEFAULT 'success',
        `created_at` DATETIME NOT NULL,
        INDEX idx_action_time (action, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'role_requests' => "CREATE TABLE IF NOT EXISTS `role_requests` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `user_id` BIGINT UNSIGNED NOT NULL,
        `requested_role` ENUM('organizer','participant') NOT NULL,
        `reason` TEXT NOT NULL,
        `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        `reviewed_by` BIGINT UNSIGNED NULL,
        `reviewed_at` DATETIME NULL,
        `review_note` TEXT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        INDEX idx_status (status),
        CONSTRAINT fk_rr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'credit_score_logs' => "CREATE TABLE IF NOT EXISTS `credit_score_logs` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `user_id` BIGINT UNSIGNED NOT NULL,
        `score_change` INT NOT NULL,
        `score_after` INT NOT NULL,
        `reason` VARCHAR(255) NOT NULL,
        `related_type` VARCHAR(100) NULL,
        `related_id` BIGINT UNSIGNED NULL,
        `created_at` DATETIME NOT NULL,
        INDEX idx_user_time (user_id, created_at),
        CONSTRAINT fk_csl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    'messages' => "CREATE TABLE IF NOT EXISTS `messages` (
        `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `volunteer_id` BIGINT UNSIGNED NOT NULL,
        `user_id`      BIGINT UNSIGNED NOT NULL,
        `body`         TEXT NOT NULL,
        `created_at`   DATETIME NOT NULL,
        INDEX idx_vol_time (volunteer_id, created_at),
        CONSTRAINT fk_msg_vol  FOREIGN KEY (volunteer_id) REFERENCES volunteers(id) ON DELETE CASCADE,
        CONSTRAINT fk_msg_user FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='活動チャット'",
];

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// アクション処理
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$action  = $_POST['action'] ?? '';
$message = null;
$results = [];

switch ($action) {
    case 'save_config':
        $_SESSION['db_config'] = $CONFIG;
        $message = ['ok' => true, 'text' => '設定を保存しました'];
        break;

    case 'save_filenames':
        $cf = trim($_POST['client_filename'] ?? 'client.php');
        $af = trim($_POST['api_filename'] ?? 'api.php');
        // .phpで終わることを保証・危険な文字除去
        if (!preg_match('/^[a-zA-Z0-9_-]+\.php$/', $cf)) $cf = 'client.php';
        if (!preg_match('/^[a-zA-Z0-9_-]+\.php$/', $af)) $af = 'api.php';
        if (!isset($_SESSION['db_config'])) $_SESSION['db_config'] = [];
        $_SESSION['db_config']['client_filename'] = $cf;
        $_SESSION['db_config']['api_filename']    = $af;
        $CONFIG['client_filename'] = $cf;
        $CONFIG['api_filename']    = $af;
        $message = ['ok' => true, 'text' => "ファイル名を変更しました　クライアント: {$cf} / API: {$af}　→ 再生成してください"];
        break;

    case 'test':
        $r = dbTestConn($CONFIG);
        $message = ['ok' => $r['ok'], 'text' => $r['message']];
        break;

    case 'full_setup':
        $r1 = dbCreateDatabase($CONFIG);
        if (!$r1['ok']) { $message = ['ok' => false, 'text' => 'DB作成失敗: '.$r1['message']]; break; }
        try {
            $pdo = dbConnectWith($CONFIG);
            $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
            $pdo->exec("DROP TABLE IF EXISTS `messages`");
            $pdo->exec("DROP TABLE IF EXISTS `user_connections`");
            $pdo->exec("DROP TABLE IF EXISTS `notifications`");
            $pdo->exec("DROP TABLE IF EXISTS `participants`");
            $pdo->exec("DROP TABLE IF EXISTS `credit_score_logs`");
            $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
        } catch (PDOException) {}
        $r2 = dbMigrate($CONFIG, $TABLES);
        $r3 = dbSeed($CONFIG);
        $results = array_merge(
            [['table'=>'DB作成','ok'=>$r1['ok'],'message'=>$r1['message']]],
            array_map(fn($r)=>['table'=>'テーブル: '.$r['table'],'ok'=>$r['ok'],'message'=>$r['message']], $r2),
            array_map(fn($r)=>['table'=>'データ: '.$r['item'],'ok'=>$r['ok'],'message'=>$r['message']], $r3),
        );
        $allOk = !in_array(false, array_column($results, 'ok'));
        $message = ['ok' => $allOk, 'text' => $allOk ? '🎉 全セットアップ完了！' : '一部エラーがあります'];
        break;

    case 'migrate':
        $results = dbMigrate($CONFIG, $TABLES);
        $allOk   = !in_array(false, array_column($results, 'ok'));
        $message = ['ok' => $allOk, 'text' => $allOk ? 'マイグレーション完了' : '一部エラーがあります'];
        break;

    case 'seed':
        $results = dbSeed($CONFIG);
        $allOk   = !in_array(false, array_column($results, 'ok'));
        $message = ['ok' => $allOk, 'text' => $allOk ? '初期データ投入完了' : '一部エラーがあります'];
        break;

    case 'approve_role':
        $reqId = (int)($_POST['req_id']??0);
        try {
            $pdo = dbConnectWith($CONFIG);
            $req = $pdo->prepare("SELECT * FROM role_requests WHERE id=?");
            $req->execute([$reqId]); $r = $req->fetch();
            if ($r && $r['status']==='pending') {
                $now = date('Y-m-d H:i:s');
                $pdo->prepare("UPDATE role_requests SET status='approved',reviewed_at=?,review_note=?,updated_at=? WHERE id=?")
                    ->execute([$now, trim($_POST['note']??'承認'), $now, $reqId]);
                $pdo->prepare("UPDATE users SET role=?,updated_at=? WHERE id=?")
                    ->execute([$r['requested_role'], $now, $r['user_id']]);
                $message = ['ok'=>true,'text'=>"「{$r['volunteer_name']}」さんの申請を承認しました（ロール: {$r['requested_role']}）"];
            } else {
                $message = ['ok'=>false,'text'=>'申請が見つからないか、すでに処理済みです'];
            }
        } catch(PDOException $e) {
            $message = ['ok'=>false,'text'=>'エラー: '.$e->getMessage()];
        }
        break;

    case 'reject_role':
        $reqId = (int)($_POST['req_id']??0);
        $note  = trim($_POST['note']??'');
        if (!$note) { $message = ['ok'=>false,'text'=>'却下理由を入力してください']; break; }
        try {
            $pdo = dbConnectWith($CONFIG);
            $req = $pdo->prepare("SELECT * FROM role_requests WHERE id=?");
            $req->execute([$reqId]); $r = $req->fetch();
            if ($r && $r['status']==='pending') {
                $now = date('Y-m-d H:i:s');
                $pdo->prepare("UPDATE role_requests SET status='rejected',reviewed_at=?,review_note=?,updated_at=? WHERE id=?")
                    ->execute([$now, $note, $now, $reqId]);
                $message = ['ok'=>true,'text'=>"「{$r['volunteer_name']}」さんの申請を却下しました"];
            } else {
                $message = ['ok'=>false,'text'=>'申請が見つからないか、すでに処理済みです'];
            }
        } catch(PDOException $e) {
            $message = ['ok'=>false,'text'=>'エラー: '.$e->getMessage()];
        }
        break;

    case 'run_sql':
        $sql = trim($_POST['sql_query']??'');
        if (!$sql) { $message=['ok'=>false,'text'=>'SQLを入力してください']; break; }
        // 危険なSQL文のブロック（DROP・TRUNCATE・DELETE without WHEREは確認必須）
        $upper = strtoupper($sql);
        $isDangerous = preg_match('/^\s*(DROP|TRUNCATE)/i', $sql) ||
                       (preg_match('/^\s*DELETE\s+FROM/i', $sql) && !preg_match('/WHERE/i', $sql));
        if ($isDangerous && ($_POST['danger_confirm']??'') !== 'yes') {
            $message=['ok'=>false,'text'=>'⚠ 危険なSQL文です。確認チェックを入れて再実行してください'];
            $_SESSION['last_sql'] = $sql;
            break;
        }
        try {
            $pdo4 = dbConnectWith($CONFIG);
            $isSelect = preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)/i', $sql);
            if ($isSelect) {
                $stmt = $pdo4->query($sql);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $cols = $rows ? array_keys($rows[0]) : [];
                $_SESSION['sql_result'] = ['ok'=>true,'type'=>'select','rows'=>$rows,'cols'=>$cols,'count'=>count($rows),'sql'=>$sql];
            } else {
                $affected = $pdo4->exec($sql);
                $_SESSION['sql_result'] = ['ok'=>true,'type'=>'exec','affected'=>$affected,'sql'=>$sql];
            }
            $message = ['ok'=>true,'text'=>'SQL実行完了'];
        } catch(PDOException $e) {
            $_SESSION['sql_result'] = ['ok'=>false,'error'=>$e->getMessage(),'sql'=>$sql];
            $message = ['ok'=>false,'text'=>'SQLエラー: '.$e->getMessage()];
        }
        // SQLコンソールに留まるためリダイレクト
        header('Location: '.$_SERVER['SCRIPT_NAME'].'?sec=sql'); exit;

    case 'fix_organizer':
        $volId = (int)($_POST['vol_id']??0);
        $newOrgId = (int)($_POST['new_organizer_id']??0);
        if($volId && $newOrgId){
            try{
                dbConnectWith($CONFIG)->prepare("UPDATE volunteers SET organizer_id=?,updated_at=? WHERE id=?")->execute([$newOrgId,date('Y-m-d H:i:s'),$volId]);
                $message=['ok'=>true,'text'=>"ボランティア(ID:{$volId})の企画者をID:{$newOrgId}に修復しました"];
            }catch(PDOException $e){$message=['ok'=>false,'text'=>'修復失敗: '.$e->getMessage()];}
        }
        header('Location: '.$_SERVER['SCRIPT_NAME'].'?sec=fix'); exit;

    case 'drop_tables':
        if (($_POST['confirm'] ?? '') === 'DROP') {
            $results = dbDropTables($CONFIG, array_keys($TABLES));
            $message = ['ok' => true, 'text' => '全テーブルを削除しました'];
        } else {
            $message = ['ok' => false, 'text' => '確認文字列が一致しません'];
        }
        break;

    // ── APIサーバー生成 ───────────────────────────────────────
    case 'generate_api':
        $result  = generateApiServer($CONFIG, $CONFIG['api_filename']);
        $message = ['ok' => $result['ok'], 'text' => $result['message']];
        break;

    // ── クライアントアプリ生成 ────────────────────────────────
    case 'generate_client':
        $result  = generateClientApp($CONFIG, $CONFIG['client_filename']);
        $message = ['ok' => $result['ok'], 'text' => $result['message']];
        break;
}

// POSTアクション後：メッセージをセッションに保存してリダイレクト（セクション維持）
if ($action && isset($message)) {
    $_SESSION['admin_message'] = $message;
    // どのセクションに戻るかを決定
    $secMap = [
        'save_config'     => 'config',
        'save_filenames'  => 'config',
        'full_setup'      => 'setup',
        'create_db'       => 'setup',
        'migrate'         => 'setup',
        'seed'            => 'setup',
        'approve_role'    => 'roles',
        'reject_role'     => 'roles',
        'generate_api'    => 'api',
        'generate_client' => 'client',
        'drop_tables'     => 'danger',
    ];
    $targetSec = $secMap[$action] ?? ($_POST['_sec'] ?? $_GET['sec'] ?? 'setup');
    header('Location: '.$_SERVER['SCRIPT_NAME'].'?sec='.urlencode($targetSec));
    exit;
}
// セッションからメッセージ復元
if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message'];
    unset($_SESSION['admin_message']);
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ステータス取得
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$connTest      = dbTestConn($CONFIG);
$dbExists      = dbExists($CONFIG);
$tableStatus   = $dbExists ? dbGetTableStatus($CONFIG) : [];
$expectedTables = array_keys($TABLES);
$existingTables = array_column($tableStatus, 'name');
$missingTables  = array_diff($expectedTables, $existingTables);
$isMigrated     = empty($missingTables);
$apiFile            = $CONFIG['api_filename'];
$clientFile         = $CONFIG['client_filename'];
$apiFileExists      = file_exists(__DIR__ . '/' . $apiFile);
$pendingRoleRequests = 0;
if ($isMigrated) {
    try { $pdo=dbConnectWith($CONFIG); $pendingRoleRequests=(int)$pdo->query("SELECT COUNT(*) FROM role_requests WHERE status='pending'")->fetchColumn(); } catch(PDOException){}
}
$clientFileExists   = file_exists(__DIR__ . '/' . $clientFile);
// バージョン・生成日時（ファイルのmtimeをベースに、セッションで上書き）
$apiGeneratedAt    = $apiFileExists    ? date('Y/m/d H:i', filemtime(__DIR__.'/'.$apiFile))    : null;
$clientGeneratedAt = $clientFileExists ? date('Y/m/d H:i', filemtime(__DIR__.'/'.$clientFile)) : null;
$apiVersion        = $apiFileExists    ? 'v'.date('Ymd.His', filemtime(__DIR__.'/'.$apiFile))    : null;
$clientVersion     = $clientFileExists ? 'v'.date('Ymd.His', filemtime(__DIR__.'/'.$clientFile)): null;
// DBセットアップ日時
$dbSetupAt = null;
if ($isMigrated) {
    try {
        $pdo2 = dbConnectWith($CONFIG);
        $r = $pdo2->query("SELECT MIN(created_at) FROM users")->fetchColumn();
        if ($r) $dbSetupAt = date('Y/m/d H:i', strtotime($r));
    } catch (PDOException) {}
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ☁️ クラウド初回自動セットアップ
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$autoGenMessages = [];
if (!$_IS_LOCAL && $isManagerLogin) {
    // ① client.php / api.php が存在しなければ自動生成
    if (!$clientFileExists) {
        $r = generateClientApp($CONFIG, $CONFIG['client_filename']);
        if ($r['ok']) {
            $autoGenMessages[] = ['ok'=>true,  'text'=>"☁️ {$CONFIG['client_filename']} を自動生成しました"];
            $clientFileExists = true;
        } else {
            $autoGenMessages[] = ['ok'=>false, 'text'=>"⚠ {$CONFIG['client_filename']} の自動生成失敗: ".$r['message']];
        }
    }
    if (!$apiFileExists) {
        $r = generateApiServer($CONFIG, $CONFIG['api_filename']);
        if ($r['ok']) {
            $autoGenMessages[] = ['ok'=>true,  'text'=>"☁️ {$CONFIG['api_filename']} を自動生成しました"];
            $apiFileExists = true;
        } else {
            $autoGenMessages[] = ['ok'=>false, 'text'=>"⚠ {$CONFIG['api_filename']} の自動生成失敗: ".$r['message']];
        }
    }
    // ② DBが接続できてテーブルが未作成なら自動セットアップ
    if ($connTest['ok'] && $dbExists && !$isMigrated && !isset($_SESSION['auto_setup_done'])) {
        try {
            $autoResults = dbMigrate($CONFIG, $TABLES);
            $allOk = !in_array(false, array_column($autoResults, 'ok'), true);
            if ($allOk) {
                // 初期データも投入
                $seedResults = dbSeed($CONFIG);
                $_SESSION['auto_setup_done'] = true;
                $autoGenMessages[] = ['ok'=>true, 'text'=>'☁️ DBテーブルと初期データを自動セットアップしました'];
                // ステータス再取得
                $tableStatus   = dbGetTableStatus($CONFIG);
                $existingTables = array_column($tableStatus, 'name');
                $missingTables  = array_diff($expectedTables, $existingTables);
                $isMigrated     = empty($missingTables);
            }
        } catch (Exception $e) {
            $autoGenMessages[] = ['ok'=>false, 'text'=>'DBセットアップ失敗: '.$e->getMessage()];
        }
    }
    // ③ DBが存在しない場合はDB作成も試みる
    if ($connTest['ok'] && !$dbExists && !isset($_SESSION['auto_db_done'])) {
        $r = dbCreate($CONFIG);
        if ($r['ok']) {
            $_SESSION['auto_db_done'] = true;
            $autoGenMessages[] = ['ok'=>true, 'text'=>"☁️ データベース '{$CONFIG['database']}' を自動作成しました"];
            $dbExists = true;
        }
    }
}

$scheme     = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl    = $scheme . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
$apiUrl     = $baseUrl . '/' . $CONFIG['api_filename'];
$clientUrl  = $baseUrl . '/' . $CONFIG['client_filename'];

$step1 = $connTest['ok'];
$step2 = $dbExists;
$step3 = $isMigrated;
$step4 = false;
if ($step3) {
    try {
        $pdo = dbConnectWith($CONFIG);
        $step4 = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0;
    } catch (PDOException) {}
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function hc(array $cfg): string {
    $o = '';
    foreach ($cfg as $k => $v) {
        $o .= '<input type="hidden" name="'.h((string)$k).'" value="'.h((string)$v).'">';
    }
    return $o;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>れいわCats — 管理コンソール</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&family=Zen+Kaku+Gothic+New:wght@700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0f1117;--bg2:#161820;--bg3:#1e2130;--border:#2d3055;--border2:#3d4070;--acc:#7c6af7;--acc2:#a594ff;--tpri:#e8eaf6;--tsec:#9095c0;--tmut:#5a5f85;--ok:#4caf8a;--ng:#e05555;--warn:#f0a030;--fj:'Noto Sans JP',sans-serif;--fh:'Zen Kaku Gothic New',sans-serif}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--tpri);font-family:var(--fj);min-height:100vh;background-image:radial-gradient(ellipse 70% 40% at 50% 0%,rgba(124,106,247,.12),transparent)}
.layout{display:grid;grid-template-columns:240px 1fr;min-height:100vh}
.sidebar{background:var(--bg2);border-right:1px solid var(--border);padding:0 0 24px;position:sticky;top:0;height:100vh;overflow-y:auto}
.sb-brand{padding:20px 16px 16px;border-bottom:1px solid var(--border)}
.sb-brand h1{font-family:var(--fh);font-size:1.05rem;color:var(--acc2);margin-bottom:2px}
.sb-brand p{font-size:.7rem;color:var(--tmut)}
.sb-sec{padding:14px 16px 5px;font-size:.68rem;color:var(--tmut);text-transform:uppercase;letter-spacing:.08em;font-weight:700}
.nav-btn{display:flex;align-items:center;gap:8px;padding:9px 12px;color:var(--tsec);font-size:.86rem;cursor:pointer;transition:all .15s;border:none;background:none;width:calc(100% - 12px);margin:1px 6px;text-align:left;font-family:var(--fj);border-radius:7px}
.nav-btn:hover{color:var(--tpri);background:rgba(124,106,247,.1)}
.nav-btn.active{color:var(--acc2);background:rgba(124,106,247,.18);font-weight:500}
.sp{margin:10px 8px;background:var(--bg3);border:1px solid var(--border);border-radius:9px;padding:12px}
.sr{display:flex;align-items:center;justify-content:space-between;padding:5px 0;font-size:.8rem;border-bottom:1px solid var(--border)}
.sr:last-child{border-bottom:none}.sl{color:var(--tsec)}
.dot{width:7px;height:7px;border-radius:50%;display:inline-block;margin-right:4px}
.dot-ok{background:var(--ok);box-shadow:0 0 5px rgba(76,175,138,.5)}
.dot-ng{background:var(--ng);box-shadow:0 0 5px rgba(224,85,85,.5)}
.dot-warn{background:var(--warn)}
.main{padding:28px}
.sec{display:none}.sec.active{display:block}
.ph{margin-bottom:22px}.ph h2{font-family:var(--fh);font-size:1.4rem;margin-bottom:4px}.ph p{color:var(--tsec);font-size:.88rem}
.card{background:var(--bg2);border:1px solid var(--border);border-radius:11px;padding:20px;margin-bottom:16px}
.card:hover{border-color:var(--border2)}
.ch{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)}
.ct{font-family:var(--fh);font-size:.95rem;font-weight:700}
.btn{display:inline-flex;align-items:center;gap:6px;padding:9px 20px;border-radius:8px;font-size:.88rem;font-weight:600;font-family:var(--fj);border:none;cursor:pointer;transition:all .2s;white-space:nowrap}
.bp{background:var(--acc);color:#fff}.bp:hover{background:var(--acc2);transform:translateY(-1px);box-shadow:0 4px 14px rgba(124,106,247,.4)}
.bg{background:rgba(76,175,138,.15);color:var(--ok);border:1px solid rgba(76,175,138,.3)}.bg:hover{background:var(--ok);color:#fff}
.bd{background:rgba(224,85,85,.15);color:var(--ng);border:1px solid rgba(224,85,85,.3)}.bd:hover{background:var(--ng);color:#fff}
.bs{background:var(--bg3);color:var(--tsec);border:1px solid var(--border)}.bs:hover{color:var(--tpri)}
.blg{padding:12px 26px;font-size:.95rem}.blk{width:100%;justify-content:center}
.fg{margin-bottom:13px}.fl{display:block;font-size:.82rem;color:var(--tsec);margin-bottom:5px;font-weight:500}
.fc{width:100%;background:var(--bg3);border:1px solid var(--border);border-radius:7px;padding:8px 12px;color:var(--tpri);font-family:var(--fj);font-size:.88rem;outline:none;transition:border-color .2s}
.fc:focus{border-color:var(--acc)}.fc::placeholder{color:var(--tmut)}
.fhint{font-size:.73rem;color:var(--tmut);margin-top:3px}
.frow{display:grid;grid-template-columns:1fr 1fr;gap:13px}
.alert{padding:11px 15px;border-radius:8px;font-size:.88rem;display:flex;align-items:flex-start;gap:8px;margin-bottom:16px}
.a-ok{background:rgba(76,175,138,.1);border:1px solid rgba(76,175,138,.3);color:#6de0b4}
.a-ng{background:rgba(224,85,85,.1);border:1px solid rgba(224,85,85,.3);color:#f08080}
.a-info{background:rgba(124,106,247,.1);border:1px solid rgba(124,106,247,.3);color:var(--acc2)}
.a-warn{background:rgba(240,160,48,.1);border:1px solid rgba(240,160,48,.3);color:#ffc070}
.tw{overflow-x:auto;border-radius:9px;border:1px solid var(--border)}
table{width:100%;border-collapse:collapse;font-size:.86rem}thead{background:var(--bg3)}
th{padding:9px 13px;text-align:left;color:var(--tsec);font-weight:600;font-size:.74rem;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid var(--border)}
td{padding:9px 13px;border-bottom:1px solid var(--border);vertical-align:middle}
tr:last-child td{border-bottom:none}tr:hover td{background:rgba(124,106,247,.04)}
.badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:20px;font-size:.74rem;font-weight:600}
.b-ok{background:rgba(76,175,138,.2);color:#6de0b4;border:1px solid rgba(76,175,138,.3)}
.b-ng{background:rgba(224,85,85,.2);color:#f08080;border:1px solid rgba(224,85,85,.3)}
.b-p{background:rgba(124,106,247,.2);color:var(--acc2);border:1px solid rgba(124,106,247,.3)}
.b-o{background:rgba(240,160,48,.2);color:#ffc070;border:1px solid rgba(240,160,48,.3)}
.b-gr{background:var(--bg3);color:var(--tsec);border:1px solid var(--border)}
.grid{display:grid;gap:12px}.g2{grid-template-columns:1fr 1fr}.g3{grid-template-columns:repeat(3,1fr)}
.steps{display:flex;gap:0;margin-bottom:22px}
.step-item{flex:1;display:flex;flex-direction:column;align-items:center;position:relative}
.step-item:not(:last-child)::after{content:'';position:absolute;top:15px;left:50%;width:100%;height:2px;background:var(--border)}
.step-item.done::after{background:var(--ok)}
.step-num{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.82rem;font-weight:700;border:2px solid var(--border);background:var(--bg3);position:relative;z-index:1;margin-bottom:6px}
.step-item.done .step-num{background:var(--ok);border-color:var(--ok);color:#fff}
.step-item.act  .step-num{background:var(--acc);border-color:var(--acc);color:#fff}
.step-label{font-size:.74rem;color:var(--tsec);text-align:center}
.step-item.done .step-label{color:var(--ok)}.step-item.act .step-label{color:var(--acc2)}
.ac-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:16px}
.ac{background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:15px;text-align:center;cursor:pointer;transition:all .2s}
.ac:hover{border-color:var(--acc);transform:translateY(-2px)}.ac .icon{font-size:1.6rem;margin-bottom:6px;display:block}
.ac .ti{font-family:var(--fh);font-size:.85rem;color:var(--tpri);margin-bottom:2px}.ac .de{font-size:.72rem;color:var(--tsec)}
.dz{border:1px solid rgba(224,85,85,.3);border-radius:10px;padding:16px;background:rgba(224,85,85,.05)}
.dz h3{color:var(--ng);margin-bottom:9px;font-size:.9rem}
.rl{display:flex;flex-direction:column;gap:5px;margin-bottom:16px}
.ri{display:flex;align-items:center;gap:9px;padding:8px 12px;border-radius:7px;font-size:.85rem;border:1px solid var(--border)}
.ri.ok{background:rgba(76,175,138,.07);border-color:rgba(76,175,138,.25)}
.ri.ng{background:rgba(224,85,85,.07);border-color:rgba(224,85,85,.25)}
.rn{font-weight:600;min-width:160px}.rm{color:var(--tsec);font-size:.8rem}
code{background:var(--bg3);padding:2px 5px;border-radius:4px;font-family:monospace;font-size:.85em;color:var(--acc2)}
@media(max-width:768px){.layout{grid-template-columns:1fr}.sidebar{position:static;height:auto}.g2,.g3,.ac-grid,.frow{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="layout">

<!-- ━━━ SIDEBAR ━━━ -->
<aside class="sidebar">
  <div class="sb-brand">
    <h1>🐾 れいわCats</h1>
    <p style="margin-bottom:8px">管理コンソール</p>
    <a href="?action=manager_logout" style="font-size:.72rem;color:#5a5f85;text-decoration:none;display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:5px;border:1px solid #2d3055;transition:all .2s"
       onmouseover="this.style.color='#e8eaf6'" onmouseout="this.style.color='#5a5f85'"
       onclick="return confirm('管理コンソールからログアウトしますか？')">🚪 ログアウト</a>
  </div>
  <div class="sp">
    <!-- 環境バッジ -->
    <div style="text-align:center;margin-bottom:8px">
      <?php if($_IS_LOCAL): ?>
      <span style="display:inline-block;background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.35);color:#4ade80;border-radius:20px;padding:2px 10px;font-size:.72rem;font-weight:700">🏠 ローカル</span>
      <?php else: ?>
      <span style="display:inline-block;background:rgba(99,102,241,.15);border:1px solid rgba(99,102,241,.35);color:#a5b4fc;border-radius:20px;padding:2px 10px;font-size:.72rem;font-weight:700">☁️ クラウド</span>
      <?php endif ?>
    </div>
    <div class="sr"><span class="sl">MySQL</span>
      <span><span class="dot <?= $connTest['ok']?'dot-ok':'dot-ng' ?>"></span><?= $connTest['ok']?'接続中':'未接続' ?></span></div>
    <div class="sr"><span class="sl">DB</span>
      <span><span class="dot <?= $dbExists?'dot-ok':'dot-ng' ?>"></span><?= $dbExists?'存在':'未作成' ?></span></div>
    <div class="sr"><span class="sl">テーブル</span>
      <span><span class="dot <?= $isMigrated?'dot-ok':($dbExists?'dot-warn':'dot-ng') ?>"></span><?= count($existingTables).'/'.count($expectedTables) ?></span></div>
    <div class="sr"><span class="sl">api.php</span>
      <span><span class="dot <?= $apiFileExists?'dot-ok':'dot-warn' ?>"></span>
      <?php if($apiFileExists): ?>
        <span title="<?= h($apiGeneratedAt) ?>"><?= h($apiVersion) ?></span>
      <?php else: ?>未生成<?php endif ?>
      </span></div>
    <div class="sr"><span class="sl">client.php</span>
      <span><span class="dot <?= $clientFileExists?'dot-ok':'dot-warn' ?>"></span>
      <?php if($clientFileExists): ?>
        <span title="<?= h($clientGeneratedAt) ?>"><?= h($clientVersion) ?></span>
      <?php else: ?>未生成<?php endif ?>
      </span></div>
    <?php if($dbSetupAt): ?>
    <div class="sr"><span class="sl">DB初期化</span>
      <span style="font-size:.75rem;color:var(--acc2)"><?= h($dbSetupAt) ?></span></div>
    <?php endif ?>
  </div>
  <div class="sb-sec">メニュー</div>
  <button class="nav-btn active" onclick="show('setup')"><span>🚀</span>DBセットアップ</button>
  <button class="nav-btn" onclick="show('tables')"><span>🗄️</span>テーブル管理</button>
  <button class="nav-btn" onclick="show('api')">
    <span>🔌</span>APIサーバー生成
    <?php if ($apiFileExists): ?>
    <span style="margin-left:auto;font-size:.68rem;background:rgba(76,175,138,.2);color:#6de0b4;border-radius:6px;padding:1px 6px">済</span>
    <?php endif ?>
  </button>
  <button class="nav-btn" onclick="show('client')">
    <span>📱</span>クライアントアプリ生成
    <?php if ($clientFileExists): ?>
    <span style="margin-left:auto;font-size:.68rem;background:rgba(76,175,138,.2);color:#6de0b4;border-radius:6px;padding:1px 6px">済</span>
    <?php endif ?>
  </button>
  <button class="nav-btn" onclick="show('settings')"><span>⚙️</span>接続設定</button>
  <button class="nav-btn" onclick="show('roles')"><span>👤</span>ロール申請管理
    <?php if ($pendingRoleRequests > 0): ?>
    <span style="margin-left:auto;background:var(--ng);color:#fff;border-radius:10px;padding:1px 7px;font-size:.68rem;font-weight:700"><?= $pendingRoleRequests ?></span>
    <?php endif ?>
  </button>
  <button class="nav-btn" onclick="show('sql')"><span>💻</span>SQLコンソール</button>
  <button class="nav-btn" onclick="show('fix')"><span>🔧</span>データ修復</button>
  <button class="nav-btn" onclick="show('danger')"><span>⚠️</span>危険な操作</button>
</aside>

<!-- ━━━ MAIN ━━━ -->
<main class="main">
  <?php if ($message): ?>
  <div class="alert <?= $message['ok']?'a-ok':'a-ng' ?>">
    <span><?= $message['ok']?'✓':'✕' ?></span><span><?= h($message['text']) ?></span></div>
  <?php endif ?>
  <?php foreach ($autoGenMessages ?? [] as $agm): ?>
  <div class="alert <?= $agm['ok'] ? 'a-ok' : 'a-warn' ?>" style="margin-bottom:8px">
    <span><?= $agm['ok'] ? '✓' : '⚠' ?></span>
    <span><?= h($agm['text']) ?></span>
  </div>
  <?php endforeach ?>
  <?php if ($results): ?>
  <div class="rl"><?php foreach ($results as $r): ?>
  <div class="ri <?= $r['ok']?'ok':'ng' ?>">
    <span><?= $r['ok']?'✓':'✕' ?></span>
    <span class="rn"><?= h($r['table']??$r['item']??'') ?></span>
    <span class="rm"><?= h($r['message']??'') ?></span>
  </div>
  <?php endforeach ?></div>
  <?php endif ?>

  <!-- ─── DBセットアップ ─────────────────────────────────────── -->
  <?php if (!$_IS_LOCAL && !$connTest['ok']): ?>
  <div class="alert a-ng" style="margin:0 0 16px;padding:16px">
    <strong>☁️ クラウド：DBに接続できません</strong><br>
    <span style="font-size:.85rem">admin.php の <code>$CLOUD_CONFIG</code> に正しいDB情報を設定してください。</span>
    <div style="margin-top:8px;background:rgba(0,0,0,.2);border-radius:6px;padding:9px;font-size:.81rem;font-family:monospace">
      host: <?= h($CONFIG['host']) ?><br>database: <?= h($CONFIG['database']) ?><br>username: <?= h($CONFIG['username']) ?>
    </div>
  </div>
  <?php endif ?>
  <section class="sec active" id="sec-setup">
    <div class="ph"><h2>🚀 DBセットアップ</h2><p>データベース作成・マイグレーション・初期データ投入</p></div>
    <div class="steps">
      <?php foreach ([[$step1,'MySQL接続'],[$step2,'DB作成'],[$step3,'テーブル作成'],[$step4,'初期データ']] as $i => [$done, $label]):
        $prev = $i === 0 || ([$step1,$step2,$step3,$step4][$i-1] ?? false); ?>
      <div class="step-item <?= $done?'done':($prev&&!$done?'act':'') ?>">
        <div class="step-num"><?= $done?'✓':($i+1) ?></div>
        <div class="step-label"><?= $label ?></div>
      </div>
      <?php endforeach ?>
    </div>
    <?php if ($step1&&$step2&&$step3&&$step4): ?>
    <div class="alert a-ok"><span>🎉</span><div><strong>セットアップ完了！</strong><br>
    <small>管理者: <code>admin001</code> / <code><?= h($CONFIG['admin_password']) ?></code></small>
    <?php if($dbSetupAt): ?><br><small style="opacity:.75">DB初期化: <?= h($dbSetupAt) ?></small><?php endif ?>
    </div></div>
    <?php endif ?>
    <div class="card">
      <div class="ch"><span class="ct">⚡ ワンクリック完全セットアップ</span></div>
      <p style="color:var(--tsec);font-size:.88rem;margin-bottom:16px">
        DB作成→テーブル作成→初期データ投入を一括実行。既存データはスキップされます。</p>
      <form method="POST"><?= hc($CONFIG) ?>
        <input type="hidden" name="action" value="full_setup">
        <button type="submit" class="btn bp blg">🚀 完全セットアップを実行する</button>
      </form>
    </div>
    <div class="card">
      <div class="ch"><span class="ct">🔧 ステップ別実行</span></div>
      <div class="ac-grid">
        <?php foreach ([
          ['test',    '🔌','接続テスト',      'MySQL接続を確認',        true],
          ['full_setup','🗃️','DB作成',         $CONFIG['database'].'を作成', $connTest['ok']],
          ['migrate', '📋','マイグレーション', count($TABLES).'テーブル', $dbExists],
          ['seed',    '🌱','初期データ投入',   '管理者・サンプル',       $isMigrated],
        ] as [$act, $ico, $ti, $de, $en]): ?>
        <form method="POST"><?= hc($CONFIG) ?><input type="hidden" name="action" value="<?= $act ?>">
          <div class="ac" onclick="<?= $en?'this.closest(\'form\').submit()':'void(0)' ?>"
               style="<?= $en?'':'opacity:.4;pointer-events:none' ?>">
            <span class="icon"><?= $ico ?></span>
            <div class="ti"><?= $ti ?></div>
            <div class="de"><?= $de ?></div>
          </div>
        </form>
        <?php endforeach ?>
      </div>
    </div>
  </section>

  <!-- ─── テーブル管理 ─────────────────────────────────────── -->
  <section class="sec" id="sec-tables">
    <div class="ph"><h2>🗄️ テーブル管理</h2><p>現在のテーブル状態を確認します</p></div>
    <?php if (!$dbExists): ?>
    <div class="alert a-ng"><span>✕</span>DBが存在しません。セットアップを先に実行してください。</div>
    <?php elseif (empty($tableStatus)): ?>
    <div class="alert a-info"><span>ℹ</span>テーブルがありません。マイグレーションを実行してください。</div>
    <?php else: ?>
    <div class="card">
      <div class="ch">
        <span class="ct">テーブル一覧（<?= count($tableStatus) ?>件）</span>
        <span style="font-size:.8rem;color:var(--tsec)">DB: <code><?= h($CONFIG['database']) ?></code></span>
      </div>
      <div class="tw"><table>
        <thead><tr><th>テーブル名</th><th>件数</th><th>エンジン</th><th>コメント</th><th>状態</th></tr></thead>
        <tbody>
        <?php foreach ($tableStatus as $t): ?>
        <tr>
          <td><code><?= h($t['name']) ?></code></td>
          <td style="font-weight:600;color:var(--acc2)"><?= number_format($t['rows']) ?></td>
          <td style="color:var(--tsec)"><?= h($t['engine']) ?></td>
          <td style="font-size:.8rem;color:var(--tsec)"><?= h($t['comment']) ?></td>
          <td><span class="badge <?= in_array($t['name'],$expectedTables)?'b-ok':'b-o' ?>">
            <?= in_array($t['name'],$expectedTables)?'正規':'外部' ?></span></td>
        </tr>
        <?php endforeach ?>
        </tbody>
      </table></div>
    </div>
    <?php if ($missingTables): ?>
    <div class="alert a-info"><span>ℹ</span>未作成: <?= implode(', ', array_map(fn($t)=>"<code>$t</code>", $missingTables)) ?></div>
    <?php endif ?>
    <?php endif ?>
  </section>

  <!-- ─── APIサーバー生成 ──────────────────────────────────── -->
  <section class="sec" id="sec-api">
    <div class="ph">
      <h2>🔌 APIサーバー生成</h2>
      <p>ボタン1つで <code>api.php</code> を同じフォルダに生成します。内容を修正したいときも再生成するだけです。</p>
    </div>

    <!-- 状態表示 -->
    <div class="grid g2" style="margin-bottom:16px">
      <div style="background:var(--bg3);border:1px solid <?= $apiFileExists?'rgba(76,175,138,.4)':'var(--border)' ?>;border-radius:10px;padding:18px;text-align:center">
        <div style="font-size:2.2rem;margin-bottom:8px"><?= $apiFileExists?'✅':'📄' ?></div>
        <div style="font-weight:600;font-size:.95rem"><?= $apiFileExists?'api.php 生成済み':'api.php 未生成' ?></div>
        <?php if ($apiFileExists): ?>
        <div style="font-size:.78rem;color:var(--tsec);margin-top:4px">
          更新日時: <?= date('Y/m/d H:i', filemtime(__DIR__.'/api.php')) ?></div>
        <?php endif ?>
      </div>
      <div style="background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:18px">
        <div style="font-size:.78rem;color:var(--tmut);margin-bottom:8px">生成場所</div>
        <code style="font-size:.82rem;word-break:break-all"><?= h(__DIR__ . DIRECTORY_SEPARATOR . 'api.php') ?></code>
        <?php if ($apiFileExists): ?>
        <div style="margin-top:12px">
          <div style="font-size:.78rem;color:var(--tmut);margin-bottom:4px">アクセスURL</div>
          <code style="font-size:.82rem;color:var(--acc2)"><?= h($apiUrl) ?></code>
        </div>
        <?php endif ?>
      </div>
    </div>

    <!-- 生成ボタン -->
    <div class="card">
      <div class="ch">
        <span class="ct">⚡ <?= $apiFileExists?'APIサーバーを再生成':'APIサーバーを生成' ?></span>
      </div>
      <?php if($apiFileExists&&$apiGeneratedAt): ?>
      <div style="display:flex;gap:16px;margin-bottom:12px;padding:10px 14px;background:var(--bg3);border-radius:8px;font-size:.82rem">
        <div><span style="color:var(--tmut)">バージョン:</span> <code><?= h($apiVersion) ?></code></div>
        <div><span style="color:var(--tmut)">生成日時:</span> <span style="color:var(--acc2)"><?= h($apiGeneratedAt) ?></span></div>
      </div>
      <?php endif ?>
      <p style="color:var(--tsec);font-size:.88rem;margin-bottom:16px">
        <?php if ($apiFileExists): ?>
        現在の設定（DB接続・トークンシークレット）を反映した <code>api.php</code> を再生成します。<br>
        <strong style="color:var(--warn)">⚠ 既存の api.php は上書きされます。</strong>手動で編集した内容は失われます。
        <?php else: ?>
        <code>api.php</code> を自動生成します。DB接続設定は現在の設定が埋め込まれます。
        <?php endif ?>
      </p>
      <form method="POST" action="?sec=api"><?= hc($CONFIG) ?>
        <input type="hidden" name="action" value="generate_api">
        <button type="submit" class="btn bp blg">
          🚀 <?= $apiFileExists?'api.php を再生成する':'api.php を生成する' ?>
        </button>
      </form>
    </div>

    <!-- エンドポイント一覧 -->
    <div class="card">
      <div class="ch"><span class="ct">📋 生成されるエンドポイント（10本）</span></div>
      <?php
      $eps = [
        ['POST',  '/login',              '認証不要', 'ログイン → Bearerトークンを返す'],
        ['POST',  '/register',           '認証不要', 'ユーザー新規登録'],
        ['GET',   '/me',                 '要認証',   'ログイン中のユーザー情報'],
        ['GET',   '/volunteers',         '認証不要', '活動一覧（?status=open&area=東京&keyword=猫）'],
        ['GET',   '/volunteers/{id}',    '認証不要', '活動詳細 + 参加者一覧'],
        ['POST',  '/volunteers',         '企画者以上','活動を作成'],
        ['PUT',   '/volunteers/{id}',    '企画者以上','活動を更新'],
        ['DELETE','/volunteers/{id}',    '企画者以上','活動を削除（論理削除）'],
        ['POST',  '/participants/join',  '要認証',   '活動に参加（body: volunteer_id）'],
        ['DELETE','/participants/leave', '要認証',   '活動をキャンセル（body: volunteer_id）'],
      ];
      $mc = ['GET'=>'b-ok','POST'=>'b-p','PUT'=>'b-o','DELETE'=>'b-ng'];
      $ac = ['認証不要'=>'b-gr','要認証'=>'b-o','企画者以上'=>'b-p'];
      ?>
      <div class="tw"><table>
        <thead><tr><th>Method</th><th>Path</th><th>認証</th><th>説明</th></tr></thead>
        <tbody>
        <?php foreach ($eps as [$mth,$ep,$auth,$desc]): ?>
        <tr>
          <td><span class="badge <?= $mc[$mth]??'b-gr' ?>"><?= $mth ?></span></td>
          <td><code><?= h($ep) ?></code></td>
          <td><span class="badge <?= $ac[$auth]??'b-gr' ?>"><?= h($auth) ?></span></td>
          <td style="color:var(--tsec);font-size:.83rem"><?= h($desc) ?></td>
        </tr>
        <?php endforeach ?>
        </tbody>
      </table></div>
    </div>

    <?php if ($apiFileExists): ?>
    <!-- サンプル -->
    <div class="card">
      <div class="ch"><span class="ct">💡 使い方サンプル</span></div>
      <div class="grid g2">
        <div>
          <div style="font-size:.8rem;color:var(--tsec);margin-bottom:6px;font-weight:600">① ログイン（curl）</div>
          <pre style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:12px;font-size:.76rem;color:#aaa;white-space:pre-wrap">curl -X POST <?= h($apiUrl) ?>/login \
  -H "Content-Type: application/json" \
  -d '{"user_id":"admin001","password":"<?= h($CONFIG['admin_password']) ?>"}'</pre>
        </div>
        <div>
          <div style="font-size:.8rem;color:var(--tsec);margin-bottom:6px;font-weight:600">② 認証付きリクエスト</div>
          <pre style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:12px;font-size:.76rem;color:#aaa;white-space:pre-wrap">curl <?= h($apiUrl) ?>/volunteers \
  -H "Authorization: Bearer &lt;token&gt;"</pre>
        </div>
      </div>
      <div style="margin-top:12px;padding:12px;background:var(--bg3);border-radius:8px;font-size:.85rem">
        ブラウザで確認:
        <a href="<?= h($apiUrl) ?>/volunteers" target="_blank" style="color:var(--acc2);margin-left:8px"><?= h($apiUrl) ?>/volunteers</a>
      </div>
    </div>
    <?php endif ?>
  </section>

  <!-- ─── クライアントアプリ生成 ───────────────────────────── -->
  <section class="sec" id="sec-client">
    <div class="ph">
      <h2>📱 クライアントアプリ生成</h2>
      <p>ボタン1つで企画者・参加者向けWebアプリ <code>client.php</code> を同じフォルダに生成します。</p>
    </div>

    <!-- 状態表示 -->
    <div class="grid g2" style="margin-bottom:16px">
      <div style="background:var(--bg3);border:1px solid <?php echo $clientFileExists?'rgba(76,175,138,.4)':'var(--border)'; ?>;border-radius:10px;padding:18px;text-align:center">
        <div style="font-size:2.2rem;margin-bottom:8px"><?php echo $clientFileExists?'✅':'📄'; ?></div>
        <div style="font-weight:600;font-size:.95rem"><?php echo $clientFileExists?'client.php 生成済み':'client.php 未生成'; ?></div>
        <?php if ($clientFileExists): ?>
        <div style="font-size:.78rem;color:var(--tsec);margin-top:4px">
          更新日時: <?php echo date('Y/m/d H:i', filemtime(__DIR__.'/client.php')); ?></div>
        <?php endif ?>
      </div>
      <div style="background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:18px">
        <div style="font-size:.78rem;color:var(--tmut);margin-bottom:8px">生成場所</div>
        <code style="font-size:.82rem;word-break:break-all"><?php echo h(__DIR__ . DIRECTORY_SEPARATOR . 'client.php'); ?></code>
        <?php if ($clientFileExists): ?>
        <div style="margin-top:12px">
          <div style="font-size:.78rem;color:var(--tmut);margin-bottom:4px">アクセスURL</div>
          <a href="<?php echo h($clientUrl); ?>" target="_blank" style="color:var(--acc2);font-size:.82rem"><?php echo h($clientUrl); ?></a>
        </div>
        <?php endif ?>
      </div>
    </div>

    <!-- 生成ボタン -->
    <div class="card">
      <div class="ch">
        <span class="ct">⚡ <?php echo $clientFileExists?'クライアントアプリを再生成':'クライアントアプリを生成'; ?></span>
      </div>
      <p style="color:var(--tsec);font-size:.88rem;margin-bottom:16px">
        企画者・参加者が使うWebアプリを生成します。DB接続設定は現在の設定が埋め込まれます。<br>
        <?php if ($clientFileExists): ?><strong style="color:var(--warn)">⚠ 既存の client.php は上書きされます。</strong><?php endif ?>
      </p>
      <form method="POST" action="?sec=client"><?php echo hc($CONFIG); ?>
        <input type="hidden" name="action" value="generate_client">
        <?php if($clientFileExists&&$clientGeneratedAt): ?>
        <div style="display:flex;gap:16px;margin-bottom:12px;padding:10px 14px;background:var(--bg3);border-radius:8px;font-size:.82rem">
          <div><span style="color:var(--tmut)">バージョン:</span> <code><?php echo h($clientVersion); ?></code></div>
          <div><span style="color:var(--tmut)">生成日時:</span> <span style="color:var(--acc2)"><?php echo h($clientGeneratedAt); ?></span></div>
        </div>
        <?php endif ?>
        <button type="submit" class="btn bp blg">
          🚀 <?php echo $clientFileExists?'client.php を再生成する':'client.php を生成する'; ?>
        </button>
      </form>
    </div>

    <!-- 機能一覧 -->
    <div class="card">
      <div class="ch"><span class="ct">📋 生成されるページ・機能</span></div>
      <div class="grid g2">
        <div>
          <div style="font-size:.82rem;color:var(--tsec);font-weight:600;margin-bottom:10px">🙋 参加者向け</div>
          <?php foreach([
            'ログイン・新規登録',
            'ボランティア活動一覧（検索・絞り込み）',
            '活動詳細ページ（集合場所マップ付き）',
            '活動への参加申請・キャンセル',
            '💬 活動ごとのチャット（完了後は読み取り専用）',
            '⭐ 活動への評価（完了後）',
            'マイページ（信用スコア・ランク・履歴）',
            '参加履歴一覧',
            '🐾 つながりリスト（お気に入り・メモ・ニックネーム）',
            '🔔 通知・リマインダー',
            '企画者申請フォーム',
          ] as $f): ?>
          <div style="padding:5px 0;font-size:.85rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:6px">
            <span style="color:var(--ok)">✓</span> <?php echo $f; ?></div>
          <?php endforeach ?>
        </div>
        <div>
          <div style="font-size:.82rem;color:var(--tsec);font-weight:600;margin-bottom:10px">👔 企画者向け</div>
          <?php foreach([
            '活動の新規作成・編集・削除',
            '参加申請の承認・却下',
            '参加者一覧の確認',
            '活動ステータス管理（募集中/締切/完了）',
            '自分が企画した活動一覧（タブ切り替え）',
            '🏁 活動完了処理（参加者に+10pt付与）',
            '💌 感謝メッセージ＆ボーナスポイント付与',
            '💬 活動チャット（参加者と交流）',
            '👤 ロール申請の承認・却下',
            '🐾 つながりリスト自動登録',
          ] as $f): ?>
          <div style="padding:5px 0;font-size:.85rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:6px">
            <span style="color:var(--acc2)">✓</span> <?php echo $f; ?></div>
          <?php endforeach ?>
        </div>
      </div>
    </div>

    <?php if ($clientFileExists): ?>
    <div class="alert a-ok">
      <span>✅</span>
      <div><strong>クライアントアプリは生成済みです</strong><br>
      <small><a href="<?php echo h($clientUrl); ?>" target="_blank" style="color:#6de0b4"><?php echo h($clientUrl); ?></a> でアクセスできます</small></div>
    </div>
    <?php endif ?>
  </section>

  <!-- ─── 接続設定 ────────────────────────────────────────── -->
  <section class="sec" id="sec-settings">
    <div class="ph"><h2>⚙️ 接続設定</h2>
      <p>DB接続情報を変更します。恒久変更はファイル先頭の <code>$CONFIG</code> を直接編集してください。</p></div>
    <div class="card">
      <form method="POST"><?= hc($CONFIG) ?>
        <input type="hidden" name="action" value="save_config">
        <div class="frow">
          <div class="fg"><label class="fl">ホスト</label>
            <input type="text" name="host" class="fc" value="<?= h($CONFIG['host']) ?>">
            <div class="fhint">XAMPPは 127.0.0.1</div></div>
          <div class="fg"><label class="fl">ポート</label>
            <input type="number" name="port" class="fc" value="<?= h((string)$CONFIG['port']) ?>"></div>
        </div>
        <div class="fg"><label class="fl">データベース名</label>
          <input type="text" name="database" class="fc" value="<?= h($CONFIG['database']) ?>"></div>
        <div class="frow">
          <div class="fg"><label class="fl">ユーザー名</label>
            <input type="text" name="username" class="fc" value="<?= h($CONFIG['username']) ?>"></div>
          <div class="fg"><label class="fl">パスワード</label>
            <input type="text" name="password" class="fc" value="<?= h($CONFIG['password']) ?>" placeholder="（空欄可）"></div>
        </div>
        <div class="fg"><label class="fl">初期管理者パスワード</label>
          <input type="text" name="admin_password" class="fc" value="<?= h($CONFIG['admin_password']) ?>"></div>
        <div class="fg"><label class="fl">APIトークンシークレット</label>
          <input type="text" name="token_secret" class="fc" value="<?= h($CONFIG['token_secret']) ?>">
          <div class="fhint">変更するとすべてのトークンが無効になります。api.phpの再生成も必要です。</div></div>
        <div style="display:flex;gap:10px;margin-top:4px">
          <button type="submit" class="btn bp">💾 保存</button>
          <form method="POST" style="display:inline"><?= hc($CONFIG) ?>
            <input type="hidden" name="action" value="test">
            <button type="submit" class="btn bs">🔌 接続テスト</button>
          </form>
        </div>
      </form>
    </div>

    <!-- ── ファイル名設定 ── -->
    <div class="card" style="border-color:rgba(124,106,247,.22)">
      <div class="ch"><span class="ct">📄 出力ファイル名設定</span></div>
      <p style="color:var(--tsec);font-size:.85rem;margin-bottom:14px">
        クラウド業者ごとにファイル名を変更できます。変更後は各ファイルを再生成してください。
      </p>
      <?php
      $cf = $CONFIG['client_filename'] ?? 'client.php';
      $af = $CONFIG['api_filename']    ?? 'api.php';
      ?>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px">
        <div style="background:var(--bg3);border-radius:8px;padding:12px">
          <div style="font-size:.76rem;color:var(--tsec);margin-bottom:4px">📱 クライアントアプリ</div>
          <div style="font-weight:700;color:var(--acc2)"><?= h($cf) ?></div>
          <div style="font-size:.73rem;color:var(--tmut);margin-top:2px"><?= h($clientUrl) ?></div>
        </div>
        <div style="background:var(--bg3);border-radius:8px;padding:12px">
          <div style="font-size:.76rem;color:var(--tsec);margin-bottom:4px">🔌 APIサーバー</div>
          <div style="font-weight:700;color:var(--acc2)"><?= h($af) ?></div>
          <div style="font-size:.73rem;color:var(--tmut);margin-top:2px"><?= h($apiUrl) ?></div>
        </div>
      </div>
      <form method="POST" action="?sec=config"><?= hc($CONFIG) ?>
        <input type="hidden" name="action" value="save_filenames">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px">
          <div class="fg"><label class="fl">クライアントアプリのファイル名</label>
            <input type="text" name="client_filename" class="fc" value="<?= h($cf) ?>" placeholder="client.php"></div>
          <div class="fg"><label class="fl">APIサーバーのファイル名</label>
            <input type="text" name="api_filename" class="fc" value="<?= h($af) ?>" placeholder="api.php"></div>
        </div>
        <button type="submit" class="btn bp" style="margin-bottom:14px">📄 ファイル名を保存</button>
      </form>
      <div style="border-top:1px solid var(--border);padding-top:12px">
        <div style="font-size:.79rem;color:var(--tsec);margin-bottom:8px;font-weight:600">⚡ クラウド業者別プリセット</div>
        <div style="display:flex;gap:7px;flex-wrap:wrap">
          <?php foreach([
            ['InfinityFree','index.php','api.php','トップページとして配置'],
            ['Railway',     'index.php','api.php','PHPアプリ標準'],
            ['Render',      'app.php',  'api.php','Web Service標準'],
            ['ローカル',    'client.php','api.php','XAMPPデフォルト'],
          ] as [$pn,$pcf,$paf,$pd]): ?>
          <form method="POST" action="?sec=config"><?= hc($CONFIG) ?>
            <input type="hidden" name="action" value="save_filenames">
            <input type="hidden" name="client_filename" value="<?= h($pcf) ?>">
            <input type="hidden" name="api_filename" value="<?= h($paf) ?>">
            <button type="submit" class="btn bs" style="font-size:.78rem;padding:5px 11px" title="<?= h($pd) ?>">
              <?= h($pn) ?> <span style="opacity:.5;font-size:.7rem"><?= h($pcf) ?></span>
            </button>
          </form>
          <?php endforeach ?>
        </div>
        <div style="font-size:.74rem;color:var(--tmut);margin-top:7px">変更後は「APIサーバー生成」「クライアントアプリ生成」で再生成してください</div>
      </div>
    </div>
  </section>

  <!-- ─── ロール申請管理 ──────────────────────────────────── -->
  <section class="sec" id="sec-roles">
    <div class="ph">
      <h2>👤 ロール申請管理</h2>
      <p>クライアントアプリからの企画者申請を承認・却下します。</p>
    </div>
    <?php
    // クエリを分割してJOINなしで確実に取得
    $pendingReqs = [];
    $historyReqs = [];
    $dbErrMsg = '';
    if ($isMigrated) {
        try {
            $pdo2 = dbConnectWith($CONFIG);
            // 未処理申請を取得
            $s1 = $pdo2->query("SELECT * FROM role_requests WHERE status='pending' ORDER BY created_at ASC LIMIT 100");
            $rawPending = $s1->fetchAll();
            // ユーザー情報を個別に取得してマージ
            foreach ($rawPending as $r) {
                $us = $pdo2->prepare("SELECT volunteer_name, user_id as uid, role as cur_role FROM users WHERE id=?");
                $us->execute([$r['user_id']]); $u2 = $us->fetch();
                if ($u2) $pendingReqs[] = array_merge($r, $u2);
            }
            // 処理済み申請
            $s2 = $pdo2->query("SELECT * FROM role_requests WHERE status<>'pending' ORDER BY created_at DESC LIMIT 50");
            $rawHistory = $s2->fetchAll();
            foreach ($rawHistory as $r) {
                $us = $pdo2->prepare("SELECT volunteer_name, user_id as uid FROM users WHERE id=?");
                $us->execute([$r['user_id']]); $u2 = $us->fetch();
                if ($u2) $historyReqs[] = array_merge($r, $u2);
            }
        } catch (PDOException $e) {
            $dbErrMsg = $e->getMessage();
        }
    }
    $roleLabel = ['organizer'=>'企画者','participant'=>'参加者'];
    $stBadge   = ['pending'=>'badge-warn','approved'=>'badge-ok','rejected'=>'badge-ng'];
    $stLabel   = ['pending'=>'審査中','approved'=>'承認済','rejected'=>'却下'];
    ?>

    <?php if ($dbErrMsg): ?>
    <div class="alert a-ng"><span>✕</span>DBエラー: <?= h($dbErrMsg) ?></div>
    <?php endif ?>

    <?php if (!$isMigrated): ?>
    <div class="alert a-info"><span>ℹ</span>先にDBセットアップを実行してください（role_requestsテーブルが必要です）。</div>
    <?php elseif (empty($pendingReqs) && empty($historyReqs)): ?>
    <div style="text-align:center;padding:48px 20px;background:var(--bg2);border:1px solid var(--border);border-radius:12px;color:var(--tsec)">
      <div style="font-size:3rem;margin-bottom:12px">👤</div>
      <p style="font-size:1rem;margin-bottom:6px">申請はありません</p>
      <p style="font-size:.85rem">クライアントから企画者申請が来るとここに表示されます</p>
    </div>
    <?php else: ?>

    <!-- ━━ 未処理申請 ━━ -->
    <?php if ($pendingReqs): ?>
    <div style="background:rgba(240,160,48,.1);border:2px solid rgba(240,160,48,.4);border-radius:12px;padding:20px;margin-bottom:20px">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:18px">
        <span style="font-size:1.5rem">🔔</span>
        <div>
          <div style="font-family:var(--fh);font-size:1.1rem;color:#ffc070"><?= count($pendingReqs) ?>件の未処理申請</div>
          <div style="font-size:.82rem;color:var(--tsec)">承認または却下してください</div>
        </div>
      </div>
      <?php foreach($pendingReqs as $req): ?>
      <div style="background:var(--bg2);border:1px solid var(--border2);border-radius:10px;padding:18px;margin-bottom:12px">
        <!-- ユーザー情報 -->
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid var(--border)">
          <div style="width:40px;height:40px;border-radius:50%;background:rgba(124,106,247,.2);display:flex;align-items:center;justify-content:center;font-size:1.2rem">👤</div>
          <div>
            <div style="font-weight:700;font-size:1rem"><?= h($req['volunteer_name']) ?></div>
            <div style="font-size:.78rem;color:var(--tsec)">現ロール: <?= $roleLabel[$req['cur_role']]??h($req['cur_role']) ?> → 希望: <strong style="color:#ffc070"><?= $roleLabel[$req['requested_role']]??h($req['requested_role']) ?></strong></div>
          </div>
          <div style="margin-left:auto;font-size:.76rem;color:var(--tmut)"><?= h(date('Y/m/d H:i', strtotime($req['created_at']))) ?></div>
        </div>
        <!-- 申請理由 -->
        <div style="margin-bottom:16px">
          <div style="font-size:.78rem;color:var(--tsec);margin-bottom:4px">📝 申請理由</div>
          <div style="background:var(--bg3);border-radius:8px;padding:12px;font-size:.9rem;line-height:1.6"><?= h($req['reason']) ?></div>
        </div>
        <!-- 承認・却下ボタン -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <form method="POST" action="?sec=roles">
            <?= hc($CONFIG) ?>
            <input type="hidden" name="action" value="approve_role">
            <input type="hidden" name="req_id" value="<?= $req['id'] ?>">
            <div class="fg"><label class="form-label" style="font-size:.78rem;color:var(--tsec);display:block;margin-bottom:4px">承認コメント（任意）</label>
              <input type="text" name="note" class="fc" placeholder="例: 企画者として承認します" style="font-size:.85rem"></div>
            <button type="submit" class="btn btn-success btn-block" style="width:100%;justify-content:center;padding:10px;font-size:.9rem;background:rgba(76,175,138,.2);color:#6de0b4;border:1px solid rgba(76,175,138,.4);border-radius:8px;cursor:pointer;font-family:var(--fj);font-weight:600;display:flex;align-items:center;gap:6px">
              ✓ 承認する（企画者に変更）
            </button>
          </form>
          <form method="POST" onsubmit="var n=this.note.value.trim();if(!n){alert('却下理由を入力してください');return false;}return confirm('「<?= h($req['volunteer_name']) ?>」さんの申請を却下しますか？')">
            <?= hc($CONFIG) ?>
            <input type="hidden" name="action" value="reject_role">
            <input type="hidden" name="req_id" value="<?= $req['id'] ?>">
            <div class="fg"><label class="form-label" style="font-size:.78rem;color:var(--tsec);display:block;margin-bottom:4px">却下理由 <span style="color:var(--ng)">*必須</span></label>
              <input type="text" name="note" class="fc" placeholder="例: 理由が不十分なため" style="font-size:.85rem" required></div>
            <button type="submit" class="btn btn-danger btn-block" style="width:100%;justify-content:center;padding:10px;font-size:.9rem;background:rgba(224,85,85,.15);color:#f08080;border:1px solid rgba(224,85,85,.3);border-radius:8px;cursor:pointer;font-family:var(--fj);font-weight:600;display:flex;align-items:center;gap:6px">
              ✕ 却下する
            </button>
          </form>
        </div>
      </div>
      <?php endforeach ?>
    </div>
    <?php endif ?>

    <!-- ━━ 処理済み履歴 ━━ -->
    <?php if ($historyReqs): ?>
    <div class="card">
      <div class="ch"><span class="ct">📋 処理済みの申請履歴（<?= count($historyReqs) ?>件）</span></div>
      <div class="table-wrap" style="overflow-x:auto;border-radius:9px;border:1px solid var(--border)">
        <table style="width:100%;border-collapse:collapse;font-size:.86rem">
          <thead style="background:var(--bg3)"><tr>
            <th style="padding:9px 14px;text-align:left;color:var(--tsec);font-size:.74rem;text-transform:uppercase;border-bottom:1px solid var(--border)">ユーザー</th>
            <th style="padding:9px 14px;text-align:left;color:var(--tsec);font-size:.74rem;text-transform:uppercase;border-bottom:1px solid var(--border)">希望ロール</th>
            <th style="padding:9px 14px;text-align:left;color:var(--tsec);font-size:.74rem;text-transform:uppercase;border-bottom:1px solid var(--border)">結果</th>
            <th style="padding:9px 14px;text-align:left;color:var(--tsec);font-size:.74rem;text-transform:uppercase;border-bottom:1px solid var(--border)">コメント</th>
            <th style="padding:9px 14px;text-align:left;color:var(--tsec);font-size:.74rem;text-transform:uppercase;border-bottom:1px solid var(--border)">処理日</th>
          </tr></thead>
          <tbody>
          <?php foreach($historyReqs as $r):
            $stC=['approved'=>'color:#6de0b4','rejected'=>'color:#f08080'];
            $stT=['approved'=>'✓ 承認','rejected'=>'✕ 却下'];
          ?>
          <tr style="border-bottom:1px solid var(--border)">
            <td style="padding:9px 14px;font-weight:600"><?= h($r['volunteer_name']) ?></td>
            <td style="padding:9px 14px"><?= $roleLabel[$r['requested_role']]??h($r['requested_role']) ?></td>
            <td style="padding:9px 14px"><span style="font-weight:600;<?= $stC[$r['status']]??'' ?>"><?= $stT[$r['status']]??h($r['status']) ?></span></td>
            <td style="padding:9px 14px;color:var(--tsec);font-size:.82rem"><?= h(mb_substr($r['review_note']??'',0,30)) ?></td>
            <td style="padding:9px 14px;color:var(--tsec);font-size:.79rem;white-space:nowrap"><?= h(date('Y/m/d H:i',strtotime($r['reviewed_at']??$r['created_at']))) ?></td>
          </tr>
          <?php endforeach ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif ?>

    <?php endif ?>
  </section>

  <!-- ─── SQLコンソール ─────────────────────────────────────── -->
  <section class="sec" id="sec-sql">
    <div class="ph">
      <h2>💻 SQLコンソール</h2>
      <p>SQL文を直接実行してデータの確認・修正ができます。<strong style="color:var(--ng)">本番環境での使用は慎重に。</strong></p>
    </div>
    <?php
    $sqlResult = $_SESSION['sql_result'] ?? null;
    $lastSql   = $_SESSION['last_sql'] ?? '';
    unset($_SESSION['sql_result'],$_SESSION['last_sql']);
    // クイッククエリ集
    $quickQueries = [
        'ボランティア一覧（全件）'    => "SELECT v.id,v.title,v.status,v.organizer_id,u.volunteer_name AS organizer,v.meeting_time FROM volunteers v LEFT JOIN users u ON u.id=v.organizer_id ORDER BY v.id",
        'ユーザー一覧'                => "SELECT id,user_id,volunteer_name,role,credit_score,rank,created_at FROM users WHERE deleted_at IS NULL ORDER BY id",
        '参加状況一覧'                => "SELECT p.id,p.volunteer_id,v.title,p.user_id,u.volunteer_name,p.status,p.created_at FROM participants p JOIN volunteers v ON v.id=p.volunteer_id LEFT JOIN users u ON u.id=p.user_id ORDER BY p.id DESC",
        '孤立したボランティア確認'    => "SELECT v.id,v.title,v.organizer_id,v.status FROM volunteers v WHERE NOT EXISTS(SELECT 1 FROM users u WHERE u.id=v.organizer_id) AND v.deleted_at IS NULL",
        '通知一覧（最新20件）'        => "SELECT id,user_id,type,title,is_read,created_at FROM notifications ORDER BY id DESC LIMIT 20",
        'テーブル件数確認'            => "SELECT table_name,table_rows FROM information_schema.tables WHERE table_schema=DATABASE() ORDER BY table_name",
    ];
    ?>
    <div class="card">
      <!-- クイッククエリ -->
      <div style="margin-bottom:14px">
        <div style="font-size:.81rem;color:var(--tsec);margin-bottom:7px;font-weight:600">📋 クイッククエリ</div>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
          <?php foreach($quickQueries as $label=>$q): ?>
          <button class="btn bs" style="font-size:.76rem;padding:4px 10px"
            onclick="document.getElementById('sql-input').value=<?=json_encode($q)?>"><?=h($label)?></button>
          <?php endforeach ?>
        </div>
      </div>
      <!-- SQL入力 -->
      <form method="POST" action="?sec=sql" onsubmit="sqlHistoryAdd()">
        <?= hc($CONFIG) ?>
        <input type="hidden" name="action" value="run_sql">
        <div style="margin-bottom:8px">
          <!-- 履歴ドロップダウン -->
          <div style="display:flex;gap:6px;align-items:center;margin-bottom:6px">
            <select id="sql-history-select" class="fc" style="font-family:monospace;font-size:.83rem;flex:1"
              onchange="if(this.value){document.getElementById('sql-input').value=this.value;this.value=''}">
              <option value="">📜 実行履歴（最新20件）</option>
            </select>
            <button type="button" class="btn bs" style="font-size:.76rem;padding:4px 10px;white-space:nowrap"
              onclick="if(confirm('履歴をすべて削除しますか？')){localStorage.removeItem('sql_history');loadHistory();alert('削除しました');}">🗑 履歴クリア</button>
          </div>
          <textarea id="sql-input" name="sql_query" class="fc" rows="6"
            style="font-family:monospace;font-size:.88rem;letter-spacing:.01em"
            placeholder="SELECT * FROM volunteers;
UPDATE volunteers SET organizer_id=3 WHERE id=1;
SHOW TABLES;"><?=h($lastSql)?></textarea>
        </div>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
          <button type="submit" class="btn bp">▶ 実行</button>
          <button type="button" class="btn bs" onclick="document.getElementById('sql-input').value=''">クリア</button>
          <label style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--tsec);cursor:pointer">
            <input type="checkbox" name="danger_confirm" value="yes" style="accent-color:var(--ng)">
            <span style="color:var(--ng)">⚠ 危険なSQL（DROP/TRUNCATE/DELETE）を実行する</span>
          </label>
        </div>
      </form>
      <script>
      function loadHistory(){
        var h=JSON.parse(localStorage.getItem('sql_history')||'[]');
        var sel=document.getElementById('sql-history-select');
        sel.innerHTML='<option value="">📜 実行履歴（最新20件）</option>';
        h.forEach(function(q,i){
          var opt=document.createElement('option');
          opt.value=q;
          opt.textContent=(i+1)+'. '+q.substring(0,60)+(q.length>60?'...':'');
          sel.appendChild(opt);
        });
      }
      function sqlHistoryAdd(){
        var q=document.getElementById('sql-input').value.trim();
        if(!q)return;
        var h=JSON.parse(localStorage.getItem('sql_history')||'[]');
        h=h.filter(function(x){return x!==q;});// 重複削除
        h.unshift(q);
        h=h.slice(0,20);// 最新20件
        localStorage.setItem('sql_history',JSON.stringify(h));
      }
      // 前回の結果のSQLがあれば履歴に追加
      (function(){
        <?php if($sqlResult&&!empty($sqlResult['sql'])): ?>
        var lastSql=<?=json_encode($sqlResult['sql'])?>;
        if(lastSql){
          var h=JSON.parse(localStorage.getItem('sql_history')||'[]');
          h=h.filter(function(x){return x!==lastSql;});
          h.unshift(lastSql);
          localStorage.setItem('sql_history',JSON.stringify(h.slice(0,20)));
        }
        <?php endif ?>
        loadHistory();
      })();
      </script>
    </div>
    <!-- 実行結果 -->
    <?php if ($sqlResult): ?>
    <div class="card" style="border-color:<?=$sqlResult['ok']?'rgba(76,175,138,.3)':'rgba(224,85,85,.3)'?>">
      <div style="margin-bottom:10px;font-family:monospace;font-size:.82rem;background:var(--bg3);padding:8px 12px;border-radius:6px;color:var(--acc2);word-break:break-all">
        <?=h($sqlResult['sql'])?>
      </div>
      <?php if(!$sqlResult['ok']): ?>
      <div class="alert a-ng"><span>✕</span><?=h($sqlResult['error']??'エラー')?></div>
      <?php elseif($sqlResult['type']==='exec'): ?>
      <div class="alert a-ok"><span>✓</span>実行完了。影響行数: <strong><?=$sqlResult['affected']?></strong> 行</div>
      <?php elseif($sqlResult['type']==='select'): ?>
      <div style="margin-bottom:8px;font-size:.82rem;color:var(--tsec)"><?=$sqlResult['count']?>件取得</div>
      <?php if($sqlResult['rows']): ?>
      <div style="overflow-x:auto;border-radius:8px;border:1px solid var(--border)">
        <table style="width:100%;border-collapse:collapse;font-size:.82rem">
          <thead style="background:var(--bg3)">
            <tr><?php foreach($sqlResult['cols'] as $col): ?>
              <th style="padding:7px 10px;text-align:left;color:var(--tsec);font-size:.71rem;text-transform:uppercase;border-bottom:1px solid var(--border);white-space:nowrap"><?=h($col)?></th>
            <?php endforeach ?></tr>
          </thead>
          <tbody>
            <?php foreach($sqlResult['rows'] as $row): ?>
            <tr style="border-bottom:1px solid var(--border)">
              <?php foreach($row as $val): ?>
              <td style="padding:7px 10px;color:var(--tpri);font-family:monospace;font-size:.82rem;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?=h((string)$val)?>"><?=h((string)($val??'NULL'))?></td>
              <?php endforeach ?>
            </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php else: ?><div style="color:var(--tsec);padding:12px">結果なし（0件）</div><?php endif ?>
      <?php endif ?>
    </div>
    <?php endif ?>
  </section>

  <!-- ─── テーブル修復 ─────────────────────────────────────── -->
  <section class="sec" id="sec-fix">
    <div class="ph"><h2>🔧 データ修復</h2><p>孤立したレコードや不整合を修復します。</p></div>
    <div class="card">
      <div class="ch"><span class="ct">🏥 volunteers テーブルの organizer_id 確認</span></div>
      <?php
      try {
        $pdo3 = dbConnectWith($CONFIG);
        $orphans = $pdo3->query("SELECT v.id,v.title,v.organizer_id,v.status FROM volunteers v WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.id=v.organizer_id) AND v.deleted_at IS NULL")->fetchAll();
        $allVols = $pdo3->query("SELECT v.id,v.title,v.organizer_id,v.status,u.volunteer_name FROM volunteers v LEFT JOIN users u ON u.id=v.organizer_id WHERE v.deleted_at IS NULL ORDER BY v.id")->fetchAll();
        $allUsers = $pdo3->query("SELECT id,volunteer_name,role FROM users WHERE deleted_at IS NULL ORDER BY id")->fetchAll();
      } catch(PDOException $e) { $orphans=[]; $allVols=[]; $allUsers=[]; }
      ?>
      <?php if($orphans): ?>
      <div class="alert" style="background:rgba(224,85,85,.12);border:1px solid rgba(224,85,85,.3);color:#f08080;margin-bottom:16px">
        <span>⚠</span> <strong><?=count($orphans)?>件の孤立したボランティアが見つかりました</strong>（企画者ユーザーが存在しない）
      </div>
      <?php foreach($orphans as $v): ?>
      <div style="background:var(--bg3);border-radius:8px;padding:12px;margin-bottom:10px">
        <div style="margin-bottom:8px">
          <strong><?=h($v['title'])?></strong> (ID:<?=$v['id']?>) — organizer_id: <code><?=$v['organizer_id']?></code>
          <span class="badge b-ng" style="margin-left:6px">ユーザー不存在</span>
        </div>
        <?php if($allUsers): ?>
        <form method="POST" action="?sec=fix"><?= hc($CONFIG) ?>
          <input type="hidden" name="action" value="fix_organizer">
          <input type="hidden" name="vol_id" value="<?=$v['id']?>">
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <span style="font-size:.84rem;color:var(--tsec)">企画者を変更:</span>
            <select name="new_organizer_id" class="fc" style="width:220px;padding:5px 9px;font-size:.84rem">
              <?php foreach($allUsers as $u2): ?>
              <option value="<?=$u2['id']?>"><?=h($u2['volunteer_name'])?> (ID:<?=$u2['id']?>, <?=$u2['role']?>)</option>
              <?php endforeach ?>
            </select>
            <button class="btn bg" style="padding:6px 14px">🔧 修復する</button>
          </div>
        </form>
        <?php endif ?>
      </div>
      <?php endforeach ?>
      <?php else: ?>
      <div class="alert" style="background:rgba(76,175,138,.1);border:1px solid rgba(76,175,138,.3);color:#6de0b4">
        <span>✓</span> 孤立したボランティアはありません
      </div>
      <?php endif ?>
      <div style="margin-top:14px">
        <div class="ct" style="margin-bottom:8px;font-size:.84rem">全ボランティア一覧（<?=count($allVols)?>件）</div>
        <?php if($allVols): ?>
        <div class="table-wrap" style="overflow-x:auto;border-radius:8px;border:1px solid var(--border)">
          <table style="width:100%;border-collapse:collapse;font-size:.84rem">
            <thead style="background:var(--bg3)"><tr>
              <th style="padding:8px 12px;border-bottom:1px solid var(--border)">ID</th>
              <th style="padding:8px 12px;border-bottom:1px solid var(--border)">タイトル</th>
              <th style="padding:8px 12px;border-bottom:1px solid var(--border)">organizer_id</th>
              <th style="padding:8px 12px;border-bottom:1px solid var(--border)">企画者名</th>
              <th style="padding:8px 12px;border-bottom:1px solid var(--border)">状態</th>
            </tr></thead>
            <tbody>
            <?php foreach($allVols as $v): ?>
            <tr style="border-bottom:1px solid var(--border)">
              <td style="padding:8px 12px"><?=$v['id']?></td>
              <td style="padding:8px 12px"><?=h($v['title'])?></td>
              <td style="padding:8px 12px"><code><?=$v['organizer_id']?></code></td>
              <td style="padding:8px 12px">
                <?php if($v['volunteer_name']): ?>
                <span style="color:#6de0b4"><?=h($v['volunteer_name'])?></span>
                <?php else: ?>
                <span style="color:#f08080">⚠ ユーザー不存在</span>
                <?php endif ?>
              </td>
              <td style="padding:8px 12px"><?=h($v['status'])?></td>
            </tr>
            <?php endforeach ?>
            </tbody>
          </table>
        </div>
        <?php endif ?>
      </div>
    </div>
  </section>

  <!-- ─── 危険な操作 ─────────────────────────────────────── -->
  <section class="sec" id="sec-danger">
    <div class="ph"><h2>⚠️ 危険な操作</h2><p>取り消せません。バックアップを取ってから実行してください。</p></div>
    <div class="dz">
      <h3>🗑 全テーブル削除（リセット）</h3>
      <p style="color:var(--tsec);font-size:.85rem;margin-bottom:12px">全テーブルを削除します。DBは残ります。再セットアップが必要になります。</p>
      <form method="POST" onsubmit="return confirm('本当に全テーブルを削除しますか？')"><?= hc($CONFIG) ?>
        <input type="hidden" name="action" value="drop_tables">
        <div style="display:flex;gap:10px;align-items:flex-end">
          <div class="fg" style="margin:0;flex:1">
            <label class="fl">確認のため「DROP」と入力</label>
            <input type="text" name="confirm" class="fc" placeholder="DROP" pattern="DROP" required>
          </div>
          <button type="submit" class="btn bd">全テーブル削除</button>
        </div>
      </form>
    </div>
  </section>

</main>
</div>

<script>
function show(n) {
  document.querySelectorAll('.sec').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('sec-'+n).classList.add('active');
  event.currentTarget.classList.add('active');
  // URLのsecパラメータを更新（ページリロード後も同じセクションを保持）
  const url = new URL(window.location);
  url.searchParams.set('sec', n);
  window.history.replaceState({}, '', url);
}
// ページロード時にsecパラメータに応じてセクションを表示
(function(){
  const sec = new URL(window.location).searchParams.get('sec');
  if (sec && document.getElementById('sec-'+sec)) {
    document.querySelectorAll('.sec').forEach(s=>s.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach(b=>b.classList.remove('active'));
    document.getElementById('sec-'+sec).classList.add('active');
    // 対応するナビボタンをアクティブに
    document.querySelectorAll('.nav-btn').forEach(b=>{
      if(b.getAttribute('onclick') && b.getAttribute('onclick').includes("'"+sec+"'")){
        b.classList.add('active');
      }
    });
  }
})();
</script>
</body>
</html>
<?php

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// DB ヘルパー関数
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
function dbConnectWithout(array $cfg): PDO {
    return new PDO("mysql:host={$cfg['host']};port={$cfg['port']};charset={$cfg['charset']}", $cfg['username'], $cfg['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"]);
}
function dbConnectWith(array $cfg): PDO {
    return new PDO("mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['database']};charset={$cfg['charset']}", $cfg['username'], $cfg['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"]);
}
function dbTestConn(array $cfg): array {
    try { $v = dbConnectWithout($cfg)->query('SELECT VERSION()')->fetchColumn(); return ['ok'=>true,'message'=>"接続成功 — MySQL {$v}"]; }
    catch (PDOException $e) { return ['ok'=>false,'message'=>$e->getMessage()]; }
}
function dbExists(array $cfg): bool {
    try { $db=$cfg['database']; return (bool)dbConnectWithout($cfg)->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME='$db'")->fetch(); }
    catch (PDOException) { return false; }
}
function dbGetTableStatus(array $cfg): array {
    $r = [];
    try { $pdo=dbConnectWith($cfg); foreach ($pdo->query("SHOW TABLE STATUS")->fetchAll() as $t) { $r[]=['name'=>$t['Name'],'engine'=>$t['Engine'],'rows'=>(int)$pdo->query("SELECT COUNT(*) FROM `{$t['Name']}`")->fetchColumn(),'comment'=>$t['Comment']]; } }
    catch (PDOException) {}
    return $r;
}
function dbCreateDatabase(array $cfg): array {
    try { $db=$cfg['database']; dbConnectWithout($cfg)->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); return ['ok'=>true,'message'=>"DB `$db` を作成しました"]; }
    catch (PDOException $e) { return ['ok'=>false,'message'=>$e->getMessage()]; }
}
function dbMigrate(array $cfg, array $tables): array {
    $r = [];
    try { $pdo=dbConnectWith($cfg); $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
        foreach ($tables as $name=>$sql) { try { $pdo->exec($sql); $r[]=['table'=>$name,'ok'=>true,'message'=>'作成/確認済み']; } catch (PDOException $e) { $r[]=['table'=>$name,'ok'=>false,'message'=>$e->getMessage()]; } }
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    } catch (PDOException $e) { return [['table'=>'DB接続','ok'=>false,'message'=>$e->getMessage()]]; }
    return $r;
}
function dbSeed(array $cfg): array {
    $r=[]; $now=date('Y-m-d H:i:s');
    try {
        $pdo=dbConnectWith($cfg);
        try { $pdo->exec("ALTER TABLE roles ADD COLUMN description TEXT NULL AFTER label"); } catch (PDOException) {}
        $ins=0;
        foreach ([['admin','システム管理者'],['organizer','企画者'],['participant','参加者']] as [$n,$l]) {
            $s=$pdo->prepare("INSERT IGNORE INTO roles (name,label,created_at,updated_at) VALUES (?,?,?,?)"); $s->execute([$n,$l,$now,$now]); $ins+=$s->rowCount();
        }
        $r[]=['item'=>'ロール','ok'=>true,'message'=>"{$ins}件挿入"];
        $ap=$cfg['admin_password']??'admin1234'; $h=password_hash($ap,PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (user_id,volunteer_name,name,password_hash,role,credit_score,rank,is_active,created_at,updated_at) VALUES ('admin001','システム管理者','管理者',?,'admin',500,'レジェンド',1,?,?) ON DUPLICATE KEY UPDATE updated_at=?")->execute([$h,$now,$now,$now]);
        $r[]=['item'=>'管理者','ok'=>true,'message'=>"admin001 / {$ap}"];
        $h2=password_hash('pass1234',PASSWORD_BCRYPT);
        $s=$pdo->prepare("INSERT IGNORE INTO users (user_id,volunteer_name,name,password_hash,role,credit_score,rank,is_active,created_at,updated_at) VALUES ('orga001','ねこ太郎','田中太郎',?,'organizer',150,'エキスパート',1,?,?)"); $s->execute([$h2,$now,$now]);
        if ($s->rowCount()) $r[]=['item'=>'サンプル企画者','ok'=>true,'message'=>'orga001 / pass1234'];
    } catch (PDOException $e) { $r[]=['item'=>'エラー','ok'=>false,'message'=>$e->getMessage()]; }
    return $r;
}
function dbDropTables(array $cfg, array $tableNames): array {
    $r=[];
    try { $pdo=dbConnectWith($cfg); $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
        foreach (array_reverse($tableNames) as $n) { $pdo->exec("DROP TABLE IF EXISTS `$n`"); $r[]=['table'=>$n,'ok'=>true,'message'=>'削除しました']; }
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    } catch (PDOException $e) { $r[]=['table'=>'エラー','ok'=>false,'message'=>$e->getMessage()]; }
    return $r;
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// APIサーバー生成
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
function generateApiServer(array $cfg, string $filename='api.php'): array {
    $host     = addslashes($cfg['host']);
    $port     = (int)$cfg['port'];
    $database = addslashes($cfg['database']);
    $username = addslashes($cfg['username']);
    $password = addslashes($cfg['password']);
    $charset  = addslashes($cfg['charset']);
    $secret   = addslashes($cfg['token_secret']);
    $ttl      = (int)$cfg['token_ttl'];

    // api.php の中身をここで組み立てる
    // 設定値だけ変数で埋め込み、残りは nowdoc で静的に記述
    $config_block = <<<PHP
<?php
/**
 * れいわCats — REST APIサーバー
 * このファイルは admin.php から自動生成されました。
 * 生成日時: {$cfg['_generated_at']}
 *
 * アクセス例:
 *   POST api.php/login
 *   GET  api.php/volunteers
 *   GET  api.php/volunteers/1
 */

// ── 設定 ─────────────────────────────────────────────────────
\$CFG = [
    'host'         => '{$host}',
    'port'         => {$port},
    'database'     => '{$database}',
    'username'     => '{$username}',
    'password'     => '{$password}',
    'charset'      => '{$charset}',
    'token_secret' => '{$secret}',
    'token_ttl'    => {$ttl},
];

PHP;

    $logic_block = <<<'APIEOF'
// ── CORS ──────────────────────────────────────────────────────
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// ── DB接続 ────────────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    global $CFG;
    $pdo = new PDO(
        "mysql:host={$CFG['host']};port={$CFG['port']};dbname={$CFG['database']};charset={$CFG['charset']}",
        $CFG['username'], $CFG['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    return $pdo;
}

// ── レスポンス ────────────────────────────────────────────────
function ok($data, int $code = 200): never {
    http_response_code($code);
    echo json_encode(['status' => 'success', 'data' => $data, 'error' => null], JSON_UNESCAPED_UNICODE);
    exit;
}
function err(string $msg, int $code = 400): never {
    http_response_code($code);
    echo json_encode(['status' => 'error', 'data' => null, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}
function n(): string { return date('Y-m-d H:i:s'); }

// ── トークン（HMAC-SHA256、外部ライブラリ不要） ────────────────
function makeToken(array $payload): string {
    global $CFG;
    $h = rtrim(base64_encode('{"alg":"HS256"}'), '=');
    $b = rtrim(base64_encode(json_encode($payload)), '=');
    $s = rtrim(base64_encode(hash_hmac('sha256', "$h.$b", $CFG['token_secret'], true)), '=');
    return "$h.$b.$s";
}
function readToken(): ?array {
    global $CFG;
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!str_starts_with($auth, 'Bearer ')) return null;
    $parts = explode('.', substr($auth, 7));
    if (count($parts) !== 3) return null;
    [$h, $b, $s] = $parts;
    $exp = rtrim(base64_encode(hash_hmac('sha256', "$h.$b", $CFG['token_secret'], true)), '=');
    if (!hash_equals($exp, $s)) return null;
    $p = json_decode(base64_decode($b . str_repeat('=', strlen($b) % 4)), true);
    return ($p && ($p['exp'] ?? 0) > time()) ? $p : null;
}
function auth(): array {
    $p = readToken();
    if (!$p) err('認証が必要です（Authorization: Bearer <token>）', 401);
    return $p;
}
function role(array $a, string ...$roles): void {
    if (!in_array($a['role'], $roles)) err('権限がありません', 403);
}
function rank(int $s): string {
    foreach ([[500,'レジェンド'],[300,'グランドマスター'],[200,'マスター'],[150,'エキスパート'],[100,'レギュラー'],[50,'チャレンジャー']] as [$m,$r]) {
        if ($s >= $m) return $r;
    }
    return 'ビギナー';
}

// ── ルーティング ──────────────────────────────────────────────
$M    = $_SERVER['REQUEST_METHOD'];
$path = '/' . trim($_SERVER['PATH_INFO'] ?? ($_GET['_url'] ?? '/'), '/');
$B    = json_decode(file_get_contents('php://input'), true) ?? [];

// ═══════════════════════════════════════════════════════
// POST /login
// ═══════════════════════════════════════════════════════
if ($M === 'POST' && $path === '/login') {
    $uid  = trim($B['user_id'] ?? '');
    $pass = $B['password'] ?? '';
    if (!$uid || !$pass) err('user_id と password は必須です', 422);
    $s = db()->prepare("SELECT * FROM users WHERE user_id=? AND deleted_at IS NULL");
    $s->execute([$uid]); $u = $s->fetch();
    if (!$u || !$u['is_active'] || !password_verify($pass, $u['password_hash'])) {
        err('ユーザーIDまたはパスワードが正しくありません', 401);
    }
    db()->prepare("UPDATE users SET last_login_at=?,updated_at=? WHERE id=?")->execute([n(),n(),$u['id']]);
    global $CFG;
    $token = makeToken(['id'=>$u['id'],'user_id'=>$u['user_id'],'role'=>$u['role'],'exp'=>time()+(int)$CFG['token_ttl']]);
    ok(['token'=>$token,'token_type'=>'Bearer','expires_in'=>(int)$CFG['token_ttl'],'user'=>['id'=>(int)$u['id'],'user_id'=>$u['user_id'],'volunteer_name'=>$u['volunteer_name'],'role'=>$u['role'],'credit_score'=>(int)$u['credit_score'],'rank'=>$u['rank']]]);
}

// ═══════════════════════════════════════════════════════
// POST /register
// ═══════════════════════════════════════════════════════
if ($M === 'POST' && $path === '/register') {
    $vname = trim($B['volunteer_name'] ?? '');
    $name  = trim($B['name'] ?? '');
    $pass  = $B['password'] ?? '';
    $role  = in_array($B['role']??'', ['organizer','participant']) ? $B['role'] : 'participant';
    $email = trim($B['email'] ?? '') ?: null;
    if (!$vname) err('volunteer_name は必須です', 422);
    if (!$name)  err('name は必須です', 422);
    if (strlen($pass) < 8) err('パスワードは8文字以上にしてください', 422);
    $ck = db()->prepare("SELECT COUNT(*) FROM users WHERE volunteer_name=?"); $ck->execute([$vname]);
    if ((int)$ck->fetchColumn() > 0) err('このボランティア名はすでに使用されています', 422);
    do { $uid='u'.bin2hex(random_bytes(4)); $c=db()->prepare("SELECT COUNT(*) FROM users WHERE user_id=?"); $c->execute([$uid]); } while ((int)$c->fetchColumn() > 0);
    $s = db()->prepare("INSERT INTO users (user_id,volunteer_name,name,password_hash,role,email,credit_score,rank,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,100,'ビギナー',1,?,?)");
    $s->execute([$uid,$vname,$name,password_hash($pass,PASSWORD_BCRYPT),$role,$email,n(),n()]);
    $row = db()->prepare("SELECT id,user_id,volunteer_name,role,credit_score,rank FROM users WHERE id=?");
    $row->execute([(int)db()->lastInsertId()]); ok($row->fetch(), 201);
}

// ═══════════════════════════════════════════════════════
// GET /me
// ═══════════════════════════════════════════════════════
if ($M === 'GET' && $path === '/me') {
    $a = auth();
    $s = db()->prepare("SELECT id,user_id,volunteer_name,name,role,credit_score,rank,email,last_login_at FROM users WHERE id=?");
    $s->execute([$a['id']]); $u=$s->fetch(); if (!$u) err('ユーザーが見つかりません',404); ok($u);
}

// ═══════════════════════════════════════════════════════
// GET /volunteers
// ═══════════════════════════════════════════════════════
if ($M === 'GET' && $path === '/volunteers') {
    $w=['v.deleted_at IS NULL']; $b=[];
    if (!empty($_GET['status']))   { $w[]='v.status=?';   $b[]=$_GET['status']; }
    if (!empty($_GET['area']))     { $w[]='v.area=?';     $b[]=$_GET['area']; }
    if (!empty($_GET['category'])) { $w[]='v.category=?'; $b[]=$_GET['category']; }
    if (!empty($_GET['keyword']))  { $w[]='(v.title LIKE ? OR v.description LIKE ? OR v.meeting_place LIKE ?)'; $kw='%'.$_GET['keyword'].'%'; array_push($b,$kw,$kw,$kw); }
    $page=max(1,(int)($_GET['page']??1)); $per=15; $off=($page-1)*$per; $wh=implode(' AND ',$w);
    $cnt=db()->prepare("SELECT COUNT(*) FROM volunteers v WHERE $wh"); $cnt->execute($b); $total=(int)$cnt->fetchColumn();
    $s=db()->prepare("SELECT v.*,u.volunteer_name AS organizer_name,(SELECT COUNT(*) FROM participants p WHERE p.volunteer_id=v.id AND p.status='confirmed') AS confirmed_count FROM volunteers v JOIN users u ON u.id=v.organizer_id WHERE $wh ORDER BY v.meeting_time ASC LIMIT $per OFFSET $off");
    $s->execute($b); $rows=$s->fetchAll();
    foreach ($rows as &$r) $r['remaining_capacity']=max(0,(int)$r['capacity']-(int)$r['confirmed_count']);
    ok(['data'=>$rows,'total'=>$total,'page'=>$page,'per_page'=>$per,'last_page'=>max(1,(int)ceil($total/$per))]);
}

// ═══════════════════════════════════════════════════════
// GET /volunteers/{id}
// ═══════════════════════════════════════════════════════
if ($M === 'GET' && preg_match('#^/volunteers/(\d+)$#', $path, $m)) {
    $s=db()->prepare("SELECT v.*,u.volunteer_name AS organizer_name,(SELECT COUNT(*) FROM participants p WHERE p.volunteer_id=v.id AND p.status='confirmed') AS confirmed_count FROM volunteers v JOIN users u ON u.id=v.organizer_id WHERE v.id=? AND v.deleted_at IS NULL");
    $s->execute([$m[1]]); $v=$s->fetch(); if (!$v) err('活動が見つかりません',404);
    $v['remaining_capacity']=max(0,(int)$v['capacity']-(int)$v['confirmed_count']);
    $ps=db()->prepare("SELECT p.id,p.display_name,p.status,p.created_at,u.volunteer_name,u.rank FROM participants p JOIN users u ON u.id=p.user_id WHERE p.volunteer_id=? AND p.status='confirmed'");
    $ps->execute([$m[1]]); $v['participants']=$ps->fetchAll(); ok($v);
}

// ═══════════════════════════════════════════════════════
// POST /volunteers
// ═══════════════════════════════════════════════════════
if ($M === 'POST' && $path === '/volunteers') {
    $a=auth(); role($a,'admin','organizer');
    $title=trim($B['title']??''); $desc=trim($B['description']??''); $time=$B['meeting_time']??''; $place=trim($B['meeting_place']??''); $cap=max(1,(int)($B['capacity']??10));
    if (!$title) err('title は必須です',422); if (!$desc) err('description は必須です',422);
    if (!$time)  err('meeting_time は必須です',422); if (!$place) err('meeting_place は必須です',422);
    $s=db()->prepare("INSERT INTO volunteers (title,description,meeting_time,meeting_place,nearest_station,capacity,organizer_id,status,area,category,min_credit_score,created_at,updated_at) VALUES (?,?,?,?,?,?,?,'open',?,?,0,?,?)");
    $s->execute([$title,$desc,$time,$place,$B['nearest_station']??null,$cap,$a['id'],$B['area']??null,$B['category']??null,n(),n()]);
    $id=(int)db()->lastInsertId(); $row=db()->prepare("SELECT * FROM volunteers WHERE id=?"); $row->execute([$id]); ok($row->fetch(),201);
}

// ═══════════════════════════════════════════════════════
// PUT /volunteers/{id}
// ═══════════════════════════════════════════════════════
if ($M === 'PUT' && preg_match('#^/volunteers/(\d+)$#', $path, $m)) {
    $a=auth();
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL"); $vs->execute([$m[1]]); $v=$vs->fetch(); if (!$v) err('活動が見つかりません',404);
    if ($a['role']!=='admin'&&(int)$v['organizer_id']!==(int)$a['id']) err('権限がありません',403);
    $sets=[];$binds=[];
    foreach (['title','description','meeting_time','meeting_place','nearest_station','capacity','status','area','category','min_credit_score'] as $f) {
        if (array_key_exists($f,$B)){$sets[]="$f=?";$binds[]=$B[$f];}
    }
    if (!$sets) err('更新する項目がありません',422);
    $binds[]=n(); $binds[]=$m[1];
    db()->prepare("UPDATE volunteers SET ".implode(',',$sets).",updated_at=? WHERE id=?")->execute($binds);
    $row=db()->prepare("SELECT * FROM volunteers WHERE id=?"); $row->execute([$m[1]]); ok($row->fetch());
}

// ═══════════════════════════════════════════════════════
// DELETE /volunteers/{id}
// ═══════════════════════════════════════════════════════
if ($M === 'DELETE' && preg_match('#^/volunteers/(\d+)$#', $path, $m)) {
    $a=auth();
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL"); $vs->execute([$m[1]]); $v=$vs->fetch(); if (!$v) err('活動が見つかりません',404);
    if ($a['role']!=='admin'&&(int)$v['organizer_id']!==(int)$a['id']) err('権限がありません',403);
    db()->prepare("UPDATE volunteers SET deleted_at=?,updated_at=? WHERE id=?")->execute([n(),n(),$m[1]]); ok(['message'=>'削除しました']);
}

// ═══════════════════════════════════════════════════════
// POST /participants/join
// ═══════════════════════════════════════════════════════
if ($M === 'POST' && $path === '/participants/join') {
    $a=auth(); $vid=(int)($B['volunteer_id']??0); if (!$vid) err('volunteer_id は必須です',422);
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL"); $vs->execute([$vid]); $v=$vs->fetch(); if (!$v) err('活動が見つかりません',404);
    if ($v['status']!=='open') err('この活動は参加受付していません',409);
    $cs=db()->prepare("SELECT COUNT(*) FROM participants WHERE volunteer_id=? AND status='confirmed'"); $cs->execute([$vid]);
    if ((int)$cs->fetchColumn()>=(int)$v['capacity']) err('満員です',409);
    $us=db()->prepare("SELECT * FROM users WHERE id=?"); $us->execute([$a['id']]); $u=$us->fetch();
    if ((int)$u['credit_score']<(int)$v['min_credit_score']) err("信用スコアが不足しています（必要:{$v['min_credit_score']}pt）",409);
    $ex=db()->prepare("SELECT * FROM participants WHERE volunteer_id=? AND user_id=?"); $ex->execute([$vid,$a['id']]); $existing=$ex->fetch();
    if ($existing){if($existing['status']==='confirmed')err('すでに参加登録済みです',409);db()->prepare("UPDATE participants SET status='confirmed',updated_at=? WHERE id=?")->execute([n(),$existing['id']]);$pid=(int)$existing['id'];}
    else{$s=db()->prepare("INSERT INTO participants (volunteer_id,user_id,display_name,status,created_at,updated_at) VALUES (?,?,?,'confirmed',?,?)");$s->execute([$vid,$a['id'],$u['volunteer_name'],n(),n()]);$pid=(int)db()->lastInsertId();}
    $ns=(int)$u['credit_score']+5; $nr=rank($ns);
    db()->prepare("UPDATE users SET credit_score=?,rank=?,updated_at=? WHERE id=?")->execute([$ns,$nr,n(),$a['id']]);
    db()->prepare("INSERT INTO credit_score_logs (user_id,score_change,score_after,reason,related_type,related_id,created_at) VALUES (?,5,?,'活動参加登録','volunteers',?,?)")->execute([$a['id'],$ns,$vid,n()]);
    $nc=db()->prepare("SELECT COUNT(*) FROM participants WHERE volunteer_id=? AND status='confirmed'"); $nc->execute([$vid]);
    if((int)$nc->fetchColumn()>=(int)$v['capacity'])db()->prepare("UPDATE volunteers SET status='closed',updated_at=? WHERE id=?")->execute([n(),$vid]);
    $row=db()->prepare("SELECT * FROM participants WHERE id=?"); $row->execute([$pid]); ok($row->fetch(),201);
}

// ═══════════════════════════════════════════════════════
// DELETE /participants/leave
// ═══════════════════════════════════════════════════════
if ($M === 'DELETE' && $path === '/participants/leave') {
    $a=auth(); $vid=(int)($B['volunteer_id']??0); if (!$vid) err('volunteer_id は必須です',422);
    $ps=db()->prepare("SELECT * FROM participants WHERE volunteer_id=? AND user_id=? AND status='confirmed'"); $ps->execute([$vid,$a['id']]); $p=$ps->fetch(); if (!$p) err('参加登録が見つかりません',404);
    db()->prepare("UPDATE participants SET status='cancelled',updated_at=? WHERE id=?")->execute([n(),$p['id']]);
    $us=db()->prepare("SELECT * FROM users WHERE id=?"); $us->execute([$a['id']]); $u=$us->fetch();
    $ns=max(0,(int)$u['credit_score']-10); $nr=rank($ns);
    db()->prepare("UPDATE users SET credit_score=?,rank=?,updated_at=? WHERE id=?")->execute([$ns,$nr,n(),$a['id']]);
    db()->prepare("INSERT INTO credit_score_logs (user_id,score_change,score_after,reason,related_type,related_id,created_at) VALUES (?,-10,?,'活動キャンセル','volunteers',?,?)")->execute([$a['id'],$ns,$vid,n()]);
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=?"); $vs->execute([$vid]); $v=$vs->fetch();
    if ($v&&$v['status']==='closed')db()->prepare("UPDATE volunteers SET status='open',updated_at=? WHERE id=?")->execute([n(),$vid]);
    ok(['message'=>'キャンセルしました']);
}

// ═══════════════════════════════════════════════════════
// 404
// ═══════════════════════════════════════════════════════
err("エンドポイントが見つかりません: [{$M}] {$path}", 404);
APIEOF;

    $cfg['_generated_at'] = date('Y-m-d H:i:s');
    $code = $config_block . $logic_block;

    $path = __DIR__ . '/' . $filename;
    if (file_put_contents($path, $code) !== false) {
        return ['ok' => true, 'message' => "{$filename} を生成しました（".strlen($code)."バイト）"];
    }
    return ['ok' => false, 'message' => "{$filename} の書き込みに失敗しました（ディレクトリの書き込み権限を確認してください）"];
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// クライアントアプリ生成
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// クライアントアプリ生成
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// クライアントアプリ生成（ロール別・ピンクテーマ・猫アイコン）
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
// クライアントアプリ生成
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
function generateClientApp(array $cfg, string $filename='client.php'): array {
    $host=addslashes($cfg['host']);$port=(int)$cfg['port'];$database=addslashes($cfg['database']);
    $username=addslashes($cfg['username']);$password=addslashes($cfg['password']);
    $charset=addslashes($cfg['charset']);$generated=date('Y-m-d H:i:s');
    $config_block=<<<PHP
<?php
date_default_timezone_set('Asia/Tokyo');
session_name('reiwa_client');  // admin.phpのセッションと分離
/**
 * れいわCats — クライアントアプリ 生成日時: {$generated}
 */
// 環境変数が設定されていればそちらを優先（クラウド環境向け）
\$CFG=[
    'host'     => getenv('DB_HOST')     ?: '{$host}',
    'port'     => (int)(getenv('DB_PORT') ?: {$port}),
    'database' => getenv('DB_NAME')     ?: '{$database}',
    'username' => getenv('DB_USER')     ?: '{$username}',
    'password' => getenv('DB_PASS')     ?: '{$password}',
    'charset'  => 'utf8mb4',
];
PHP;
    $app=<<<'APP'

// ─── DB ──────────────────────────────────────────────────────────
function db():PDO{static $p=null;if($p)return $p;global $CFG;
  $p=new PDO("mysql:host={$CFG['host']};port={$CFG['port']};dbname={$CFG['database']};charset={$CFG['charset']}",$CFG['username'],$CFG['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  // テーブル自動作成（初回アクセス時にDBテーブルを保証）
  try{
    $p->exec("CREATE TABLE IF NOT EXISTS `messages` (`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,`volunteer_id` BIGINT UNSIGNED NOT NULL,`user_id` BIGINT UNSIGNED NOT NULL,`body` TEXT NOT NULL,`created_at` DATETIME NOT NULL,INDEX idx_v (volunteer_id,created_at),CONSTRAINT fk_mv FOREIGN KEY (volunteer_id) REFERENCES volunteers(id) ON DELETE CASCADE,CONSTRAINT fk_mu FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $p->exec("CREATE TABLE IF NOT EXISTS `user_connections` (`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,`user_id` BIGINT UNSIGNED NOT NULL,`connected_user_id` BIGINT UNSIGNED NOT NULL,`nickname` VARCHAR(50) NULL,`note` TEXT NULL,`is_favorite` TINYINT(1) NOT NULL DEFAULT 0,`first_met_vol_id` BIGINT UNSIGNED NULL,`created_at` DATETIME NOT NULL,`updated_at` DATETIME NOT NULL,UNIQUE KEY uniq_conn (user_id,connected_user_id),CONSTRAINT fk_conu1 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_conu2 FOREIGN KEY (connected_user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }catch(PDOException $e){}
  // notificationsテーブル自動作成
  try{$p->exec("CREATE TABLE IF NOT EXISTS `notifications` (`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,`user_id` BIGINT UNSIGNED NOT NULL,`type` VARCHAR(50) NOT NULL,`title` VARCHAR(200) NOT NULL,`body` TEXT NULL,`related_type` VARCHAR(50) NULL,`related_id` BIGINT UNSIGNED NULL,`is_read` TINYINT(1) NOT NULL DEFAULT 0,`created_at` DATETIME NOT NULL,INDEX idx_user_read (user_id,is_read),CONSTRAINT fk_notif_u FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");}catch(PDOException $e){}
  return $p;}

// ─── ヘルパー ─────────────────────────────────────────────────────
function h(string $s):string{return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
function now():string{return date('Y-m-d H:i:s');}
function me():?array{return $_SESSION['user']??null;}
function isLogin():bool{return!empty($_SESSION['user']);}
function role():string{return me()['role']??'';}
function isOrg():bool{return in_array(role(),['organizer','admin']);}
function isAdmin():bool{return role()==='admin';}
function url(string $p=''):string{return $_SERVER['SCRIPT_NAME'].($p?'?p='.$p:'');}
function redirect(string $u):never{header("Location: $u");exit;}
function back():never{redirect($_SERVER['HTTP_REFERER']??url());}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verifyCsrf():void{if(($_POST['_csrf']??'')!==($_SESSION['csrf']??'')){flash('error','不正なリクエストです');back();}}
function flash(string $t,string $m):void{$_SESSION['flash'][$t]=$m;}
function getFlash():array{$f=$_SESSION['flash']??[];unset($_SESSION['flash']);return $f;}
function requireLogin():void{if(!isLogin()){flash('error','ログインが必要です');redirect(url('login'));}}
function refreshUser():void{if(!isLogin())return;$s=db()->prepare("SELECT * FROM users WHERE id=?");$s->execute([me()['id']]);$u=$s->fetch();if($u)$_SESSION['user']=$u;}
function homeUrl():string{return url('home');}
function rankBadge(int $s):string{foreach([[500,'🏆'],[300,'💫'],[200,'🌟'],[150,'⭐'],[100,'🐾'],[50,'🐈']]as[$m,$b]){if($s>=$m)return $b;}return'🐱';}
function computeRank(int $s):string{foreach([[500,'レジェンド'],[300,'グランドマスター'],[200,'マスター'],[150,'エキスパート'],[100,'レギュラー'],[50,'チャレンジャー']]as[$m,$r]){if($s>=$m)return$r;}return'ビギナー';}
function sendNotif(int $uid,string $type,string $title,string $body,string $rt='',int $rid=0):void{
  try{db()->prepare("INSERT INTO notifications (user_id,type,title,body,related_type,related_id,is_read,created_at) VALUES (?,?,?,?,?,?,0,?)")->execute([$uid,$type,$title,$body,$rt,$rid,now()]);}catch(Exception $e){}}
function sendUpcomingReminders(int $uid):void{
  try{
    $now=now();$tomorrow=date('Y-m-d H:i:s',strtotime('+25 hours'));$threedays=date('Y-m-d H:i:s',strtotime('+73 hours'));
    // 24時間以内・3日以内の参加確定活動を検索
    $s=db()->prepare("SELECT p.id AS pid,v.title,v.meeting_time,v.id AS vid FROM participants p JOIN volunteers v ON v.id=p.volunteer_id WHERE p.user_id=? AND p.status='confirmed' AND v.meeting_time BETWEEN ? AND ? AND v.deleted_at IS NULL ORDER BY v.meeting_time ASC LIMIT 5");
    $s->execute([$uid,$now,$threedays]);$upcoming=$s->fetchAll();
    foreach($upcoming as $vol){
      $mt=strtotime($vol['meeting_time']);$diff=$mt-time();
      if($diff<=86400){// 24時間以内
        $alreadySent=db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND type='reminder_1d' AND related_id=? AND created_at > DATE_SUB(NOW(),INTERVAL 20 HOUR)");
        $alreadySent->execute([$uid,$vol['vid']]);
        if((int)$alreadySent->fetchColumn()===0){
          sendNotif($uid,'reminder_1d','⏰ 明日はボランティア活動があります！',
            "「{$vol['title']}」の開催まで24時間を切りました！
📅 ".date('Y年m月d日 H:i',strtotime($vol['meeting_time']))."
忘れずに準備しましょう🐾",'volunteers',$vol['vid']);
        }
      }elseif($diff<=259200){// 3日以内
        $alreadySent=db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND type='reminder_3d' AND related_id=? AND created_at > DATE_SUB(NOW(),INTERVAL 60 HOUR)");
        $alreadySent->execute([$uid,$vol['vid']]);
        if((int)$alreadySent->fetchColumn()===0){
          sendNotif($uid,'reminder_3d','🗓 もうすぐボランティア活動があります',
            "「{$vol['title']}」の開催まであと".ceil($diff/86400)."日です！
📅 ".date('Y年m月d日 H:i',strtotime($vol['meeting_time'])),'volunteers',$vol['vid']);
        }
      }
    }
  }catch(PDOException $e){}
}

function unreadCount():int{if(!isLogin())return 0;try{$s=db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");$s->execute([me()['id']]);return(int)$s->fetchColumn();}catch(Exception $e){return 0;}}
// 自分の参加状態を取得
function myParticipation(int $vid):?array{if(!isLogin())return null;$s=db()->prepare("SELECT * FROM participants WHERE volunteer_id=? AND user_id=? ORDER BY created_at DESC LIMIT 1");$s->execute([$vid,me()['id']]);return $s->fetch()?:null;}

session_name('reiwa_client');  // admin.phpのセッションと分離
session_start();

// ── キャッシュ無効化 ──────────────────────────────────
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
$page=$_GET['p']??'';
$method=$_SERVER['REQUEST_METHOD'];
if($page===''){redirect(isLogin()?homeUrl():url('login'));}

// ════════════════════════════════════════════════════════════
// POST アクション処理
// ════════════════════════════════════════════════════════════
if($method==='POST'){
  verifyCsrf();$act=$_POST['_action']??'';

  if($act==='login'){
    $uid=trim($_POST['user_id']??'');$pass=$_POST['password']??'';
    $s=db()->prepare("SELECT * FROM users WHERE (user_id=? OR volunteer_name=?) AND deleted_at IS NULL");$s->execute([$uid,$uid]);$u=$s->fetch();
    if(!$u||!$u['is_active']||!password_verify($pass,$u['password_hash'])){flash('error','IDまたはパスワードが正しくありません');redirect(url('login'));}
    session_regenerate_id(true);$_SESSION['user']=$u;
    db()->prepare("UPDATE users SET last_login_at=?,updated_at=? WHERE id=?")->execute([now(),now(),$u['id']]);
    // ログイン時にリマインダー通知を自動チェック・送信
    sendUpcomingReminders((int)$u['id']);
    flash('success',"ようこそ、{$u['volunteer_name']}さん！");redirect(homeUrl());
  }

  if($act==='logout'){session_destroy();redirect(url('login'));}

  if($act==='register'){
    $vname=trim($_POST['volunteer_name']??'');$name=trim($_POST['name']??'');$pass=$_POST['password']??'';$pass2=$_POST['password2']??'';
    if(!$vname||!$pass){flash('error','ニックネームとパスワードは必須です');redirect(url('register'));}
    if(strlen($pass)<8){flash('error','パスワードは8文字以上');redirect(url('register'));}
    if($pass!==$pass2){flash('error','パスワードが一致しません');redirect(url('register'));}
    $ck=db()->prepare("SELECT COUNT(*) FROM users WHERE volunteer_name=?");$ck->execute([$vname]);
    if((int)$ck->fetchColumn()>0){flash('error','このボランティア名はすでに使われています');redirect(url('register'));}
    do{$uid='u'.bin2hex(random_bytes(4));$c=db()->prepare("SELECT COUNT(*) FROM users WHERE user_id=?");$c->execute([$uid]);}while((int)$c->fetchColumn()>0);
    $s=db()->prepare("INSERT INTO users (user_id,volunteer_name,name,password_hash,role,credit_score,rank,is_active,created_at,updated_at) VALUES (?,?,?,?,'participant',100,'ビギナー',1,?,?)");
    $nameVal=$name?:$vname;
    $s->execute([$uid,$vname,$nameVal,password_hash($pass,PASSWORD_BCRYPT),now(),now()]);
    $nu=db()->prepare("SELECT * FROM users WHERE id=?");$nu->execute([(int)db()->lastInsertId()]);
    session_regenerate_id(true);$_SESSION['user']=$nu->fetch();
    flash('success',"登録完了！ようこそ、{$vname}さん！");redirect(homeUrl());
  }

  if($act==='join'){
    requireLogin();
    refreshUser();
    if(!me()){flash('error','セッションが無効です。再ログインしてください。');session_destroy();redirect(url('login'));}
    $vid=(int)($_POST['vid']??0);
    try{
      $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL");$vs->execute([$vid]);$v=$vs->fetch();
      if(!$v){flash('error','活動が見つかりません');back();}
      if(!in_array($v['status'],['open','closed'])){flash('error','現在参加受付していません');back();}
      $u=me();
      if((int)$u['credit_score']<(int)$v['min_credit_score']){flash('error',"信用スコアが不足しています（必要:{$v['min_credit_score']}pt）");back();}
      // 既存の申請チェック
      $ex=db()->prepare("SELECT * FROM participants WHERE volunteer_id=? AND user_id=? ORDER BY created_at DESC LIMIT 1");$ex->execute([$vid,$u['id']]);$existing=$ex->fetch();
      if($existing&&in_array($existing['status'],['pending','confirmed'])){flash('error','すでに申請中または参加確定済みです');back();}
      if($existing){
        db()->prepare("UPDATE participants SET status='pending',updated_at=? WHERE id=?")->execute([now(),$existing['id']]);
      }else{
        db()->prepare("INSERT INTO participants (volunteer_id,user_id,display_name,status,created_at,updated_at) VALUES (?,?,?,'pending',?,?)")->execute([$vid,$u['id'],$u['volunteer_name'],now(),now()]);
      }
      sendNotif((int)$v['organizer_id'],'join_request','📩 参加申請が届きました',"{$u['volunteer_name']}さんが「{$v['title']}」への参加を申請しました。",'volunteers',$vid);
      flash('success','参加申請を送りました！企画者の承認をお待ちください。');
    }catch(Exception $e){flash('error','エラー: '.$e->getMessage());}
    back();
  }

  if($act==='approve_join'){
    requireLogin();$pid=(int)($_POST['pid']??0);
    $ps=db()->prepare("SELECT p.*,u.volunteer_name,u.credit_score,v.title,v.organizer_id,v.capacity FROM participants p JOIN users u ON u.id=p.user_id JOIN volunteers v ON v.id=p.volunteer_id WHERE p.id=?");$ps->execute([$pid]);$p=$ps->fetch();
    if(!$p||(!isAdmin()&&(int)$p['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');back();}
    $now2=now();
    db()->prepare("UPDATE participants SET status='confirmed',updated_at=? WHERE id=?")->execute([$now2,$pid]);
    $ns=(int)$p['credit_score']+5;$nr=computeRank($ns);
    db()->prepare("UPDATE users SET credit_score=?,rank=?,updated_at=? WHERE id=?")->execute([$ns,$nr,$now2,$p['user_id']]);
    db()->prepare("INSERT INTO credit_score_logs (user_id,score_change,score_after,reason,related_type,related_id,created_at) VALUES (?,5,?,'参加承認','volunteers',?,?)")->execute([$p['user_id'],$ns,$p['volunteer_id'],$now2]);
    $cnt=db()->prepare("SELECT COUNT(*) FROM participants WHERE volunteer_id=? AND status='confirmed'");$cnt->execute([$p['volunteer_id']]);
    if((int)$cnt->fetchColumn()>=(int)$p['capacity'])db()->prepare("UPDATE volunteers SET status='closed',updated_at=? WHERE id=?")->execute([$now2,$p['volunteer_id']]);
    sendNotif($p['user_id'],'join_approved','✅ 参加申請が承認されました',"「{$p['title']}」への参加が承認されました！信用スコアが5pt増加しました。",'volunteers',$p['volunteer_id']);
    flash('success',"{$p['volunteer_name']}さんの参加を承認しました");back();
  }

  if($act==='reject_join'){
    requireLogin();$pid=(int)($_POST['pid']??0);$note=trim($_POST['note']??'');
    $ps=db()->prepare("SELECT p.*,u.volunteer_name,v.title,v.organizer_id FROM participants p JOIN users u ON u.id=p.user_id JOIN volunteers v ON v.id=p.volunteer_id WHERE p.id=?");$ps->execute([$pid]);$p=$ps->fetch();
    if(!$p||(!isAdmin()&&(int)$p['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');back();}
    db()->prepare("UPDATE participants SET status='rejected',updated_at=? WHERE id=?")->execute([now(),$pid]);
    sendNotif($p['user_id'],'join_rejected','❌ 参加申請が却下されました',"「{$p['title']}」への参加申請が却下されました。".($note?"理由：{$note}":''),'volunteers',$p['volunteer_id']);
    flash('success',"{$p['volunteer_name']}さんの申請を却下しました");back();
  }

  if($act==='leave'){
    requireLogin();$vid=(int)($_POST['vid']??0);
    $ps=db()->prepare("SELECT * FROM participants WHERE volunteer_id=? AND user_id=? AND status IN('pending','confirmed') ORDER BY created_at DESC LIMIT 1");$ps->execute([$vid,me()['id']]);$p=$ps->fetch();
    if(!$p){flash('error','申請が見つかりません');back();}
    db()->prepare("UPDATE participants SET status='cancelled',updated_at=? WHERE id=?")->execute([now(),$p['id']]);
    if($p['status']==='confirmed'){
      $u=me();$ns=max(0,(int)$u['credit_score']-10);$nr=computeRank($ns);
      db()->prepare("UPDATE users SET credit_score=?,rank=?,updated_at=? WHERE id=?")->execute([$ns,$nr,now(),$u['id']]);
      db()->prepare("INSERT INTO credit_score_logs (user_id,score_change,score_after,reason,related_type,related_id,created_at) VALUES (?,-10,?,'参加キャンセル','volunteers',?,?)")->execute([$u['id'],$ns,$vid,now()]);
      refreshUser();flash('warning','キャンセルしました（スコア -10pt）');
    }else{flash('info','申請をキャンセルしました');}
    back();
  }

  if($act==='create_vol'){
    requireLogin();
    // セッションのユーザー情報をDBから最新に更新
    refreshUser();
    $u=me();
    if(!$u){flash('error','セッションが無効です。再ログインしてください。');session_destroy();redirect(url('login'));}
    // DBにユーザーが実際に存在するか確認
    $uc=db()->prepare("SELECT id,role FROM users WHERE id=? AND deleted_at IS NULL");
    $uc->execute([$u['id']]);$dbUser=$uc->fetch();
    if(!$dbUser){flash('error','ユーザー情報が見つかりません。再ログインしてください。');session_destroy();redirect(url('login'));}
    if(!in_array($dbUser['role'],['organizer','admin'])){flash('error','企画者権限がありません');back();}
    $title=trim($_POST['title']??'');$desc=trim($_POST['description']??'');$mtime=$_POST['meeting_time']??'';$place=trim($_POST['meeting_place']??'');$cap=max(1,(int)($_POST['capacity']??10));
    if(!$title||!$desc||!$mtime||!$place){flash('error','必須項目をすべて入力してください');back();}
    $s=db()->prepare("INSERT INTO volunteers (title,description,meeting_time,meeting_place,nearest_station,capacity,organizer_id,status,area,category,min_credit_score,created_at,updated_at) VALUES (?,?,?,?,?,?,?,'open',?,?,0,?,?)");
    $s->execute([$title,$desc,$mtime,$place,trim($_POST['nearest_station']??'')?:null,$cap,$dbUser['id'],trim($_POST['area']??'')?:null,trim($_POST['category']??'')?:null,now(),now()]);
    flash('success','活動を作成しました！');redirect(url('vol/show').'&id='.(int)db()->lastInsertId());
  }

  if($act==='update_vol'){
    requireLogin();$vid=(int)($_POST['vid']??0);
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL");$vs->execute([$vid]);$v=$vs->fetch();
    if(!$v||(!isAdmin()&&(int)$v['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');back();}
    $s=db()->prepare("UPDATE volunteers SET title=?,description=?,meeting_time=?,meeting_place=?,nearest_station=?,capacity=?,status=?,area=?,category=?,updated_at=? WHERE id=?");
    $s->execute([trim($_POST['title']??''),trim($_POST['description']??''),$_POST['meeting_time']??'',trim($_POST['meeting_place']??''),trim($_POST['nearest_station']??'')?:null,max(1,(int)($_POST['capacity']??10)),$_POST['status']??'open',trim($_POST['area']??'')?:null,trim($_POST['category']??'')?:null,now(),$vid]);
    flash('success','活動を更新しました');redirect(url('vol/show').'&id='.$vid);
  }

  if($act==='delete_vol'){
    requireLogin();$vid=(int)($_POST['vid']??0);
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL");$vs->execute([$vid]);$v=$vs->fetch();
    if(!$v||(!isAdmin()&&(int)$v['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');back();}
    db()->prepare("UPDATE volunteers SET deleted_at=?,updated_at=? WHERE id=?")->execute([now(),now(),$vid]);
    flash('success','活動を削除しました');redirect(homeUrl());
  }

  // ── 活動を完了にする（企画者） ──
  if($act==='complete_vol'){
    requireLogin();$vid=(int)($_POST['vid']??0);
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL");$vs->execute([$vid]);$v=$vs->fetch();
    if(!$v||(!isAdmin()&&(int)$v['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');back();}
    db()->prepare("UPDATE volunteers SET status='completed',updated_at=? WHERE id=?")->execute([now(),$vid]);
    // 参加確定者を全員「出席済み」に & スコア+10付与
    // confirmed（承認済）と attended（出席済）両方を対象に
    $parts=db()->prepare("SELECT p.*,u.credit_score,u.volunteer_name FROM participants p JOIN users u ON u.id=p.user_id WHERE p.volunteer_id=? AND p.status IN('confirmed','attended')");
    $parts->execute([$vid]);$attendees=$parts->fetchAll();
    foreach($attendees as $p){
      db()->prepare("UPDATE participants SET status='attended',updated_at=? WHERE id=?")->execute([now(),$p['id']]);
      $ns=(int)$p['credit_score']+10;$nr=computeRank($ns);
      db()->prepare("UPDATE users SET credit_score=?,rank=?,updated_at=? WHERE id=?")->execute([$ns,$nr,now(),$p['user_id']]);
      db()->prepare("INSERT INTO credit_score_logs (user_id,score_change,score_after,reason,related_type,related_id,created_at) VALUES (?,10,?,'活動完了ボーナス','volunteers',?,?)")->execute([$p['user_id'],$ns,$vid,now()]);
      sendNotif($p['user_id'],'vol_completed','✅ 参加した活動が完了しました',
        "「{$v['title']}」への参加、お疲れ様でした！🎉
出席ボーナスとして信用スコアが10pt付与されました。
企画者からの評価・メッセージをお待ちください。",'volunteers',$vid);
    }
    // 参加者同士・企画者と参加者のつながりを自動登録
    $allUserIds=array_column($attendees,'user_id');
    $allUserIds[]=$v['organizer_id'];// 企画者も含める
    $allUserIds=array_unique($allUserIds);
    foreach($allUserIds as $uid1){
      foreach($allUserIds as $uid2){
        if($uid1===$uid2)continue;
        try{
          db()->prepare("INSERT IGNORE INTO user_connections (user_id,connected_user_id,is_favorite,first_met_vol_id,created_at,updated_at) VALUES (?,?,0,?,?,?)")->execute([$uid1,$uid2,$vid,now(),now()]);
        }catch(PDOException $e){}
      }
    }
    flash('success','活動を完了にしました。参加者に出席ボーナス(+10pt)を付与しました！');
    redirect(url('vol/complete').'&id='.$vid);
  }

  // ── つながり手動登録（完了管理ページから） ──
  if($act==='register_connections'){
    requireLogin();$vid=(int)($_POST['vid']??0);
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=?");$vs->execute([$vid]);$v=$vs->fetch();
    if(!$v||(!isAdmin()&&(int)$v['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');back();}
    // confirmed/attended/pending すべての参加者を対象
    $ps=db()->prepare("SELECT DISTINCT p.user_id FROM participants p WHERE p.volunteer_id=? AND p.status IN('confirmed','attended','pending')");
    $ps->execute([$vid]);$pIds=array_column($ps->fetchAll(),'user_id');
    $pIds[]=(int)$v['organizer_id'];// 企画者も含む
    $pIds=array_unique(array_filter($pIds));
    $added=0;
    foreach($pIds as $uid1){
      foreach($pIds as $uid2){
        if($uid1===$uid2)continue;
        try{
          $r=db()->prepare("INSERT IGNORE INTO user_connections (user_id,connected_user_id,is_favorite,first_met_vol_id,created_at,updated_at) VALUES (?,?,0,?,?,?)");
          $r->execute([$uid1,$uid2,$vid,now(),now()]);
          $added+=$r->rowCount();
        }catch(PDOException $e){}
      }
    }
    flash('success',"つながりを登録しました（{$added}件追加、対象".count($pIds)."人）");
    redirect(url('vol/complete').'&id='.$vid);
  }

  // ── 企画者から参加者へ感謝メッセージ＆ポイント付与 ──
  if($act==='thank_participant'){
    requireLogin();$pid=(int)($_POST['pid']??0);$bonus=(int)($_POST['bonus']??0);$msg=trim($_POST['message']??'');
    $ps=db()->prepare("SELECT p.*,u.volunteer_name,u.credit_score,v.title,v.organizer_id FROM participants p JOIN users u ON u.id=p.user_id JOIN volunteers v ON v.id=p.volunteer_id WHERE p.id=?");
    $ps->execute([$pid]);$p=$ps->fetch();
    if(!$p||(!isAdmin()&&(int)$p['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');back();}
    // 自分自身へのポイント付与・メッセージ送信を禁止
    if((int)$p['user_id']===(int)me()['id']){
      flash('error','自分自身にポイントを送ることはできません');back();
    }
    // ボーナスポイント付与
    if($bonus>0&&$bonus<=50){
      $ns=(int)$p['credit_score']+$bonus;$nr=computeRank($ns);
      db()->prepare("UPDATE users SET credit_score=?,rank=?,updated_at=? WHERE id=?")->execute([$ns,$nr,now(),$p['user_id']]);
      db()->prepare("INSERT INTO credit_score_logs (user_id,score_change,score_after,reason,related_type,related_id,created_at) VALUES (?,?,?,'企画者からのボーナスポイント','volunteers',?,?)")->execute([$p['user_id'],$bonus,$ns,$p['volunteer_id'],now()]);
    }
    // 感謝通知を送信
    $notifBody = $msg?:"「{$p['title']}」へのご参加ありがとうございました！🐾";
    if($bonus>0) $notifBody.="
企画者から特別ボーナス +{$bonus}pt が付与されました！";
    sendNotif($p['user_id'],'thank_you','💌 企画者からメッセージが届きました',$notifBody,'volunteers',$p['volunteer_id']);
    // 感謝済みフラグ（ratingに特別値99を使用して区別）
    db()->prepare("UPDATE participants SET rating=COALESCE(rating,0),updated_at=? WHERE id=?")->execute([now(),$pid]);
    flash('success',"「{$p['volunteer_name']}」さんにメッセージを送りました！");back();
  }

  // ── つながりリスト操作 ──
  if($act==='toggle_fav'){
    requireLogin();$cid=(int)($_POST['cid']??0);
    $c=db()->prepare("SELECT * FROM user_connections WHERE id=? AND user_id=?");$c->execute([$cid,me()['id']]);$conn=$c->fetch();
    if($conn){db()->prepare("UPDATE user_connections SET is_favorite=?,updated_at=? WHERE id=?")->execute([(int)!$conn['is_favorite'],now(),$cid]);}
    back();
  }
  if($act==='update_connection'){
    requireLogin();$cid=(int)($_POST['cid']??0);
    $nickname=trim($_POST['nickname']??'');$note=trim($_POST['note']??'');
    db()->prepare("UPDATE user_connections SET nickname=?,note=?,updated_at=? WHERE id=? AND user_id=?")->execute([$nickname?:null,$note?:null,now(),$cid,me()['id']]);
    flash('success','つながりリストを更新しました');back();
  }
  if($act==='remove_connection'){
    requireLogin();$cid=(int)($_POST['cid']??0);
    db()->prepare("DELETE FROM user_connections WHERE id=? AND user_id=?")->execute([$cid,me()['id']]);
    flash('info','つながりリストから削除しました');back();
  }

  // ── チャット送信 ──
  if($act==='send_message'){
    requireLogin();
    $vid=(int)($_POST['vid']??0);$body=trim($_POST['body']??'');
    if(!$body||!$vid){flash('error','メッセージを入力してください');back();}
    if(mb_strlen($body)>500){flash('error','500文字以内で入力してください');back();}
    // 活動確認
    $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL");$vs->execute([$vid]);$v=$vs->fetch();
    if(!$v){flash('error','活動が見つかりません');back();}
    // 完了後は書き込み禁止
    if($v['status']==='completed'){flash('error','完了した活動へのメッセージ送信はできません');back();}
    // 参加者または企画者のみ
    $isOrganizer=(int)$v['organizer_id']===(int)me()['id'];
    if(!$isOrganizer){
      $ps=db()->prepare("SELECT id FROM participants WHERE volunteer_id=? AND user_id=? AND status IN('confirmed','attended','pending')");
      $ps->execute([$vid,me()['id']]);
      if(!$ps->fetch()&&!isAdmin()){flash('error','この活動に参加していないため投稿できません');back();}
    }
    db()->prepare("INSERT INTO messages (volunteer_id,user_id,body,created_at) VALUES (?,?,?,?)")
      ->execute([$vid,me()['id'],$body,now()]);
    back();
  }

  // ── 参加者が活動を評価する ──
  if($act==='rate_vol'){
    requireLogin();$vid=(int)($_POST['vid']??0);$stars=(int)($_POST['stars']??0);$comment=trim($_POST['comment']??'');
    if($stars<1||$stars>5){flash('error','評価は1〜5で選んでください');back();}
    $ps=db()->prepare("SELECT * FROM participants WHERE volunteer_id=? AND user_id=? AND status IN('confirmed','attended')");
    $ps->execute([$vid,me()['id']]);$p=$ps->fetch();
    if(!$p){flash('error','この活動を評価する権限がありません');back();}
    db()->prepare("UPDATE participants SET rating=?,comment=?,updated_at=? WHERE id=?")->execute([$stars,$comment,now(),$p['id']]);
    // 企画者に評価通知
    $vs=db()->prepare("SELECT v.*,u.volunteer_name AS org_name FROM volunteers v JOIN users u ON u.id=v.organizer_id WHERE v.id=?");$vs->execute([$vid]);$vol=$vs->fetch();
    if($vol){
      $stars_str=str_repeat('⭐',$stars);
      sendNotif((int)$vol['organizer_id'],'rating_received','📊 活動に評価が届きました',
        "「{$vol['title']}」が{$stars_str}で評価されました。".($comment?"
コメント：{$comment}":''),'volunteers',$vid);
    }
    flash('success','評価を送りました！ありがとうございます。');back();
  }

  if($act==='apply_role'){
    requireLogin();$reason=trim($_POST['reason']??'');
    if(!$reason){flash('error','申請理由を入力してください');back();}
    $ex=db()->prepare("SELECT id FROM role_requests WHERE user_id=? AND status='pending'");$ex->execute([me()['id']]);$existing=$ex->fetch();
    if($existing){db()->prepare("UPDATE role_requests SET requested_role='organizer',reason=?,updated_at=? WHERE id=?")->execute([$reason,now(),$existing['id']]);}
    else{db()->prepare("INSERT INTO role_requests (user_id,requested_role,reason,status,created_at,updated_at) VALUES (?,'organizer',?,'pending',?,?)")->execute([me()['id'],$reason,now(),now()]);}
    flash('success','企画者申請を送りました。管理者の承認をお待ちください。');redirect(homeUrl());
  }

  if($act==='approve_role_client'){
    requireLogin();if(!isOrg()){flash('error','権限がありません');back();}
    $reqId=(int)($_POST['req_id']??0);
    $req=db()->prepare("SELECT r.*,u.volunteer_name FROM role_requests r JOIN users u ON u.id=r.user_id WHERE r.id=? AND r.status='pending'");$req->execute([$reqId]);$r=$req->fetch();
    if($r){$now2=now();db()->prepare("UPDATE role_requests SET status='approved',reviewed_at=?,review_note=?,updated_at=? WHERE id=?")->execute([$now2,trim($_POST['note']??'承認'),$now2,$reqId]);db()->prepare("UPDATE users SET role='organizer',updated_at=? WHERE id=?")->execute([$now2,$r['user_id']]);
    sendNotif($r['user_id'],'role_approved','🎉 企画者申請が承認されました','企画者として活動を企画できるようになりました！');flash('success',"「{$r['volunteer_name']}」さんの申請を承認しました");}
    else{flash('error','申請が見つかりません');}redirect(url('manage/requests'));
  }
  if($act==='reject_role_client'){
    requireLogin();if(!isOrg()){flash('error','権限がありません');back();}
    $reqId=(int)($_POST['req_id']??0);$note=trim($_POST['note']??'');if(!$note){flash('error','却下理由を入力してください');back();}
    $req=db()->prepare("SELECT r.*,u.volunteer_name FROM role_requests r JOIN users u ON u.id=r.user_id WHERE r.id=? AND r.status='pending'");$req->execute([$reqId]);$r=$req->fetch();
    if($r){$now2=now();db()->prepare("UPDATE role_requests SET status='rejected',reviewed_at=?,review_note=?,updated_at=? WHERE id=?")->execute([$now2,$note,$now2,$reqId]);
    sendNotif($r['user_id'],'role_rejected','❌ 企画者申請が却下されました',"申請が却下されました。理由：{$note}\n再度申請することができます。");flash('success',"「{$r['volunteer_name']}」さんの申請を却下しました");}
    else{flash('error','申請が見つかりません');}redirect(url('manage/requests'));
  }

  if($act==='read_notifs'){requireLogin();db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([me()['id']]);flash('info','すべての通知を既読にしました');back();}
}

// ════════════════════════════════════════════════════════════
// アイコン定義
// ════════════════════════════════════════════════════════════
function catPart(int $sz=22):string{$c='#ffffff';return "<svg width=\"{$sz}\" height=\"{$sz}\" viewBox=\"0 0 40 40\" fill=\"none\"><ellipse cx=\"20\" cy=\"25\" rx=\"14\" ry=\"12.5\" fill=\"{$c}\"/><path d=\"M 9,22 C 5,18 5,11 8,12 C 11.5,12 13,17.5 11,22 Z\" fill=\"{$c}\"/><path d=\"M 31,22 C 35,18 35,11 32,12 C 28.5,12 27,17.5 29,22 Z\" fill=\"{$c}\"/><path d=\"M 9.5,20 C 7,17 7,13 9,13.5 C 11,14 12,18 10.5,21 Z\" fill=\"#ffb3c6\" opacity=\".5\"/><path d=\"M 30.5,20 C 33,17 33,13 31,13.5 C 29,14 28,18 29.5,21 Z\" fill=\"#ffb3c6\" opacity=\".5\"/><circle cx=\"14.5\" cy=\"24.5\" r=\"3.4\" fill=\"white\" opacity=\".95\"/><circle cx=\"25.5\" cy=\"24.5\" r=\"3.4\" fill=\"white\" opacity=\".95\"/><circle cx=\"14.5\" cy=\"24.8\" r=\"2.1\" fill=\"#1a0a14\"/><circle cx=\"25.5\" cy=\"24.8\" r=\"2.1\" fill=\"#1a0a14\"/><circle cx=\"15.5\" cy=\"23.6\" r=\".9\" fill=\"white\"/><circle cx=\"26.5\" cy=\"23.6\" r=\".9\" fill=\"white\"/><path d=\"M 20,28 C 19,27 18.2,27.5 18.5,28.3 C 18.8,29 20,30 20,30 C 20,30 21.2,29 21.5,28.3 C 21.8,27.5 21,27 20,28 Z\" fill=\"#ffb3c6\" opacity=\".85\"/><ellipse cx=\"10.5\" cy=\"27.5\" rx=\"3.8\" ry=\"2.2\" fill=\"#ffb3c6\" opacity=\".28\"/><ellipse cx=\"29.5\" cy=\"27.5\" rx=\"3.8\" ry=\"2.2\" fill=\"#ffb3c6\" opacity=\".28\"/><line x1=\"1\" y1=\"25.5\" x2=\"11\" y2=\"26.5\" stroke=\"white\" stroke-width=\"1\" opacity=\".5\"/><line x1=\"1\" y1=\"28.5\" x2=\"11\" y2=\"27.5\" stroke=\"white\" stroke-width=\"1\" opacity=\".5\"/><line x1=\"39\" y1=\"25.5\" x2=\"29\" y2=\"26.5\" stroke=\"white\" stroke-width=\"1\" opacity=\".5\"/><line x1=\"39\" y1=\"28.5\" x2=\"29\" y2=\"27.5\" stroke=\"white\" stroke-width=\"1\" opacity=\".5\"/></svg>";}
function catOrg(int $sz=22):string{$c='#e91e8c';return "<svg width=\"{$sz}\" height=\"{$sz}\" viewBox=\"0 0 40 40\" fill=\"none\"><ellipse cx=\"20\" cy=\"25\" rx=\"13.5\" ry=\"12\" fill=\"{$c}\"/><path d=\"M 11,17 C 7,13 5,7 8,8.5 C 11,9.5 12.5,14.5 10.5,18 Z\" fill=\"{$c}\"/><path d=\"M 29,17 C 33,13 35,7 32,8.5 C 29,9.5 27.5,14.5 29.5,18 Z\" fill=\"{$c}\"/><path d=\"M 10.5,16 C 8,13 7,9 9,10 C 11,10.5 12,14.5 10,17 Z\" fill=\"white\" opacity=\".22\"/><path d=\"M 29.5,16 C 32,13 33,9 31,10 C 29,10.5 28,14.5 30,17 Z\" fill=\"white\" opacity=\".22\"/><ellipse cx=\"14\" cy=\"24.5\" rx=\"3.2\" ry=\"2.1\" fill=\"white\" opacity=\".92\"/><ellipse cx=\"26\" cy=\"24.5\" rx=\"3.2\" ry=\"2.1\" fill=\"white\" opacity=\".92\"/><ellipse cx=\"14\" cy=\"24.7\" rx=\"1.9\" ry=\"1.8\" fill=\"#15030a\"/><ellipse cx=\"26\" cy=\"24.7\" rx=\"1.9\" ry=\"1.8\" fill=\"#15030a\"/><ellipse cx=\"15\" cy=\"23.5\" rx=\".7\" ry=\".5\" fill=\"white\"/><ellipse cx=\"27\" cy=\"23.5\" rx=\".7\" ry=\".5\" fill=\"white\"/><polygon points=\"20,27.2 18.8,28.8 21.2,28.8\" fill=\"white\" opacity=\".5\"/><path d=\"M 18.8,28.8 Q 20,30.2 21.2,28.8\" stroke=\"white\" stroke-width=\".9\" fill=\"none\" opacity=\".45\"/><line x1=\"1\" y1=\"24\" x2=\"10.5\" y2=\"25.5\" stroke=\"white\" stroke-width=\"1.1\" opacity=\".55\"/><line x1=\"1\" y1=\"27.5\" x2=\"10.5\" y2=\"26.8\" stroke=\"white\" stroke-width=\"1.1\" opacity=\".55\"/><line x1=\"39\" y1=\"24\" x2=\"29.5\" y2=\"25.5\" stroke=\"white\" stroke-width=\"1.1\" opacity=\".55\"/><line x1=\"39\" y1=\"27.5\" x2=\"29.5\" y2=\"26.8\" stroke=\"white\" stroke-width=\"1.1\" opacity=\".55\"/></svg>";}

// ════════════════════════════════════════════════════════════
// CSS + レイアウト
// ════════════════════════════════════════════════════════════
$SL=['open'=>'募集中','closed'=>'締め切り','completed'=>'完了','cancelled'=>'中止','draft'=>'下書き'];
$SB=['open'=>'st-open','closed'=>'st-closed','completed'=>'st-done','cancelled'=>'st-cancel','draft'=>'st-draft'];
$PL=['pending'=>'申請中','confirmed'=>'参加確定','cancelled'=>'取消','rejected'=>'却下','attended'=>'出席済','no_show'=>'欠席'];
$PB=['pending'=>'ps-pending','confirmed'=>'ps-confirmed','cancelled'=>'ps-cancel','rejected'=>'ps-rejected','attended'=>'ps-done','no_show'=>'ps-cancel'];

function pageStart(string $title,string $tab='home'):void{
  global $page;
  $u=me();$flash=getFlash();$isOrg=isOrg();
  $accent=$isOrg?'org':'part';
  $unread=unreadCount();
  $navItems=[];
  if($u){
    if($isOrg){
      $pendJ=(int)db()->query("SELECT COUNT(*) FROM participants p JOIN volunteers v ON v.id=p.volunteer_id WHERE v.organizer_id={$u['id']} AND p.status='pending'")->fetchColumn();
      $pendR=(int)db()->query("SELECT COUNT(*) FROM role_requests WHERE status='pending'")->fetchColumn();
      $pendAll=$pendJ+$pendR;
      $navItems=[
        ['home','🏠','ホーム',url('home'),$pendAll,false],
        ['create','＋','活動を作る',url('org/create'),0,true],
        ['requests','👤','申請管理',url('manage/requests'),$pendAll,false],
        ['connections','🐾','つながり',url('connections'),0,false],
        ['notifications','🔔','通知',url('notifications'),$unread,false],
        ['profile','👤','マイページ',url('profile'),0,false],
      ];
    }else{
      $navItems=[
        ['home','🏠','ホーム',url('home'),0,false],
        ['myvols','📋','マイ活動',url('my/vols'),0,false],
        ['connections','🐾','つながり',url('connections'),0,false],
        ['notifications','🔔','通知',url('notifications'),$unread,false],
        ['profile','👤','マイページ',url('profile'),0,false],
      ];
    }
  }
?><!DOCTYPE html><html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=h($title)?> — れいわCats</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&family=Zen+Kaku+Gothic+New:wght@700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
:root{
  --bg:#0c0d12;--s1:#13141c;--s2:#1a1c27;--s3:#22243480;
  --bd:#2a2d42;--bd2:#3a3d58;
  --org:#e91e8c;--org2:#ff4db8;--org3:rgba(233,30,140,.12);
  --part:#f48fb1;--part2:#fce4ec;--part3:rgba(244,143,177,.1);
  --acc:<?=isOrg()?'var(--org)':'var(--part)'?>;
  --acc2:<?=isOrg()?'var(--org2)':'var(--part2)'?>;
  --acc3:<?=isOrg()?'var(--org3)':'var(--part3)'?>;
  --ok:#22c55e;--ok2:rgba(34,197,94,.15);--ng:#ef4444;--ng2:rgba(239,68,68,.15);--warn:#f59e0b;--warn2:rgba(245,158,11,.15);
  --tx:#e2e4f0;--tx2:#8b8fa8;--tx3:#4a4d6a;
  --fj:'Noto Sans JP',sans-serif;--fh:'Zen Kaku Gothic New',sans-serif;
  --r:10px;--r2:14px;--r3:20px;
  --shadow:0 2px 12px rgba(0,0,0,.4);--shadow2:0 4px 24px rgba(0,0,0,.5);
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{background:var(--bg);color:var(--tx);font-family:var(--fj);min-height:100vh;
  background-image:radial-gradient(ellipse 100% 60% at 50% -5%,<?=isOrg()?'rgba(233,30,140,.07)':'rgba(244,143,177,.06)'?>,transparent)}
a{color:var(--acc);text-decoration:none}a:hover{text-decoration:underline}
/* ── ナビ ── */
.nav{background:rgba(13,14,20,.9);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);
  border-bottom:1px solid var(--bd);position:sticky;top:0;z-index:200;
  padding:0 20px;height:56px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.nav-brand{display:flex;align-items:center;gap:8px;font-family:var(--fh);font-size:1rem;color:var(--acc);font-weight:700;text-decoration:none}
.nav-brand:hover{text-decoration:none}
.nav-links{display:flex;align-items:center;gap:2px}
.nav-link{position:relative;display:flex;align-items:center;gap:5px;padding:6px 10px;border-radius:8px;color:var(--tx2);font-size:.83rem;font-family:var(--fj);text-decoration:none;border:none;background:none;cursor:pointer;transition:all .18s;white-space:nowrap}
.nav-link:hover{color:var(--tx);background:rgba(255,255,255,.06);text-decoration:none}
.nav-link.active{color:var(--acc);background:var(--acc3)}
.nav-link.primary{background:var(--acc);color:#fff;font-weight:600;padding:6px 14px}
.nav-link.primary:hover{background:var(--acc2);transform:translateY(-1px);box-shadow:0 4px 16px rgba(233,30,140,.35)}
.badge{position:absolute;top:-4px;right:-4px;background:var(--ng);color:#fff;border-radius:10px;padding:1px 5px;font-size:.64rem;font-weight:700;min-width:16px;text-align:center}
.user-chip{display:flex;align-items:center;gap:6px;padding:4px 10px;border-radius:20px;font-size:.78rem;font-weight:600;border:1px solid var(--bd2);background:var(--s2);color:var(--tx);cursor:default}
/* ── ラップ ── */
.wrap{max-width:1100px;margin:0 auto;padding:24px 16px 80px}
.wrap-narrow{max-width:640px;margin:0 auto;padding:24px 16px 80px}
/* ── カード ── */
.card{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r2);padding:20px;margin-bottom:14px;transition:border-color .2s}
.card:hover{border-color:var(--bd2)}
.card-h{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--bd)}
.card-t{font-family:var(--fh);font-size:.95rem;font-weight:700}
/* ── ページヘッダ ── */
.ph{margin-bottom:20px;display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px}
.ph h1{font-family:var(--fh);font-size:1.3rem;font-weight:700;margin-bottom:3px}
.ph p{color:var(--tx2);font-size:.85rem}
/* ── アラート ── */
.alert{padding:10px 14px;border-radius:var(--r);font-size:.85rem;display:flex;align-items:flex-start;gap:8px;margin-bottom:12px;position:relative}
.a-ok{background:var(--ok2);border:1px solid rgba(34,197,94,.3);color:#4ade80}
.a-ng{background:var(--ng2);border:1px solid rgba(239,68,68,.3);color:#f87171}
.a-warn{background:var(--warn2);border:1px solid rgba(245,158,11,.3);color:#fbbf24}
.a-info{background:var(--acc3);border:1px solid rgba(233,30,140,.25);color:var(--acc2)}
/* ── ボタン ── */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:8px 18px;border-radius:8px;font-size:.86rem;font-weight:600;font-family:var(--fj);border:none;cursor:pointer;transition:all .18s;text-decoration:none;white-space:nowrap;line-height:1.4}
.btn:hover{text-decoration:none;transform:translateY(-1px)}
.btn-primary{background:var(--acc);color:#fff;box-shadow:0 2px 12px rgba(233,30,140,.3)}
.btn-primary:hover{background:var(--acc2);box-shadow:0 4px 20px rgba(233,30,140,.45)}
.btn-success{background:var(--ok2);color:#4ade80;border:1px solid rgba(34,197,94,.3)}
.btn-success:hover{background:var(--ok);color:#fff}
.btn-danger{background:var(--ng2);color:#f87171;border:1px solid rgba(239,68,68,.3)}
.btn-danger:hover{background:var(--ng);color:#fff}
.btn-ghost{background:transparent;color:var(--tx2);border:1px solid var(--bd)}
.btn-ghost:hover{color:var(--tx);border-color:var(--bd2);background:var(--s2)}
.btn-sm{padding:5px 12px;font-size:.78rem}
.btn-lg{padding:12px 28px;font-size:.95rem}
.btn-block{width:100%}
.btn-join{background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff;font-weight:700;box-shadow:0 2px 10px rgba(233,30,140,.35)}
.btn-join:hover{box-shadow:0 4px 20px rgba(233,30,140,.5);transform:translateY(-2px)}
/* ── フォーム ── */
.fg{margin-bottom:14px}.fl{display:block;font-size:.8rem;color:var(--tx2);margin-bottom:5px;font-weight:500}
.fc{width:100%;background:var(--s2);border:1px solid var(--bd);border-radius:8px;padding:9px 12px;color:var(--tx);font-family:var(--fj);font-size:.88rem;outline:none;transition:border-color .2s,box-shadow .2s}
.fc:focus{border-color:var(--acc);box-shadow:0 0 0 3px var(--acc3)}.fc::placeholder{color:var(--tx3)}
textarea.fc{resize:vertical;min-height:90px}.frow{display:grid;grid-template-columns:1fr 1fr;gap:12px}
/* ── バッジ ── */
.tag{display:inline-flex;align-items:center;padding:2px 8px;border-radius:20px;font-size:.71rem;font-weight:600}
.st-open{background:rgba(34,197,94,.15);color:#4ade80;border:1px solid rgba(34,197,94,.3)}
.st-closed{background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.3)}
.st-done{background:rgba(100,116,139,.2);color:#94a3b8;border:1px solid rgba(100,116,139,.3)}
.st-cancel{background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3)}
.st-draft{background:rgba(74,77,106,.3);color:var(--tx3);border:1px solid var(--bd)}
.map-box{border-radius:var(--r2);overflow:hidden;border:1px solid var(--bd);margin-top:12px;position:relative}
.map-box .leaflet-container{background:var(--s2)}
.map-loading{display:flex;align-items:center;justify-content:center;height:200px;color:var(--tx2);font-size:.85rem;flex-direction:column;gap:8px}
.ps-pending{background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.3)}
.ps-confirmed{background:rgba(34,197,94,.15);color:#4ade80;border:1px solid rgba(34,197,94,.3)}
.ps-rejected{background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3)}
.ps-cancel{background:rgba(74,77,106,.3);color:var(--tx3);border:1px solid var(--bd)}
.ps-done{background:rgba(99,102,241,.2);color:#a5b4fc;border:1px solid rgba(99,102,241,.3)}
/* ── グリッド ── */
.g2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.g3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.g4{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
/* ── ボランティアカード ── */
.vol-card{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;display:flex;flex-direction:column;transition:all .22s;cursor:pointer}
.vol-card:hover{border-color:var(--acc);box-shadow:0 8px 32px rgba(0,0,0,.4);transform:translateY(-3px)}
.vc-top{padding:16px;flex:1;display:flex;flex-direction:column;gap:10px}
.vc-meta{display:flex;flex-direction:column;gap:4px}
.vc-meta-item{display:flex;align-items:center;gap:6px;font-size:.78rem;color:var(--tx2)}
.vc-meta-item svg{opacity:.6;flex-shrink:0}
.vc-foot{padding:12px 16px;border-top:1px solid var(--bd);display:flex;align-items:center;justify-content:space-between;background:rgba(0,0,0,.15)}
.vc-cap{display:flex;align-items:center;gap:6px}
.vc-cap-bar{width:80px;height:5px;background:var(--bd2);border-radius:3px;overflow:hidden}
.vc-cap-fill{height:100%;background:linear-gradient(90deg,var(--acc),var(--acc2));border-radius:3px;transition:width .4s}
/* ── スタットカード ── */
.stat{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r2);padding:18px;text-align:center;transition:all .2s}
.stat:hover{border-color:var(--bd2)}
.stat-n{font-family:var(--fh);font-size:2rem;font-weight:700;line-height:1.2}
.stat-l{font-size:.78rem;color:var(--tx2);margin-top:4px}
/* ── 検索バー ── */
.search-bar{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r2);padding:16px;margin-bottom:20px}
.search-row{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.search-item{display:flex;flex-direction:column;gap:5px}
.search-item.grow{flex:1;min-width:160px}
/* ── ダッシュボードヘッダー ── */
.dash-hdr{border-radius:var(--r2);padding:24px;margin-bottom:20px;border:1px solid var(--bd);background:var(--s1);position:relative;overflow:hidden}
.dash-hdr::before{content:'';position:absolute;top:-30px;right:-30px;width:180px;height:180px;border-radius:50%;background:var(--acc3);filter:blur(40px)}
/* ── テーブル ── */
.tw{overflow-x:auto;border-radius:var(--r);border:1px solid var(--bd)}
table{width:100%;border-collapse:collapse;font-size:.84rem}
thead{background:var(--s2)}
th{padding:9px 12px;text-align:left;color:var(--tx2);font-weight:600;font-size:.71rem;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid var(--bd)}
td{padding:9px 12px;border-bottom:1px solid var(--bd);vertical-align:middle}
tr:last-child td{border-bottom:none}tr:hover td{background:rgba(255,255,255,.025)}
/* ── 通知 ── */
.notif-item{padding:14px;border-radius:var(--r);border:1px solid var(--bd);margin-bottom:8px;display:flex;gap:12px;align-items:flex-start;transition:all .2s}
.notif-item.unread{border-color:var(--acc);background:var(--acc3)}
.notif-dot{width:8px;height:8px;border-radius:50%;background:var(--acc);flex-shrink:0;margin-top:5px}
/* ── 申請カード ── */
.apply-promo{border-radius:var(--r2);border:1px dashed var(--bd2);padding:20px;text-align:center;margin-top:16px;background:rgba(255,255,255,.02)}
/* ─── 参加申請者カード ─── */
.applicant-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);padding:14px;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.applicant-card.pending{border-color:rgba(245,158,11,.35)}
.applicant-card.confirmed{border-color:rgba(34,197,94,.3)}
/* ── ログイン/登録 ── */
.auth-box{max-width:400px;margin:40px auto}
.auth-logo{text-align:center;margin-bottom:28px}
/* ─── ランクバー ─── */
.rankbar{background:var(--s2);height:5px;border-radius:3px;overflow:hidden;margin:4px 0}
.rankfill{height:100%;background:linear-gradient(90deg,var(--org),var(--part));border-radius:3px;transition:width .5s}
/* ─── レスポンシブ ─── */
@media(max-width:768px){.frow,.g2,.g3,.g4{grid-template-columns:1fr}.nav{padding:0 12px}.wrap{padding:16px 12px 70px}}
@media(max-width:480px){.nav-link span.lbl{display:none}.vc-top{padding:12px}.vc-foot{padding:9px 12px}}
</style></head><body>
<nav class="nav">
  <a href="<?=isLogin()?homeUrl():url('login')?>" class="nav-brand">
    <?=isOrg()?catOrg(26):catPart(26)?>
    <span>れいわCats</span>
  </a>
  <?php if($u): ?>
  <div class="nav-links">
    <?php foreach($navItems as[$key,$icon,$label,$href,$cnt,$isPrimary]): ?>
    <a href="<?=h($href)?>" class="nav-link<?=$isPrimary?' primary':($tab===$key?' active':'') ?>" style="position:relative">
      <span><?=$icon?></span><span class="lbl"><?=$label?></span>
      <?php if($cnt>0&&!$isPrimary): ?><span class="badge"><?=$cnt?></span><?php endif ?>
    </a>
    <?php endforeach ?>
    <span class="user-chip" style="margin-left:4px">
      <?=($u&&isOrg()?catOrg(14):catPart(14))?>
      <span><?=h(mb_substr($u['volunteer_name'],0,8))?></span>
      <span style="opacity:.5;font-size:.72rem"><?=isOrg()?'企画者':'参加者'?></span>
    </span>
    <form method="POST" style="display:inline"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="logout">
      <button class="nav-link btn" style="font-size:.78rem;padding:5px 9px">ログアウト</button></form>
  </div>
  <?php else: ?>
  <div class="nav-links">
    <a href="<?=url('login')?>" class="nav-link">ログイン</a>
    <a href="<?=url('register')?>" class="nav-link primary">新規登録</a>
  </div>
  <?php endif ?>
</nav>
<div class="wrap">
<?php foreach($flash as $t=>$m){
  $c=['success'=>'a-ok','error'=>'a-ng','warning'=>'a-warn','info'=>'a-info'][$t]??'a-info';
  $i=['success'=>'✓','error'=>'✕','warning'=>'⚠','info'=>'ℹ'][$t]??'ℹ';
  echo "<div class='alert {$c}'><span>{$i}</span><span>".h($m)."</span><button onclick=\"this.parentElement.remove()\" style=\"position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:inherit;opacity:.4;font-size:1rem\">×</button></div>";
}
}
function pageEnd():void{echo '</div></body></html>';}

// ════════════════════════════════════════════════════════════
// ボランティア一覧レンダリング（両ロール共通）
// ════════════════════════════════════════════════════════════
function renderVolList(array $vols, array $myJoinMap, bool $showJoin=true):void{
  global $SL,$SB,$PL,$PB;
  if(empty($vols)){echo '<div style="text-align:center;padding:48px;color:var(--tx2)">'.catPart(40).'<br><br>活動が見つかりませんでした</div>';return;}
  echo '<div class="g3">';
  foreach($vols as $v){
    $cap=(int)$v['capacity'];$cnt=(int)$v['confirmed_count'];
    $remain=max(0,$cap-$cnt);
    $pct=$cap>0?min(100,round($cnt/$cap*100)):0;
    $myStatus=$myJoinMap[$v['id']]??null;
    $stClass=$SB[$v['status']]??'st-draft';
    $stLabel=$SL[$v['status']]??h($v['status']);
    ?>
    <div class="vol-card" onclick="location.href='<?=url('vol/show').'&id='.$v['id']?>'"
      style="<?=$v['status']==='completed'?'opacity:.8;border-color:rgba(34,197,94,.25)':($v['status']==='cancelled'?'opacity:.5':'')?>">
      <div class="vc-top">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px">
          <span class="tag <?=$stClass?>"><?=$stLabel?></span>
          <?php if($v['category']): ?><span style="font-size:.71rem;color:var(--tx3)"><?=h($v['category'])?></span><?php endif ?>
        </div>
        <h3 style="font-family:var(--fh);font-size:.95rem;line-height:1.45;color:var(--tx)"><?=h($v['title'])?></h3>
        <div class="vc-meta">
          <div class="vc-meta-item">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?=h(date('Y/m/d H:i',strtotime($v['meeting_time'])))?>
          </div>
          <div class="vc-meta-item">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <?=h(mb_substr($v['meeting_place'],0,24))?>
          </div>
        </div>
      </div>
      <div class="vc-foot" onclick="event.stopPropagation()">
        <div class="vc-cap">
          <div class="vc-cap-bar"><div class="vc-cap-fill" style="width:<?=$pct?>%"></div></div>
          <span style="font-size:.76rem;color:<?=$remain>0?'var(--ok)':'var(--ng)'?>"><?=$remain>0?"残{$remain}枠":'満員'?></span>
        </div>
        <?php if($v['status']==='completed'): ?>
          <?php if(isLogin()&&$myStatus&&in_array($myStatus,['confirmed','attended'])): ?>
            <?php
              $myRatingQ=db()->prepare("SELECT rating FROM participants WHERE volunteer_id=? AND user_id=?");
              $myRatingQ->execute([$v['id'],me()['id']]);$myR=$myRatingQ->fetchColumn();
            ?>
            <?php if(!$myR): ?>
            <span style="font-size:.74rem;color:var(--warn)">⭐ 評価を送る</span>
            <?php else: ?>
            <span style="font-size:.74rem;color:var(--ok)">✅ 評価済み</span>
            <?php endif ?>
          <?php else: ?>
            <span style="font-size:.74rem;color:var(--tx3)">完了済み</span>
          <?php endif ?>
        <?php elseif($showJoin&&isLogin()): ?>
          <?php if($myStatus&&in_array($myStatus,['pending','confirmed'])): ?>
            <span class="tag <?=$PB[$myStatus]??'ps-cancel'?>"><?=$PL[$myStatus]??$myStatus?></span>
          <?php elseif($v['status']==='open'&&$remain>0): ?>
            <form method="POST" onclick="event.stopPropagation()">
              <input type="hidden" name="_csrf" value="<?=csrf()?>">
              <input type="hidden" name="_action" value="join">
              <input type="hidden" name="vid" value="<?=$v['id']?>">
              <button type="submit" class="btn btn-join btn-sm">🐾 参加申請</button>
            </form>
          <?php else: ?>
            <span style="font-size:.74rem;color:var(--tx3)">受付終了</span>
          <?php endif ?>
        <?php elseif(isOrg()&&isset($v['is_mine'])&&$v['is_mine']): ?>
          <a href="<?=url('vol/participants').'&id='.$v['id']?>" class="btn btn-ghost btn-sm" onclick="event.stopPropagation()">参加者管理</a>
        <?php else: ?>
          <a href="<?=url('vol/show').'&id='.$v['id']?>" class="btn btn-ghost btn-sm">詳細</a>
        <?php endif ?>
      </div>
    </div>
    <?php
  }
  echo '</div>';
}

// ── ボランティア一覧取得（共通） ──────────────────────────
function fetchVols(array $cond=[],int $limit=20,int $offset=0):array{
  // 削除済みのみ除外。完了済みも常に表示する
  $w=['v.deleted_at IS NULL'];$b=[];
  if(!empty($cond['status'])){$w[]='v.status=?';$b[]=$cond['status'];}
  if(!empty($cond['area'])){$w[]='v.area=?';$b[]=$cond['area'];}
  if(!empty($cond['category'])){$w[]='v.category=?';$b[]=$cond['category'];}
  if(!empty($cond['kw'])){$w[]='(v.title LIKE ? OR v.description LIKE ? OR v.meeting_place LIKE ?)';$kw='%'.$cond['kw'].'%';array_push($b,$kw,$kw,$kw);}
  if(!empty($cond['organizer_id'])){$w[]='v.organizer_id=?';$b[]=$cond['organizer_id'];}
  $wh=implode(' AND ',$w);
  $cnt=db()->prepare("SELECT COUNT(*) FROM volunteers v WHERE $wh");$cnt->execute($b);$total=(int)$cnt->fetchColumn();
  $s=db()->prepare("SELECT v.*,COALESCE(u.volunteer_name,'(削除済みユーザー)') AS org_name,(SELECT COUNT(*) FROM participants p WHERE p.volunteer_id=v.id AND p.status='confirmed') AS confirmed_count FROM volunteers v LEFT JOIN users u ON u.id=v.organizer_id WHERE $wh ORDER BY v.meeting_time ASC LIMIT $limit OFFSET $offset");
  $s->execute($b);$rows=$s->fetchAll();
  return['rows'=>$rows,'total'=>$total];
}
function getMyJoinMap():array{
  if(!isLogin())return[];
  $s=db()->prepare("SELECT volunteer_id,status FROM participants WHERE user_id=? AND status IN('pending','confirmed') ORDER BY created_at DESC");
  $s->execute([me()['id']]);$map=[];
  foreach($s->fetchAll()as$r){if(!isset($map[$r['volunteer_id']]))$map[$r['volunteer_id']]=$r['status'];}
  return $map;
}

// ════════════════════════════════════════════════════════════
// ★ ホーム（両ロール共通：ボランティア一覧が中心）
// ════════════════════════════════════════════════════════════
if($page==='home'){
  requireLogin();
  $kw=$_GET['kw']??'';$area=$_GET['area']??'';$cat=$_GET['cat']??'';$st=$_GET['st']??'';
  $pg=max(1,(int)($_GET['pg']??1));$per=12;$off=($pg-1)*$per;
  $cond=['kw'=>$kw,'area'=>$area,'category'=>$cat,'status'=>$st];
  $result=fetchVols($cond,$per,$off);$vols=$result['rows'];$total=$result['total'];
  $myJoinMap=getMyJoinMap();
  $u=me();
  // 通知数
  $unread=unreadCount();
  // 企画者：申請数
  $pendCount=0;
  if(isOrg()){
    $pendJ=(int)db()->query("SELECT COUNT(*) FROM participants p JOIN volunteers v ON v.id=p.volunteer_id WHERE v.organizer_id={$u['id']} AND p.status='pending'")->fetchColumn();
    $pendR=(int)db()->query("SELECT COUNT(*) FROM role_requests WHERE status='pending'")->fetchColumn();
    $pendCount=$pendJ+$pendR;
  }
  $SL_l=$SL;$SB_l=$SB;
  pageStart('ホーム','home'); ?>

  <!-- 企画者：企画ボタンを最上部 -->
  <?php if(isOrg()): ?>
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div style="display:flex;align-items:center;gap:10px">
      <?=catOrg(32)?>
      <div>
        <div style="font-family:var(--fh);font-size:1.05rem;font-weight:700;color:var(--tx)"><?=h($u['volunteer_name'])?> さん</div>
        <div style="font-size:.8rem;color:var(--tx2)"><?=rankBadge((int)$u['credit_score'])?> <?=h($u['rank'])?> · <?=$u['credit_score']?>pt</div>
      </div>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap">
      <?php if($pendCount>0): ?>
      <a href="<?=url('manage/requests')?>" class="btn btn-ghost" style="border-color:var(--warn);color:var(--warn)">
        🔔 <?=$pendCount?>件の申請
      </a>
      <?php endif ?>
      <a href="<?=url('org/create')?>" class="btn btn-primary btn-lg">＋ 活動を企画する</a>
    </div>
  </div>
  <?php else: ?>
  <!-- 参加者：シンプルな挨拶 -->
  <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
    <?=catPart(28)?>
    <div>
      <div style="font-family:var(--fh);font-size:1rem;font-weight:700;color:var(--tx)"><?=h($u['volunteer_name'])?> さん、こんにちは</div>
      <div style="font-size:.78rem;color:var(--tx2)"><?=rankBadge((int)$u['credit_score'])?> <?=h($u['rank'])?> · <?=$u['credit_score']?>pt</div>
    </div>
    <?php if($unread>0): ?>
    <a href="<?=url('notifications')?>" class="btn btn-ghost btn-sm" style="margin-left:auto;border-color:var(--acc);color:var(--acc)">🔔 <?=$unread?>件の通知</a>
    <?php endif ?>
  </div>
  <?php endif ?>

  <!-- 参加予定の直近活動バナー（ログイン時のみ） -->
  <?php
  if(isLogin()){
    $nowTs=time();$threeDaysTs=strtotime('+3 days');
    try{
      $upcomingQ=db()->prepare("SELECT v.id,v.title,v.meeting_time,v.meeting_place,p.status FROM participants p JOIN volunteers v ON v.id=p.volunteer_id WHERE p.user_id=? AND p.status='confirmed' AND v.meeting_time BETWEEN NOW() AND DATE_ADD(NOW(),INTERVAL 3 DAY) AND v.deleted_at IS NULL ORDER BY v.meeting_time ASC LIMIT 3");
      $upcomingQ->execute([me()['id']]);$upcomingVols=$upcomingQ->fetchAll();
    }catch(PDOException $e){$upcomingVols=[];}
    foreach($upcomingVols as $uv){
      $diff=strtotime($uv['meeting_time'])-time();
      $isUrgent=$diff<=86400;// 24時間以内
      $diffLabel=$diff<=3600?'まもなく開催！':($diff<=86400?ceil($diff/3600).'時間後':ceil($diff/86400).'日後');
  ?>
  <div style="background:<?=$isUrgent?'linear-gradient(135deg,rgba(233,30,140,.2),rgba(255,77,184,.1))':'linear-gradient(135deg,rgba(34,197,94,.12),rgba(34,197,94,.04))'?>;border:1px solid <?=$isUrgent?'rgba(233,30,140,.45)':'rgba(34,197,94,.35)'?>;border-radius:12px;padding:14px 18px;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
    <div style="display:flex;align-items:center;gap:12px">
      <span style="font-size:1.8rem"><?=$isUrgent?'🔥':'🗓'?></span>
      <div>
        <div style="font-size:.72rem;color:<?=$isUrgent?'var(--org2)':'var(--ok)'?>;font-weight:700;margin-bottom:2px"><?=$isUrgent?'⚡ まもなく開催！ '.$diffLabel:$diffLabel.' に開催'?></div>
        <div style="font-weight:700;font-size:.95rem;color:var(--tx)"><?=h($uv['title'])?></div>
        <div style="font-size:.78rem;color:var(--tx2);margin-top:2px">📅 <?=h(date('Y/m/d (D) H:i',strtotime($uv['meeting_time'])))?> &nbsp; 📍 <?=h(mb_substr($uv['meeting_place'],0,24))?></div>
      </div>
    </div>
    <a href="<?=url('vol/show').'&id='.$uv['id']?>" class="btn <?=$isUrgent?'btn-primary':'btn-success'?>" style="white-space:nowrap">詳細を確認する →</a>
  </div>
  <?php }}?>

  <!-- 検索バー -->
  <div class="search-bar">
    <form method="GET" action="<?=$_SERVER['SCRIPT_NAME']?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <input type="hidden" name="p" value="home">
      <div class="search-item grow"><label class="fl">🔍 キーワード検索</label>
        <input type="text" name="kw" class="fc" value="<?=h($kw)?>" placeholder="タイトル・場所・説明文"></div>
      <div class="search-item"><label class="fl">エリア</label>
        <select name="area" class="fc"><option value="">すべて</option>
          <?php foreach(['東京','神奈川','埼玉','千葉','大阪','愛知','福岡','北海道','オンライン','その他']as$a):?><option value="<?=h($a)?>" <?=$area===$a?'selected':''?>><?=h($a)?></option><?php endforeach?></select></div>
      <div class="search-item"><label class="fl">カテゴリ</label>
        <select name="cat" class="fc"><option value="">すべて</option>
          <?php foreach(['動物保護','環境・清掃','子ども支援','高齢者支援','災害支援','地域活性','その他']as$c):?><option value="<?=h($c)?>" <?=$cat===$c?'selected':''?>><?=h($c)?></option><?php endforeach?></select></div>
      <div class="search-item"><label class="fl">状態</label>
        <select name="st" class="fc"><option value="" <?=$st===''?'selected':''?>>すべて（完了含む）</option>
          <?php foreach($SL_l as$k=>$l):?><option value="<?=$k?>" <?=$st===$k?'selected':''?>><?=$l?></option><?php endforeach?></select></div>
      <div style="display:flex;gap:6px;align-items:flex-end"><button type="submit" class="btn btn-primary">検索</button>
        <a href="<?=url('home')?>" class="btn btn-ghost">リセット</a></div>
    </form>
  </div>

  <!-- ボランティア一覧 -->
  <div class="ph">
    <div><h1>ボランティア一覧 <span style="font-size:.85rem;font-weight:400;color:var(--tx2)">（<?=number_format($total)?>件）</span></h1></div>
  </div>
  <?=renderVolList($vols,$myJoinMap,true)?>

  <!-- ページネーション -->
  <?php if($total>$per): $last=max(1,(int)ceil($total/$per)); ?>
  <div style="display:flex;gap:5px;justify-content:center;margin-top:20px;flex-wrap:wrap">
    <?php for($i=1;$i<=$last;$i++): ?>
    <a href="<?=$_SERVER['SCRIPT_NAME'].'?p=home&kw='.urlencode($kw).'&area='.urlencode($area).'&cat='.urlencode($cat).'&st='.urlencode($st).'&pg='.$i?>"
       style="padding:7px 13px;border-radius:8px;font-size:.83rem;border:1px solid var(--bd);color:<?=$i===$pg?'#fff':'var(--tx2)'?>;background:<?=$i===$pg?'var(--acc)':'var(--s1)'?>;text-decoration:none"><?=$i?></a>
    <?php endfor ?>
  </div>
  <?php endif ?>

  <!-- 企画者：自分の企画一覧（下部・タブ切り替え） -->
  <?php if(isOrg()): ?>
  <div style="margin-top:36px;padding-top:24px;border-top:1px solid var(--bd)">
    <div class="ph">
      <div><h2 style="font-family:var(--fh);font-size:1.05rem">📌 自分が企画した活動</h2></div>
      <a href="<?=url('org/create')?>" class="btn btn-primary btn-sm">＋ 新規作成</a>
    </div>
    <?php
    // 企画者の自分の活動は削除済みも含めて全件取得（削除済みはバッジで表示）
    $allMyVols=db()->prepare("SELECT v.*,(SELECT COUNT(*) FROM participants p WHERE p.volunteer_id=v.id AND p.status IN('confirmed','attended')) AS confirmed_count,(SELECT COUNT(*) FROM participants p WHERE p.volunteer_id=v.id AND p.status='pending') AS pend_count FROM volunteers v WHERE v.organizer_id=? ORDER BY v.meeting_time DESC");
    $allMyVols->execute([$u['id']]);$allMyVols=$allMyVols->fetchAll();
    $volsActive  =array_values(array_filter($allMyVols,fn($v)=>in_array($v['status'],['open','closed','draft'])&&!$v['deleted_at']));
    $volsDone    =array_values(array_filter($allMyVols,fn($v)=>$v['status']==='completed'&&!$v['deleted_at']));
    $volsDeleted =array_values(array_filter($allMyVols,fn($v)=>!empty($v['deleted_at'])));
    $volsCancelled=array_values(array_filter($allMyVols,fn($v)=>$v['status']==='cancelled'&&!$v['deleted_at']));
    $tab=$_GET['mytab']??'all';
    $dispVols=match($tab){'done'=>$volsDone,'deleted'=>$volsDeleted,'active'=>$volsActive,default=>$allMyVols};
    $SL2=$SL;$SB2=$SB;
    ?>
    <!-- タブ -->
    <div style="display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap">
      <a href="<?=$_SERVER['SCRIPT_NAME'].'?p=home&mytab=all'?>" class="btn btn-sm <?=$tab==='all'?'btn-primary':'btn-ghost'?>">
        📋 全て (<?=count($allMyVols)?>)
      </a>
      <a href="<?=$_SERVER['SCRIPT_NAME'].'?p=home&mytab=active'?>" class="btn btn-sm <?=$tab==='active'?'btn-primary':'btn-ghost'?>">
        🟢 募集中 (<?=count($volsActive)?>) <?php if(array_sum(array_column($volsActive,'pend_count'))>0):?><span style="background:var(--warn);color:#fff;border-radius:10px;padding:0 5px;font-size:.68rem"><?=array_sum(array_column($volsActive,'pend_count'))?></span><?php endif?>
      </a>
      <a href="<?=$_SERVER['SCRIPT_NAME'].'?p=home&mytab=done'?>" class="btn btn-sm <?=$tab==='done'?'btn-primary':'btn-ghost'?>">
        ✅ 完了 (<?=count($volsDone)?>)
        <?php $unthank=0; foreach($volsDone as $dv){$uq=db()->prepare("SELECT COUNT(*) FROM participants p WHERE p.volunteer_id=? AND p.status='attended' AND NOT EXISTS(SELECT 1 FROM notifications n WHERE n.user_id=p.user_id AND n.type='thank_you' AND n.related_id=?)");$uq->execute([$dv['id'],$dv['id']]);$unthank+=(int)$uq->fetchColumn();}?>
        <?php if($unthank>0):?><span style="background:var(--ng);color:#fff;border-radius:10px;padding:0 5px;font-size:.68rem">感謝未送信<?=$unthank?>人</span><?php endif?>
      </a>
      <?php if(count($volsDeleted)>0): ?>
      <a href="<?=$_SERVER['SCRIPT_NAME'].'?p=home&mytab=deleted'?>" class="btn btn-sm <?=$tab==='deleted'?'btn-primary':'btn-ghost'?>" style="color:var(--ng);border-color:rgba(224,85,85,.3)">
        🗑 削除済み (<?=count($volsDeleted)?>)
      </a>
      <?php endif ?>
    </div>

    <?php if($dispVols): ?>
    <div class="tw"><table>
      <thead><tr><th>タイトル</th><th>日時</th><th>参加者</th><th>状態</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach($dispVols as $v):
        $isCompleted=$v['status']==='completed';
        // 感謝未送信数（完了済みの場合のみ計算）
        $unthankN=0;
        if($isCompleted){
          $utq=db()->prepare("SELECT COUNT(*) FROM participants p WHERE p.volunteer_id=? AND p.status='attended' AND NOT EXISTS(SELECT 1 FROM notifications n WHERE n.user_id=p.user_id AND n.type='thank_you' AND n.related_id=?)");
          $utq->execute([$v['id'],$v['id']]);$unthankN=(int)$utq->fetchColumn();
        }
        // 平均評価
        $avgR=null;
        if($isCompleted){
          $rq=db()->prepare("SELECT AVG(rating) FROM participants WHERE volunteer_id=? AND rating>0");
          $rq->execute([$v['id']]);$avgR=$rq->fetchColumn();
        }
      ?>
      <tr style="<?=$isCompleted?'background:rgba(34,197,94,.03)':''?>">
        <td>
          <?php if($v['deleted_at']): ?>
          <span style="font-size:.72rem;background:rgba(224,85,85,.2);color:#f08080;border:1px solid rgba(224,85,85,.3);border-radius:4px;padding:1px 6px;margin-right:5px">削除済み</span>
          <?php endif ?>
          <a href="<?=url('vol/show').'&id='.$v['id']?>" style="color:var(--acc);font-weight:500;<?=$v['deleted_at']?'text-decoration:line-through;opacity:.6':''?>"><?=h(mb_substr($v['title'],0,26))?></a>
          <?php if($isCompleted&&$unthankN>0):?>
          <div style="font-size:.7rem;color:var(--warn);margin-top:2px">💌 感謝未送信: <?=$unthankN?>人</div>
          <?php endif?>
          <?php if($avgR):?><div style="font-size:.72rem;color:var(--warn);margin-top:1px"><?=str_repeat('⭐',round($avgR))?> <?=round($avgR,1)?>pt</div><?php endif?>
        </td>
        <td style="font-size:.79rem;color:var(--tx2);white-space:nowrap"><?=h(date('Y/m/d H:i',strtotime($v['meeting_time'])))?></td>
        <td>
          <span style="color:var(--ok);font-weight:600"><?=$v['confirmed_count']?></span>
          <span style="color:var(--tx2)"> / <?=$v['capacity']?></span>
          <?php if($v['pend_count']>0):?>
          <span style="color:var(--warn);font-size:.74rem;display:block">+<?=$v['pend_count']?>件申請中</span>
          <?php endif?>
        </td>
        <td><span class="tag <?=$SB2[$v['status']]??'st-draft'?>"><?=$SL2[$v['status']]??h($v['status'])?></span></td>
        <td style="white-space:nowrap;display:flex;gap:5px;flex-wrap:wrap;padding:8px 12px">
          <?php if($isCompleted): ?>
            <a href="<?=url('vol/complete').'&id='.$v['id']?>" class="btn btn-success btn-sm" style="font-weight:700">
              💌 完了管理<?php if($unthankN>0):?><span style="margin-left:3px;background:var(--warn);color:#fff;border-radius:8px;padding:0 5px;font-size:.65rem"><?=$unthankN?></span><?php endif?>
            </a>
            <a href="<?=url('vol/participants').'&id='.$v['id']?>" class="btn btn-ghost btn-sm">参加者</a>
          <?php else: ?>
            <?php if($v['pend_count']>0):?>
            <a href="<?=url('vol/participants').'&id='.$v['id']?>" class="btn btn-sm" style="background:rgba(245,158,11,.2);color:var(--warn);border:1px solid rgba(245,158,11,.35)">
              承認待ち<?=$v['pend_count']?>
            </a>
            <?php else:?>
            <a href="<?=url('vol/participants').'&id='.$v['id']?>" class="btn btn-ghost btn-sm">参加者</a>
            <?php endif?>
            <a href="<?=url('org/edit').'&id='.$v['id']?>" class="btn btn-ghost btn-sm">編集</a>
          <?php endif ?>
        </td>
      </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <?php else: ?>
    <div style="text-align:center;padding:24px;color:var(--tx2);font-size:.87rem">
      <?php if($tab==='done'):?>✅ 完了した活動はありません
      <?php elseif($tab==='active'):?>🟢 現在募集中の活動はありません。<a href="<?=url('org/create')?>" style="color:var(--acc)">活動を作成する →</a>
      <?php else:?>まだ活動を企画していません。<a href="<?=url('org/create')?>" style="color:var(--acc)">最初の活動を企画する →</a><?php endif?>
    </div>
    <?php endif ?>
  </div>
  <?php endif ?>

  <!-- 参加者：企画者案内（最下部・小さく） -->
  <?php if(!isOrg()): ?>
  <?php $myReq=db()->prepare("SELECT status FROM role_requests WHERE user_id=? ORDER BY created_at DESC LIMIT 1");$myReq->execute([me()['id']]);$reqStatus=$myReq->fetchColumn(); ?>
  <div class="apply-promo">
    <?php if($reqStatus==='pending'): ?>
    <p style="font-size:.83rem;color:var(--tx2)">🐾 企画者申請を送りました。管理者の審査をお待ちください。</p>
    <?php elseif($reqStatus==='rejected'): ?>
    <p style="font-size:.83rem;color:var(--tx2);margin-bottom:10px">❌ 前回の申請は却下されました</p>
    <a href="<?=url('apply/role')?>" class="btn btn-ghost btn-sm" style="border-color:var(--acc);color:var(--acc)">📝 再申請する</a>
    <?php else: ?>
    <p style="font-size:.83rem;color:var(--tx2);margin-bottom:10px">
      <?=catOrg(18)?> 活動を企画してみませんか？<a href="<?=url('apply/role')?>" style="color:var(--acc)">企画者に申請する →</a>
    </p>
    <?php endif ?>
  </div>
  <?php endif ?>
  <?php pageEnd();exit;}

// ════════ マイ活動（参加者） ════════
if($page==='my/vols'){
  requireLogin();
  $s=db()->prepare("SELECT p.*,v.title,v.meeting_time,v.meeting_place,v.status AS vstatus,v.capacity,(SELECT COUNT(*) FROM participants p2 WHERE p2.volunteer_id=v.id AND p2.status='confirmed') AS cnt FROM participants p JOIN volunteers v ON v.id=p.volunteer_id WHERE p.user_id=? ORDER BY p.created_at DESC");
  $s->execute([me()['id']]);$parts=$s->fetchAll();
  pageStart('マイ活動','myvols'); ?>
  <div class="ph"><div><h1>📋 マイ活動</h1><p>申請・参加中の活動一覧</p></div>
    <a href="<?=url('home')?>" class="btn btn-ghost">🔍 活動を探す</a></div>
  <?php if($parts): foreach($parts as $v):
    $remain=max(0,(int)$v['capacity']-(int)$v['cnt']);
    $stC=['pending'=>'a-warn','confirmed'=>'a-ok','rejected'=>'a-ng','cancelled'=>'','attended'=>'a-ok','no_show'=>'a-ng'][$v['status']]??''; ?>
  <div class="card" style="border-color:<?= $v['status']==='pending'?'rgba(245,158,11,.4)':($v['status']==='confirmed'?'rgba(34,197,94,.3)':($v['status']==='rejected'?'rgba(239,68,68,.3)':'var(--bd)')) ?>">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px">
      <div style="flex:1">
        <div style="display:flex;gap:6px;align-items:center;margin-bottom:7px">
          <span class="tag <?=$PB[$v['status']]??'ps-cancel'?>"><?=$PL[$v['status']]??h($v['status'])?></span>
          <span class="tag <?=$SB[$v['vstatus']]??'st-draft'?>"><?=$SL[$v['vstatus']]??h($v['vstatus'])?></span>
        </div>
        <h3 style="font-family:var(--fh);font-size:.97rem;margin-bottom:8px"><a href="<?=url('vol/show?id='.$v['volunteer_id'])?>" style="color:var(--tx)"><?=h($v['title'])?></a></h3>
        <div class="g3" style="gap:7px">
          <div style="background:var(--s2);border-radius:8px;padding:9px"><div style="font-size:.7rem;color:var(--tx2);margin-bottom:2px">📅 日時</div><div style="font-size:.83rem"><?=h(date('Y/m/d H:i',strtotime($v['meeting_time'])))?></div></div>
          <div style="background:var(--s2);border-radius:8px;padding:9px"><div style="font-size:.7rem;color:var(--tx2);margin-bottom:2px">📍 場所</div><div style="font-size:.83rem"><?=h(mb_substr($v['meeting_place'],0,22))?></div></div>
          <div style="background:var(--s2);border-radius:8px;padding:9px"><div style="font-size:.7rem;color:var(--tx2);margin-bottom:2px">👥 参加者</div><div style="font-size:.83rem"><?=$v['cnt']?>/<?=$v['capacity']?>人</div></div>
        </div>
        <?php if($v['status']==='pending'):?><div style="margin-top:8px;font-size:.82rem;color:var(--warn)">⏳ 企画者の承認を待っています</div><?php endif?>
        <?php if($v['status']==='rejected'):?><div style="margin-top:8px;font-size:.82rem;color:var(--ng)">❌ 申請が却下されました。再申請できます。</div><?php endif?>
        <?php if($v['vstatus']==='completed'&&in_array($v['status'],['confirmed','attended'])):
          $myRating=db()->prepare("SELECT rating FROM participants WHERE id=?");$myRating->execute([$v['id']]);$myR=$myRating->fetchColumn();
          if(!$myR): ?><div style="margin-top:8px;font-size:.82rem;color:var(--warn)">⭐ 活動が完了しました。評価を送りましょう！</div>
        <?php elseif($myR): ?><div style="margin-top:8px;font-size:.82rem;color:var(--ok)">✅ 評価済み（<?=str_repeat('⭐',(int)$myR)?>）</div><?php endif?>
        <?php endif?>
      </div>
      <div style="display:flex;flex-direction:column;gap:6px;align-items:flex-end">
        <a href="<?=url('vol/show?id='.$v['volunteer_id'])?>" class="btn btn-ghost btn-sm">詳細</a>
        <?php if(in_array($v['status'],['pending','confirmed'])):?>
        <form method="POST" onsubmit="return confirm('キャンセルしますか？')"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="leave"><input type="hidden" name="vid" value="<?=$v['volunteer_id']?>">
          <button class="btn btn-ghost btn-sm" style="color:var(--ng)">キャンセル</button></form>
        <?php endif?>
        <?php if($v['status']==='rejected'&&$v['vstatus']==='open'):?>
        <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="join"><input type="hidden" name="vid" value="<?=$v['volunteer_id']?>">
          <button class="btn btn-join btn-sm">再申請</button></form>
        <?php endif?>
      </div>
    </div>
  </div>
  <?php endforeach;
  else:?><div style="text-align:center;padding:50px;color:var(--tx2)"><?=catPart(40)?><br><br>まだ活動に参加していません<br><a href="<?=url('home')?>" style="color:var(--acc)">活動を探す →</a></div><?php endif?>
  <?php pageEnd();exit;}

// ════════ 活動詳細 ════════
if($page==='vol/show'){
  $vid=(int)($_GET['id']??0);
  $s=db()->prepare("SELECT v.*,u.volunteer_name AS org_name,u.credit_score AS org_score,u.rank AS org_rank,u.id AS org_uid FROM volunteers v JOIN users u ON u.id=v.organizer_id WHERE v.id=? AND v.deleted_at IS NULL");$s->execute([$vid]);$v=$s->fetch();
  if(!$v){flash('error','活動が見つかりません');redirect(homeUrl());}
  $ps=db()->prepare("SELECT p.*,u.volunteer_name,u.credit_score,u.rank FROM participants p JOIN users u ON u.id=p.user_id WHERE p.volunteer_id=? AND p.status='confirmed' ORDER BY p.created_at");$ps->execute([$vid]);$confirmed=$ps->fetchAll();
  $cnt=count($confirmed);$remain=max(0,(int)$v['capacity']-$cnt);
  $isOwner=isLogin()&&((int)$v['org_uid']===(int)me()['id']||isAdmin());
  $myPart=myParticipation($vid);
  $pct=$v['capacity']>0?min(100,round($cnt/$v['capacity']*100)):0;
  pageStart($v['title']); ?>
  <div style="margin-bottom:14px"><a href="<?=url('home')?>" style="color:var(--tx2);font-size:.83rem">← 一覧に戻る</a></div>
  <div class="g2" style="align-items:start">
    <div>
      <div class="card">
        <div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:12px">
          <span class="tag <?=$SB[$v['status']]??'st-draft'?>"><?=$SL[$v['status']]??h($v['status'])?></span>
          <?php if($v['category']):?><span class="tag st-draft"><?=h($v['category'])?></span><?php endif?>
          <?php if($v['area']):?><span class="tag st-draft"><?=h($v['area'])?></span><?php endif?>
        </div>
        <h1 style="font-family:var(--fh);font-size:1.3rem;line-height:1.45;margin-bottom:18px;color:var(--tx)"><?=h($v['title'])?></h1>
        <div class="g2" style="gap:9px;margin-bottom:18px">
          <?php foreach([['📅','開催日時',date('Y年m月d日 H:i',strtotime($v['meeting_time']))],['📍','集合場所',$v['meeting_place']],['🚃','最寄り駅',$v['nearest_station']?:'未設定'],['👥','参加状況',"{$cnt}/{$v['capacity']}人（残り{$remain}枠）"]]as[$ico,$lab,$val]):?>
          <div style="background:var(--s2);border-radius:9px;padding:12px"><div style="font-size:.7rem;color:var(--tx2);margin-bottom:3px"><?=$ico?> <?=$lab?></div><div style="font-size:.88rem;color:var(--tx)"><?=h($val)?></div></div>
          <?php endforeach?>
        </div>
        <!-- 地図 -->
        <div>
          <div style="font-size:.78rem;color:var(--tx2);margin-bottom:6px">🗺️ 集合場所マップ</div>
          <div class="map-box" id="vol-map-wrap">
            <div class="map-loading" id="vol-map-loading">
              <span style="font-size:1.5rem">🗺️</span>
              <span>地図を読み込んでいます...</span>
            </div>
            <div id="vol-map" style="height:240px;display:none"></div>
          </div>
          <div style="font-size:.72rem;color:var(--tx3);margin-top:4px">
            © <a href="https://www.openstreetmap.org" target="_blank" style="color:var(--tx3)">OpenStreetMap</a> contributors
          </div>
        </div>
        <script>
        (function(){
          var station  = <?=json_encode($v['nearest_station']??'')?>;
          var place    = <?=json_encode($v['meeting_place']??'')?>;
          var area     = <?=json_encode($v['area']??'')?>;
          var popupText= <?=json_encode(h($v['meeting_place']))?>;
          var mapEl    = document.getElementById('vol-map');
          var loading  = document.getElementById('vol-map-loading');

          var prefMap={'東京':'東京都','神奈川':'神奈川県','大阪':'大阪府','京都':'京都府',
            '埼玉':'埼玉県','千葉':'千葉県','愛知':'愛知県','福岡':'福岡県',
            '北海道':'北海道','兵庫':'兵庫県','静岡':'静岡県','広島':'広島県',
            '宮城':'宮城県','新潟':'新潟県','茨城':'茨城県','栃木':'栃木県',
            '群馬':'群馬県','長野':'長野県','岐阜':'岐阜県','三重':'三重県',
            '滋賀':'滋賀県','奈良':'奈良県','岡山':'岡山県','長崎':'長崎県',
            '熊本':'熊本県','鹿児島':'鹿児島県','沖縄':'沖縄県'};
          var allPrefs=['北海道','青森県','岩手県','宮城県','秋田県','山形県','福島県',
            '茨城県','栃木県','群馬県','埼玉県','千葉県','東京都','神奈川県',
            '新潟県','富山県','石川県','福井県','山梨県','長野県','岐阜県',
            '静岡県','愛知県','三重県','滋賀県','京都府','大阪府','兵庫県',
            '奈良県','和歌山県','鳥取県','島根県','岡山県','広島県','山口県',
            '徳島県','香川県','愛媛県','高知県','福岡県','佐賀県','長崎県',
            '熊本県','大分県','宮崎県','鹿児島県','沖縄県'];

          // 住所から都道府県を検出
          var pref='';
          allPrefs.forEach(function(p){if(place.indexOf(p)>=0)pref=p;});
          if(!pref&&area&&prefMap[area])pref=prefMap[area];

          function isJP(d){var la=parseFloat(d.lat),lo=parseFloat(d.lon);return la>=24&&la<=46&&lo>=122&&lo<=154;}
          function matchP(d){
            if(!pref)return true;
            var n=d.display_name||'';
            return n.indexOf(pref)>=0||n.indexOf(pref.replace(/[都道府県]$/,''))>=0;
          }

          // 検索候補（精度高い順）
          var base='https://nominatim.openstreetmap.org/search?format=json&countrycodes=jp&accept-language=ja&limit=5&q=';
          var searches=[];
          if(place&&pref) searches.push(base+encodeURIComponent(pref+' '+place));
          if(place)        searches.push(base+encodeURIComponent(place));
          if(station&&pref)searches.push(base+encodeURIComponent(pref+' '+station+'駅'));
          if(station)      searches.push(base+encodeURIComponent(station+'駅'));

          function trySearch(idx){
            if(idx>=searches.length){
              loading.innerHTML='<span style="font-size:1.4rem">📍</span>'
                +'<span style="font-size:.82rem;line-height:1.7">地図を表示できませんでした<br>'
                +'<small>「'+place+'」</small><br>'
                +'<small style="opacity:.6">都道府県名（例:東京都）を含む住所にすると表示されやすくなります</small></span>';
              return;
            }
            fetch(searches[idx],{headers:{'Accept-Language':'ja'}})
            .then(function(r){return r.json();})
            .then(function(data){
              if(!data||!data.length){trySearch(idx+1);return;}
              var hit=data.find(function(d){return isJP(d)&&matchP(d);})||
                      data.find(function(d){return isJP(d);});
              if(!hit){trySearch(idx+1);return;}
              var lat=parseFloat(hit.lat),lng=parseFloat(hit.lon);
              loading.style.display='none'; mapEl.style.display='block';
              var map=L.map('vol-map',{zoomControl:true,scrollWheelZoom:false}).setView([lat,lng],15);
              L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:''}).addTo(map);
              var icon=L.divIcon({
                html:'<div style="background:#e91e8c;border:3px solid #fff;border-radius:50% 50% 50% 0;width:28px;height:28px;transform:rotate(-45deg);box-shadow:0 2px 8px rgba(0,0,0,.4)"><div style="transform:rotate(45deg);text-align:center;line-height:22px;font-size:.9rem">🐾</div></div>',
                className:'',iconSize:[28,28],iconAnchor:[14,28]
              });
              L.marker([lat,lng],{icon:icon}).addTo(map)
                .bindPopup('<strong>'+popupText+'</strong>'+(station?'<br><small style="color:#888">🚃 '+station+'駅</small>':'')).openPopup();
            })
            .catch(function(){trySearch(idx+1);});
          }
          if(!place&&!station){
            loading.innerHTML='<span>📍</span><span style="font-size:.82rem">場所情報がありません</span>';
          }else{trySearch(0);}
        })();
        </script>
        <div style="border-top:1px solid var(--bd);padding-top:16px">
          <div style="font-size:.78rem;color:var(--tx2);margin-bottom:8px">📋 活動詳細</div>
          <div style="font-size:.87rem;line-height:1.8;color:var(--tx);white-space:pre-wrap"><?=h($v['description'])?></div>
        </div>
        <?php if($isOwner):?>
        <div style="border-top:1px solid var(--bd);margin-top:16px;padding-top:14px;display:flex;gap:8px;flex-wrap:wrap">
          <a href="<?=url('org/edit').'&id='.$vid?>" class="btn btn-primary">✏️ 編集</a>
          <a href="<?=url('vol/participants').'&id='.$vid?>" class="btn btn-ghost">
            👥 参加者管理<?php
            $pp=(int)db()->query("SELECT COUNT(*) FROM participants WHERE volunteer_id={$vid} AND status='pending'")->fetchColumn();
            if($pp>0):?><span style="color:var(--warn);font-weight:700"> (<?=$pp?>件)</span><?php endif?></a>
        </div>
        <?php endif?>
      </div>
      <?php if($confirmed):?>
      <div class="card"><div class="card-h"><span class="card-t">👥 参加確定（<?=$cnt?>人）</span></div>
        <div style="display:flex;flex-wrap:wrap;gap:6px">
          <?php foreach($confirmed as$p):?><span style="background:var(--s2);border:1px solid var(--bd);border-radius:20px;padding:4px 11px;font-size:.78rem;color:var(--tx2)"><?=rankBadge((int)$p['credit_score'])?> <?=h($p['volunteer_name'])?></span><?php endforeach?>
        </div>
      </div>
      <?php endif?>

      <!-- ── チャット ── -->
      <?php
      try{
        $msgs=db()->prepare("SELECT m.*,u.volunteer_name,u.role FROM messages m JOIN users u ON u.id=m.user_id WHERE m.volunteer_id=? ORDER BY m.created_at ASC LIMIT 100");
        $msgs->execute([$vid]);$chatMsgs=$msgs->fetchAll();
      }catch(PDOException $e){$chatMsgs=[];}
      $isClosed=$v['status']==='completed';
      $canChat=isLogin()&&!$isClosed&&($isOwner||($myPart&&in_array($myPart['status'],['confirmed','attended','pending'])));
      ?>
      <div class="card" style="padding:0;overflow:hidden">
        <div class="card-h" style="padding:12px 16px;margin:0;border-bottom:1px solid var(--bd)">
          <span class="card-t">💬 活動チャット</span>
          <span style="font-size:.76rem;color:var(--tx2)"><?=count($chatMsgs)?>件<?php if($isClosed):?> · <span style="color:var(--tx3)">🔒 完了のため書き込み終了</span><?php endif?></span>
        </div>
        <!-- メッセージ一覧 -->
        <div id="chat-msgs" style="height:200px;max-height:200px;overflow-y:auto;padding:12px 16px;display:flex;flex-direction:column;gap:8px;background:rgba(0,0,0,.1);scroll-behavior:smooth">
          <?php if(empty($chatMsgs)):?>
          <div style="text-align:center;padding:24px;color:var(--tx3);font-size:.85rem">まだメッセージはありません</div>
          <?php else: foreach($chatMsgs as $m):
            $isMe=isLogin()&&(int)$m['user_id']===(int)me()['id'];
            $isOrg=in_array($m['role'],['organizer','admin']);
          ?>
          <div style="display:flex;flex-direction:column;align-items:<?=$isMe?'flex-end':'flex-start'?>;gap:3px">
            <div style="display:flex;align-items:center;gap:5px;<?=$isMe?'flex-direction:row-reverse':''?>">
              <span style="font-size:.72rem;color:<?=$isOrg?'var(--org)':'var(--tx2)'?>;font-weight:<?=$isOrg?'700':'400'?>">
                <?=$isOrg?catOrg(14):catPart(14)?> <?=h($m['volunteer_name'])?><?=$isOrg?' 🎯':''?>
              </span>
              <span style="font-size:.68rem;color:var(--tx3)"><?=h(date('m/d H:i',strtotime($m['created_at'])))?></span>
            </div>
            <div style="
              max-width:80%;padding:8px 12px;border-radius:<?=$isMe?'14px 4px 14px 14px':'4px 14px 14px 14px'?>;
              background:<?=$isMe?'var(--acc)':'var(--s2)'?>;
              color:<?=$isMe?'#fff':'var(--tx)'?>;
              font-size:.86rem;line-height:1.55;word-break:break-word;
              border:1px solid <?=$isMe?'transparent':'var(--bd)'?>
            "><?=nl2br(h($m['body']))?></div>
          </div>
          <?php endforeach; endif?>
        </div>
        <!-- 入力フォーム -->
        <?php if($canChat&&isLogin()):?>
        <div style="padding:10px 16px;border-top:1px solid var(--bd);background:var(--s1)">
          <form method="POST" style="display:flex;gap:8px;align-items:flex-end">
            <input type="hidden" name="_csrf" value="<?=csrf()?>">
            <input type="hidden" name="_action" value="send_message">
            <input type="hidden" name="vid" value="<?=$vid?>">
            <textarea name="body" class="fc" rows="2" maxlength="500" placeholder="メッセージを入力..." style="flex:1;resize:none;font-size:.86rem;min-height:54px" required></textarea>
            <button type="submit" class="btn btn-primary" style="height:54px;padding:0 16px">送信</button>
          </form>
        </div>
        <?php elseif(!isLogin()):?>
        <div style="padding:10px 16px;border-top:1px solid var(--bd);text-align:center;font-size:.84rem;color:var(--tx2)">
          <a href="<?=url('login')?>" style="color:var(--acc)">ログイン</a>するとチャットに参加できます
        </div>
        <?php elseif($isClosed):?>
        <div style="padding:10px 16px;border-top:1px solid var(--bd);text-align:center;font-size:.83rem;color:var(--tx3)">
          🔒 この活動は完了しました。チャットは読み取り専用です。
        </div>
        <?php else:?>
        <div style="padding:10px 16px;border-top:1px solid var(--bd);text-align:center;font-size:.83rem;color:var(--tx3)">
          参加確定後にチャットに参加できます
        </div>
        <?php endif?>
        <script>
        // チャットを最下部にスクロール
        (function(){var c=document.getElementById('chat-msgs');if(c)c.scrollTop=c.scrollHeight;})();
        </script>
      </div>
    </div>
    <div>
      <div class="card">
        <div style="text-align:center;margin-bottom:14px">
          <div style="font-size:.72rem;color:var(--tx2);margin-bottom:4px">参加状況</div>
          <div style="font-size:2rem;font-family:var(--fh);color:var(--acc);font-weight:700"><?=$cnt?><span style="font-size:.95rem;color:var(--tx2)"> / <?=$v['capacity']?>人</span></div>
          <div class="rankbar" style="margin:8px auto;width:80%"><div class="rankfill" style="width:<?=$pct?>%"></div></div>
          <div style="font-size:.78rem;color:<?=$remain>0?'var(--ok)':'var(--ng)'?>"><?=$remain>0?"残り{$remain}枠":'満員'?></div>
        </div>
        <?php if(isLogin()): ?>
          <?php if($myPart&&in_array($myPart['status'],['pending','confirmed'])): ?>
          <div class="alert <?=$myPart['status']==='confirmed'?'a-ok':'a-warn'?>" style="margin-bottom:10px">
            <?=$myPart['status']==='confirmed'?'✅ 参加確定済みです':'⏳ 申請中です（承認待ち）'?>
          </div>
          <?php if(!$isOwner): ?>
          <form method="POST" onsubmit="return confirm('キャンセルしますか？')"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="leave"><input type="hidden" name="vid" value="<?=$vid?>">
            <button class="btn btn-ghost btn-block">キャンセルする</button></form>
          <?php endif ?>
          <?php elseif($myPart&&$myPart['status']==='rejected'): ?>
          <div class="alert a-ng" style="margin-bottom:10px">❌ 申請が却下されました</div>
          <?php if($v['status']==='open'&&$remain>0): ?>
          <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="join"><input type="hidden" name="vid" value="<?=$vid?>">
            <button class="btn btn-join btn-block">🐾 再申請する</button></form>
          <?php endif ?>
          <?php elseif($v['status']==='open'&&$remain>0): ?>
            <?php if(!$myPart||$myPart['status']==='cancelled'): ?>
              <?php if((int)me()['credit_score']>=(int)$v['min_credit_score']): ?>
              <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="join"><input type="hidden" name="vid" value="<?=$vid?>">
                <button class="btn btn-join btn-block btn-lg">🐾 参加申請する</button></form>
              <div style="font-size:.74rem;color:var(--tx2);text-align:center;margin-top:7px">企画者が承認後に確定されます</div>
              <?php else: ?>
              <div class="alert a-warn">⚠ 必要スコア:<?=$v['min_credit_score']?>pt（現在:<?=me()['credit_score']?>pt）</div>
              <?php endif ?>
            <?php endif ?>
          <?php elseif(in_array($v['status'],['completed'])&&$myPart&&in_array($myPart['status'],['confirmed','attended'])): ?>
            <?php if(!$myPart['rating']): ?>
            <div style="border-top:1px solid var(--bd);padding-top:12px;margin-top:2px">
              <div style="font-size:.79rem;color:var(--tx2);margin-bottom:8px;font-weight:600">⭐ この活動を評価する</div>
              <form method="POST">
                <input type="hidden" name="_csrf" value="<?=csrf()?>">
                <input type="hidden" name="_action" value="rate_vol">
                <input type="hidden" name="vid" value="<?=$vid?>">
                <div id="stars" style="display:flex;gap:6px;margin-bottom:8px;justify-content:center;font-size:1.6rem">
                  <?php for($s=1;$s<=5;$s++): ?>
                  <label style="cursor:pointer;opacity:.35;transition:all .15s" onmouseover="highlightStars(<?=$s?>)" onmouseout="highlightStars(selStar)" onclick="selStar=<?=$s?>">
                    <input type="radio" name="stars" value="<?=$s?>" style="display:none">⭐
                  </label>
                  <?php endfor ?>
                </div>
                <script>var selStar=0;function highlightStars(n){document.querySelectorAll('#stars label').forEach((l,i)=>{l.style.opacity=i<n?'1':'.35';});}</script>
                <textarea name="comment" class="fc" rows="2" style="font-size:.83rem;margin-bottom:7px" placeholder="コメント（任意）"></textarea>
                <button class="btn btn-primary btn-block" type="submit">⭐ 評価を送る</button>
              </form>
            </div>
            <?php else: ?>
            <div class="alert a-ok" style="font-size:.82rem">✅ 評価済み（<?=str_repeat('⭐',(int)$myPart['rating'])?>）</div>
            <?php endif ?>
          <?php else: ?><button class="btn btn-ghost btn-block" disabled>参加受付終了</button><?php endif ?>
        <?php else: ?><a href="<?=url('login')?>" class="btn btn-primary btn-block btn-lg">ログインして申請する</a><?php endif ?>
      </div>
      <div class="card">
        <div style="font-size:.72rem;color:var(--tx2);margin-bottom:8px">企画者</div>
        <div style="display:flex;align-items:center;gap:9px">
          <?=catOrg(24)?>
          <div><div style="font-size:.9rem;font-weight:600;color:var(--tx)"><?=h($v['org_name'])?></div>
            <div style="font-size:.73rem;color:var(--tx2)"><?=h($v['org_rank'])?> · <?=$v['org_score']?>pt</div></div>
        </div>
      </div>
    </div>
  </div>
  <?php pageEnd();exit;}

// ════════ 活動完了後管理ページ（企画者）感謝＆評価 ════════
if($page==='vol/complete'){
  requireLogin();if(!isOrg()){flash('error','権限がありません');redirect(homeUrl());}
  $vid=(int)($_GET['id']??0);
  $vs=db()->prepare("SELECT * FROM volunteers WHERE id=?");$vs->execute([$vid]);$v=$vs->fetch();
  if(!$v||(!isAdmin()&&(int)$v['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');redirect(homeUrl());}
  // 参加確定・出席済みを全員表示（completedアクション前後両対応）
  $ps=db()->prepare("SELECT p.*,u.volunteer_name,u.credit_score,u.rank FROM participants p JOIN users u ON u.id=p.user_id WHERE p.volunteer_id=? AND p.status IN('confirmed','attended') ORDER BY p.created_at");
  $ps->execute([$vid]);$attendees=$ps->fetchAll();
  if(empty($attendees)){
    // statusがpending以外の全員も念のため確認
    $ps2=db()->prepare("SELECT p.*,u.volunteer_name,u.credit_score,u.rank FROM participants p JOIN users u ON u.id=p.user_id WHERE p.volunteer_id=? ORDER BY p.created_at");
    $ps2->execute([$vid]);$allParts=$ps2->fetchAll();
  }else{$allParts=$attendees;}
  // 評価集計
  $ratings=db()->prepare("SELECT AVG(rating) as avg, COUNT(rating) as cnt FROM participants WHERE volunteer_id=? AND rating IS NOT NULL AND rating>0");
  $ratings->execute([$vid]);$rateStats=$ratings->fetch();
  pageStart('活動完了管理'); ?>
  <div style="margin-bottom:14px"><a href="<?=url('vol/show').'&id='.$vid?>" style="color:var(--tx2);font-size:.82rem">← 活動詳細に戻る</a></div>
  <div class="ph">
    <div>
      <h1 style="color:var(--acc)">🏁 活動完了管理</h1>
      <p style="color:var(--tx2)"><?=h($v['title'])?> — <?=h(date('Y年m月d日 H:i',strtotime($v['meeting_time'])))?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a href="<?=url('vol/show').'&id='.$vid?>" class="btn btn-ghost btn-sm">活動詳細</a>
      <a href="<?=url('vol/participants').'&id='.$vid?>" class="btn btn-ghost btn-sm">参加者一覧</a>
    </div>
  </div>
  <!-- まだ完了前なら完了ボタン -->
  <?php if($v['status']!=='completed'): ?>
  <div class="alert a-warn" style="margin-bottom:16px">
    <span>⚠</span>
    <div>
      この活動はまだ「完了」になっていません。
      <form method="POST" style="display:inline;margin-left:10px">
        <input type="hidden" name="_csrf" value="<?=csrf()?>">
        <input type="hidden" name="_action" value="complete_vol">
        <input type="hidden" name="vid" value="<?=$vid?>">
        <button class="btn btn-success btn-sm" onclick="return confirm('活動を完了にしますか？参加者に+10ptが付与されます')">🏁 今すぐ完了にする</button>
      </form>
    </div>
  </div>
  <?php endif ?>

  <!-- つながり状況パネル -->
  <?php
  try{
    // この活動でつながった人数をcreated_atで近似確認
    $connCheck=db()->prepare("SELECT COUNT(DISTINCT uc.connected_user_id) FROM user_connections uc WHERE uc.first_met_vol_id=? AND uc.user_id=?");
    $connCheck->execute([$vid,me()['id']]);$myConnCount=(int)$connCheck->fetchColumn();
    $partCount=db()->prepare("SELECT COUNT(DISTINCT user_id) FROM participants WHERE volunteer_id=? AND status IN('confirmed','attended','pending')");
    $partCount->execute([$vid]);$totalPart=(int)$partCount->fetchColumn();
    // 企画者を含めた総人数（自分以外）
    $expectedConns=$totalPart;// 参加者数（自分以外とのつながり候補）
  }catch(PDOException $e){$myConnCount=0;$expectedConns=0;}
  ?>
  <div class="card" style="margin-bottom:16px;border-color:<?=$myConnCount>0?'rgba(34,197,94,.3)':'rgba(255,179,198,.3)'?>">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
      <div style="display:flex;align-items:center;gap:12px">
        <span style="font-size:1.8rem"><?=$myConnCount>0?'🐾':'😿'?></span>
        <div>
          <div style="font-weight:600;font-size:.95rem;color:<?=$myConnCount>0?'var(--ok)':'var(--tx)'?>">
            つながりリスト：<?=$myConnCount>0?"この活動で {$myConnCount} 人とつながっています":"まだつながりが登録されていません"?>
          </div>
          <div style="font-size:.8rem;color:var(--tx2);margin-top:2px">
            この活動の参加者：<?=$totalPart?>人
            <?php if($myConnCount==0&&$totalPart>0):?>
            → 「つながりを登録する」ボタンで登録できます
            <?php endif?>
          </div>
        </div>
      </div>
      <form method="POST">
        <input type="hidden" name="_csrf" value="<?=csrf()?>">
        <input type="hidden" name="_action" value="register_connections">
        <input type="hidden" name="vid" value="<?=$vid?>">
        <button class="btn <?=$myConnCount>0?'btn-ghost':'btn-primary'?>" onclick="return confirm('この活動の参加者全員とのつながりを登録しますか？
（すでに登録済みの人は重複しません）')">
          🐾 <?=$myConnCount>0?'つながりを再登録':'つながりを登録する'?>
        </button>
      </form>
    </div>
  </div>
  <!-- 評価サマリー -->
  <?php if($rateStats['cnt']>0): $avg=round((float)$rateStats['avg'],1); ?>
  <div class="card" style="margin-bottom:16px;background:linear-gradient(135deg,rgba(245,158,11,.08),transparent)">
    <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
      <div style="text-align:center">
        <div style="font-size:2.5rem;font-weight:700;color:var(--warn)"><?=$avg?></div>
        <div style="font-size:.76rem;color:var(--tx2)">平均評価</div>
      </div>
      <div>
        <div style="font-size:1.3rem"><?=str_repeat('⭐',round($avg))?><?=str_repeat('☆',5-round($avg))?></div>
        <div style="font-size:.8rem;color:var(--tx2)"><?=$rateStats['cnt']?>人が評価</div>
      </div>
      <!-- コメント一覧 -->
      <?php
      $comments=db()->prepare("SELECT p.rating,p.comment,u.volunteer_name FROM participants p JOIN users u ON u.id=p.user_id WHERE p.volunteer_id=? AND p.comment IS NOT NULL AND p.comment!='' ORDER BY p.created_at DESC LIMIT 5");
      $comments->execute([$vid]);$commentList=$comments->fetchAll();
      foreach($commentList as $c): if(!$c['comment']) continue; ?>
      <div style="flex:1;background:var(--s2);border-radius:8px;padding:10px;font-size:.83rem">
        <div style="color:var(--warn);margin-bottom:3px"><?=str_repeat('⭐',(int)$c['rating'])?></div>
        <div style="color:var(--tx)"><?=h($c['comment'])?></div>
        <div style="font-size:.73rem;color:var(--tx2);margin-top:3px">— <?=h($c['volunteer_name'])?></div>
      </div>
      <?php endforeach ?>
    </div>
  </div>
  <?php endif ?>
  <!-- 参加者一覧と感謝送信 -->
  <div class="card">
    <div class="card-h">
      <span class="card-t">💌 参加者への感謝＆ボーナスポイント（<?=count($attendees)?>人）</span>
    </div>
    <?php $showParts=!empty($attendees)?$attendees:$allParts; ?>
  <?php if($showParts): foreach($showParts as $p):
      $alreadyThanked=db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND type='thank_you' AND related_id=?");
      $alreadyThanked->execute([$p['user_id'],$vid]);$thanked=(int)$alreadyThanked->fetchColumn()>0;
    ?>
    <div class="applicant-card confirmed" style="margin-bottom:10px;<?=$thanked?'opacity:.7':''?>">
      <div style="display:flex;align-items:center;gap:10px;flex:1;flex-wrap:wrap">
        <div>
          <div style="font-weight:600;font-size:.92rem"><?=h($p['volunteer_name'])?></div>
          <div style="font-size:.76rem;color:var(--tx2)"><?=rankBadge((int)$p['credit_score'])?> <?=h($p['rank'])?> · <?=$p['credit_score']?>pt</div>
          <?php if($p['rating']): ?><div style="font-size:.78rem;color:var(--warn);margin-top:2px">評価: <?=str_repeat('⭐',(int)$p['rating'])?> <?=$p['comment']?h('「'.mb_substr($p['comment'],0,20).'」'):''; ?></div><?php endif ?>
        </div>
        <?php if($thanked): ?><span class="tag st-done" style="margin-left:auto">💌 感謝済み</span><?php endif ?>
      </div>
      <?php if(!$thanked): ?>
      <?php if((int)$p['user_id']===(int)me()['id']): ?>
      <span style="font-size:.78rem;color:var(--tx3);padding:6px 10px;background:var(--s2);border-radius:8px">自分自身（企画者）</span>
      <?php else: ?>
      <form method="POST" style="display:flex;flex-direction:column;gap:6px;min-width:280px">
        <input type="hidden" name="_csrf" value="<?=csrf()?>">
        <input type="hidden" name="_action" value="thank_participant">
        <input type="hidden" name="pid" value="<?=$p['id']?>">
        <input type="text" name="message" class="fc" style="font-size:.81rem;padding:6px 10px" placeholder="感謝メッセージ（空欄でデフォルトメッセージ）">
        <div style="display:flex;gap:7px;align-items:center">
          <div style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--tx2)">
            ボーナス:
            <select name="bonus" class="fc" style="padding:4px 8px;width:80px;font-size:.82rem">
              <option value="0">0pt</option>
              <option value="5">+5pt</option>
              <option value="10" selected>+10pt</option>
              <option value="20">+20pt</option>
              <option value="50">+50pt</option>
            </select>
          </div>
          <button class="btn btn-primary btn-sm" style="flex:1">💌 感謝を送る</button>
        </div>
      </form>
      <?php endif ?>
      <?php endif ?>
    </div>
    <?php endforeach;
    else: ?>
    <div style="text-align:center;padding:28px;color:var(--tx2)">
      <?=catPart(36)?><br><br>
      参加確定者がいません。<br>
      <span style="font-size:.84rem">参加申請を承認すると、ここに表示されます。</span><br>
      <a href="<?=url('vol/participants').'&id='.$vid?>" class="btn btn-ghost btn-sm" style="margin-top:10px">参加者一覧を確認する</a>
    </div>
    <?php endif ?>
  </div>
  <?php pageEnd();exit;}

// ════════ 企画者：参加者管理 ════════
if($page==='vol/participants'){
  requireLogin();if(!isOrg()){flash('error','権限がありません');redirect(homeUrl());}
  $vid=(int)($_GET['id']??0);
  $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL");$vs->execute([$vid]);$v=$vs->fetch();
  if(!$v||(!isAdmin()&&(int)$v['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');redirect(homeUrl());}
  $ps=db()->prepare("SELECT p.*,u.volunteer_name,u.credit_score,u.rank FROM participants p JOIN users u ON u.id=p.user_id WHERE p.volunteer_id=? ORDER BY FIELD(p.status,'pending','confirmed','rejected','cancelled','attended','no_show'),p.created_at");
  $ps->execute([$vid]);$parts=$ps->fetchAll();
  $pPend=array_filter($parts,fn($p)=>$p['status']==='pending');
  $pConf=array_filter($parts,fn($p)=>$p['status']==='confirmed');
  pageStart('参加者管理'); ?>
  <div style="margin-bottom:12px"><a href="<?=url('home')?>" style="color:var(--tx2);font-size:.82rem">← ホーム</a></div>
  <div class="ph"><div><h1 style="color:var(--acc)">👥 参加者管理</h1><p><?=h($v['title'])?></p></div>
    <a href="<?=url('org/edit').'&id='.$vid?>" class="btn btn-primary btn-sm">✏️ 編集</a></div>
  <div class="g4" style="margin-bottom:20px">
    <?php foreach([['確定',count($pConf),'var(--ok)'],['申請中',count($pPend),'var(--warn)'],['定員',$v['capacity'],'var(--acc)'],['残り枠',max(0,$v['capacity']-count($pConf)),'var(--tx2)']]as[$lab,$n,$c]):?>
    <div class="stat"><div class="stat-n" style="color:<?=$c?>"><?=$n?></div><div class="stat-l"><?=$lab?></div></div>
    <?php endforeach?>
  </div>
  <?php if($pPend): ?>
  <div class="card" style="border-color:rgba(245,158,11,.4)">
    <div class="card-h"><span class="card-t" style="color:var(--warn)">⏳ 承認待ち（<?=count($pPend)?>件）</span></div>
    <?php foreach($pPend as$p): ?>
    <div class="applicant-card pending">
      <div style="display:flex;align-items:center;gap:10px">
        <?=catPart(22)?>
        <div><div style="font-weight:600;font-size:.92rem"><?=h($p['volunteer_name'])?></div>
          <div style="font-size:.76rem;color:var(--tx2)"><?=rankBadge((int)$p['credit_score'])?> <?=h($p['rank'])?> · <?=$p['credit_score']?>pt</div></div>
        <span style="font-size:.74rem;color:var(--tx2);margin-left:auto"><?=h(date('Y/m/d H:i',strtotime($p['created_at'])))?></span>
      </div>
      <div style="display:flex;gap:7px;flex-wrap:wrap">
        <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="approve_join"><input type="hidden" name="pid" value="<?=$p['id']?>">
          <button class="btn btn-success btn-sm">✓ 承認</button></form>
        <form method="POST" onsubmit="return confirm('却下しますか？')"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="reject_join"><input type="hidden" name="pid" value="<?=$p['id']?>"><input type="hidden" name="note" value="定員の都合により">
          <button class="btn btn-danger btn-sm">✕ 却下</button></form>
      </div>
    </div>
    <?php endforeach ?>
  </div>
  <?php endif ?>
  <div class="card"><div class="card-h"><span class="card-t">全申請・参加状況（<?=count($parts)?>件）</span></div>
    <?php if($parts): ?>
    <div class="tw"><table>
      <thead><tr><th>名前</th><th>ランク</th><th>状態</th><th>申込日</th></tr></thead>
      <tbody><?php foreach($parts as$p):?>
      <tr><td><strong><?=h($p['volunteer_name'])?></strong></td>
        <td><?=rankBadge((int)$p['credit_score'])?> <?=h($p['rank'])?></td>
        <td><span class="tag <?=$PB[$p['status']]??'ps-cancel'?>"><?=$PL[$p['status']]??h($p['status'])?></span></td>
        <td style="font-size:.79rem;color:var(--tx2)"><?=h(date('Y/m/d H:i',strtotime($p['created_at'])))?></td>
      </tr>
      <?php endforeach?></tbody>
    </table></div>
    <?php else:?><div style="text-align:center;padding:20px;color:var(--tx2)">まだ申請がありません</div><?php endif?>
  </div>
  <?php pageEnd();exit;}

// ════════ 申請管理（企画者）ロール申請＋参加申請 ════════
if($page==='manage/requests'){
  requireLogin();if(!isOrg()){flash('error','権限がありません');redirect(homeUrl());}
  $jReqs=db()->prepare("SELECT p.*,u.volunteer_name,u.credit_score,u.rank,v.title,v.id AS vid FROM participants p JOIN users u ON u.id=p.user_id JOIN volunteers v ON v.id=p.volunteer_id WHERE v.organizer_id=? AND p.status='pending' ORDER BY p.created_at ASC");$jReqs->execute([me()['id']]);$joinReqs=$jReqs->fetchAll();
  $rReqs=db()->query("SELECT r.*,u.volunteer_name,u.user_id AS uid FROM role_requests r JOIN users u ON u.id=r.user_id WHERE r.status='pending' ORDER BY r.created_at ASC")->fetchAll();
  pageStart('申請管理','requests'); ?>
  <div class="ph"><div><h1 style="color:var(--acc)">👤 申請管理</h1><p>参加申請・ロール申請の承認・却下</p></div></div>

  <div class="card" style="<?=empty($joinReqs)?'':'border-color:rgba(245,158,11,.4)'?>">
    <div class="card-h"><span class="card-t">🐾 参加申請（<?=count($joinReqs)?>件）</span></div>
    <?php if($joinReqs): foreach($joinReqs as $req): ?>
    <div class="applicant-card pending">
      <div style="flex:1">
        <div style="font-size:.74rem;color:var(--tx2);margin-bottom:5px">「<a href="<?=url('vol/show').'&id='.$req['vid']?>" style="color:var(--acc)"><?=h($req['title'])?></a>」への参加申請</div>
        <div style="display:flex;align-items:center;gap:8px">
          <?=catPart(18)?><strong><?=h($req['volunteer_name'])?></strong>
          <span class="tag <?=$PB['confirmed']?>"><?=h($req['rank'])?></span>
          <span style="font-size:.78rem;color:var(--tx2)"><?=$req['credit_score']?>pt</span>
          <span style="font-size:.73rem;color:var(--tx2);margin-left:auto"><?=h(date('Y/m/d H:i',strtotime($req['created_at'])))?></span>
        </div>
      </div>
      <div style="display:flex;gap:7px">
        <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="approve_join"><input type="hidden" name="pid" value="<?=$req['id']?>">
          <button class="btn btn-success btn-sm">✓ 承認</button></form>
        <form method="POST" onsubmit="return confirm('却下しますか？')"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="reject_join"><input type="hidden" name="pid" value="<?=$req['id']?>"><input type="hidden" name="note" value="定員の都合により">
          <button class="btn btn-danger btn-sm">✕ 却下</button></form>
      </div>
    </div>
    <?php endforeach; else:?>
    <div style="text-align:center;padding:16px;color:var(--tx2);font-size:.86rem">未処理の参加申請はありません</div>
    <?php endif ?>
  </div>

  <div class="card">
    <div class="card-h"><span class="card-t">👤 ロール申請（<?=count($rReqs)?>件）</span></div>
    <?php if($rReqs): foreach($rReqs as $req): ?>
    <div class="applicant-card pending">
      <div style="flex:1">
        <div style="font-weight:600;margin-bottom:5px"><?=h($req['volunteer_name'])?> <span style="font-size:.78rem;color:var(--tx2)">→ 企画者</span></div>
        <div style="background:var(--s2);border-radius:8px;padding:9px;font-size:.84rem;color:var(--tx);margin-bottom:5px"><?=h($req['reason'])?></div>
        <div style="font-size:.73rem;color:var(--tx2)"><?=h(date('Y/m/d H:i',strtotime($req['created_at'])))?></div>
      </div>
      <div style="display:flex;flex-direction:column;gap:6px;min-width:200px">
        <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="approve_role_client"><input type="hidden" name="req_id" value="<?=$req['id']?>">
          <input type="text" name="note" class="fc" placeholder="承認コメント" style="font-size:.8rem;padding:5px 9px;margin-bottom:5px">
          <button class="btn btn-success btn-block" style="padding:7px">✓ 承認する</button></form>
        <form method="POST" onsubmit="var n=this.note.value.trim();return n?true:(alert('却下理由を入力してください'),false)">
          <input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="reject_role_client"><input type="hidden" name="req_id" value="<?=$req['id']?>">
          <input type="text" name="note" class="fc" placeholder="却下理由（必須）" style="font-size:.8rem;padding:5px 9px;margin-bottom:5px">
          <button class="btn btn-danger btn-block" style="padding:7px">✕ 却下する</button></form>
      </div>
    </div>
    <?php endforeach; else:?>
    <div style="text-align:center;padding:16px;color:var(--tx2);font-size:.86rem">未処理のロール申請はありません</div>
    <?php endif ?>
  </div>
  <?php pageEnd();exit;}

// ════════ 企画者：活動作成 ════════
if($page==='org/create'){
  requireLogin();if(!isOrg()){flash('error','権限がありません');redirect(homeUrl());}
  pageStart('活動を企画'); ?>
  <div class="ph"><div><h1 style="color:var(--acc)"><?=catOrg(22)?> 活動を企画する</h1><p>ボランティア活動を企画して参加者を募集します</p></div></div>
  <div class="card">
    <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="create_vol">
      <div class="fg"><label class="fl">タイトル *</label><input type="text" name="title" class="fc" maxlength="200" required placeholder="例: 地域猫のお世話ボランティア"></div>
      <div class="fg"><label class="fl">活動詳細 *</label><textarea name="description" class="fc" rows="6" required placeholder="活動内容・持ち物・注意事項・参加者へのメッセージなど"></textarea></div>
      <div class="frow"><div class="fg"><label class="fl">開催日時 *</label><input type="datetime-local" name="meeting_time" class="fc" required></div><div class="fg"><label class="fl">定員 *</label><input type="number" name="capacity" class="fc" min="1" value="10" required></div></div>
      <div class="fg">
        <label class="fl">集合場所 *</label>
        <input type="text" name="meeting_place" id="place-input" class="fc" maxlength="255" required oninput="previewMap(this.value)">
      </div>
      <!-- 場所プレビュー地図 -->
      <div id="place-map-wrap" class="map-box" style="display:none;margin-bottom:14px">
        <div id="place-map" style="height:200px"></div>
      </div>
      <div style="font-size:.72rem;color:var(--tx3);margin-bottom:10px" id="place-map-credit" style="display:none">
        © <a href="https://www.openstreetmap.org" target="_blank" style="color:var(--tx3)">OpenStreetMap</a>
      </div>
      <script>
      var _placeMap=null, _placeTimer=null;
      function previewMap(addr){
        clearTimeout(_placeTimer);
        if(!addr||addr.length<3)return;
        _placeTimer=setTimeout(function(){
          fetch('https://nominatim.openstreetmap.org/search?format=json&q='+encodeURIComponent(addr+'日本')+'&limit=1',{headers:{'Accept-Language':'ja'}})
          .then(r=>r.json()).then(data=>{
            if(!data||!data[0])return;
            var lat=parseFloat(data[0].lat),lng=parseFloat(data[0].lon);
            document.getElementById('place-map-wrap').style.display='block';
            document.getElementById('place-map-credit').style.display='block';
            if(!_placeMap){
              _placeMap=L.map('place-map',{scrollWheelZoom:false}).setView([lat,lng],15);
              L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:''}).addTo(_placeMap);
              L.marker([lat,lng]).addTo(_placeMap);
            }else{
              _placeMap.setView([lat,lng],15);
            }
          }).catch(()=>{});
        },800);
      }
      </script>
      <div class="frow"><div class="fg"><label class="fl">最寄り駅</label><input type="text" name="nearest_station" class="fc" maxlength="100"></div>
        <div class="fg"><label class="fl">エリア</label><select name="area" class="fc"><option value="">選択...</option><?php foreach(['東京','神奈川','埼玉','千葉','大阪','愛知','福岡','北海道','オンライン','その他']as$a):?><option><?=h($a)?></option><?php endforeach?></select></div></div>
      <div class="fg"><label class="fl">カテゴリ</label><select name="category" class="fc"><option value="">選択...</option><?php foreach(['動物保護','環境・清掃','子ども支援','高齢者支援','災害支援','地域活性','その他']as$c):?><option><?=h($c)?></option><?php endforeach?></select></div>
      <div style="display:flex;gap:9px;margin-top:4px"><button type="submit" class="btn btn-primary btn-lg">🚀 活動を企画する</button><a href="<?=homeUrl()?>" class="btn btn-ghost btn-lg">キャンセル</a></div>
    </form>
  </div>
  <?php pageEnd();exit;}

// ════════ 企画者：活動編集 ════════
if($page==='org/edit'){
  requireLogin();if(!isOrg()){flash('error','権限がありません');redirect(homeUrl());}
  $vid=(int)($_GET['id']??0);
  $vs=db()->prepare("SELECT * FROM volunteers WHERE id=? AND deleted_at IS NULL");$vs->execute([$vid]);$v=$vs->fetch();
  if(!$v||(!isAdmin()&&(int)$v['organizer_id']!==(int)me()['id'])){flash('error','権限がありません');redirect(homeUrl());}
  $stList=['open'=>'募集中','closed'=>'締め切り','completed'=>'完了','cancelled'=>'中止','draft'=>'下書き'];
  pageStart('活動を編集'); ?>
  <div class="ph"><div><h1 style="color:var(--acc)">✏️ 活動を編集</h1><p><?=h($v['title'])?></p></div></div>
  <div class="card">
    <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="update_vol"><input type="hidden" name="vid" value="<?=$v['id']?>">
      <div class="fg"><label class="fl">タイトル *</label><input type="text" name="title" class="fc" value="<?=h($v['title'])?>" required></div>
      <div class="fg"><label class="fl">活動詳細 *</label><textarea name="description" class="fc" rows="6" required><?=h($v['description'])?></textarea></div>
      <div class="frow"><div class="fg"><label class="fl">開催日時 *</label><input type="datetime-local" name="meeting_time" class="fc" value="<?=h(date('Y-m-d\TH:i',strtotime($v['meeting_time'])))?>" required></div><div class="fg"><label class="fl">定員 *</label><input type="number" name="capacity" class="fc" min="1" value="<?=(int)$v['capacity']?>" required></div></div>
      <div class="fg"><label class="fl">集合場所 *</label><input type="text" name="meeting_place" class="fc" value="<?=h($v['meeting_place'])?>" required></div>
      <div class="frow"><div class="fg"><label class="fl">最寄り駅</label><input type="text" name="nearest_station" class="fc" value="<?=h($v['nearest_station']??'')?>"></div>
        <div class="fg"><label class="fl">エリア</label><select name="area" class="fc"><option value="">選択...</option><?php foreach(['東京','神奈川','埼玉','千葉','大阪','愛知','福岡','北海道','オンライン','その他']as$a):?><option value="<?=h($a)?>" <?=($v['area']??'')===$a?'selected':''?>><?=h($a)?></option><?php endforeach?></select></div></div>
      <div class="frow"><div class="fg"><label class="fl">カテゴリ</label><select name="category" class="fc"><option value="">選択...</option><?php foreach(['動物保護','環境・清掃','子ども支援','高齢者支援','災害支援','地域活性','その他']as$c):?><option value="<?=h($c)?>" <?=($v['category']??'')===$c?'selected':''?>><?=h($c)?></option><?php endforeach?></select></div>
        <div class="fg"><label class="fl">ステータス</label><select name="status" class="fc"><?php foreach($stList as$k=>$l):?><option value="<?=$k?>" <?=$v['status']===$k?'selected':''?>><?=$l?></option><?php endforeach?></select></div></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px">
        <button type="submit" class="btn btn-primary btn-lg">💾 保存</button>
        <a href="<?=url('vol/show').'&id='.$v['id']?>" class="btn btn-ghost btn-lg">キャンセル</a>
      </div>
    </form>
    <?php if($v['status']!=='completed'): ?>
    <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--bd)">
      <p style="font-size:.8rem;color:var(--tx2);margin-bottom:8px">⚠ 削除すると一覧から非表示になります。完了した活動は削除せず保管することをお勧めします。</p>
      <form method="POST" onsubmit="return confirm('この活動を削除しますか？

削除後は一覧から非表示になります。
完了した活動は「完了管理」から管理することをお勧めします。')">
        <input type="hidden" name="_csrf" value="<?=csrf()?>">
        <input type="hidden" name="_action" value="delete_vol">
        <input type="hidden" name="vid" value="<?=$v['id']?>">
        <button class="btn btn-danger btn-sm">🗑 この活動を削除する</button>
      </form>
    </div>
    <?php else: ?>
    <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--bd)">
      <p style="font-size:.8rem;color:var(--ok);margin-bottom:8px">✅ この活動は完了済みです。お礼メッセージや評価は「完了管理」から確認できます。</p>
      <a href="<?=url('vol/complete').'&id='.$v['id']?>" class="btn btn-success btn-sm">💌 完了管理ページへ</a>
    </div>
    <?php endif ?>
  </div>
  <?php pageEnd();exit;}

// ════════ 企画者申請フォーム ════════
if($page==='apply/role'){
  requireLogin();if(isOrg()){flash('info','すでに企画者または管理者です');redirect(homeUrl());}
  $myReq=db()->prepare("SELECT * FROM role_requests WHERE user_id=? AND status='pending'");$myReq->execute([me()['id']]);$pending=$myReq->fetch();
  pageStart('企画者申請'); ?>
  <div class="wrap-narrow">
    <div class="ph"><div><h1 style="color:var(--acc)"><?=catOrg(22)?> 企画者に申請する</h1><p>申請後、管理者または企画者が審査します</p></div></div>
    <?php if($pending): ?>
    <div class="alert a-info">🐾 現在審査中の申請があります。管理者の承認をお待ちください。</div>
    <div class="card" style="font-size:.84rem;color:var(--tx2)">
      <div>申請日: <?=h(date('Y/m/d H:i',strtotime($pending['created_at'])))?></div>
      <div style="margin-top:8px;background:var(--s2);border-radius:8px;padding:10px"><?=h($pending['reason'])?></div>
    </div>
    <?php else: ?>
    <div class="card" style="border-color:var(--acc);background:var(--acc3);padding:14px;margin-bottom:14px">
      <div style="display:flex;align-items:center;gap:12px">
        <?=catOrg(36)?>
        <div><div style="font-weight:600;color:var(--acc2);margin-bottom:3px">企画者になると...</div>
          <div style="font-size:.84rem;color:var(--tx2)">✓ 活動の作成・編集・削除<br>✓ 参加者の承認・却下<br>✓ ロール申請の審査</div></div>
      </div>
    </div>
    <div class="card">
      <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="apply_role">
        <div class="fg"><label class="fl">申請理由 *<span style="color:var(--tx2);font-weight:400">（管理者が審査します）</span></label>
          <textarea name="reason" class="fc" rows="5" required placeholder="企画したい活動の内容・理由などをご記入ください"></textarea></div>
        <div style="display:flex;gap:9px"><button type="submit" class="btn btn-primary btn-lg">📝 申請する</button><a href="<?=homeUrl()?>" class="btn btn-ghost btn-lg">キャンセル</a></div>
      </form>
    </div>
    <?php endif ?>
  </div>
  <?php pageEnd();exit;}

// ════════ 通知 ════════
if($page==='notifications'){
  requireLogin();
  $notifList=[];$hasUnread=false;
  try{
    $notifs=db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 60");
    $notifs->execute([me()['id']]);$notifList=$notifs->fetchAll();
    $hasUnread=!empty(array_filter($notifList,fn($n)=>!$n['is_read']));
    db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([me()['id']]);
  }catch(PDOException $e){
    flash('error','通知テーブルが見つかりません。管理コンソールの「マイグレーション」を実行してください。');
  }
  pageStart('通知','notifications'); ?>
  <div class="ph"><div><h1>🔔 通知</h1></div>
    <?php if($hasUnread):?><span style="font-size:.82rem;color:var(--tx2)">すべて既読にしました</span><?php endif?></div>
  <?php if($notifList): foreach($notifList as $n): $unread=!$n['is_read']; ?>
  <div class="notif-item <?=$unread?'unread':'read'?>">
    <?php if($unread):?><div class="notif-dot"></div><?php endif?>
    <div style="flex:1">
      <div style="font-weight:600;font-size:.92rem;margin-bottom:4px;color:var(--tx)"><?=h($n['title'])?></div>
      <?php if($n['body']):?><div style="font-size:.84rem;color:var(--tx2);line-height:1.6;white-space:pre-wrap"><?=h($n['body'])?></div><?php endif?>
      <div style="font-size:.73rem;color:var(--tx2);margin-top:6px"><?=h(date('Y年m月d日 H:i',strtotime($n['created_at'])))?></div>
    </div>
    <?php if($n['related_type']==='volunteers'&&$n['related_id']):?>
    <a href="<?=url('vol/show').'&id='.$n['related_id']?>" class="btn btn-ghost btn-sm" style="white-space:nowrap">詳細を見る</a>
    <?php endif?>
  </div>
  <?php endforeach; else:?>
  <div style="text-align:center;padding:60px;color:var(--tx2)"><?=catPart(44)?><br><br>通知はありません</div>
  <?php endif?>
  <?php pageEnd();exit;}

// ════════ つながりリスト ════════
if($page==='connections'){
  requireLogin();
  try{
    $favs=db()->prepare("SELECT c.*,u.volunteer_name,u.credit_score,u.rank,u.role FROM user_connections c JOIN users u ON u.id=c.connected_user_id WHERE c.user_id=? ORDER BY c.is_favorite DESC,c.created_at DESC");
    $favs->execute([me()['id']]);$conns=$favs->fetchAll();
  }catch(PDOException $e){$conns=[];}
  $favCount=count(array_filter($conns,fn($c)=>$c['is_favorite']));
  pageStart('つながりリスト','connections'); ?>
  <div class="ph">
    <div><h1 style="color:var(--acc)">🐾 つながりリスト</h1>
      <p style="color:var(--tx2)">一緒にボランティアをした <?=count($conns)?> 人 ／ お気に入り <?=$favCount?> 人</p></div>
  </div>

  <!-- フィルタータブ -->
  <div style="display:flex;gap:8px;margin-bottom:16px;border-bottom:1px solid var(--bd);padding-bottom:12px">
    <?php $filterFav=($_GET['fav']??'')==='1'; ?>
    <a href="<?=url('connections')?>" class="btn <?=$filterFav?'btn-ghost':'btn-primary'?> btn-sm">全員（<?=count($conns)?>）</a>
    <a href="<?=url('connections').'&fav=1'?>" class="btn <?=$filterFav?'btn-primary':'btn-ghost'?> btn-sm">⭐ お気に入り（<?=$favCount?>）</a>
  </div>

  <?php
  $display=$filterFav?array_filter($conns,fn($c)=>$c['is_favorite']):$conns;
  if($display): foreach($display as $conn): ?>
  <div class="card" style="border-color:<?=$conn['is_favorite']?'rgba(245,158,11,.35)':'var(--bd)'?>">
    <div style="display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap">
      <!-- アバター＆基本情報 -->
      <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:200px">
        <div style="font-size:1.8rem;filter:drop-shadow(0 0 6px var(--acc))"><?=(in_array($conn['role'],['organizer','admin'])?catOrg(32):catPart(32))?></div>
        <div>
          <div style="font-weight:700;font-size:.95rem">
            <?=$conn['nickname']?h($conn['nickname']):h($conn['volunteer_name'])?>
            <?php if($conn['nickname']): ?><span style="font-size:.74rem;color:var(--tx2);font-weight:400">（<?=h($conn['volunteer_name'])?>）</span><?php endif?>
          </div>
          <div style="font-size:.78rem;color:var(--tx2);margin-top:2px"><?=rankBadge((int)$conn['credit_score'])?> <?=h($conn['rank'])?> · <?=$conn['credit_score']?>pt</div>
          <div style="font-size:.74rem;color:var(--tx3);margin-top:2px">🐾 <?=h(date('Y年m月d日',strtotime($conn['created_at'])))?>につながりました</div>
          <?php if($conn['note']): ?>
          <div style="font-size:.8rem;color:var(--tx2);margin-top:4px;background:var(--s2);border-radius:6px;padding:5px 8px"><?=h($conn['note'])?></div>
          <?php endif?>
        </div>
      </div>
      <!-- 操作ボタン -->
      <div style="display:flex;gap:7px;align-items:flex-start;flex-wrap:wrap">
        <!-- お気に入りトグル -->
        <form method="POST">
          <input type="hidden" name="_csrf" value="<?=csrf()?>">
          <input type="hidden" name="_action" value="toggle_fav">
          <input type="hidden" name="cid" value="<?=$conn['id']?>">
          <button class="btn btn-sm" style="background:<?=$conn['is_favorite']?'rgba(245,158,11,.25)':'var(--s2)'?>;color:<?=$conn['is_favorite']?'var(--warn)':'var(--tx2)'?>;border:1px solid <?=$conn['is_favorite']?'rgba(245,158,11,.4)':'var(--bd)'?>">
            <?=$conn['is_favorite']?'⭐ お気に入り':'☆ お気に入り登録'?>
          </button>
        </form>
        <!-- 編集トグル -->
        <button class="btn btn-ghost btn-sm" onclick="this.closest('.card').querySelector('.edit-form').classList.toggle('hidden')" style="font-size:.78rem">✏️ 編集</button>
        <!-- 削除 -->
        <form method="POST" onsubmit="return confirm('つながりリストから削除しますか？')">
          <input type="hidden" name="_csrf" value="<?=csrf()?>">
          <input type="hidden" name="_action" value="remove_connection">
          <input type="hidden" name="cid" value="<?=$conn['id']?>">
          <button class="btn btn-ghost btn-sm" style="color:var(--ng)">✕ 削除</button>
        </form>
      </div>
    </div>
    <!-- 編集フォーム（非表示→クリックで展開） -->
    <div class="edit-form hidden" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--bd)">
      <form method="POST">
        <input type="hidden" name="_csrf" value="<?=csrf()?>">
        <input type="hidden" name="_action" value="update_connection">
        <input type="hidden" name="cid" value="<?=$conn['id']?>">
        <div style="display:grid;grid-template-columns:1fr 2fr;gap:10px;align-items:end">
          <div class="fg" style="margin:0"><label class="fl">ニックネーム（任意）</label>
            <input type="text" name="nickname" class="fc" value="<?=h($conn['nickname']??'')?>" placeholder="例: ねこちゃん先輩" maxlength="50"></div>
          <div class="fg" style="margin:0"><label class="fl">メモ（任意）</label>
            <input type="text" name="note" class="fc" value="<?=h($conn['note']??'')?>" placeholder="例: 地域猫活動でよく一緒になる" maxlength="200"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:8px">💾 保存</button>
        <button type="button" class="btn btn-ghost btn-sm" style="margin-top:8px" onclick="this.closest('.edit-form').classList.add('hidden')">キャンセル</button>
      </form>
    </div>
  </div>
  <style>.hidden{display:none!important}</style>
  <?php endforeach;
  else: ?>
  <div style="text-align:center;padding:50px;color:var(--tx2)">
    <?=catPart(44)?><br><br>
    <?=$filterFav?'お気に入りに登録した人がいません':'まだつながった人がいません'?><br>
    <span style="font-size:.84rem">活動を完了すると、一緒に参加した人が自動的にリストに追加されます</span>
  </div>
  <?php endif ?>
  <?php pageEnd();exit;}

// ════════ プロフィール ════════
if($page==='profile'){
  requireLogin();$u=me();
  $hist=db()->prepare("SELECT * FROM credit_score_logs WHERE user_id=? ORDER BY created_at DESC LIMIT 20");$hist->execute([$u['id']]);$history=$hist->fetchAll();
  $jCnt=(int)db()->query("SELECT COUNT(*) FROM participants WHERE user_id={$u['id']} AND status='confirmed'")->fetchColumn();
  $myReq=db()->prepare("SELECT * FROM role_requests WHERE user_id=? ORDER BY created_at DESC LIMIT 1");$myReq->execute([$u['id']]);$latestReq=$myReq->fetch();
  $ranks=[[0,'ビギナー','🐱',50],[50,'チャレンジャー','🐈',100],[100,'レギュラー','🐾',150],[150,'エキスパート','⭐',200],[200,'マスター','🌟',300],[300,'グランドマスター','💫',500],[500,'レジェンド','🏆',PHP_INT_MAX]];
  $rName='ビギナー';$rMin=0;$rMax=50;$nextRank=null;
  foreach($ranks as$i=>[$min,$name,$badge,$max]){if((int)$u['credit_score']>=$min&&(int)$u['credit_score']<$max){$rName=$name;$rMin=$min;$rMax=$max;$nextRank=$ranks[$i+1]??null;break;}}
  $pct=$rMax<PHP_INT_MAX?min(100,round(((int)$u['credit_score']-$rMin)/($rMax-$rMin)*100)):100;
  pageStart('マイページ','profile'); ?>
  <div class="ph"><h1 style="color:var(--acc)">👤 マイページ</h1></div>
  <div class="g2" style="align-items:start">
    <div>
      <div class="card" style="text-align:center">
        <div style="filter:drop-shadow(0 0 12px var(--acc));margin-bottom:10px"><?=(isOrg()?catOrg(56):catPart(56))?></div>
        <h2 style="font-family:var(--fh);font-size:1.1rem;margin-bottom:4px"><?=h($u['volunteer_name'])?></h2>
        <div style="margin-bottom:14px"><span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:.76rem;font-weight:600;border:1px solid var(--bd2);background:var(--s2)"><?=(isOrg()?catOrg(13).' 企画者':catPart(13).' 参加者')?></span></div>
        <div style="background:var(--s2);border:1px solid var(--bd);border-radius:10px;padding:14px;margin-bottom:12px">
          <div style="font-size:.7rem;color:var(--tx2);margin-bottom:3px">現在のランク</div>
          <div style="font-family:var(--fh);font-size:1.1rem;color:var(--acc);margin-bottom:2px"><?=$rName?></div>
          <div style="font-size:1.8rem;font-weight:700;color:var(--tx);margin:5px 0"><?=number_format($u['credit_score'])?> pt</div>
          <?php if($nextRank):?><div style="font-size:.7rem;color:var(--tx2);margin-bottom:4px">次ランクまで <?=$nextRank[0]-(int)$u['credit_score']?>pt</div><div class="rankbar"><div class="rankfill" style="width:<?=$pct?>%"></div></div>
          <?php else:?><div style="font-size:.74rem;color:var(--warn)">👑 最高ランク達成！</div><?php endif?>
        </div>
        <div class="g2" style="gap:8px;margin-bottom:12px">
          <div class="stat"><div class="stat-n" style="color:var(--acc)"><?=$jCnt?></div><div class="stat-l">参加確定</div></div>
          <div class="stat"><div class="stat-n" style="color:var(--ok)"><?=(int)db()->query("SELECT COUNT(*) FROM participants WHERE user_id={$u['id']} AND status='attended'")->fetchColumn()?></div><div class="stat-l">完了</div></div>
        </div>
        <a href="<?=homeUrl()?>" class="btn btn-ghost btn-block btn-sm">← ホームへ</a>
      </div>
      <?php if(!isOrg()):?>
      <div class="card">
        <div style="font-size:.8rem;color:var(--acc);font-weight:600;margin-bottom:8px">企画者申請</div>
        <?php if($latestReq&&$latestReq['status']==='pending'):?><div style="font-size:.82rem;color:var(--tx2)">🐾 審査中...</div>
        <?php elseif($latestReq&&$latestReq['status']==='approved'):?><div style="font-size:.82rem;color:var(--ok)">✓ 承認済みです</div>
        <?php else:?><a href="<?=url('apply/role')?>" class="btn btn-primary btn-block btn-sm">📝 企画者に申請する</a><?php endif?>
      </div>
      <?php endif?>
      <div class="card"><div class="card-h"><span class="card-t">🏆 ランク一覧</span></div>
        <?php foreach($ranks as[$min,$name,$badge,$max]):$cur=$name===$rName;?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:5px 0;border-bottom:1px solid var(--bd);font-size:.8rem;color:<?=$cur?'var(--acc)':'var(--tx2)'?>;font-weight:<?=$cur?'600':'400'?>">
          <span><?=$badge?> <?=$name?></span><span style="font-size:.72rem"><?=$min?>pt<?=$max<PHP_INT_MAX?'〜'.$max.'pt':'〜'?></span>
        </div>
        <?php endforeach?>
      </div>
    </div>
    <div>
      <div class="card"><div class="card-h"><span class="card-t">📊 信用スコア履歴</span></div>
        <?php if($history):?><div class="tw"><table>
          <thead><tr><th>日時</th><th>変動</th><th>スコア</th><th>理由</th></tr></thead>
          <tbody><?php foreach($history as$l):?>
          <tr><td style="color:var(--tx2);font-size:.78rem;white-space:nowrap"><?=h(date('m/d H:i',strtotime($l['created_at'])))?></td>
            <td><span class="tag <?=(int)$l['score_change']>=0?'ps-confirmed':'ps-rejected'?>"><?=(int)$l['score_change']>=0?'+':''?><?=$l['score_change']?></span></td>
            <td style="font-weight:600;color:var(--acc)"><?=$l['score_after']?></td>
            <td style="color:var(--tx2);font-size:.81rem"><?=h($l['reason'])?></td>
          </tr>
          <?php endforeach?></tbody>
        </table></div>
        <?php else:?><p style="color:var(--tx2);text-align:center;padding:14px;font-size:.83rem">スコア履歴なし</p><?php endif?>
      </div>
    </div>
  </div>
  <?php pageEnd();exit;}

// ════════ ログイン ════════
if($page==='login'){
  if(isLogin())redirect(homeUrl());
  pageStart('ログイン'); ?>
  <div class="auth-box">
    <div class="auth-logo">
      <div style="filter:drop-shadow(0 0 18px rgba(244,143,177,.5));margin-bottom:10px"><?=catPart(64)?></div>
      <h1 style="font-family:var(--fh);font-size:1.4rem;background:linear-gradient(135deg,var(--org),var(--part));-webkit-background-clip:text;-webkit-text-fill-color:transparent">れいわCats</h1>
      <p style="color:var(--tx2);font-size:.84rem;margin-top:4px">ボランティアマッチングシステム</p>
    </div>
    <div class="card" style="border-color:rgba(244,143,177,.25)">
      <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="login">
        <div class="fg"><label class="fl">ユーザーID または ボランティア名</label><input type="text" name="user_id" class="fc" autofocus required placeholder="例: admin001 または ねこ好き花子"></div>
        <div class="fg"><label class="fl">パスワード</label><input type="password" name="password" class="fc" required placeholder="••••••••"></div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:4px">ログイン →</button>
      </form>
    </div>
    <div style="text-align:center;margin-top:14px;color:var(--tx2);font-size:.84rem">
      アカウントをお持ちでない方は <a href="<?=url('register')?>" style="color:var(--acc)">新規登録</a>
    </div>
  </div>
  <?php pageEnd();exit;}

// ════════ 新規登録 ════════
if($page==='register'){
  if(isLogin())redirect(homeUrl());
  pageStart('新規登録'); ?>
  <div class="auth-box" style="max-width:440px">
    <div class="auth-logo">
      <div style="margin-bottom:8px"><?=catPart(50)?></div>
      <h1 style="font-family:var(--fh);font-size:1.25rem;color:var(--tx)">新規登録</h1>
      <p style="color:var(--tx2);font-size:.83rem;margin-top:3px">れいわCatsに参加しましょう</p>
    </div>
    <div class="card" style="border-color:rgba(244,143,177,.25)">
      <form method="POST"><input type="hidden" name="_csrf" value="<?=csrf()?>"><input type="hidden" name="_action" value="register">
        <div class="fg"><label class="fl">ニックネーム * <span style="font-size:.75rem;color:var(--tx3);font-weight:400">（活動での表示名・一意）</span></label><input type="text" name="volunteer_name" class="fc" maxlength="50" required placeholder="例: ねこ好き花子"></div>
        <div class="fg"><label class="fl">本名 <span style="font-size:.75rem;color:var(--tx3);font-weight:400">（任意・非公開）</span></label><input type="text" name="name" class="fc" maxlength="100" placeholder="山田 花子（省略可）"></div>
        <div class="frow"><div class="fg"><label class="fl">パスワード * （8文字以上）</label><input type="password" name="password" class="fc" minlength="8" required></div>
          <div class="fg"><label class="fl">パスワード確認</label><input type="password" name="password2" class="fc" required></div></div>
        <div style="background:var(--s2);border:1px solid var(--bd);border-radius:9px;padding:11px;font-size:.8rem;color:var(--tx2);margin-bottom:12px;display:flex;align-items:flex-start;gap:8px">
          <?=catPart(18)?>
          <div>初期ロールは <strong style="color:var(--part)">「参加者」</strong> です。登録後に企画者へ申請できます。<br><span style="font-size:.8rem;opacity:.8">本名は任意です。未入力の場合はニックネームで登録されます。</span></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">🐾 アカウントを作成する</button>
      </form>
    </div>
    <div style="text-align:center;margin-top:12px;color:var(--tx2);font-size:.83rem">すでにアカウントをお持ちの方は <a href="<?=url('login')?>" style="color:var(--acc)">ログイン</a></div>
  </div>
  <?php pageEnd();exit;}

redirect(isLogin()?homeUrl():url('login'));
APP;

    $code = $config_block . $app;
    $filePath = __DIR__ . '/' . $filename;
    if (file_put_contents($filePath, $code) !== false) {
        return ['ok' => true, 'message' => "{$filename} を生成しました（".number_format(strlen($code))."バイト）"];
    }
    return ['ok' => false, 'message' => "{$filename} の書き込みに失敗しました"];
}
