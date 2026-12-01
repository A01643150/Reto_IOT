Implementación del internet de las cosas (IoT) · TC1004B.501



Cierre de Etapa 3 del reto

Equipo 07
27 de noviembre de 2026

Daniel Isaac Flores Cabanillas · A01643150
Emilio Xavier Sánchez Cerezo · A01805177

1. Avance del Prototipo

En esta etapa diseñamos y documentamos formalmente el esquema JSON de nuestro prototipo e implementamos la transmisión periódica de datos por Wi-Fi mediante peticiones HTTP POST desde el ESP32 (reto_iot.ino) hacia el servidor local XAMPP (recibir.php), almacenando las mediciones en MariaDB (reto_iot) y visualizándolas en tiempo real en el dashboard local para nuestro dispositivo físico ID 4 (ESP32-REAL-001).

Hardware y lecturas obtenidas

En nuestro sistema utilizamos un ESP32 Dev Module (compilado y cargado desde Arduino IDE 2.3.11 en el puerto COM3) conectado por el bus I2C (SDA en GPIO 21 y SCL en GPIO 22) a dos sensores:

MAX30102: captura señal óptica roja e infrarroja (IR) para estimar frecuencia cardíaca (lpm) y saturación de oxígeno (SpO₂).
MPU6050: mide aceleración lineal (ax, ay, az), velocidad angular (gx, gy, gz) y temperatura interna del integrado. No utilizamos sensor DS18B20; por tanto, la temperatura que reportamos corresponde a la temperatura interna del chip MPU6050 y no equivale a temperatura corporal ni permite diagnosticar fiebre.

Durante nuestras pruebas reales en vivo del 27 de noviembre de 2026, logramos que el prototipo transmitiera de forma estable cada 2 segundos hacia XAMPP con respuestas HTTP 200 OK, obteniendo en el dashboard lecturas en tiempo real como SpO₂ en 100.00 % (proveniente de una aproximación lineal sin calibración clínica basada en la razón óptica rojo / IR), pulso entre 54 y 61 lpm (con 56.00 lpm en el panel y cambio automático a Sin dedo (NULL) al retirar el dedo), temperatura interna del MPU6050 en 37.80 °C con valores observados entre 36.40 y 47.50 °C (correspondientes al chip MPU6050), actividad de acelerómetro en 0.0765 g y el indicador de inactividad todavía sin calcular (el panel muestra 0 s como valor predeterminado).

<img width="682" height="687" alt="image" src="https://github.com/user-attachments/assets/4aff71be-ac50-4853-80cc-b7143de34506" />

2. Parte 1: Esquema de Datos Documentado y Código del Payload

Diseño del esquema JSON
Diseñamos un esquema JSON plano con los 11 campos exactos que serializamos en el ESP32 dentro de reto_iot.ino, incluyendo la identificación de nuestro dispositivo, las variables biométricas del MAX30102 y las lecturas de aceleración, giroscopio y temperatura interna del MPU6050.

<img width="1127" height="694" alt="image" src="https://github.com/user-attachments/assets/6a3ef5b8-7455-44db-9618-6f7dd5d83311" />
<img width="1132" height="670" alt="image" src="https://github.com/user-attachments/assets/c6998d2a-cf15-4ee5-98ad-ecdea52e4a1d" />
<img width="1142" height="124" alt="image" src="https://github.com/user-attachments/assets/f6b4bc14-90be-4ee2-b433-9954c59dd3d3" />

Notas técnicas de interpretación:

A partir de ax, ay y az, nuestro servidor PHP calcula actividad_g = |√(ax² + ay² + az²) − 1| (con umbral experimental de movimiento brusco > 0.80 g).

Tomamos los rangos de bpm (60–100 lpm) y spo2 (95–100 %) como referencias didácticas del curso.

Asignamos la fecha y hora exacta con microsegundos (medido_en) en nuestro servidor mediante NOW(6) al recibir cada paquete.

En esta etapa nuestro esquema JSON no incluye aún los campos inactividad_s ni alarm, por lo que ambos quedan documentados como pendientes para la Etapa 4.

Cálculo de pulso y SpO₂ en el ESP32 (reto_iot.ino)

