<?php
declare(strict_types=1);
// Public educational demo. Real PHP validation and routing rules; no storage or notifications.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header('Referrer-Policy: no-referrer');
function reply(int $status,array $result):void{http_response_code($status);echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'){header('Allow: POST');reply(405,['ok'=>false,'error'=>'Usa POST para procesar la demostración.']);}
if((int)($_SERVER['CONTENT_LENGTH']??0)>2048)reply(413,['ok'=>false,'error'=>'Solicitud demasiado extensa.']);
$contentType=strtolower(trim(explode(';',(string)($_SERVER['CONTENT_TYPE']??''))[0]));
if($contentType!=='application/json')reply(415,['ok'=>false,'error'=>'Se requiere JSON.']);
$body=file_get_contents('php://input',false,null,0,2049);
if($body===false||strlen($body)>2048)reply(413,['ok'=>false,'error'=>'Solicitud demasiado extensa.']);
try{$request=json_decode($body,true,8,JSON_THROW_ON_ERROR);}catch(JsonException $e){reply(400,['ok'=>false,'error'=>'JSON inválido.']);}
if(!is_array($request)||!isset($request['solicitud'])||!is_string($request['solicitud']))reply(422,['ok'=>false,'error'=>'Ingresa una solicitud de ejemplo.']);
$text=trim($request['solicitud']);
$chars=function_exists('mb_strlen')?mb_strlen($text,'UTF-8'):strlen($text);
if($chars<12||$chars>500||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$text))reply(422,['ok'=>false,'error'=>'Escribe entre 12 y 500 caracteres sin caracteres de control.']);
// Normalize text for a deterministic and explainable rule-based classification.
$fold=function_exists('mb_strtolower')?mb_strtolower($text,'UTF-8'):strtolower($text);
$fold=strtr($fold,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']);
$rules=[
 ['pattern'=>'/(caida|caido|falla|fallo|error|no funciona|intermitente|bloqueo|se cae|no responde|incidente)/u','name'=>'Soporte técnico','team'=>'Soporte y desarrollo','code'=>'INC'],
 ['pattern'=>'/(integrar|integracion|conectar|api|sincronizar|sistema existente|crm|facturacion)/u','name'=>'Integración de sistemas','team'=>'Integraciones','code'=>'INT'],
 ['pattern'=>'/(automatizar|automatizacion|repetitiv|notificacion|correo automatico|flujo)/u','name'=>'Automatización de procesos','team'=>'Automatización','code'=>'AUT'],
 ['pattern'=>'/(inteligencia artificial|ia |asistente|agente|clasificar documentos|modelo)/u','name'=>'Inteligencia artificial','team'=>'IA aplicada','code'=>'IA'],
 ['pattern'=>'/(erp|inventario|gestion|reportes|ventas|pedidos)/u','name'=>'Sistema de gestión','team'=>'Software a medida','code'=>'ERP'],
 ['pattern'=>'/(sitio web|pagina web|ecommerce|tienda online|aplicacion movil)/u','name'=>'Web y aplicaciones','team'=>'Desarrollo web','code'=>'WEB'],
];
$category='Proyecto tecnológico';$team='Consultoría tecnológica';$prefix='GEN';
foreach($rules as $rule){if(preg_match($rule['pattern'],$fold)){$category=$rule['name'];$team=$rule['team'];$prefix=$rule['code'];break;}}
$urgent=(bool)preg_match('/(urgente|critico|critica|se cae|caida|no responde|error en pago|falla|bloqueado|detenido)/u',$fold);
$priority=$urgent?'Alta':'Normal';
$ticket='EJEMPLO-'.$prefix.'-'.strtoupper(bin2hex(random_bytes(2)));
$steps=[
 ['title'=>'Recepción','detail'=>'El servidor validó el contenido recibido y comprobó su longitud.'],
 ['title'=>'Clasificación','detail'=>'Se aplicaron reglas verificables: '.$category.' · prioridad '.$priority.'.'],
 ['title'=>'Registro virtual','detail'=>'Se generó el identificador '.$ticket.' como ejemplo. No se guardó ningún dato.'],
 ['title'=>'Aviso preparado','detail'=>'Se preparó un resumen para '.$team.'. No se enviaron mensajes.']
];
reply(200,['ok'=>true,'ticket'=>$ticket,'category'=>$category,'priority'=>$priority,'team'=>$team,'steps'=>$steps,
    'preview'=>'Nueva solicitud de ejemplo '.$ticket.' · '.$category.' · prioridad '.$priority.' · equipo '.$team.'.',
    'stored'=>false,'sent'=>false,'engine'=>'Reglas de negocio implementadas en PHP; no usa IA generativa.']);
