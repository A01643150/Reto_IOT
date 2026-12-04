# Cierre de Etapa 4 del Reto

**Tecnológico de Monterrey · Campus Estado de México**
**Implementación del internet de las cosas (IoT) · TC1004B.501**

**Pipeline completo (HTTP POST sobre Wi-Fi), Usabilidad HMI y Sistema de Alarmas**
Prototipo físico portable ensamblado, diseño 3D y documentación electrónica (Fritzing)

**Equipo 07** · 3 de diciembre de 2026

- Daniel Isaac Flores Cabanillas · A01643150
- Emilio Xavier Sánchez Cerezo · A01805177

---

## 1. Demostración del Pipeline Completo

En esta fase final integramos y demostramos el funcionamiento de punta a punta de nuestro prototipo wearable IoT. Dando continuidad directa a la arquitectura aprobada y validada en la Etapa 3, conservamos la comunicación directa por Wi-Fi mediante peticiones HTTP POST desde el ESP32 hacia nuestro servidor local XAMPP (`recibir.php`), en lugar de utilizar un broker MQTT externo. De esta forma garantizamos confirmación síncrona de guardado (HTTP 200 OK) en cada paquete, trazabilidad con precisión de microsegundos en MariaDB (`reto_iot`), visualización continua en nuestro dashboard local (`dashboard.php?disp=4`) y disparo de notificaciones remotas mediante la API de Telegram.

<img width="2047" height="977" alt="fig01_arquitectura_pipeline" src="https://github.com/user-attachments/assets/35d6a9c4-62a4-418c-85bb-4347f76cc58f" />


*Figura 1. Arquitectura del pipeline completo implementado por el Equipo 07: sensores I2C, ESP32, transporte Wi-Fi HTTP POST, backend PHP/XAMPP, base de datos MariaDB, dashboard web HMI y alertas por Telegram.*

### 1.1 Desglose técnico de cada etapa del flujo

| Etapa del Pipeline | Componente / Archivo | Protocolo o Formato | Operación verificada |
|---|---|---|---|
| **1. Adquisición de sensores** | MAX30102 + MPU6050 | Bus I2C (SDA GPIO 21, SCL GPIO 22) | Lectura en tiempo real de pulso (bpm), SpO₂ (%), aceleración (ax, ay, az), giroscopio (gx, gy, gz) y temperatura interna del chip. |
| **2. Procesamiento en borde** | ESP32 Dev Module (`Codigo_final_escuela.ino`) | ArduinoJson (11 campos planos) | Serialización cada 3 segundos en JSON válido; envía 0 en bpm y spo2 cuando retiramos el dedo del sensor. |
| **3. Transmisión inalámbrica** | `WiFi.h` + `HTTPClient.h` | HTTP/1.1 POST (Content-Type: application/json) | Envío periódico al endpoint local de XAMPP con confirmación inmediata HTTP 200 OK en el Monitor Serial. |
| **4. Recepción y reglas** | Apache + `recibir.php` (XAMPP) | PHP / MySQLi + `NOW(6)` | Convierte lecturas sin dedo a NULL, calcula actividad g = \|√(ax²+ay²+az²) − 1\|, inserta con `NOW(6)` y evalúa los umbrales de alarma. |
| **5. Persistencia de datos** | MariaDB 10.11.19 (`reto_iot`) | SQL relacional (6 tablas) | Almacena históricos del dispositivo físico ID 4 (ESP32-REAL-001) en `sensor_pulso_spo2`, `sensor_temperatura`, `sensor_movimiento` y `alarma`. |
| **6. Visualización y alertas** | `dashboard.php?disp=4` + Telegram | HTML/Chart.js + HTTPS Bot API | Actualización automática cada 5 s con 6 indicadores, curva histórica en vivo, tabla de alarmas abiertas y notificación al celular. |

### 1.2 Evidencia de transmisión y recepción en vivo

