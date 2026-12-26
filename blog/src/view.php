<?php
function icon($name){
 $paths=[
 'search'=>'M17 17l5 5M19 11a8 8 0 1 1-16 0 8 8 0 1 1 16 0',
 'pen'=>'M4 16L17 3Q18 2 19 3L21 5Q22 6 21 7L8 20L3 21Z M15 5L19 9',
 'save'=>'M5 21V5Q5 3 7 3H17Q19 3 19 5V21L12 16Z',
 'arrow'=>'M4 12H20M14 6L20 12L14 18',
 'clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7V12L15 14',
 'chat'=>'M21 11Q21 20 12 20L8 19L3 21L4 16Q0 3 12 3Q21 3 21 11Z',
 'sort'=>'M4 6H21M4 12H16M4 18H11',
 'star'=>'M12 2L15 9L22 10L17 15L18 22L12 18L6 22L7 15L2 10L9 9Z'
 ];
 return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="'.$paths[$name].'"/></svg>';
}
function cover($p){
 $alt=['pc'=>'Компьютер с открытым редактором кода','grid'=>'Сетка блоков в окне браузера','search'=>'Лупа над страницей с графиком','palette'=>'Веер цветовых образцов','chart'=>'Столбцы графика','lock'=>'Замок'];
 $art=$p['art'];
 return '<img width="400" height="210" class="art '.$art.'" src="/assets/'.$art.'.svg" alt="'.$alt[$art].'">';
}
function dateRu($d){$t=strtotime($d);return date('j',$t).' '.explode(' ','- января февраля марта апреля мая июня июля августа сентября октября ноября декабря')[date('n',$t)].date(' Y',$t);}
function metaRow($p){
 echo '<div class="meta"><span>'.h($p['name']).'</span> · '.dateRu($p['created']).' '.icon('clock').max(1,ceil(mb_strlen($p['body'])/950)).' мин '.icon('chat').$p['replies'].'</div>';
}
function ab($p){
 global $path;
 if(!$p['alt']||$p['winner']||$path!=='/')return [headline($p),''];
 $key=bin2hex(random_bytes(16));
 $v=random_int(0,1)?'A':'B';
 $_SESSION['tests'][$key]=[$p['id'],$p['version'],$v];
 $_SESSION['tests']=array_slice($_SESSION['tests'],-200,null,true);
 return [$v==='A'?$p['title']:$p['alt'],' data-token="'.$key.'"'];
}
function book($p){
 global $saved;
 $on=in_array($p['id'],$saved);
 echo '<button class="save" aria-label="Закладка" title="Закладка" aria-pressed="'.($on?'true':'false').'" data-save="'.$p['id'].'">'.icon('save').'</button>';
}
function formAction($action,$id,$label,$confirm=false){
 echo '<form method="post" '.($confirm?'data-confirm':'').'>';
 field();
 echo '<input type="hidden" name="id" value="'.$id.'"><button class="link" name="action" value="'.$action.'">'.$label.'</button></form>';
}
$titles=['/'=>'Лента статей','/authors'=>'Авторы','/saved'=>'Закладки','/login'=>'Вход','/register'=>'Регистрация','/cabinet'=>'Личный кабинет','/admin'=>'Администрирование','/edit'=>'Новая статья','/tests'=>'A/B-тесты','/seo'=>'SEO-аудит'];
if(in_array($path,['/saved','/edit','/tests','/seo','/cabinet','/admin']))needUser();
$title=$titles[$path]??null;
$post=null;
if(preg_match('~^/post/([1-9][0-9]*)$~D',$path,$m)&&($post=article($m[1])))$title=headline($post);
if($path==='/edit'&&param('id')){
 $post=article((int)param('id'));
 if(!owns($post))go('/cabinet');
 $title='Редактирование статьи';
}
if($path==='/admin'&&!$admin)go('/cabinet');
if(!$title){http_response_code(404);$title='Страница не найдена';}
$saved=$uid?query('SELECT post FROM bookmarks WHERE user_id=?',$uid)->fetchAll(PDO::FETCH_COLUMN):[];
$q=mb_substr(param('q'),0,100);
$topic=param('topic');
$author=(int)param('author');
$sort=param('sort');
$front=$path==='/'&&!$q&&!$topic&&!$author&&!$sort;
$seoTitle=($path==='/'?'Статьи о веб-разработке, дизайне и SEO':$title).' | ТехБлог';
$desc=mb_substr($post['intro']??'Практические статьи о разработке сайтов, интерфейсах, поисковой оптимизации и аналитике. Читайте разборы, задавайте вопросы и делитесь опытом.',0,160);
$counter=(int)getenv('YANDEX_ID');
?><!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=h($seoTitle)?></title>
<meta name="description" content="<?=h($desc)?>">
<meta name="keywords" content="веб-разработка, PHP, SEO, аналитика, <?=h($post['topic']??'дизайн')?>">
<link rel="canonical" href="<?=h($base.$path)?>">
<link rel="icon" href="/assets/logo.svg">
<?php if(!($front||$post&&$path!='/edit'||$path==='/authors'))echo '<meta name="robots" content="noindex">';?>
<script type="application/ld+json"><?=json_encode(['@context'=>'https://schema.org','@type'=>$post?'BlogPosting':'Blog','name'=>$seoTitle,'headline'=>$title,'description'=>$desc,'url'=>$base.$path],JSON_HEX_TAG)?></script>
<link rel="preload" href="/assets/manrope-cyrillic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/style.css">
<script defer src="/assets/main.js"></script>
</head><body data-csrf="<?=$csrf?>" data-user="<?=$uid?>" data-counter="<?=$counter?>" data-goal="<?=!empty($_SESSION['goal'])?1:0?>">
<?php unset($_SESSION['goal']);?>
<header><div class="wrap bar">
<a class="brand" href="/"><img src="/assets/logo.svg" alt="Код" width="36" height="36">ТехБлог</a>
<nav><a class="<?=$path==='/'?'active':''?>" href="/">Лента</a><a href="/authors" class="<?=$path==='/authors'?'active':''?>">Авторы</a><a href="/saved" class="<?=$path==='/saved'?'active':''?>">Закладки</a></nav>
<form class="search" action="/"><?=icon('search')?><input name="q" type="search" placeholder="Поиск по блогу" aria-label="Поиск по блогу" value="<?=h($q)?>"></form>
<a class="write" href="/edit"><?=icon('pen')?>Написать</a>
<a class="btn" href="<?=$uid?'/cabinet':'/login'?>"><?=$uid?'Кабинет':'Войти'?></a>
</div></header>
<main class="wrap">
<?php if(isset($_SESSION['error'])){echo '<p class="error">'.h($_SESSION['error']).'</p>';unset($_SESSION['error']);}
if(http_response_code()===404){echo '<section class="panel"><h1>404. Страница не найдена</h1><a href="/">Вернуться в ленту</a></section>';}
elseif($path==='/'||$path==='/saved'){
 $where=['1'];$args=[];
 if($path==='/saved'){$where[]='p.id IN(SELECT post FROM bookmarks WHERE user_id=?)';$args[]=$uid;}
 if($q!==''){$where[]='(LOCATE(?,p.title) OR LOCATE(?,p.body) OR LOCATE(?,p.intro) OR LOCATE(?,p.alt))';array_push($args,$q,$q,$q,$q);}
 if($topic){$where[]='topic=?';$args[]=$topic;}
 if($author){$where[]='author=?';$args[]=$author;}
 $all=query($common.' WHERE '.implode(' AND ',$where).' ORDER BY '.($sort==='comments'?'replies DESC,':'').'p.created DESC,p.id DESC',...$args)->fetchAll();
 $feature=null;
 if($front&&count($all)>1)foreach($all as $k=>$item)if($item['art']==='pc'){$feature=$item;unset($all[$k]);break;}
 if($feature){[$heading,$token]=ab($feature);?>
 <a class="hero" href="/post/<?=$feature['id']?>"<?=$token?>>
 <div><div class="pick"><?=icon('star')?>Выбор редакции</div>
 <h2><?=h($heading)?></h2><p><?=h($feature['intro'])?></p><span class="btn light">Читать статью <?=icon('arrow')?></span></div>
 <?=cover($feature)?></a>
 <?php }
 $filters=array_filter(['q'=>$q,'author'=>$author,'sort'=>$sort]);?>
 <div class="row heading"><h1><?=h($q!==''?'Поиск по запросу «'.$q.'»':($author?'Статьи автора':$title))?></h1>
 <form class="sort"><?=icon('sort')?>
 <?php foreach(['q'=>$q,'author'=>$author,'topic'=>$topic] as $key=>$v)if($v)echo '<input type="hidden" name="'.$key.'" value="'.h($v).'">';?>
 <select aria-label="Сортировка" name="sort"><option value="">Сначала новые</option><option value="comments" <?=$sort==='comments'?'selected':''?>>По обсуждениям</option></select></form></div>
 <div class="filters"><?php foreach(array_merge([''],TOPICS) as $t):?>
 <a class="<?=$topic===$t?'chosen':''?>" href="<?=h($path.'?'.http_build_query($filters+($t?['topic'=>$t]:[])))?>"><?=h($t?:'Все')?></a>
 <?php endforeach;?></div>
 <div class="cards"><?php foreach($all as $p){[$heading,$token]=ab($p);?>
 <article class="card">
 <a href="/post/<?=$p['id']?>"<?=$token?>><?=cover($p)?>
 <div class="copy"><div class="tag"><?=h($p['topic'])?></div><h2><?=h($heading)?></h2>
 <p><?=h($p['intro'])?></p><?php metaRow($p);?></div></a><?php book($p);?></article>
 <?php }?></div>
 <?php if(!$all)echo '<div class="panel">Здесь пока нет статей. <a href="/">Перейти ко всем публикациям</a></div>';
}elseif($post&&$path!='/edit'){?>
 <article class="panel read">
 <a href="/">Лента</a> / <a href="/?topic=<?=urlencode($post['topic'])?>"><?=h($post['topic'])?></a>
 <div class="row"><h1><?=h($title)?></h1><?php book($post);?></div>
 <?php metaRow($post);if(owns($post))echo '<a href="/edit?id='.$post['id'].'">Редактировать</a>';?>
 <?=cover($post)?><div class="body"><?=h($post['body'])?></div>
 <section id="comments"><h2>Комментарии (<?=$post['replies']?>)</h2>
 <?php foreach(query('SELECT c.*,u.name FROM comments c JOIN users u ON u.id=c.author WHERE c.post=? ORDER BY c.id',$post['id']) as $c){?>
 <div class="item"><b><?=h($c['name'])?></b> · <?=dateRu($c['created'])?><p class="body"><?=h($c['body'])?></p>
 <?php if(owns($c)||owns($post))formAction('remove',$c['id'],'Удалить',true);?></div>
 <?php }if($uid){?>
 <form class="stack" method="post"><?php field();?><input type="hidden" name="id" value="<?=$post['id']?>">
 <textarea name="body" aria-label="Комментарий" placeholder="Ваш комментарий" maxlength="3000" required></textarea><button class="btn" name="action" value="comment">Отправить</button></form>
 <?php }else{?><a href="/login?next=<?=urlencode($path)?>">Войти, чтобы оставить комментарий</a><?php }?>
 </section></article>
<?php }else require __DIR__.'/panel.php';?>
</main><footer><div class="wrap row"><b>ТехБлог</b><a href="/">Все статьи</a></div></footer>
</body></html>
