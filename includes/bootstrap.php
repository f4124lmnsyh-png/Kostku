<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    $https=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
    session_set_cookie_params(['httponly'=>true,'secure'=>$https,'samesite'=>'Lax','path'=>'/']);
    session_start();
}
if(PHP_SAPI!=='cli'&&!headers_sent()){
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
require_once __DIR__.'/../config/database.php';
function e(?string $value):string{return htmlspecialchars($value??'',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrf_token():string{if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));return $_SESSION['csrf_token'];}
function verify_csrf(?string $token):bool{return is_string($token)&&isset($_SESSION['csrf_token'])&&hash_equals($_SESSION['csrf_token'],$token);}
function create_notification(PDO $pdo,int $userId,string $title,string $message,?string $link=null):void{
 if($userId<1)return;$q=$pdo->prepare('INSERT INTO notifications(user_id,title,message,link) VALUES(?,?,?,?)');
 $q->execute([$userId,mb_substr($title,0,160),mb_substr($message,0,500),$link]);
}
function require_role(string $role):void{
 if(empty($_SESSION['user_id'])||($_SESSION['user_role']??'')!==$role){
  $script=$_SERVER['SCRIPT_NAME']??'';
  header('Location: '.((str_contains($script,'/pemilik/')||str_contains($script,'/penyewa/'))?'../login.php':'login.php'));exit;
 }
}