En la Figura 2 mostramos la ejecución real del ESP32 conectado a 115200 baudios (sketch `Codigo_final_escuela.ino`) enviando tramas JSON consecutivas cada 3 segundos con el dedo apoyado sobre el MAX30102 (frecuencia cardíaca entre 65 y 82 lpm, SpO₂ entre 95 % y 100 % y temperatura interna entre 36.4 °C y 37.0 °C), así como los ciclos iniciales con pulso en 0 antes de estabilizar el contacto del dedo, recibiendo la confirmación `Respuesta XAMPP [200]: {"status":"ok","dispositivo_id":4}`.

<img width="2048" height="1280" alt="fig02_monitor_serial" src="https://github.com/user-attachments/assets/8d2224e4-56c7-449e-8d84-712d478346a6" />


*Figura 2. Monitor Serial de Arduino IDE (115200 baudios, COM3) evidenciando los payloads JSON consecutivos enviados por el ESP32 y la confirmación HTTP 200 OK del servidor XAMPP.*

> Nota: en esta captura se ocultaron el SSID y la contraseña de Wi-Fi que aparecían en el código.

### 1.3 Evidencia de cierre del pipeline

<img width="1310" height="1160" alt="fig03_tabla_sensor_pulso_spo2" src="https://github.com/user-attachments/assets/1ef52477-3775-464b-b573-89eb3a9ff4a8" />


*Figura 3. Persistencia continua de lecturas biométricas registrada en la tabla `sensor_pulso_spo2` dentro del esquema `reto_iot` (gestor phpMyAdmin), correspondiente al nodo físico ID 4 (ESP32-REAL-001) durante el periodo comprendido entre las 12:30:26 y 12:31:45 hrs del 3 de diciembre de 2026.*

<img width="1401" height="1167" alt="fig04_tabla_alarma" src="https://github.com/user-attachments/assets/f1decf8e-f8cb-4bed-a0ff-a93cc98a5610" />


*Figura 4. Registro histórico de transgresiones de umbral almacenadas en la entidad `alarma` dentro de la base de datos `reto_iot` (gestor phpMyAdmin) asociadas al nodo físico ID 4 (ESP32-REAL-001), contemplando notificaciones por SpO2 bajo (< 92%), Pulso alto (> 100 lpm) e inestabilidad por Pulso bajo (< 60 lpm).*

---

## 2. Muestras de Usabilidad (UI/UX) e Interfaz Remota (HMI)

### 2.1 Dashboard HMI y cumplimiento de indicadores requeridos

Desarrollamos una interfaz humano-máquina (HMI) web personalizada en PHP y Chart.js (`dashboard.php?disp=4`) conectada directamente a nuestra base de datos `reto_iot`. La interfaz presenta seis tarjetas de indicadores en la parte superior, una gráfica central de tendencia histórica en tiempo real para Pulso (lpm) y SpO₂ (%), un selector de dispositivo en la esquina superior derecha (ID 4 — ESP32-REAL-001 (real)) y una tabla inferior dedicada a las alarmas abiertas.

<img width="2048" height="1280" alt="fig05_dashboard_hmi" src="https://github.com/user-attachments/assets/b084d4a6-7add-4977-a4a6-1566189eb0d5" />


*Figura 5. Interfaz web HMI (`localhost/reto_iot/dashboard.php?disp=4`) operando en tiempo real con el dispositivo físico ID 4 — ESP32-REAL-001 (real), mostrando los seis indicadores etiquetados, la gráfica histórica y la sección de alarmas abiertas.*

