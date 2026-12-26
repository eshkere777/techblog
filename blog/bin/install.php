<?php
require __DIR__.'/../src/db.php';
foreach(explode(';',trim(file_get_contents(__DIR__.'/schema.sql'),";\r\n ")) as $sql)$db->exec($sql);
if(one("SELECT id FROM users WHERE role='admin'"))exit;
if(strlen(getenv('ADMIN_PASSWORD'))<12 || !filter_var(getenv('ADMIN_EMAIL'),FILTER_VALIDATE_EMAIL))exit(1);
$db->beginTransaction();
query("INSERT INTO users(name,email,pass,role) VALUES(?,?,?,'admin')",'Редакция',getenv('ADMIN_EMAIL'),password_hash(getenv('ADMIN_PASSWORD'),PASSWORD_DEFAULT));
$ids=[];
foreach(['Анна Соколова','Илья Морозов','Мария Волкова','Никита Орлов'] as $i=>$name){
 query("INSERT INTO users(name,email,pass) VALUES(?,?,?)",$name,"demo$i@techblog.invalid",password_hash(bin2hex(random_bytes(26)),PASSWORD_DEFAULT));
 $ids[]=$db->lastInsertId();
}
foreach(require __DIR__.'/posts.php' as $i=>[$title,$alt,$topic,$art,$intro,$body,$author]){
 query("INSERT INTO posts(title,alt,topic,art,intro,body,author,created) VALUES(?,?,?,?,?,?,?,NOW()-INTERVAL ? DAY)",$title,$alt,TOPICS[$topic],$art,$intro,$body,$ids[$author],$i);
 $post=$db->lastInsertId();
 if($i<4)query('INSERT INTO comments(post,author,body) VALUES(?,?,?)',$post,$ids[($author+1)%4],['На мобильной версии больше всего помогла замена большой обложки на WebP.','А как лучше сверстать последнюю неполную строку?','Я ещё проверяю контраст при минимальной яркости экрана.','У нас чаще всего повторялось название рубрики в title.'][$i]);
}
$db->commit();
