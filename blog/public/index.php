<?php
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)?:'/';
if(PHP_SAPI==='cli-server' && preg_match('~^/assets/[a-z0-9._-]+\.(svg|css|js|woff2|txt)$~iD',$path)&&is_file(__DIR__.$path)){ini_set('zlib.output_compression','0');return false;}
require __DIR__.'/../src/db.php';
$base=rtrim(getenv('APP_URL'),'/');
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function go($url){header('Location: '.$url,true,303);exit;}
function val($key){return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function param($key){return is_string($_GET[$key]??null)?trim($_GET[$key]):'';}
if($path==='/robots.txt'){
 header('Content-Type: text/plain; charset=UTF-8');
 exit("User-agent: *\nDisallow: /cabinet\nDisallow: /admin\nDisallow: /edit\nSitemap: $base/sitemap.xml");
}
if($path==='/sitemap.xml'){
 header('Content-Type: application/xml');
 echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
 foreach(array_merge(['/','/authors'],array_map(fn($id)=>'/post/'.$id,query("SELECT id FROM posts")->fetchAll(PDO::FETCH_COLUMN))) as $u)echo '<url><loc>'.h($base.$u).'</loc></url>';
 exit('</urlset>');
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
session_name('techblog');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','cookie_secure'=>str_starts_with($base,'https:'),'use_strict_mode'=>1]);
if(time()-($_SESSION['last']??time())>900)$_SESSION=[];
$_SESSION['last']=time();
$csrf=$_SESSION['csrf']??=bin2hex(random_bytes(24));
$me=one("SELECT id,name,email,role FROM users WHERE id=? AND blocked=0",$_SESSION['uid']??0);
$uid=$me['id']??0;
$admin=($me['role']??'')==='admin';
function owns($p){global $uid,$admin;return $p&&($admin||$p['author']==$uid);}
function field(){global $csrf;echo '<input type="hidden" name="csrf" value="'.$csrf.'">';}
function needUser(){global $uid,$path;if(!$uid)go('/login?next='.urlencode($path));}
function fail($msg,$code=400){
 if(str_starts_with($GLOBALS['path'],'/api/')){http_response_code($code);exit($msg);}
 $_SESSION['error']=$msg; go($GLOBALS['path']);
}
$common="SELECT p.*,u.name,(SELECT COUNT(*) FROM comments c WHERE c.post=p.id) AS replies FROM posts p JOIN users u ON p.author=u.id ";
function article($id){global $common;return one($common."WHERE p.id=?",$id);}
function headline($p){return $p['winner']==='B'?$p['alt']:$p['title'];}
if($_SERVER['REQUEST_METHOD']==='POST')require __DIR__.'/../src/actions.php';
require __DIR__.'/../src/view.php';