| Indicador en el Dashboard | Etiqueta y Unidad | Valor verificado en vivo | Propósito en la HMI |
|---|---|---|---|
| **1. Oximetría** | 1. SPO2 ACTUAL (%) | 85.00 % (rango en gráfica 85–99 %; Sin dedo (NULL) al retirar el dedo) | Monitoreo inmediato de saturación de oxígeno con fecha y hora exacta de la última lectura. |
| **2. Frecuencia cardíaca** | 2. FRECUENCIA CARDÍACA (lpm) | 60.00 lpm (rango en gráfica 60–78 lpm) | Seguimiento continuo del pulso; pasa a Sin dedo (NULL) cuando no hay contacto en el MAX30102. |
| **3. Temperatura** | 3. TEMPERATURA ACTUAL (°C) | 39.60 °C | Muestra la temperatura interna del sensor MPU6050 (con nota técnica de que no sustituye un termómetro corporal). |
| **4. Actividad / Inactividad** | 4. ACTIVIDAD / INACTIVIDAD (g / s) | 0.0027 g · Inactivo: 0 s | Resume la magnitud dinámica del acelerómetro y el tiempo acumulado en reposo. |
| **5. Extremos térmicos** | 5. MÍN / MÁX TEMPERATURA (°C) | 22.40 / 47.50 °C | Permite identificar rápidamente el rango térmico histórico registrado en la base de datos. |
| **6. Contador de alarmas** | 6. CONTADOR DE ALARMAS (eventos) | 32 eventos | Cuantifica el total histórico de incidentes registrados y enlaza visualmente con la tabla de Alarmas Abiertas. |
| **Gráfica de tendencia** | Tendencia Histórica — Pulso y SpO2 | Curva 12:50:34 a 12:51:18 (intervalos de 3 s) | Facilita detectar variaciones súbitas o estabilidad en las variables biométricas en intervalos de 3 segundos. |

### 2.2 Evaluación de Usabilidad (UI/UX): ¿La interfaz es amigable, clara y entendible?

Evaluamos nuestra interfaz desde la perspectiva de un usuario final (cuidador o familiar que supervisa a una persona de forma remota) aplicando criterios prácticos de usabilidad:

- **Jerarquía visual y legibilidad:** Utilizamos un tema oscuro de alto contraste con tipografía blanca de gran tamaño para los valores numéricos y acentos en azul, verde y rojo por categoría. Esto permite escanear el estado general del usuario en menos de tres segundos sin fatiga visual.
- **Claridad y etiquetado sin ambigüedad:** Cada tarjeta incluye numeración, nombre descriptivo en español, unidad explícita (%, lpm, °C, g, s) y marca temporal debajo de la cifra, eliminando ambigüedades sobre la vigencia de la lectura.
- **Retroalimentación de estado del sistema:** El encabezado informa de forma permanente la base de datos activa, el número de indicadores y la frecuencia de refresco automático (5 s). Cuando retiramos el dedo del MAX30102, el sistema evita mostrar ceros engañosos desplegando el estado explícito *Sin dedo (NULL)*.
- **Organización orientada a la toma de decisiones:** La pantalla sigue un flujo lógico de lectura de arriba hacia abajo: primero los KPIs instantáneos, luego la evolución histórica en la gráfica central y finalmente la tabla de Alarmas Abiertas para atención prioritaria.
- **Oportunidad de mejora identificada:** Como mejora directa de UX identificada durante nuestras pruebas, conviene precisar en la tarjeta 3 la etiqueta "Temperatura interna MPU6050" para que ningún usuario la confunda con fiebre corporal, y mostrar un distintivo de color más visible cuando exista una alarma activa.

### 2.3 Sistema de alarmas y notificaciones remotas (Telegram)

Para alertar de forma inmediata cuando una lectura supera los umbrales configurados, integramos en `recibir.php` la evaluación automática de alarmas junto con el envío de notificaciones en tiempo real mediante un bot de Telegram (API `sendMessage`). Las condiciones configuradas disparan registro automático en la tabla `alarma` ante SpO₂ bajo (< 92 %), pulso fuera del rango normal (Pulso bajo < 60 lpm o Pulso alto > 100 lpm), movimiento brusco superior a 0.80 g o inactividad prolongada superior a 300 s (descartando la regla de temperatura corporal sobre el sensor interno del MPU6050). De forma complementaria, el servidor gestiona el estado de contacto mediante `estado_dedo.txt` para enviar notificaciones inmediatas a Telegram al colocar o retirar el dedo sin saturar el chat con alertas repetitivas.

