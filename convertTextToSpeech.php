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
$tts_example = 'synthesize';
$tts_jobId = 0;
$payload_convert_text_to_speech = ['setAuthToken' => $setAuthToken];

switch($tts_example){
case 'synthesize':
//GENERAR UN WAV CORTO DE FORMA INMEDIATA
$payload_convert_text_to_speech += ['action' => 'synthesize', 'model' => 'piper', 'voice' => 'es_AR-daniela-high', 'input' => 'Hola Luis, bienvenido al asistente de Fasyb.', 'speed' => 1.0, 'response_format' => 'wav', 'async' => false];
break;
case 'queue':
//ENVIAR UN TEXTO LARGO A LA COLA
$payload_convert_text_to_speech += ['action' => 'synthesize', 'model' => 'piper', 'voice' => 'es_AR-daniela-high', 'input' => str_repeat('Este es un mensaje de prueba de procesamiento asíncrono. ', 15), 'speed' => 1.0, 'response_format' => 'wav', 'async' => true];
break;
case 'stream':
//GENERAR AUDIO PCM PROGRESIVO PARA CONVERSACIONES
$payload_convert_text_to_speech += ['action' => 'stream', 'model' => 'piper', 'voice' => 'es_AR-daniela-high', 'input' => 'Hola Luis, bienvenido al asistente de Fasyb. ¿En qué puedo ayudarte?', 'speed' => 1.0, 'response_format' => 'pcm', 'async' => false];
break;
case 'status':
case 'download':
//CONSULTAR O DESCARGAR UN TRABAJO EN COLA
if($tts_jobId <= 0) throw new InvalidArgumentException('Configura un job_id válido devuelto por la cola.');
$payload_convert_text_to_speech += ['action' => $tts_example, 'job_id' => $tts_jobId];
break;
default:
throw new InvalidArgumentException('Ejemplo TTS desconocido.');
}

//PROCESS APIERP - STREAM TEXT TO SPEECH
if($tts_example === 'stream'){

$tts_result = initializeApiERP()->streamTextToSpeech(
$payload_convert_text_to_speech,
$setMasterAuthToken,
static function(array $event): bool{

echo json_encode($event, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";

flush();

return true;

}
);

if($tts_result['success'] === true){

echo json_encode([
'type' => 'done'
] + $tts_result['message'], JSON_THROW_ON_ERROR) . "\n";

}else{

echo json_encode([
'type' => 'error',
'message' => $tts_result['message']
], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";

}

exit($tts_result['success'] ? 0 : 1);

}

//PROCESS APIERP - CONVERT TEXT TO SPEECH
$apiResponse_convert_text_to_speech = initializeApiERP()->convertTextToSpeech($payload_convert_text_to_speech, $setMasterAuthToken, false);

//RESPONSE
$apierp_success = ($apiResponse_convert_text_to_speech['success'] ?? false) === true;
$apierp_message = $apiResponse_convert_text_to_speech['message'] ?? 'Sin respuesta.';
if($apierp_success && is_array($apierp_message) && is_string($apierp_message['audio_base64'] ?? null)){
$tts_binary = base64_decode($apierp_message['audio_base64'], true);
if($tts_binary === false || substr($tts_binary, 0, 4) !== 'RIFF') throw new RuntimeException('El WAV recibido no es válido.');
$tts_path = __DIR__ . '/tts_ejemplo.wav';
if(file_put_contents($tts_path, $tts_binary, LOCK_EX) !== strlen($tts_binary)) throw new RuntimeException('No se pudo guardar el WAV de prueba.');
$apierp_message = ['archivo' => basename($tts_path), 'bytes' => strlen($tts_binary), 'mime_type' => 'audio/wav'];
}

//PRINT RESPONSE
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => $apierp_success, 'message' => $apierp_message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

} catch (Throwable $e){
echo json_encode(['success' => false, 'message' => 'No se pudo procesar la solicitud.'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
}