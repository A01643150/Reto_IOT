<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexion.php";

// ==========================================
// CONFIGURACIÓN DE TELEGRAM (TÚ + EMILIO)
// ==========================================
$TELEGRAM_TOKEN = "9022545201:AAEnKwjyt5gbRs0jEXheRshRreqQcxrGbD8";
$TELEGRAM_CHATS = [
    "7636799644", // Tu Chat ID
    "6331190283"  // Chat ID de Emilio
];

function notificarTelegram($token, $chatIds, $mensaje) {
    if (empty($token) || empty($chatIds)) return;
    $url = "https://api.telegram.org/bot" . $token . "/sendMessage";

    foreach ($chatIds as $chatId) {
        if (empty($chatId)) continue;
        $data = http_build_query([
            "chat_id" => $chatId,
            "text"    => $mensaje
        ]);
        $opts = [
            "http" => [
                "method"  => "POST",
                "header"  => "Content-Type: application/x-www-form-urlencoded\r\n",
                "content" => $data,
                "timeout" => 3
            ]
        ];
        @file_get_contents($url, false, stream_context_create($opts));
    }
}

$raw = file_get_contents("php://input");
$datos = json_decode($raw, true);

if (!$datos) {
    http_response_code(400);
    echo json_encode(["status" => "error", "mensaje" => "JSON invalido o vacio"]);
    exit;
}

$disp_id = isset($datos["dispositivo_id"]) ? intval($datos["dispositivo_id"]) : 4;
$conn->query("INSERT IGNORE INTO dispositivo (id, usuario_id, codigo, nombre, origen) VALUES (4, 1, 'ESP32-REAL-001', 'Prototipo Fisico ESP32', 'real')");

$spo2 = (isset($datos["spo2"]) && floatval($datos["spo2"]) > 0) ? floatval($datos["spo2"]) : null;

$hr = null;
if (isset($datos["bpm"]) && floatval($datos["bpm"]) > 0) {
    $hr = floatval($datos["bpm"]);
} elseif (isset($datos["hr"]) && floatval($datos["hr"]) > 0) {
    $hr = floatval($datos["hr"]);
}

$temp_c = null;
if (isset($datos["temperatura"])) {
    $temp_c = floatval($datos["temperatura"]);
} elseif (isset($datos["temp_c"])) {
    $temp_c = floatval($datos["temp_c"]);
}

$actividad_g = null;
if (isset($datos["actividad_g"])) {
    $actividad_g = floatval($datos["actividad_g"]);
} elseif (isset($datos["ax"], $datos["ay"], $datos["az"])) {
    $ax = floatval($datos["ax"]);
    $ay = floatval($datos["ay"]);
    $az = floatval($datos["az"]);
    $actividad_g = round(abs(sqrt($ax * $ax + $ay * $ay + $az * $az) - 1.0), 4);
}

$inactividad_s = isset($datos["inactividad_s"]) ? intval($datos["inactividad_s"]) : 0;

// 1. Guardar pulso y SpO2
$stmt1 = $conn->prepare("INSERT INTO sensor_pulso_spo2 (dispositivo_id, medido_en, pulso_bpm, spo2_pct) VALUES (?, NOW(6), ?, ?)");
$stmt1->bind_param("idd", $disp_id, $hr, $spo2);
$stmt1->execute();
$stmt1->close();

// 2. Guardar temperatura
if ($temp_c !== null) {
    $stmt2 = $conn->prepare("INSERT INTO sensor_temperatura (dispositivo_id, medido_en, temperatura_c) VALUES (?, NOW(6), ?)");
    $stmt2->bind_param("id", $disp_id, $temp_c);
    $stmt2->execute();
    $stmt2->close();
}

// 3. Guardar movimiento e inactividad
if ($actividad_g !== null) {
    $stmt3 = $conn->prepare("INSERT INTO sensor_movimiento (dispositivo_id, medido_en, actividad_g, inactividad_s) VALUES (?, NOW(6), ?, ?)");
    $stmt3->bind_param("idi", $disp_id, $actividad_g, $inactividad_s);
    $stmt3->execute();
    $stmt3->close();
}

// 4. Notificar SOLO al colocar el dedo (con pulso y SpO2) y al quitarlo
$dedoDetectado = ($hr !== null || $spo2 !== null);
$archivoEstado = __DIR__ . "/estado_dedo.txt";
$estadoAnterior = file_exists($archivoEstado) ? trim(file_get_contents($archivoEstado)) : "sin_dedo";

if ($dedoDetectado && $estadoAnterior !== "con_dedo") {
    file_put_contents($archivoEstado, "con_dedo");

    $textoPulso = ($hr !== null) ? round($hr) . " lpm" : "Midiendo...";
    $textoSpo2  = ($spo2 !== null) ? round($spo2) . "%" : "Midiendo...";

    notificarTelegram(
        $TELEGRAM_TOKEN,
        $TELEGRAM_CHATS,
        "👆 Dedo detectado\n" .
        "❤️ Pulso: {$textoPulso}\n" .
        "🫁 SpO2: {$textoSpo2}"
    );
} elseif (!$dedoDetectado && $estadoAnterior !== "sin_dedo") {
    file_put_contents($archivoEstado, "sin_dedo");

    notificarTelegram(
        $TELEGRAM_TOKEN,
        $TELEGRAM_CHATS,
        "🚫 Dedo no identificado (se retiró el dedo)"
    );
}

echo json_encode(["status" => "ok", "dispositivo_id" => $disp_id]);
?>