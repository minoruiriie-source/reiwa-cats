<?php
/**
 * れいわCats — REST APIサーバー
 * このファイルは admin.php から自動生成されました。
 * 生成日時: 
 *
 * アクセス例:
 *   POST api.php/login
 *   GET  api.php/volunteers
 *   GET  api.php/volunteers/1
 */

// ── 設定 ─────────────────────────────────────────────────────
$CFG = [
    'host'         => '127.0.0.1',
    'port'         => 3306,
    'database'     => 'reiwa_cats',
    'username'     => 'root',
    'password'     => '',
    'charset'      => 'utf8mb4',
    'token_secret' => 'reiwa-cats-secret-change-me-2024',
    'token_ttl'    => 86400,
];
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