```php
<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexion.php";

// ==========================================
$TELEGRAM_TOKEN = "TU_TOKEN_BOT_TELEGRAM";
$TELEGRAM_CHATS = [
    "CHAT_ID_INTEGRANTE_1", // DANI
    "CHAT_ID_INTEGRANTE_2"  // EMILIO
];

function notificarTelegram($token, $chatIds, $mensaje) {
    if (empty($token) || empty($chatIds)) return;
    $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
    foreach ($chatIds as $chatId) {
        if (empty($chatId)) continue;
        $data = http_build_query([
            "chat_id" => $chatId,
            "text" => $mensaje
        ]);
        $opts = [
            "http" => [
                "method" => "POST",
                "header" => "Content-Type: application/x-www-form-urlencoded\r\n",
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

// 4. Evaluar umbrales y registrar en la tabla alarma
$alarmas = [];
if ($spo2 !== null && $spo2 < 92) {
    $alarmas[] = ["SpO2 bajo (< 92%)", $spo2];
}
if ($hr !== null && $hr > 100) {
    $alarmas[] = ["Pulso alto (> 100 lpm)", $hr];
} elseif ($hr !== null && $hr < 60) {
    $alarmas[] = ["Pulso bajo (< 60 lpm)", $hr];
}
if ($actividad_g !== null && $actividad_g > 0.80) {
    $alarmas[] = ["Movimiento brusco (> 0.80 g)", $actividad_g];
}
if ($inactividad_s > 300) {
    $alarmas[] = ["Inactividad prolongada (> 300 s)", $inactividad_s];
}

if (!empty($alarmas)) {
    $stmtA = $conn->prepare("INSERT INTO alarma (dispositivo_id, tipo, valor, activada_en, cerrada_en) VALUES (?, ?, ?, NOW(6), NULL)");
    foreach ($alarmas as $al) {
        $stmtA->bind_param("isd", $disp_id, $al[0], $al[1]);
        $stmtA->execute();
    }
    $stmtA->close();
}

// 5. Notificar en Telegram al colocar o retirar el dedo (control de estado)
$dedoDetectado = ($hr !== null || $spo2 !== null);
$archivoEstado = __DIR__ . "/estado_dedo.txt";
$estadoAnterior = file_exists($archivoEstado) ? trim(file_get_contents($archivoEstado)) : "sin_dedo";

if ($dedoDetectado && $estadoAnterior !== "con_dedo") {
    file_put_contents($archivoEstado, "con_dedo");
    $textoPulso = ($hr !== null) ? round($hr) . " lpm" : "Midiendo...";
    $textoSpo2 = ($spo2 !== null) ? round($spo2) . "%" : "Midiendo...";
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
```

### 2.4 Evidencia de notificación real (Telegram) y alarma en Dashboard

<img width="2048" height="1054" alt="fig06_alarmas_abiertas" src="https://github.com/user-attachments/assets/4d273ccd-be26-42c1-95be-0831498bdb9d" />


*Figura 6. Muestra de la sección de Alarmas Abiertas dentro del dashboard web HMI, donde se constatan 32 incidencias activas almacenadas (identificadores 4 al 35) por concepto de SpO₂ bajo (< 92%), Pulso alto (> 100 lpm) e inestabilidad por Pulso bajo (< 60 lpm).*

<img width="1170" height="702" alt="fig07_notificacion_telegram" src="https://github.com/user-attachments/assets/2deea87b-b101-4c12-a50a-34404ac660b2" />


*Figura 7. Mensajes de alerta transmitidos instantáneamente por el bot @MonitorIotDani_bot en Telegram al colocar la extremidad sobre la superficie óptica (saturación en 89%) y al pausar la lectura corporal.*

---

## 3. Prototipo Físico Ensamblado y Prueba de Uso

En esta sección documentamos el paso del circuito en mesa de trabajo a un prototipo físico ensamblado, portable y funcional, evaluando la sujeción mecánica de la electrónica, la alimentación autónoma, el contacto ergonómico del sensor óptico con la piel, el diseño de la carcasa 3D y una prueba de uso real por parte de un integrante del equipo.

### 3.1 Fijación segura de la electrónica (sin cables sueltos)

Para ello, montamos las conexiones sobre una protoboard encajada a medida dentro de la base impresa en 3D y ubicamos el ESP32 ajustado en el mismo compartimento, recogiendo los cables jumper dentro de la cavidad para que no queden sueltos ni sometidos a tensión. Asimismo, incorporamos un separador interno que aísla el compartimento inferior de alimentación (batería LiPo, módulo cargador y elevador MT 3608) de la etapa de sensado y control. Al cerrar la tapa ventilada y sujetar la carcasa con la correa elástica, los componentes permanecen firmes en su posición y el bus I2C se mantiene estable sin desconexiones durante la manipulación del dispositivo; en esta iteración la medición óptica se realiza apoyando la yema del dedo sobre el MAX30102, dejando la lectura continua directa en muñeca para una versión futura más compacta.

