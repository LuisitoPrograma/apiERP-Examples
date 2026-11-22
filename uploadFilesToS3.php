<?php

//STRICT TYPES
declare(strict_types=1);

//REQUIRE APIERP
require_once(__DIR__ . '/apiERP/apierp_init.php');

//DEFINIR MASTER AUTH TOKEN
$setMasterAuthToken = '';

//SECURITY TRY/CATCH
try {

//DEFINIR AUTH TOKEN API
$setAuthToken = '';

//SELECCIONAR UN CASO DE USO
$s3_example = 'upload';
$s3_bucket = 'apierp-ia';
$payload_upload_files_to_s3 = ['setAuthToken' => $setAuthToken, 'setBucketName' => $s3_bucket];

switch($s3_example){
case 'upload':
//CARGAR UN ARCHIVO LOCAL MEDIANTE BASE64
$s3_path = __DIR__ . '/archivo_ejemplo.pdf';
if(!is_file($s3_path) || filesize($s3_path) < 1 || filesize($s3_path) > 26214400) throw new RuntimeException('El archivo de ejemplo no existe o supera 25 MiB.');
$s3_binary = file_get_contents($s3_path);
if($s3_binary === false) throw new RuntimeException('No se pudo leer el archivo de ejemplo.');
$payload_upload_files_to_s3 += ['setFileName' => 'ejemplos/archivo_ejemplo.pdf', 'contentType' => 'application/pdf', 'fileBase64' => base64_encode($s3_binary)];
unset($s3_binary);
break;
case 'delete':
//ELIMINAR SOLO URLS DE ARCHIVOS PROPIOS DE ESTA EMPRESA
$s3_existingUrl = '';
if($s3_existingUrl === '') throw new InvalidArgumentException('Configura la URL del archivo propio a eliminar.');
$payload_upload_files_to_s3['deletedExisting'] = [$s3_existingUrl];
break;
default:
throw new InvalidArgumentException('Ejemplo S3 desconocido.');
}

//PROCESS APIERP - UPLOAD FILES TO S3
$apiResponse_upload_files_to_s3 = initializeApiERP()->uploadFilesToS3($payload_upload_files_to_s3, $setMasterAuthToken, false);

//RESPONSE
$apierp_success = ($apiResponse_upload_files_to_s3['success'] ?? false) === true;
$apierp_message = $apiResponse_upload_files_to_s3['message'] ?? 'Sin respuesta.';

//PRINT RESPONSE
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => $apierp_success, 'message' => $apierp_message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

} catch (Throwable $e){
echo json_encode(['success' => false, 'message' => 'No se pudo procesar la solicitud.'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
}