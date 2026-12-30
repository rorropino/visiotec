<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/portfolio/lib.php';

/** VisioTec CMS — additive schema, no changes to existing projects or authentication. */
function vt_cms_sections(): array {
    return [
        'hero'=>'Portada','soluciones'=>'Presentación de servicios',
        'experiencia'=>'Laboratorio tecnológico','software'=>'Software a medida',
        'inteligencia'=>'Inteligencia artificial','erp'=>'ERP y gestión',
        'aplicaciones'=>'Web y aplicaciones','proyectos'=>'Portafolio',
        'proceso'=>'Metodología','contacto'=>'Contacto'
    ];
}
function vt_cms_seed_fields(): array {
    // key => [section, label, initial value, sort]
    return [
        'hero.heading'=>['hero','Título principal','El futuro no se espera.',10],
        'hero.highlight'=>['hero','Título destacado','Se desarrolla.',20],
        'hero.description'=>['hero','Descripción','Transformamos la complejidad en tecnología extraordinaria. Software a medida, inteligencia artificial y sistemas que hacen avanzar a las empresas.',30],
        'soluciones.heading'=>['soluciones','Título','Ingeniería que',10],
        'soluciones.highlight'=>['soluciones','Título destacado','transforma.',20],
        'soluciones.description'=>['soluciones','Descripción','Diseñamos ecosistemas digitales donde cada pieza tiene un propósito. Tecnología que se integra con la realidad de tu negocio.',30],
        'experiencia.heading'=>['experiencia','Título','De una solicitud',10],
        'experiencia.highlight'=>['experiencia','Título destacado','a una respuesta clara.',20],
        'experiencia.description'=>['experiencia','Descripción','Escribe una solicitud ficticia. Verás cómo se valida, clasifica y prepara una respuesta con reglas ejecutadas en el servidor.',30],
        'software.heading'=>['software','Título','Tu negocio no es estándar.',10],
        'software.highlight'=>['software','Título destacado','Tu software tampoco.',20],
        'software.description'=>['software','Descripción','Cuando una herramienta genérica se queda corta, construimos sistemas que reflejan cómo realmente trabajas: módulos, permisos, documentos, reportes e integraciones.',30],
        'inteligencia.heading'=>['inteligencia','Título','Menos tareas.',10],
        'inteligencia.highlight'=>['inteligencia','Título destacado','Más inteligencia.',20],
        'inteligencia.description'=>['inteligencia','Descripción','IA aplicada a desafíos concretos: procesar documentos, asistir personas, clasificar información y automatizar operaciones con control humano.',30],
        'erp.heading'=>['erp','Título','Una operación.',10],
        'erp.highlight'=>['erp','Título destacado','Una visión completa.',20],
        'erp.description'=>['erp','Descripción','Conectamos las distintas áreas de tu empresa en una misma plataforma. Sin procesos forzados, sin módulos innecesarios.',30],
        'aplicaciones.heading'=>['aplicaciones','Título','La web es tu mejor',10],
        'aplicaciones.highlight'=>['aplicaciones','Título destacado','demostración.',20],
        'aplicaciones.description'=>['aplicaciones','Descripción','Sitios comerciales y aplicaciones donde diseño, rendimiento y tecnología trabajan juntos.',30],
        'proyectos.heading'=>['proyectos','Título','De código a',10],
        'proyectos.highlight'=>['proyectos','Título destacado','soluciones.',20],
        'proyectos.description'=>['proyectos','Descripción','Proyectos propios, desarrollos para clientes y sistemas empresariales. Distinguimos productos operativos, propuestas y proyectos en evolución.',30],
        'proceso.heading'=>['proceso','Título','De la conversación',10],
        'proceso.highlight'=>['proceso','Título destacado','al resultado.',20],
        'proceso.description'=>['proceso','Descripción','Un proceso claro, iterativo y enfocado en lo que necesitas.',30],
        'contacto.heading'=>['contacto','Título','Tu próximo gran proyecto',10],
        'contacto.highlight'=>['contacto','Título destacado','comienza aquí.',20],
        'contacto.description'=>['contacto','Descripción','Cuéntanos qué necesitas mejorar, automatizar o construir. Definamos juntos un diagnóstico tecnológico realista.',30],
    ];
}
function vt_cms_seed_services(): array {
    return [
        ['01 / DEV','⌘','Software a medida','Sistemas, plataformas y aplicaciones adaptados a tus procesos, reglas de negocio y usuarios.','PLATAFORMAS · APIs','#software',10],
        ['02 / AI','✳','Inteligencia artificial','Automatización inteligente, análisis de información y agentes con objetivos concretos.','AI · AGENTES · DATOS','#inteligencia',20],
        ['03 / ERP','▤','ERP y sistemas de gestión','Operaciones, módulos, dashboards y datos conectados en una solución única.','ERP · BUSINESS','#erp',30],
        ['04 / WEB','◈','Web y aplicaciones','Experiencias digitales veloces, accesibles y preparadas para crecer.','WEB · MOBILE','#aplicaciones',40],
        ['05 / API','⇄','Integraciones tecnológicas','APIs, bases de datos, pagos y herramientas que se comunican de forma segura.','API · INTEGRATION','#experiencia',50],
        ['06 / STRATEGY','◎','Arquitectura y consultoría','Diagnóstico técnico, diseño de arquitectura y hojas de ruta para evolucionar.','ROADMAP · TECH','#contacto',60],
    ];
}
function vt_cms_install(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS vt_cms_meta (meta_key VARCHAR(80) PRIMARY KEY, meta_value VARCHAR(120) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS vt_cms_fields (
        field_key VARCHAR(80) PRIMARY KEY, section_slug VARCHAR(40) NOT NULL,
        label VARCHAR(100) NOT NULL, content TEXT NOT NULL, sort_order INT NOT NULL DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX vt_section_order(section_slug,sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS vt_services (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NOT NULL,
        icon VARCHAR(16) NOT NULL, title VARCHAR(150) NOT NULL,
        description TEXT NOT NULL, caption VARCHAR(120) NOT NULL DEFAULT '',
        href VARCHAR(300) NOT NULL DEFAULT '#contacto', sort_order INT NOT NULL DEFAULT 0,
        active TINYINT(1) NOT NULL DEFAULT 1,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX vt_services_order(active,sort_order,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS vt_media (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        scope ENUM('project','service','site') NOT NULL,
        target_id INT UNSIGNED NULL, slot VARCHAR(40) NOT NULL DEFAULT '',
        role ENUM('cover','gallery','logo','banner') NOT NULL DEFAULT 'cover',
        alt_text VARCHAR(180) NOT NULL DEFAULT '',
        caption VARCHAR(180) NOT NULL DEFAULT '',
        mime VARCHAR(32) NOT NULL, image_data MEDIUMBLOB NOT NULL,
        pixel_width SMALLINT UNSIGNED NOT NULL, pixel_height SMALLINT UNSIGNED NOT NULL,
        sort_order INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX vt_media_lookup(scope,target_id,role,active,sort_order,id),
        INDEX vt_media_slot(scope,slot,role,active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->beginTransaction();
    try {
        $guard=$db->prepare("INSERT IGNORE INTO vt_cms_meta(meta_key,meta_value) VALUES('seed_v1','1')");
        $guard->execute();
        if($guard->rowCount()===1){
            $fields=$db->prepare('INSERT IGNORE INTO vt_cms_fields(field_key,section_slug,label,content,sort_order) VALUES(?,?,?,?,?)');
            foreach(vt_cms_seed_fields() as $key=>$row)$fields->execute([$key,...$row]);
            $svc=$db->prepare('INSERT INTO vt_services(code,icon,title,description,caption,href,sort_order) VALUES(?,?,?,?,?,?,?)');
            foreach(vt_cms_seed_services() as $row)$svc->execute($row);
        }
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function vt_cms_ready(): PDO {
    $db=vt_ready();
    static $done=false;
    if(!$done){
        try{$seed=$db->query("SELECT meta_value FROM vt_cms_meta WHERE meta_key='seed_v1'")->fetchColumn();}
        catch(PDOException $e){if(($e->errorInfo[0]??'')!=='42S02')throw $e;$seed=false;}
        if($seed===false)vt_cms_install($db);
        $done=true;
    }
    return $db;
}
function vt_cms_services(PDO $db,bool $public=true): array {
    return $db->query('SELECT id,code,icon,title,description,caption,href,sort_order,active FROM vt_services '.($public?'WHERE active=1 ':'').'ORDER BY sort_order,id')->fetchAll();
}
function vt_cms_fields(PDO $db): array {
    return $db->query('SELECT field_key,section_slug,label,content,sort_order FROM vt_cms_fields ORDER BY section_slug,sort_order')->fetchAll();
}
function vt_cms_valid_link(string $href): bool {
    if(preg_match('/^#[a-z][a-z0-9-]{1,50}$/D',$href))return true;
    if(str_starts_with($href,'/')&&!str_starts_with($href,'//')&&!str_contains($href,'\\'))return true;
    return vt_url($href)&&str_starts_with(strtolower($href),'https://');
}
function vt_cms_media(PDO $db,string $scope='',int $target=0): array {
    $where=[];$args=[];
    if($scope!==''){$where[]='m.scope=?';$args[]=$scope;}
    if($target>0){$where[]='m.target_id=?';$args[]=$target;}
    $q='SELECT m.id,m.scope,m.target_id,m.slot,m.role,m.alt_text,m.caption,m.mime,m.pixel_width,m.pixel_height,m.sort_order,m.active,m.created_at FROM vt_media m'
        .($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY m.created_at DESC,m.id DESC';
    $st=$db->prepare($q);$st->execute($args);return $st->fetchAll();
}
function vt_cms_public_media(PDO $db,string $scope): array {
    $st=$db->prepare('SELECT id,target_id,slot,role,alt_text,caption FROM vt_media WHERE scope=? AND active=1 ORDER BY FIELD(role,"cover","banner","logo","gallery"),sort_order,id');
    $st->execute([$scope]);return $st->fetchAll();
}
function vt_cms_image_url(int $id): string {return '/content/image.php?id='.$id;}
function vt_cms_project_media(PDO $db): array {
    $map=[];
    foreach(vt_cms_public_media($db,'project') as $r){$id=(int)$r['target_id'];if(!isset($map[$id]))$map[$id]=[];$map[$id][]=$r;}
    return $map;
}
function vt_cms_service_markup(PDO $db): string {
    $services=vt_cms_services($db);
    $photos=[];foreach(vt_cms_public_media($db,'service') as $r){$id=(int)$r['target_id'];if(!isset($photos[$id]))$photos[$id]=$r;}
    ob_start();
    foreach($services as $row):$sid=(int)$row['id'];$href=vt_cms_valid_link($row['href'])?$row['href']:'#contacto';?>
    <article class="service reveal" data-tilt>
      <div class="card-glare"></div>
      <?php if(isset($photos[$sid])): ?><img class="service-photo" src="<?= vt_cms_image_url((int)$photos[$sid]['id']) ?>" alt="<?= vt_e($photos[$sid]['alt_text']?:'Imagen de '.$row['title']) ?>" loading="lazy" width="600" height="370"><?php endif; ?>
      <div class="service-top"><span><?= vt_e($row['code']) ?></span><span class="symbol"><?= vt_e($row['icon']) ?></span></div>
      <h3><?= vt_e($row['title']) ?></h3><p><?= vt_e($row['description']) ?></p>
      <div class="service-footer"><small><?= vt_e($row['caption']) ?></small><a href="<?= vt_e($href) ?>" aria-label="<?= vt_e('Conocer '.$row['title']) ?>">↗</a></div>
    </article>
    <?php endforeach;
    if(!$services):?><p class="portfolio-empty">Estamos preparando nuevas soluciones.</p><?php endif;
    return (string)ob_get_clean();
}
function vt_cms_render(string $html): string {
    try {
        $db=vt_cms_ready();
        $a='<!-- vt-services:start -->';$b='<!-- vt-services:end -->';
        $start=strpos($html,$a);$end=strpos($html,$b);
        if($start!==false&&$end!==false&&$end>$start){
            $html=substr($html,0,$start+strlen($a)).vt_cms_service_markup($db).substr($html,$end);
        }
        $fieldMap=[];foreach(vt_cms_fields($db) as $field)$fieldMap[$field['field_key']]=$field['content'];
        $html=preg_replace_callback('~<(?P<tag>span|p|h2|h3)\b(?P<attrs>[^>]*\bdata-vt-text="(?P<key>[a-z0-9.]+)"[^>]*)>(?P<text>[^<]*)</\k<tag>>~',static function($m)use($fieldMap){
            $content=$fieldMap[$m['key']]??html_entity_decode($m['text'],ENT_QUOTES|ENT_HTML5,'UTF-8');
            return '<'.$m['tag'].$m['attrs'].'>'.vt_e($content).'</'.$m['tag'].'>';
        },$html)??$html;
        $site=[];foreach(vt_cms_public_media($db,'site') as $r){
            if($r['role']==='banner'&&!isset($site[$r['slot']]))$site[$r['slot']]=$r;
        }
        $html=preg_replace_callback('~<div\b(?P<attrs>[^>]*\bdata-vt-media="(?P<slot>[a-z]+)"[^>]*)></div>~',static function($m)use($site){
            $photo=$site[$m['slot']]??null;
            return '<div'.$m['attrs'].'>'.($photo?'<img src="'.vt_cms_image_url((int)$photo['id']).'" loading="lazy" decoding="async" alt="'.vt_e($photo['alt_text']).'">':'').'</div>';
        },$html)??$html;
        return $html;
    }catch(Throwable $e){
        error_log('VisioTec CMS: preserving static site after CMS render error');
        return $html;
    }
}