### 3.2 Fotografía del ensamblaje interno de la electrónica

| | |
|---|---|
<img width="960" height="1280" alt="fig08a_ensamblaje_interno_izq" src="https://github.com/user-attachments/assets/8cedb5b9-5ac7-43e1-a493-45f8af76cf11" />

*Figura 8. Ensamblaje interno del prototipo físico LATIVO: a la izquierda, fijación de la protoboard, ESP32 y ruteo contenido del cableado I2C; a la derecha, compartimento inferior con separadores para la batería LiPo, módulo cargador y elevador MT 3608.*

### 3.3 Fuente de energía portable

Para independizar el wearable de la computadora portátil y permitir pruebas en movimiento, resolvimos la alimentación portable del ESP32 y sus sensores I2C conforme a las especificaciones resumidas en la siguiente tabla:

| Parámetro de alimentación | Solución implementada por el Equipo 07 |
|---|---|
| **Fuente de energía utilizada** | Batería recargable LiPo de 3.7 V alojada en el compartimento inferior con separador interno dentro de la carcasa 3D |
| **Módulo de carga o regulación** | Módulo cargador TP4056 (con puerto USB-C para recarga) acoplado a un convertidor elevador (Boost) MT3608 calibrado a ~5.15 V para mantener voltaje estable ante picos de consumo Wi-Fi. |
| **Conexión al ESP32** | Alimentación de 5 V mediante cable USB corto en lazo desde la salida regulada del MT3608 hacia el puerto USB del ESP32 Dev Module. |
| **Autonomía estimada en prueba** | ~2 a 3 horas de operación continua con transmisión Wi-Fi cada 3 s y lectura activa de MAX30102 + MPU6050. |

### 3.4 Fotografía de la fuente de energía portable conectada

<img width="1200" height="1600" alt="fig09_prototipo_autonomo" src="https://github.com/user-attachments/assets/dfad842d-06d2-4322-aa23-4d089c723dd9" />


*Figura 9. Dispositivo portátil ensamblado funcionando en modo independiente mediante el sistema de alimentación autónoma (batería LiPo, cargador TP4056 y convertidor Boost MT3608) suministrando energía al ESP32 por su puerto USB, evidenciando el envío continuo de datos inalámbricos y sensado activo sin depender de conexión física a la computadora.*

### 3.5 Empaque / carcasa y contacto del sensor con la piel

El sensor óptico MAX30102 requiere mantener contacto estable con la yema del dedo o la piel, evitando presión excesiva que restringa la circulación y bloqueando luz ambiental directa que genere ruido en los canales rojo e infrarrojo. Construimos una carcasa rígida impresa en 3D en tres piezas modulares (base de carcasa, separador interno de batería y tapa ventilada) junto con una correa elástica que envuelve el cuerpo del prototipo para sujetarlo en la mano o antebrazo. La tapa superior incorpora ranuras de ventilación para disipar el calor interno del ESP32 y la etapa de potencia, mientras que el acceso lateral permite apoyar la yema del dedo de forma directa y estable sobre el sensor óptico MAX30102 sin ejercer presión excesiva, reduciendo la entrada de luz ambiental parásita y manteniendo la comodidad del usuario durante la toma de lecturas.

<img width="1600" height="1200" alt="fig10_carcasa_exterior" src="https://github.com/user-attachments/assets/9848d5d1-6391-4797-a695-391668219834" />


*Figura 10. Vista exterior de la carcasa impresa en 3D ensamblada del prototipo LATIVO, mostrando la tapa ventilada, la correa elástica de sujeción y la zona de contacto para el sensor óptico MAX30102.*

### 3.6 Diagrama de diseño 3D

Diseñamos el modelo tridimensional de la carcasa considerando las dimensiones del ESP32, la ubicación de ambos sensores I2C, el alojamiento de la fuente de energía y los accesos necesarios para el sensor óptico y la recarga.

