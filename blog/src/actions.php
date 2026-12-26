<?php
if(!hash_equals($csrf,val('csrf'))){http_response_code(403);exit('Обновите страницу и повторите действие.');}
$id=(int)val('id');
$action=val('action');
if($path==='/api/impression'){
 $key=val('token');
 $test=$_SESSION['tests'][$key]??null;
 if(!$test)fail('Нет теста');
 [$post,$ver,$v]=$test;
 query("INSERT IGNORE INTO impressions(token,post,version,variant) SELECT ?,id,version,? FROM posts WHERE id=? AND version=? AND winner IS NULL AND alt<>''",$key,$v,$post,$ver);
 if(val('click'))query("UPDATE impressions SET clicked=1 WHERE token=?",$key);
 exit('ok');
}
if($action==='login'||$action==='register'){
 $email=mb_strtolower(val('email'));
 $pass=is_string($_POST['password']??null)?$_POST['password']:'';
 $ip=$_SERVER['REMOTE_ADDR'];
 query("DELETE FROM attempts WHERE created<NOW()-INTERVAL 15 MINUTE");
 if(one("SELECT COUNT(*) n FROM attempts WHERE ip=?",$ip)['n']>=8)fail('Слишком много попыток. Попробуйте через 15 минут.');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)fail('Проверьте адрес почты.');
 $user=one('SELECT * FROM users WHERE email=?',$email);
 if($action==='register'){
  $name=val('name');
  if(!$name||mb_strlen($name)>50||mb_strlen($pass)<8||strlen($pass)>72||str_contains($pass,"\0"))fail('Укажите имя и пароль от 8 символов до 72 байт.');
  if($user)fail('Эта почта уже зарегистрирована.');
  query('INSERT INTO users(name,email,pass) VALUES(?,?,?)',$name,$email,password_hash($pass,PASSWORD_DEFAULT));
  $user=['id'=>$db->lastInsertId()];
 }elseif(!$user||$user['blocked']||strlen($pass)>72||!password_verify($pass,$user['pass'])){
  query('INSERT INTO attempts(ip) VALUES(?)',$ip);
  fail('Проверьте почту и пароль или обратитесь к администратору.');
 }
 session_regenerate_id(true);
 $_SESSION=['uid'=>$user['id']];
 $next=val('next');
 go(preg_match('~^/(edit|saved|post/[0-9]+)$~D',$next)?$next:'/cabinet');
}
needUser();
$p=article($id);
switch($action){
 case 'logout':session_destroy();go('/');
 case 'save':
  if($id&&!owns($p))fail('Недостаточно прав',403);
  $a=val('title');$b=val('alt');$intro=val('intro');$body=val('body');$topic=val('topic');
  if(!$a||!$body||mb_strlen($a)>150||mb_strlen($b)>150||$b===$a||mb_strlen($intro)>350||strlen($body)>60000||!in_array($topic,TOPICS,true))fail('Проверьте заголовки, рубрику и длину текста. Варианты должны отличаться.');
  $art=['grid','palette','search','chart','lock'][array_search($topic,TOPICS)];
  if(!$intro)$intro=mb_substr($body,0,150);
  if($id){
   $reset=$a!==$p['title']||$b!==$p['alt'];
   query('UPDATE posts SET title=?,alt=?,topic=?,art=?,intro=?,body=?,version=version+?,winner=IF(?,NULL,winner) WHERE id=?',$a,$b,$topic,$topic===$p['topic']?$p['art']:$art,$intro,$body,(int)$reset,(int)$reset,$id);
  }else{
   query('INSERT INTO posts(title,alt,topic,art,intro,body,author) VALUES(?,?,?,?,?,?,?)',$a,$b,$topic,$art,$intro,$body,$uid);
   $id=$db->lastInsertId();
  }
  go('/post/'.$id);
 case 'delete':
  if(!owns($p))fail('Недостаточно прав',403);
  query('DELETE FROM posts WHERE id=?',$id);go('/cabinet');
 case 'winner':
  if(!owns($p)||!$p['alt']||!in_array(val('v'),['A','B','reset'],true))fail('Проверьте тест.');
  if(val('v')==='reset')query('UPDATE posts SET winner=NULL, version=version+1 WHERE id=?',$id);
  else query('UPDATE posts SET winner=? WHERE id=?',val('v'),$id);
  go('/tests');
 case 'comment':
  $body=val('body');
  if(!$p||!$body||mb_strlen($body)>3000)fail('Введите комментарий до 3000 символов.');
  query("INSERT INTO comments(post,author,body) VALUES(?,?,?)",$id,$uid,$body);
  $_SESSION['goal']=true;go("/post/$id#comments");
 case 'remove':
  $c=one('SELECT * FROM comments WHERE id=?',$id);
  if(!owns($c)&&!owns(article($c['post']??0)))fail('Нет доступа',403);
  query('DELETE FROM comments WHERE id=?',$id);go('/post/'.$c['post'].'#comments');
 case 'bookmark':
  if(!$p)fail('Статья удалена');
  if(query("DELETE FROM bookmarks WHERE user_id=? AND post=?",$uid,$id)->rowCount())exit('0');
  query('INSERT IGNORE INTO bookmarks VALUES(?,?)',$uid,$id);exit('1');
 case 'block':
  if($admin)query("UPDATE users SET blocked=1-blocked WHERE id=? AND role<>'admin'",$id);
  go('/admin');
 case 'audit':
  if($id&&!article($id))fail('Статья удалена');
  query('INSERT INTO audits(user_id,path,score,ms) VALUES(?,?,?,?)',$uid,$id?"/post/$id":'/',max(0,min(100,(int)val('score'))),max(0,min(3600000,(int)val('ms'))));
  exit('ok');
 default:fail('Неизвестное действие');
}