Para garantizar la validez de los datos biométricos recopilados por el sensor MAX30102, definimos la siguiente lógica de procesamiento en nuestro microcontrolador:
Consideramos válida la presencia del dedo sobre el MAX30102 únicamente cuando la señal infrarroja cumple irValue > 50000; si es menor o igual, asignamos beatAvg = 0 y spo2 = 0.
Para la frecuencia cardíaca (beatAvg), detectamos picos con checkForBeat(irValue) de la biblioteca SparkFun (heartRate.h), filtramos lecturas entre 40 y 220 lpm y promediamos las últimas 4 mediciones (RATE_SIZE = 4).

Para spo2, no utilizamos un valor fijo simulado ni un algoritmo clínico AC/DC calibrado, sino una aproximación lineal simplificada basada en la razón instantánea de las lecturas crudas rojo/infrarrojo (ratio = (float)redValue / (float)irValue) acotada con constrain((int)(110.0 - 25.0 * ratio), 85, 100). Debido a que configuramos una amplitud baja del LED rojo (setPulseAmplitudeRed(0x0A)), redValue resulta mucho menor que irValue, por lo que ratio es pequeño y la fórmula tiende a saturar en el límite superior de 100 %. Por ello, este valor debe interpretarse únicamente como una estimación didáctica de prueba y no como oximetría clínica.
if (max30102Ok) {
  irValue = particleSensor.getIR();
  redValue = particleSensor.getRed();

  if (irValue > 50000) {
    if (checkForBeat(irValue)) {
      long delta = millis() - lastBeat;
      lastBeat = millis();
      beatsPerMinute = 60 / (delta / 1000.0);

    if (irValue > 50000) {
      if (checkForBeat(irValue)) {
      long delta = millis() - lastBeat;
      lastBeat = millis();
      beatsPerMinute = 60 / (delta / 1000.0);
        if (beatsPerMinute < 220 && beatsPerMinute > 40) {
        rates[rateSpot++] = (byte)beatsPerMinute;
        rateSpot %= RATE_SIZE;

        beatAvg = 0;
        for (byte x = 0; x < RATE_SIZE; x++) {
          beatAvg += rates[x];
        }
        beatAvg /= RATE_SIZE;
      }
    }
    float ratio = (float)redValue / (float)irValue;
    spo2 = constrain((int)(110.0 - 25.0 * ratio), 85, 100);
      } else {
    beatAvg = 0;
    spo2 = 0;

Ejemplo de payload JSON completo

A continuación mostramos un ejemplo de payload real generado por nuestro prototipo:

    {
    "codigo_dispositivo": "ESP32-REAL-001",
    "dispositivo_id": 4,
    "bpm": 61,
    "spo2": 100,
    "temperatura": 37.6,
    "ax": 0.62,
    "ay": 0.02,
    "az": 0.88,
    "gx": 0.12,
    "gy": 0.24,
    "gz": 0.05
     }
     
Tratamiento de lecturas no disponibles

Cuando retiramos el dedo del MAX30102, nuestro ESP32 envía "bpm": 0 y "spo2": 0. Al recibir el paquete, configuramos recibir.php para interpretar los valores <= 0 como NULL en MySQL, logrando que el dashboard muestre Sin dedo (NULL) sin distorsionar las gráficas ni los promedios.

Código en el ESP32 que construye el payload (ArduinoJson)

Este es el bloque que implementamos en nuestro sketch reto_iot.ino usando ArduinoJson para construir exactamente los 11 campos del esquema y serializarlos:
    
        JsonDocument doc;
    doc["codigo_dispositivo"] = DEVICE_CODE;
    doc["dispositivo_id"] = DEVICE_ID;
    doc["bpm"] = beatAvg;
    doc["spo2"] = spo2;
    doc["temperatura"] = round(temperatura * 10.0) / 10.0;
    doc["ax"] = round(ax * 100.0) / 100.0;
    doc["ay"] = round(ay * 100.0) / 100.0;
    doc["az"] = round(az * 100.0) / 100.0;
    doc["gx"] = round(gx * 100.0) / 100.0;
    doc["gy"] = round(gy * 100.0) / 100.0;
    doc["gz"] = round(gz * 100.0) / 100.0;
    String jsonPayload;
    serializeJson(doc, jsonPayload);

Evidencia del payload JSON en el Monitor Serial

En nuestra ejecución real sobre el ESP32 del 27 de noviembre de 2026 obtuvimos mensajes JSON consecutivos sintácticamente válidos, confirmados con respuesta 200 OK por nuestro servidor local:

    JSON enviado: {"codigo_dispositivo":"ESP32-REAL-001","dispositivo_id":4,"bpm":61,"spo2":100,"temperatura":37.6,"ax":0.62,"ay":0.02,"az":0.88,"gx":0.12,"gy":0.24,"gz":0.05}
      Respuesta XAMPP [200]: {"status":"ok","dispositivo_id":4}
      JSON enviado: {"codigo_dispositivo":"ESP32-REAL-001","dispositivo_id":4,"bpm":54,"spo2":100,"temperatura":37.7,"ax":0.62,"ay":0.02,"az":0.87,"gx":-0.02,"gy":-0.38,"gz":-0.24}
      Respuesta XAMPP [200]: {"status":"ok","dispositivo_id":4}
      JSON enviado: {"codigo_dispositivo":"ESP32-REAL-001","dispositivo_id":4,"bpm":57,"spo2":100,"temperatura":37.6,"ax":0.62,"ay":0.02,"az":0.87,"gx":0.06,"gy":0.52,"gz":0.01}
      Respuesta XAMPP [200]: {"status":"ok","dispositivo_id":4}


Con la captura inferior confirmamos el envío periódico en vivo con el dedo apoyado (bpm entre 54 y 61, spo2 en 100) y la transición limpia a 0 al retirarlo, siempre con respuesta 200 OK.
<img width="1653" height="976" alt="image" src="https://github.com/user-attachments/assets/0d629b71-a77b-42b2-9880-36162942224a" />

Preguntas de cierre y reflexión (Parte 1)

¿Por qué es mejor incluir la unidad de medida en el nombre del campo (o en un campo separado) en lugar de solo enviar el número?

Un valor numérico aislado es ambiguo y propenso a errores de interpretación entre el microcontrolador, la base de datos y el dashboard. Al explicitar unidades como _c (°C), _g (g), _s (segundos) o documentarlas formalmente (lpm, %), evitamos mezclar escalas incompatibles (por ejemplo, °C vs. °F o m/s² vs. g) y garantizamos consistencia en nuestras gráficas y umbrales de alarma.

Si su equipo tuviera que agregar un segundo sensor de temperatura (por ejemplo, ambiental además de corporal), ¿cómo extenderían el esquema JSON sin romper lo que ya tienen funcionando?

Agregaríamos nuevos campos descriptivos a nuestro objeto plano —por ejemplo, temp_amb_c para temperatura ambiental y temp_corp_c para temperatura corporal— conservando intacto el campo temperatura que ya utilizamos (temperatura interna del MPU6050). Como los consumidores JSON ignoran claves desconocidas y buscan sus claves por nombre, nuestro flujo previo continuaría operando sin interrupciones.

¿Qué ventaja de interoperabilidad ofrece un estándar como IPSO frente a que cada fabricante defina su propio formato de datos?

Un estándar como IPSO define identificadores uniformes para objetos, recursos y unidades físicas, lo que permite que dispositivos y plataformas de distintos fabricantes intercambien lecturas sin escribir adaptadores personalizados para cada equipo. Aunque requiere adopción en ambos extremos, reduce drásticamente el costo de integración a gran escala; para el alcance de 10 semanas de este reto, elegimos el esquema plano documentado por su simplicidad y velocidad de desarrollo.

3. Parte 2: Comunicación y Transmisión de Datos (HTTP POST hacia XAMPP)

Configuración y arquitectura de envío HTTP
Como alternativa práctica para integrar directamente nuestro ESP32 con la base de datos y el dashboard sin depender de un broker MQTT externo, implementamos la transmisión periódica de telemetría por Wi-Fi mediante peticiones HTTP POST usando las bibliotecas WiFi.h y HTTPClient.h hacia nuestro servidor local XAMPP (recibir.php).

<img width="658" height="376" alt="image" src="https://github.com/user-attachments/assets/2bc74374-6ae6-4836-ad72-645f6a45a380" />

Código de conexión Wi-Fi y envío HTTP POST (reto_iot.ino)

Este es el bloque que implementamos en el ESP32 para gestionar la reconexión Wi-Fi y realizar la transmisión HTTP POST del payload JSON hacia XAMPP:
#include <WiFi.h>
#include <HTTPClient.h>

const char* WIFI_SSID = "RED_WIFI_LOCAL";
const char* WIFI_PASS = "CONTRASEÑA_WIFI";
const char* SERVER_URL = "http://192.168.100.5/reto_iot/recibir.php";
const unsigned long SEND_INTERVAL = 2000;

void conectarWiFi() {
  Serial.print("Conectando a Wi-Fi: ");
  Serial.println(WIFI_SSID);
  WiFi.begin(WIFI_SSID, WIFI_PASS);

  int intentos = 0;
  while (WiFi.status() != WL_CONNECTED && intentos < 30) {
    delay(500);
    Serial.print(".");
    intentos++;
  }
}

    void enviarLecturaHTTP(const String& jsonPayload) {
      if (WiFi.status() == WL_CONNECTED) {
        HTTPClient http;
        http.begin(SERVER_URL);
        http.addHeader("Content-Type", "application/json");

    int httpResponseCode = http.POST(jsonPayload);
    Serial.print("JSON enviado: ");
    Serial.println(jsonPayload);
    Serial.print("Respuesta XAMPP [");
    Serial.print(httpResponseCode);
    Serial.print("]: ");

    if (httpResponseCode > 0) {
      Serial.println(http.getString());
    } else {
      Serial.println(http.errorToString(httpResponseCode));
    }
    http.end();
    } else {
      Serial.println("Wi-Fi desconectado. Reintentando...");
      conectarWiFi();
    }
    }

En loop() invocamos enviarLecturaHTTP(jsonPayload) respetando la cadencia de 2000 ms.

Justificación de la arquitectura y confiabilidad de entrega

Optamos por HTTP POST directo con confirmación síncrona en lugar de un broker MQTT para esta etapa por dos razones técnicas clave:


Verificación empírica en nuestra prueba local: Durante las pruebas observamos respuestas HTTP 200 OK ({"status":"ok","dispositivo_id":4}) en el Monitor Serial, consultamos los registros recién insertados en la base de datos reto_iot y comprobamos la actualización correspondiente en tiempo real en dashboard.php?disp=4. Reconocemos, sin embargo, que para que el servidor confirme el guardado de forma estrictamente consistente todavía nos falta verificar el resultado de cada execute() y agrupar las inserciones en una transacción SQL (mysqli::begin_transaction), mejora que dejaremos implementada para la Etapa 4.

Integración directa de punta a punta: Al comunicarnos directamente con XAMPP en nuestra red local eliminamos capas intermedias de configuración y logramos conectar sensores, base de datos relacional y dashboard en tiempo real dentro del mismo entorno de pruebas.

Verificación de recepción en el servidor y base de datos

Verificamos la llegada correcta de nuestros datos en tres puntos simultáneos: (1) respuesta Respuesta XAMPP [200]: {"status":"ok","dispositivo_id":4} en el Monitor Serial, (2) inserción de registros con marca de tiempo NOW(6) en phpMyAdmin (reto_iot) y (3) actualización automática en nuestro dashboard local (dashboard.php?disp=4).

Preguntas de cierre y reflexión (Parte 2)

¿Por qué MQTT es más adecuado que HTTP para el envío continuo de lecturas de sensores, aunque HTTP también podría usarse técnicamente?

MQTT opera sobre una conexión TCP persistente con encabezados mínimos (desde 2 bytes) y sigue el patrón publicar/suscribir, lo que desacopla al ESP32 de los consumidores y permite que múltiples clientes (Node-RED, dashboard, registro histórico) reciban los mismos datos simultáneamente. Aunque nosotros utilizamos HTTP de forma funcional para enviar hacia recibir.php, este conlleva mayor sobrecarga de cabeceras y acoplamiento punto a punto en cada petición.

Si dos equipos o integrantes del mismo equipo publicaran por error al mismo tópico (por ejemplo, ambos a reto2026/eq07/data), ¿qué problema causaría eso en el dashboard compartido?

Si el consumidor agrupa las series únicamente por tópico, intercalaría las mediciones de ambos dispositivos en la misma gráfica, generando saltos irreales, estadísticas distorsionadas y falsas alarmas. Además, si comparten el mismo Client ID, el broker desconectará constantemente a uno de los dispositivos. Por ello, en una arquitectura MQTT se debe emplear un tópico exclusivo (por ejemplo, reto2026/eq07/data), un device_id dentro del JSON y un Client ID único con la MAC del ESP32.

¿En qué otro escenario del reto, además de una lectura fuera de rango, podría ser útil un mecanismo como Last Will and Testament (LWT)?

LWT es fundamental para detectar caídas silenciosas del nodo sin depender de lecturas erróneas: por ejemplo, pérdida súbita de alimentación o batería agotada de nuestro wearable, desconexión de la red Wi-Fi o bloqueo del microcontrolador. Al agotarse el tiempo de keep-alive, el broker publica automáticamente "offline" en reto2026/eq07/status para alertar en el dashboard que el dispositivo dejó de reportar.

4. Integración Verificada: PHP, MySQL (reto_iot) y Dashboard en Vivo

Como avance adicional que ya concluimos y verificamos en operación real, nuestro prototipo envía sus lecturas del ESP32 a XAMPP (C:\xampp\htdocs\reto_iot), las almacena en MariaDB y las visualiza en vivo en nuestro dashboard del dispositivo real ID 4 (ESP32-REAL-001).

Estructura confirmada de la base de datos (reto_iot)

A partir del volcado reto_iot.sql (MariaDB 10.11.19), confirmamos nuestra estructura relacional activa:
usuario y dispositivo: relación 1:N (fk_dispositivo_usuario). El dispositivo id = 4 (ESP32-REAL-001, origen = 'real') está vinculado a usuario_id = 1.
sensor_pulso_spo2, sensor_temperatura y sensor_movimiento: almacenan las series de tiempo con clave foránea a dispositivo(id) y restricción única compuesta (dispositivo_id, medido_en) donde medido_en es datetime(6) NOT NULL.
alarma: registra eventos con dispositivo_id, tipo, valor decimal(12,4), activada_en datetime(6) y cerrada_en.

Correcciones aplicadas y verificadas en recibir.php

Durante nuestras pruebas de integración detectamos y resolvimos el error SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '0-0000-00-00 00:00:00', junto con cuatro mejoras críticas de compatibilidad:
<img width="659" height="561" alt="image" src="https://github.com/user-attachments/assets/f89d45fd-9286-425e-911f-f887d1db44c8" />

Dashboard local en funcionamiento con el dispositivo real (ID 4)

A diferencia de nuestras pruebas preliminares con datos simulados (ID 1), ya verificamos en tiempo real el panel Monitor Biométrico y Movimiento — Reto IoT en http://localhost/reto_iot/dashboard.php?disp=4 mostrando lecturas vivas de nuestro hardware físico ID 4 — ESP32-REAL-001 (real).
<img width="645" height="654" alt="image" src="https://github.com/user-attachments/assets/de6462a4-e770-419f-9805-176ec7495a7a" />

<img width="1737" height="976" alt="image" src="https://github.com/user-attachments/assets/43fbc260-a888-454f-a80e-e5a5a913fc8d" />

Mejoras planificadas para la Etapa 4

Con nuestro flujo local completamente operativo, definimos las siguientes mejoras para la siguiente etapa del reto:

Activación del módulo de alarmas y cálculo de inactividad: Incorporaremos el cálculo real de inactividad_s en el ESP32 (o en servidor) y activaremos la evaluación de alarmas (enviando el campo alarm desde el ESP32 o evaluando los umbrales directamente en PHP) junto con las notificaciones por Telegram.

Transacciones SQL y manejo de errores de inserción: Validaremos el resultado de cada sentencia execute() y agruparemos las inserciones de recibir.php dentro de una transacción con mysqli::begin_transaction para garantizar que la respuesta HTTP 200 confirme un guardado atómico y consistente.

Escalabilidad opcional hacia MQTT / Node-RED y calibración de SpO₂: Si requerimos monitoreo multi-equipo en la nube, migraríamos el transporte a un broker MQTT con Node-RED; además, podríamos sustituir la aproximación lineal de SpO₂ por un algoritmo AC/DC calibrado y condicionar la inserción en sensor_pulso_spo2 si deseamos conservar visualmente la última lectura válida al retirar el dedo.

5. Conclusión y Evidencias Finales

En esta etapa completamos la definición formal de nuestro esquema JSON plano, implementamos la serialización con ArduinoJson en nuestro ESP32 (reto_iot.ino) y validamos de punta a punta la cadena ESP32 (MAX30102 + MPU6050) → Wi-Fi (HTTP POST) → XAMPP (recibir.php) → MariaDB (reto_iot) → Dashboard en tiempo real (ID 4), cumpliendo con el envío periódico verificado, el almacenamiento relacional y la visualización en vivo.

6. Anexo: Código Actualizado del Servidor (conexion.php y recibir.php)

conexion.php

    <?php
      $conn = new mysqli("127.0.0.1", "root", "", "reto_iot");
      if ($conn->connect_error) {
          die("Error de conexión a MySQL: " . $conn->connect_error);
      }
      
      $conn->set_charset("utf8mb4");
      ?>


recibir.php (versión corregida y probada en XAMPP)
Nota: En esta versión de Etapa 3 ya retiramos la comparación corporal de 36.1–37.2 °C sobre la temperatura interna del MPU6050; el bloque if ($alarma) permanece preparado pero inactivo mientras el JSON no envíe el campo alarm, e inactividad_s toma el valor predeterminado 0 al encontrarse sin calcular.


    <?php
    header("Content-Type: application/json; charset=UTF-8");
    require_once "conexion.php";
    
    $TELEGRAM_TOKEN   = "";
    $TELEGRAM_CHAT_ID = "";
    
    function notificarTelegram($token, $chatId, $mensaje) {
        if (empty($token) || empty($chatId)) return;
        $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
        $data = http_build_query(["chat_id" => $chatId, "text" => $mensaje]);
        $opts = ["http" => ["method" => "POST", "header" => "Content-Type: application/x-www-form-urlencoded", "content" => $data, "timeout" => 3]];
        @file_get_contents($url, false, stream_context_create($opts));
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
    $alarma        = !empty($datos["alarm"]);
    
    $stmt1 = $conn->prepare("INSERT INTO sensor_pulso_spo2 (dispositivo_id, medido_en, pulso_bpm, spo2_pct) VALUES (?, NOW(6), ?, ?)");
    $stmt1->bind_param("idd", $disp_id, $hr, $spo2);
    $stmt1->execute();
    $stmt1->close();
    
    if ($temp_c !== null) {
        $stmt2 = $conn->prepare("INSERT INTO sensor_temperatura (dispositivo_id, medido_en, temperatura_c) VALUES (?, NOW(6), ?)");
        $stmt2->bind_param("id", $disp_id, $temp_c);
        $stmt2->execute();
        $stmt2->close();
    }
    
    if ($actividad_g !== null) {
        $stmt3 = $conn->prepare("INSERT INTO sensor_movimiento (dispositivo_id, medido_en, actividad_g, inactividad_s) VALUES (?, NOW(6), ?, ?)");
        $stmt3->bind_param("idi", $disp_id, $actividad_g, $inactividad_s);
        $stmt3->execute();
        $stmt3->close();
    }
    
    if ($alarma) {
        $detalles = [];
        $stmtAlarma = $conn->prepare("INSERT INTO alarma (dispositivo_id, tipo, valor, activada_en) VALUES (?, ?, ?, NOW(6))");
    
        if ($spo2 !== null && $spo2 < 95.0) {
            $tipo = "SpO2 bajo (< 95%)";
            $stmtAlarma->bind_param("isd", $disp_id, $tipo, $spo2);
            $stmtAlarma->execute();
            $detalles[] = "$tipo: $spo2 %";
        }
        if ($hr !== null && ($hr < 60 || $hr > 100)) {
            $tipo = "Pulso fuera de rango";
            $stmtAlarma->bind_param("isd", $disp_id, $tipo, $hr);
            $stmtAlarma->execute();
            $detalles[] = "$tipo: $hr lpm";
        }
        if ($actividad_g !== null && $actividad_g > 0.80) {
            $tipo = "Movimiento brusco (> 0.80 g)";
            $stmtAlarma->bind_param("isd", $disp_id, $tipo, $actividad_g);
            $stmtAlarma->execute();
            $detalles[] = "$tipo: $actividad_g g";
        }
        $stmtAlarma->close();
    
        if (count($detalles) > 0) {
            notificarTelegram($TELEGRAM_TOKEN, $TELEGRAM_CHAT_ID, "ALERTA RETO IoT (ESP32-REAL-001):\n" . implode("\n", $detalles));
        }
    }
    
    echo json_encode(["status" => "ok", "dispositivo_id" => $disp_id]);
    ?>

7. Referencias

Guía docente de la Actividad: Cierre de Etapa 3 del Reto IoT — TC1004B.501 (Esquema de datos y publicación MQTT).

Documentación oficial de Arduino-ESP32 HTTPClient.

Documentación oficial de ArduinoJson.

Manual oficial de PHP: floatval y mysqli::begin_transaction.

Evidencias técnicas del Equipo 07: salida del Monitor Serial (115200 baudios), volcado de base de datos reto_iot.sql, scripts conexion.php y recibir.php, y verificación en vivo de dashboard.php?disp=4 (27 de noviembre de 2026).