| Especificación del diseño 3D | Detalle |
|---|---|
| **Herramienta de modelado CAD** | Modelado CAD 3D con exportación en formato STL (`01_base_carcasa_v3_1_ajustada.stl`, `02_separador_bateria_v3_1.stl` y `03_tapa_ventilada_v3_1.stl`) y preparación en laminador para impresora Elegoo Centauri Carbon. |
| **Dimensiones aproximadas (L × A × H)** | ~95 mm × 65 mm × 42 mm (dimensionado a la medida de la protoboard, ESP32 y compartimento inferior de batería). |
| **Material / método de fabricación** | Impresión 3D FDM en filamento PLA (Elegoo PLA) (base de carcasa, separador interno de batería y tapa ventilada). |
| **Aberturas y detalles ergonómicos** | Ranuras superiores de ventilación, acceso lateral para apoyo del dedo en el MAX30102, paso de cable USB en lazo para alimentación, compartimento inferior con separadores internos y sujeción para correa elástica. |

<img width="1600" height="900" alt="fig11_diseno_3d" src="https://github.com/user-attachments/assets/237ba06c-b350-456c-85b6-267744bfd0e1" />


*Figura 11. Diseño tridimensional de la carcasa modular del prototipo LATIVO (base, separador interno de batería y tapa ventilada), mostrando geometría, alojamiento de componentes y preparación para impresión 3D.*

### 3.7 Prueba rápida de comodidad y funcionamiento en persona

Realizamos una prueba práctica colocando el prototipo ensamblado en un integrante del equipo durante varios minutos continuos para validar ergonomía, estabilidad mecánica y continuidad de las lecturas en el dashboard.

| Criterio evaluado | Resultado de la prueba rápida |
|---|---|
| **Integrante evaluador** | Daniel Isaac Flores Cabanillas y Emilio Xavier Sánchez Cerezo |
| **Duración continua de la prueba** | 5 a 10 minutos continuos en operación autónoma con batería |
| **Estabilidad de lectura del MAX30102** | Mantuvo lecturas estables de frecuencia cardíaca (60–80 lpm) y SpO₂ (94–98 %) al apoyar el dedo de forma constante, detectando con precisión el retiro del dedo (NULL) y retomando la lectura al volver a colocarlo. |
| **Comodidad, peso y ajuste** | Peso ligero y ajuste firme mediante la correa elástica sin bordes filosos ni tirones de cables gracias al ruteo interno; el volumen aún es perceptible por albergar la protoboard completa. |
| **Observaciones / ajustes futuros** | Migrar la electrónica a una placa PCB dedicada para reducir grosor y peso de la carcasa, mejorar el contacto óptico ergonómico en muñeca e integrar un sensor infrarrojo de temperatura cutánea. |

<img width="1200" height="1600" alt="fig12_prueba_de_uso" src="https://github.com/user-attachments/assets/64dd2550-e86e-45ec-918d-c245dfbd8711" />


*Figura 12. Prueba práctica de uso y comodidad del prototipo ensamblado LATIVO realizada por un integrante del Equipo 07 en operación autónoma.*

---

## 4. Diseño Electrónico: Protoboard, Esquemático y Propuesta PCB

Documentamos el diseño electrónico completo de nuestro prototipo en Fritzing con el fin de estandarizar las conexiones actuales en protoboard, dejar un diagrama esquemático formal y proponer una versión en placa de circuito impreso (PCB) que reduzca volumen y elimine cables sueltos en una iteración futura.

### 4.1 Mapa exacto de conexiones (Pinout del prototipo)

La siguiente tabla resume las conexiones eléctricas reales que implementamos en el hardware físico y que replicamos en las tres vistas electrónicas (ambos sensores comparten el bus I2C del ESP32 al contar con direcciones distintas: `0x57` para el MAX30102 y `0x68` para el MPU6050):

