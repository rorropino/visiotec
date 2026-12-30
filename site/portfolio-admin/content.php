<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/content/lib.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
session_name('vt_portfolio_admin');
session_set_cookie_params(['lifetime'=>0,'path'=>'/portfolio-admin/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
ini_set('session.use_strict_mode','1');
session_start();
if(empty($_SESSION['auth'])||time()-(int)($_SESSION['last']??0)>3600){unset($_SESSION['auth']);header('Location: /portfolio-admin/',true,302);exit;}
$_SESSION['last']=time();
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
function ch($v):string{return vt_e($v);}
function ctoken():string{return '<input type="hidden" name="csrf" value="'.ch($_SESSION['csrf']).'">';}
function cfail(string $msg):void{throw new InvalidArgumentException($msg);}
function cfield(string $key,int $max,bool $required=true):string{
    $value=trim((string)($_POST[$key]??''));
    if(($required&&$value==='')||mb_strlen($value)>$max)cfail('Revisa '.str_replace('_',' ',$key).' (máximo '.$max.' caracteres).');
    return $value;
}
function cid(string $key,bool $optional=false):int{
    $num=filter_var($_POST[$key]??($optional?'0':null),FILTER_VALIDATE_INT);
    if($num===false||$num<($optional?0:1))cfail('Identificador inválido.');
    return $num;
}
function corder():int{$n=filter_var($_POST['sort_order']??'0',FILTER_VALIDATE_INT);if($n===false||$n<0||$n>100000)cfail('Orden inválido.');return $n;}
function cgo(string $view,string $query=''):void{header('Location: /portfolio-admin/content.php?view='.rawurlencode($view).$query,true,303);exit;}
function cvalid_scope(string $scope):bool{return in_array($scope,['project','service','site'],true);}
function cupload():array{
    $file=$_FILES['photo']??null;
    if(!$file||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)cfail('Selecciona una imagen JPG, PNG o WebP de hasta 3 MB.');
    if(!is_int($file['size'])||$file['size']<1||$file['size']>3*1024*1024||!is_uploaded_file($file['tmp_name']))cfail('Imagen inválida o demasiado grande (máximo 3 MB).');
    $info=@getimagesize($file['tmp_name']);
    $detector=new finfo(FILEINFO_MIME_TYPE);$mime=$detector->file($file['tmp_name']);
    if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$mime!==($info['mime']??null))cfail('Solo se aceptan imágenes JPG, PNG o WebP válidas.');
    [$width,$height]=$info;
    if($width<160||$height<100||$width>5000||$height>5000||$width*$height>16000000)cfail('La imagen debe tener entre 160×100 y 5000×5000 píxeles, máximo 16 MP.');
    $blob=file_get_contents($file['tmp_name']);
    if($blob===false||strlen($blob)>3*1024*1024)cfail('No se pudo leer la imagen.');
    return [$mime,$blob,$width,$height];
}
$db=null;$error='';$flash=$_SESSION['cms_flash']??'';unset($_SESSION['cms_flash']);
try{$db=vt_cms_ready();}
catch(Throwable $e){http_response_code(503);$error='No se pudo acceder al administrador de contenidos. Revisa la conexión MySQL.';error_log('VisioTec CMS: database not available');}
$view=(string)($_GET['view']??'services');
if(!in_array($view,['services','texts','media'],true))$view='services';
$filter=(string)($_GET['scope']??'');
if(!cvalid_scope($filter))$filter='';
$target=filter_input(INPUT_GET,'target',FILTER_VALIDATE_INT)?:0;
$section=(string)($_GET['section']??'hero');
if(!array_key_exists($section,vt_cms_sections()))$section='hero';
$edit=filter_input(INPUT_GET,'edit',FILTER_VALIDATE_INT)?:0;
if($db&&($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        if(!hash_equals((string)$_SESSION['csrf'],(string)($_POST['csrf']??'')))cfail('Sesión vencida: vuelve a cargar la página.');
        $action=(string)($_POST['action']??'');
        if($action==='save_service'){
            $id=cid('id',true);
            $code=cfield('code',40);$icon=cfield('icon',16);$title=cfield('title',150);
            $description=cfield('description',3000);$caption=cfield('caption',120,false);
            $href=cfield('href',300);$sort=corder();$active=isset($_POST['active'])?1:0;
            if(!vt_cms_valid_link($href))cfail('El enlace debe ser interno (#sección), relativo o HTTPS válido.');
            $params=[$code,$icon,$title,$description,$caption,$href,$sort,$active];
            if($id){
                $sql='UPDATE vt_services SET code=?,icon=?,title=?,description=?,caption=?,href=?,sort_order=?,active=? WHERE id=?';
                $params[]=$id;
            }else{
                $sql='INSERT INTO vt_services(code,icon,title,description,caption,href,sort_order,active) VALUES(?,?,?,?,?,?,?,?)';
            }
            $stmt=$db->prepare($sql);$stmt->execute($params);
            $_SESSION['cms_flash']='Servicio guardado y publicado según su estado.';
            cgo('services');
        }
        if($action==='toggle_service'||$action==='delete_service'){
            $id=cid('id');
            if($action==='delete_service'){
                if(($_POST['confirm_delete']??'')!=='ELIMINAR')cfail('Debes escribir ELIMINAR para confirmar.');
                $db->beginTransaction();
                try{
                    $stmt=$db->prepare("DELETE FROM vt_media WHERE scope='service' AND target_id=?");$stmt->execute([$id]);
                    $stmt=$db->prepare('DELETE FROM vt_services WHERE id=?');$stmt->execute([$id]);$db->commit();
                }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
                $_SESSION['cms_flash']='Servicio eliminado.';
            }else{
                $stmt=$db->prepare('UPDATE vt_services SET active=1-active WHERE id=?');$stmt->execute([$id]);
                $_SESSION['cms_flash']='Visibilidad del servicio actualizada.';
            }
            cgo('services');
        }
        if($action==='save_texts'){
            $part=cfield('section',40);
            if(!array_key_exists($part,vt_cms_sections()))cfail('Sección desconocida.');
            $keys=$_POST['field_keys']??[];$values=$_POST['field_values']??[];
            if(!is_array($keys)||!is_array($values)||count($keys)!==count($values)||count($keys)<1||count($keys)>10)cfail('Formulario de textos inválido.');
            $allowed=vt_cms_seed_fields();$seen=[];
            foreach($keys as $i=>$key){
                if(!is_string($key)||!isset($allowed[$key])||$allowed[$key][0]!==$part||isset($seen[$key])||!is_string($values[$i]))cfail('Campo de contenido inválido.');
                $v=trim($values[$i]);$max=str_ends_with($key,'.description')?3000:150;
                if($v===''||mb_strlen($v)>$max)cfail('Texto vacío o demasiado largo (máximo '.$max.' caracteres).');
                $seen[$key]=$v;
            }
            $db->beginTransaction();
            try{
                $stmt=$db->prepare('UPDATE vt_cms_fields SET content=? WHERE field_key=? AND section_slug=?');
                foreach($seen as $key=>$value)$stmt->execute([$value,$key,$part]);
                $db->commit();
            }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
            $_SESSION['cms_flash']='Textos de '.vt_cms_sections()[$part].' actualizados.';
            cgo('texts','&section='.rawurlencode($part));
        }
        if($action==='upload_media'){
            $scope=cfield('scope',12);$role=cfield('role',10);$id=cid('target_id',true);$slot=cfield('slot',40,false);
            $alt=cfield('alt_text',180);$caption=cfield('caption',180,false);
            $sort=corder();
            if(!cvalid_scope($scope))cfail('Destino inválido.');
            if($scope==='site'){
                $allowed=['hero','software','inteligencia','erp','aplicaciones','contacto'];
                if($id!==0||$role!=='banner'||!in_array($slot,$allowed,true))cfail('Selecciona una sección para la imagen de portada.');
                $targetId=null;
            }else{
                if($id<1||$slot!==''||!in_array($role,$scope==='project'?['cover','gallery','logo']:['cover','gallery'],true))cfail('Destino o tipo de imagen no permitido.');
                $check=$db->prepare('SELECT 1 FROM '.($scope==='project'?'vt_projects':'vt_services').' WHERE id=?');$check->execute([$id]);
                if(!$check->fetchColumn())cfail('El proyecto o servicio seleccionado no existe.');
                $targetId=$id;
            }
            [$mime,$blob,$width,$height]=cupload();
            // Avoid unbounded media galleries on shared hosting.
            $countStmt=$db->prepare('SELECT COUNT(*) FROM vt_media WHERE scope=? AND '.($targetId===null?'slot=?':'target_id=?'));
            $countStmt->execute([$scope,$targetId===null?$slot:$targetId]);
            if((int)$countStmt->fetchColumn()>=24)cfail('Máximo 24 imágenes por proyecto, servicio o sección.');
            $db->beginTransaction();
            try{
                if(in_array($role,['cover','banner','logo'],true)){
                    $q='UPDATE vt_media SET active=0 WHERE scope=? AND role=? AND '.($targetId===null?'slot=?':'target_id=?');
                    $stmt=$db->prepare($q);$stmt->execute([$scope,$role,$targetId===null?$slot:$targetId]);
                }
                $stmt=$db->prepare('INSERT INTO vt_media(scope,target_id,slot,role,alt_text,caption,mime,image_data,pixel_width,pixel_height,sort_order,active) VALUES(?,?,?,?,?,?,?,?,?,?,?,1)');
                $stmt->bindValue(1,$scope);$stmt->bindValue(2,$targetId,$targetId===null?PDO::PARAM_NULL:PDO::PARAM_INT);
                $stmt->bindValue(3,$slot);$stmt->bindValue(4,$role);$stmt->bindValue(5,$alt);$stmt->bindValue(6,$caption);
                $stmt->bindValue(7,$mime);$stmt->bindValue(8,$blob,PDO::PARAM_LOB);$stmt->bindValue(9,$width,PDO::PARAM_INT);
                $stmt->bindValue(10,$height,PDO::PARAM_INT);$stmt->bindValue(11,$sort,PDO::PARAM_INT);$stmt->execute();
                $db->commit();
            }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
            $_SESSION['cms_flash']='Imagen subida correctamente a MySQL.';
            cgo('media','&scope='.rawurlencode($scope).($targetId?'&target='.$targetId:''));
        }
        if($action==='toggle_media'||$action==='delete_media'){
            $id=cid('id');$scope=cfield('scope',12);
            if(!cvalid_scope($scope))cfail('Destino inválido.');
            if($action==='delete_media'){
                $stmt=$db->prepare('DELETE FROM vt_media WHERE id=? AND scope=?');$stmt->execute([$id,$scope]);
                $_SESSION['cms_flash']='Imagen eliminada.';
            }else{
                $stmt=$db->prepare('UPDATE vt_media SET active=1-active WHERE id=? AND scope=?');$stmt->execute([$id,$scope]);
                $_SESSION['cms_flash']='Visibilidad de imagen actualizada.';
            }
            cgo('media','&scope='.rawurlencode($scope));
        }
        cfail('Acción desconocida.');
    }catch(InvalidArgumentException $e){$error=$e->getMessage();}
    catch(Throwable $e){$error='No fue posible guardar el contenido; revisa los campos y vuelve a intentarlo.';error_log('VisioTec CMS: content operation failed');}
}
$services=[];$projects=[];$media=[];$sectionFields=[];$current=null;
if($db)try{
    $services=vt_cms_services($db,false);$projects=vt_projects($db,false);$media=vt_cms_media($db,$filter,$target);
    $sectionFields=array_values(array_filter(vt_cms_fields($db),fn($r)=>$r['section_slug']===$section));
    if($edit)foreach($services as $s)if((int)$s['id']===$edit){$current=$s;break;}
}catch(Throwable $e){$error='No fue posible cargar la información.';}
?><!doctype html><html lang="es-CL"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Contenido | VisioTec Admin</title><link rel="stylesheet" href="/portfolio-admin/admin.css?v=2"><script defer src="/portfolio-admin/content.js?v=1"></script></head><body>
<header><a class="brand" href="/portfolio-admin/">VISIO<span>TEC</span> / ADMIN</a><a href="/" target="_blank" rel="noopener noreferrer">Ver web ↗</a><a href="/portfolio-admin/">Proyectos</a></header>
<main class="cms">
<div class="head"><div><p class="eyebrow">GESTOR DE CONTENIDOS / MYSQL</p><h1>Contenido del sitio</h1><p>Actualiza servicios, imágenes, logos y textos sin tocar código.</p></div><div class="metrics"><b><?= count($services) ?></b> servicios · <b><?= count($media) ?></b> imágenes listadas</div></div>
<nav><a class="<?= $view==='services'?'selected':'' ?>" href="?view=services">Servicios</a><a class="<?= $view==='texts'?'selected':'' ?>" href="?view=texts">Textos y secciones</a><a class="<?= $view==='media'?'selected':'' ?>" href="?view=media">Imágenes y logos</a><a href="/portfolio-admin/">Proyectos y categorías</a></nav>
<?php if($error): ?><p class="message error" role="alert"><?= ch($error) ?></p><?php endif; ?>
<?php if($flash): ?><p class="message" role="status"><?= ch($flash) ?></p><?php endif; ?>
<?php if($view==='services'): ?>
<div class="layout"><section class="panel"><h2><?= $current?'Editar servicio':'Agregar servicio' ?></h2>
<form method="post"><?= ctoken() ?><input type="hidden" name="action" value="save_service"><input type="hidden" name="id" value="<?= (int)($current['id']??0) ?>">
<label>Identificador breve<input name="code" maxlength="40" required value="<?= ch($current['code']??'07 / DIGITAL') ?>"></label>
<div class="two"><label>Símbolo (opcional: ícono simple)<input name="icon" maxlength="16" required value="<?= ch($current['icon']??'◈') ?>"></label><label>Orden<input type="number" name="sort_order" min="0" max="100000" required value="<?= (int)($current['sort_order']??70) ?>"></label></div>
<label>Nombre del servicio<input name="title" maxlength="150" required value="<?= ch($current['title']??'') ?>"></label>
<label>Descripción<textarea name="description" maxlength="3000" rows="4" required><?= ch($current['description']??'') ?></textarea></label>
<label>Texto inferior<input name="caption" maxlength="120" value="<?= ch($current['caption']??'') ?>"></label>
<label>Enlace a una sección o URL HTTPS<input name="href" maxlength="300" required value="<?= ch($current['href']??'#contacto') ?>"></label>
<label class="check"><input name="active" type="checkbox" <?= !isset($current['active'])||$current['active']?'checked':'' ?>> Publicar en la web</label>
<button>Guardar servicio</button> <a href="?view=services">Nuevo / limpiar</a></form>
</section><section class="panel"><h2>Servicios existentes</h2><p>Los cambios aparecen directamente en las tarjetas de la página principal.</p>
<?php foreach($services as $s): ?><div class="item"><div><b><?= ch($s['icon']) ?> <?= ch($s['title']) ?></b><small><?= ch($s['code']) ?> · #<?= (int)$s['sort_order'] ?> · <?= $s['active']?'Publicado':'Oculto' ?></small></div>
<div class="actions"><a class="secondary" href="?view=services&amp;edit=<?= (int)$s['id'] ?>">Editar</a><a class="secondary" href="?view=media&amp;scope=service&amp;target=<?= (int)$s['id'] ?>">Imagen</a>
<form method="post"><?= ctoken() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="secondary" name="action" value="toggle_service"><?= $s['active']?'Ocultar':'Mostrar' ?></button></form>
<details><summary>Eliminar</summary><form method="post"><?= ctoken() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input required name="confirm_delete" placeholder="ELIMINAR"><button class="danger" name="action" value="delete_service">Confirmar</button></form></details></div></div><?php endforeach; ?></section></div>
<?php elseif($view==='texts'): ?>
<div class="layout"><section class="panel"><h2>Secciones editables</h2><div class="cms-section-menu"><?php foreach(vt_cms_sections() as $key=>$name): ?><a class="<?= $section===$key?'selected':'' ?>" href="?view=texts&amp;section=<?= ch(rawurlencode($key)) ?>"><?= ch($name) ?></a><?php endforeach; ?></div></section>
<section class="panel"><h2><?= ch(vt_cms_sections()[$section]) ?></h2><p>Modifica los textos sin alterar las animaciones ni la composición.</p><form method="post"><?= ctoken() ?><input type="hidden" name="action" value="save_texts"><input type="hidden" name="section" value="<?= ch($section) ?>">
<?php foreach($sectionFields as $item): ?><input type="hidden" name="field_keys[]" value="<?= ch($item['field_key']) ?>"><label><?= ch($item['label']) ?><?php if(str_ends_with($item['field_key'],'.description')): ?><textarea name="field_values[]" rows="4" maxlength="3000" required><?= ch($item['content']) ?></textarea><?php else: ?><input name="field_values[]" maxlength="150" required value="<?= ch($item['content']) ?>"><?php endif; ?></label><?php endforeach; ?>
<button>Guardar textos</button></form></section></div>
<?php else: ?>
<div class="cms-toolbar"><a class="<?= $filter==='project'?'selected':'' ?>" href="?view=media&amp;scope=project">Proyectos y clientes</a><a class="<?= $filter==='service'?'selected':'' ?>" href="?view=media&amp;scope=service">Servicios</a><a class="<?= $filter==='site'?'selected':'' ?>" href="?view=media&amp;scope=site">Imágenes de secciones</a><a href="?view=media">Todas</a></div>
<div class="layout"><section class="panel"><h2>Subir imagen</h2><p>Imágenes reales, logos o capturas de proyectos. JPG, PNG y WebP; máximo 3 MB.</p>
<form method="post" enctype="multipart/form-data"><?= ctoken() ?><input type="hidden" name="action" value="upload_media">
<label>Destino<select name="scope" id="scope-select"><option value="project" <?= $filter==='project'?'selected':'' ?>>Proyecto / cliente</option><option value="service" <?= $filter==='service'?'selected':'' ?>>Servicio</option><option value="site" <?= $filter==='site'?'selected':'' ?>>Sección de la web</option></select></label>
<label>Proyecto, cliente o servicio<select name="target_id" id="target-select" required><option value="0" data-scope="site">Imagen de sección (sin proyecto)</option><optgroup label="Proyectos y clientes"><?php foreach($projects as $p): ?><option data-scope="project" value="<?= (int)$p['id'] ?>" <?= ($filter==='project'&&$target===(int)$p['id'])?'selected':'' ?>><?= ch($p['title']) ?></option><?php endforeach; ?></optgroup><optgroup label="Servicios"><?php foreach($services as $svc): ?><option data-scope="service" value="<?= (int)$svc['id'] ?>" <?= ($filter==='service'&&$target===(int)$svc['id'])?'selected':'' ?>><?= ch($svc['title']) ?></option><?php endforeach; ?></optgroup></select></label>
<label>Ubicación para imagen de sección<select name="slot" id="slot-select"><option value="">No aplica</option><?php foreach(['hero'=>'Portada','software'=>'Software','inteligencia'=>'Inteligencia artificial','erp'=>'ERP','aplicaciones'=>'Web y apps','contacto'=>'Contacto'] as $key=>$val): ?><option value="<?= ch($key) ?>"><?= ch($val) ?></option><?php endforeach; ?></select></label>
<label>Uso de la imagen<select name="role" id="role-select"><option value="cover">Portada del proyecto o servicio</option><option value="gallery">Galería</option><option value="logo">Logo de cliente/proyecto</option><option value="banner">Imagen de sección web</option></select></label>
<label>Imagen<input name="photo" type="file" accept="image/jpeg,image/png,image/webp" required></label>
<label>Descripción accesible (texto alternativo)<input name="alt_text" maxlength="180" required placeholder="Captura de la web de ..."></label>
<label>Pie de imagen<input name="caption" maxlength="180" placeholder="Captura real / logo del cliente"></label>
<label>Orden<input name="sort_order" type="number" min="0" max="100000" value="10"></label>
<button>Subir a la biblioteca</button>
</form></section><section class="panel"><h2>Biblioteca de imágenes</h2><p><?= count($media) ?> archivos en la selección. Las imágenes se guardan en MySQL y no requieren deploy.</p>
<div class="cms-media-grid"><?php foreach($media as $photo): ?><article class="cms-media-card">
<?php if($photo['active']): ?><img src="<?= vt_cms_image_url((int)$photo['id']) ?>" alt="<?= ch($photo['alt_text']) ?>" loading="lazy" width="320" height="185"><?php else: ?><div class="cms-inactive">Imagen oculta</div><?php endif; ?>
<div class="cms-media-info"><b>#<?= (int)$photo['id'] ?> · <?= ch($photo['role']) ?></b><small><?= ch($photo['scope']) ?> <?= (int)($photo['target_id']??0) ?> <?= ch($photo['slot']) ?></small><p><?= ch($photo['alt_text']) ?></p><small><?= (int)$photo['pixel_width'] ?> × <?= (int)$photo['pixel_height'] ?></small></div>
<div class="actions"><form method="post"><?= ctoken() ?><input type="hidden" name="scope" value="<?= ch($photo['scope']) ?>"><input type="hidden" name="id" value="<?= (int)$photo['id'] ?>"><button name="action" value="toggle_media" class="secondary"><?= $photo['active']?'Ocultar':'Publicar' ?></button></form>
<form method="post"><?= ctoken() ?><input type="hidden" name="scope" value="<?= ch($photo['scope']) ?>"><input type="hidden" name="id" value="<?= (int)$photo['id'] ?>"><button name="action" value="delete_media" class="danger">Eliminar</button></form></div></article><?php endforeach; ?></div></section></div>
<?php endif; ?>
</main></body></html>
