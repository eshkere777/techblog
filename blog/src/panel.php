<?php
if($path==='/login'||$path==='/register'){
 $reg=$path==='/register';?>
 <form class="stack panel auth" method="post">
 <h1><?=$reg?'Регистрация':'Вход в ТехБлог'?></h1>
 <?php field();if($reg){?><label>Имя<input name="name" maxlength="50" autocomplete="name" required></label><?php }?>
 <input type="hidden" name="next" value="<?=h(param('next'))?>">
 <label>Почта<input type="email" name="email" autocomplete="email" required maxlength="190"></label>
 <label>Пароль<input type="password" name="password" autocomplete="<?=$reg?'new':'current'?>-password" minlength="8" required placeholder="От 8 символов"></label>
 <button class="btn" name="action" value="<?=$reg?'register':'login'?>"><?=$reg?'Зарегистрироваться':'Войти'?></button>
 <a href="/<?=$reg?'login':'register'?>?next=<?=urlencode(param('next'))?>"><?=$reg?'Уже есть аккаунт? Войти':'Создать аккаунт'?></a>
 </form>
<?php }elseif($path==='/authors'){?>
 <section class="panel"><h1>Авторы</h1>
 <?php foreach(query('SELECT u.id,u.name,COUNT(*) n FROM users u JOIN posts p ON p.author=u.id GROUP BY u.id ORDER BY n DESC') as $u){?>
 <a class="item row" href="/?author=<?=$u['id']?>"><b><?=h($u['name'])?></b>Публикаций: <?=$u['n']?></a>
 <?php }?></section>
<?php }elseif($path==='/edit'){?>
 <form class="stack panel" method="post">
 <h1><?=$title?></h1><?php field();?>
 <input type="hidden" name="id" value="<?=$post['id']??0?>">
 <label>Заголовок<input name="title" required maxlength="150" value="<?=h($post['title']??'')?>"></label>
 <label>Второй заголовок для A/B-теста<input name="alt" maxlength="150" placeholder="Необязательно" value="<?=h($post['alt']??'')?>"></label>
 <small>При изменении заголовков начнётся новый подсчёт показов и кликов.</small>
 <label>Рубрика<select name="topic"><?php foreach(TOPICS as $t)echo '<option '.(($post['topic']??'')===$t?'selected':'').'>'.$t.'</option>';?></select></label>
 <label>Краткое описание<textarea name="intro" maxlength="350"><?=h($post['intro']??'')?></textarea></label>
 <label>Текст статьи<textarea rows="14" name="body" placeholder="Абзацы и отступы сохранятся" maxlength="15000" required><?=h($post['body']??'')?></textarea></label>
 <button class="btn" name="action" value="save"><?=$post?'Сохранить':'Опубликовать'?></button></form>
<?php }else{
 $mine=query($common.($admin?'':'WHERE p.author=?').' ORDER BY p.id DESC',...($admin?[]:[$uid]))->fetchAll();?>
 <section class="panel">
 <div class="row"><h1><?=$title?></h1><?php formAction('logout',0,'Выйти');?></div>
 <p><?=h($me['name'])?> · <?=h($me['email'])?></p>
 <div class="filters"><?php foreach(['/cabinet'=>$admin?'Все статьи':'Мои статьи','/tests'=>'A/B-тесты','/seo'=>'SEO-аудит']+($admin?['/admin'=>'Пользователи']:[]) as $url=>$tab)echo '<a class="'.($path===$url?'chosen':'').'" href="'.$url.'">'.$tab.'</a>';?></div>
 <?php if($path==='/admin'){
 foreach(query('SELECT id,name,email,role,blocked FROM users ORDER BY id DESC') as $u){?>
 <div class="item row"><div><?=h($u['name'])?><br><?=h($u['email'])?></div>
 <?php if($u['role']!=='admin')formAction('block',$u['id'],$u['blocked']?'Разблокировать':'Заблокировать',true);else echo 'Администратор';?></div>
 <?php }
 }elseif($path==='/seo'){?>
 <form class="stack" id="audit"><?php field();?>
 <label>Страница<select name="id"><option value="0">Главная</option>
 <?php foreach(query('SELECT * FROM posts ORDER BY id DESC') as $p)echo '<option value="'.$p['id'].'">'.h(headline($p)).'</option>';?></select></label>
 <button class="btn">Проверить страницу</button></form>
 <div id="result" aria-live="polite"></div><h2>История проверок</h2><div id="history">
 <?php foreach(query('SELECT * FROM audits WHERE user_id=? ORDER BY id DESC LIMIT 20',$uid) as $a)echo '<div class="item">'.$a['created'].' · '.h($a['path']).' · '.$a['score'].'/100 · '.$a['ms'].' мс</div>';?>
 </div>
 <?php }elseif($path==='/tests'){?>
 <p>Добавьте второй заголовок в редакторе. Лента случайно выбирает вариант при каждой загрузке. CTR показывает долю показов с переходом. Победитель останется на сайте до перезапуска теста.</p>
 <?php foreach($mine as $p)if($p['alt']){
 $stats=query('SELECT variant,COUNT(*) n,SUM(clicked) clicks FROM impressions WHERE post=? AND version=? GROUP BY variant',$p['id'],$p['version'])->fetchAll(PDO::FETCH_UNIQUE);?>
 <form method="post" class="item"><?php field();?>
 <input type="hidden" name="action" value="winner"><input type="hidden" name="id" value="<?=$p['id']?>">
 <h2><?=h(headline($p))?></h2>
 <?php foreach(['A'=>'title','B'=>'alt'] as $v=>$k){
 $n=$stats[$v]['n']??0;$click=$stats[$v]['clicks']??0;?>
 <p><b><?=$v?></b> · <?=h($p[$k])?></p>
 <div class="row"><span>Показы: <?=$n?> · Клики: <?=$click?> · CTR: <?=$n?round($click*100/$n,2).'%':'—'?></span>
 <?php if(!$p['winner']){?><button class="link" name="v" value="<?=$v?>">Выбрать <?=$v?></button><?php }?></div>
 <?php }if($p['winner']){?><p>Победитель: <?=$p['winner']?></p><button class="link" name="v" value="reset">Начать заново</button><?php }?></form>
 <?php }
 }else{?>
 <a href="/edit" class="btn"><?=icon('pen')?>Написать статью</a>
 <?php foreach($mine as $p){?>
 <div class="item"><h2><a href="/post/<?=$p['id']?>"><?=h(headline($p))?></a></h2>
 <?php metaRow($p);?>
 <div class="row"><a href="/edit?id=<?=$p['id']?>">Редактировать</a><?php formAction('delete',$p['id'],'Удалить',true);?></div></div>
 <?php }}?></section>
<?php }?>