| Pin en ESP32 Dev Module | Destino 1: MAX30102 | Destino 2: MPU6050 | Función eléctrica |
|---|---|---|---|
| **3V3** (3.3 V regulado) | VIN | VCC | Alimentación lógica común a 3.3 V para ambos sensores I2C. |
| **GND** | GND | GND | Referencia común de tierra (compartida con la fuente portable). |
| **GPIO 21** (SDA) | SDA | SDA | Línea bidireccional de datos del bus I2C (direcciones 0x57 y 0x68). |
| **GPIO 22** (SCL) | SCL | SCL | Línea de reloj compartida del bus I2C. |
| **VIN / USB** (5 V) | — | — | Entrada de alimentación portable (batería + módulo de carga / power bank). |

### 4.2 Vista Protoboard

La vista en protoboard reproduce fielmente el armado físico utilizado durante el desarrollo, facilitando la verificación visual del ruteo de alimentación de 3.3 V, tierras comunes y bus I2C compartido.

<img width="1600" height="1200" alt="fig13_vista_protoboard" src="https://github.com/user-attachments/assets/1e931e10-d9a9-40f3-b6a2-4c97a6f85005" />

*Figura 13. Vista Protoboard del circuito electrónico del prototipo wearable LATIVO (ESP32 Dev Module, MAX30102, MPU6050 sobre bus I2C compartido y etapa de alimentación portable).*

### 4.3 Vista Esquemático

El diagrama esquemático formaliza las conexiones lógicas y de potencia entre el microcontrolador, los sensores I2C y la etapa de energía, permitiendo auditar polaridades, etiquetas de red (VCC, GND, SDA, SCL) y pines asignados.

<img width="2048" height="1331" alt="fig14_esquematico" src="https://github.com/user-attachments/assets/5885aa0e-694b-4c51-a55e-ea4bb7b391b1" />


*Figura 14. Diagrama esquemático general del prototipo biométrico y de movimiento del Equipo 07, detallando buses de alimentación (3V3, 5V, GND) y líneas I2C (GPIO 21/SDA y GPIO 22/SCL).*

### 4.4 Vista PCB (Propuesta de prototipo futuro)

Como proyección hacia un producto compacto y confiable, diseñamos una propuesta de placa de circuito impreso (PCB) integrando el ESP32, los encabezados o huellas de los módulos MAX30102 y MPU6050, y los bornes de alimentación. Esta migración eliminaría los cables puente, reduciría drásticamente el volumen del wearable y mejoraría la inmunidad mecánica frente a vibraciones o caídas.

<img width="2048" height="1489" alt="fig15_pcb" src="https://github.com/user-attachments/assets/db954aca-be8f-4b3a-a4ab-45386da257d6" />


*Figura 15. Propuesta de diseño de placa de circuito impreso (PCB) para una futura versión compacta del prototipo LATIVO, eliminando protoboard y cables jumper.*

---

## 5. Conclusiones del Cierre del Reto

Al concluir la Etapa 4 logramos integrar un sistema IoT funcional de principio a fin que conecta sensores físicos (MAX30102 y MPU6050) con un ESP32, transmite telemetría estructurada en JSON mediante HTTP POST sobre Wi-Fi hacia XAMPP, almacena series de tiempo confiables en MariaDB (`reto_iot`) y despliega los indicadores en tiempo real en un dashboard HMI diseñado para facilitar su lectura.

Durante las pruebas integrales finales confirmamos que el sistema de notificaciones remotas mediante el bot de Telegram (`@MonitorIotDani_bot`) entrega alertas en 2 a 3 segundos ante la detección o retiro del dedo y registra de manera simultánea en el dashboard los 32 eventos de umbral (SpO₂ bajo, pulso alto y pulso bajo) sin generar notificaciones repetitivas gracias al control de estado en el servidor. Al ensamblar el prototipo en su carcasa impresa en 3D con alimentación autónoma (batería LiPo, TP4056 y elevador MT 3608 calibrado a ~5.15 V) comprobamos la viabilidad operativa del dispositivo sin depender de la computadora, identificando retos clave de integración física como la estabilidad del bus I2C a 100 kHz, la sensibilidad óptica al movimiento y el volumen ocupado por la protoboard. Finalmente, documentar el circuito en sus vistas de protoboard, esquemático y propuesta de PCB consolidó una hoja de ruta clara para evolucionar LATIVO hacia un wearable más compacto, ergonómico y con almacenamiento local ante desconexiones de red.
