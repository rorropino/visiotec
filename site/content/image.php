<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: default-src \'none\'; sandbox');
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$id || $id<1){http_response_code(404);exit;}
try{
    $db=vt_cms_ready();
    $st=$db->prepare("SELECT m.mime,m.image_data FROM vt_media m
       LEFT JOIN vt_projects p ON m.scope='project' AND m.target_id=p.id
       LEFT JOIN vt_services s ON m.scope='service' AND m.target_id=s.id
       WHERE m.id=? AND m.active=1
       AND (m.scope='site' OR (m.scope='project' AND p.active=1) OR (m.scope='service' AND s.active=1)) LIMIT 1");
    $st->execute([$id]);$photo=$st->fetch();
    if(!$photo||!in_array($photo['mime'],['image/png','image/jpeg','image/webp'],true)){http_response_code(404);exit;}
    $etag='"'.hash('sha256',$photo['image_data']).'"';
    header('ETag: '.$etag);header('Cache-Control: public,max-age=300,must-revalidate');
    if(($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag){http_response_code(304);exit;}
    header('Content-Type: '.$photo['mime']);header('Content-Length: '.strlen($photo['image_data']));
    echo $photo['image_data'];
}catch(Throwable $e){error_log('VisioTec CMS image: unavailable');http_response_code(404);}
