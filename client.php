<?php
date_default_timezone_set('Asia/Tokyo');
session_name('reiwa_client');  // admin.phpのセッションと分離
/**
 * れいわCats — クライアントアプリ 生成日時: 2026-04-05 13:17:53
 */
// 環境変数が設定されていればそちらを優先（クラウド環境向け）
$CFG=[
    'host'     => getenv('DB_HOST')     ?: '127.0.0.1',
    'port'     => (int)(getenv('DB_PORT') ?: 3306),
    'database' => getenv('DB_NAME')     ?: 'reiwa_cats',
    'username' => getenv('DB_USER')     ?: 'root',
    'password' => getenv('DB_PASS')     ?: '',
    'charset'  => 'utf8mb4',
];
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