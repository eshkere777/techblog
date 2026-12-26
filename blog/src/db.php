<?php
$dsn='mysql:host='.getenv('DB_HOST').';port='.(getenv('DB_PORT')?:3306).';dbname='.getenv('DB_NAME').';charset=utf8mb4';
$db=new PDO($dsn,getenv('DB_USER'),getenv('DB_PASS'),[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
]);
function query($sql,...$params){
 global $db;
 $stmt=$db->prepare($sql);
 $stmt->execute($params);
 return $stmt;
}
function one($sql,...$params){return query($sql,...$params)->fetch();}
const TOPICS=['Разработка','Дизайн','SEO','Аналитика','Безопасность'];
