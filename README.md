# LATIVO — Monitor Biométrico y de Movimiento IoT

Prototipo wearable desarrollado para el Reto de **Implementación del Internet de las Cosas (TC1004B.501)** — Tecnológico de Monterrey, Campus Estado de México (Equipo 07).

**Integrantes:**
- Emilio Xavier Sánchez Cerezo — A01805177
- Daniel Isaac Flores Cabanillas — A01643150

## Descripción
**LATIVO** es un dispositivo portátil alimentado por batería que mide frecuencia cardíaca (BPM), saturación de oxígeno (SpO2), temperatura interna y actividad física/movimiento, enviando los datos en tiempo real por Wi-Fi a un servidor local para su almacenamiento, visualización en dashboard web y notificación remota por Telegram.

## Arquitectura del sistema

```mermaid
flowchart LR
    A[Sensores I2C 100 kHz<br/>MAX30102 + MPU6050] --> B[ESP32<br/>Adquisición y filtrado]
    B -->|Wi-Fi / HTTP POST cada 3 s| C[Servidor XAMPP<br/>recibir.php]
    C --> D[(MariaDB / MySQL<br/>Base: reto_iot)]
    D -->|Refresco cada 5 s| E[Dashboard Web<br/>dashboard.php]
    C -->|Alertas y detección| F[Telegram Bot<br/>@MonitorIotDani_bot]
