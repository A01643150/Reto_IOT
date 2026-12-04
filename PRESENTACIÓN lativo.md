# LATIVO — Presentación final del Reto IoT (Equipo 07)

**Tecnológico de Monterrey · Campus Estado de México**
**Implementación del internet de las cosas — TC1004B.501**

**Integrantes:**
- Emilio Xavier Sánchez Cerezo — A01805177
- Daniel Isaac Flores Cabanillas — A01643150

3 de diciembre de 2026

> Cada sección incluye la imagen de la diapositiva original y su contenido en texto.

---

## Diapositiva 1 — Portada

<img width="1600" height="900" alt="diapositiva_01" src="https://github.com/user-attachments/assets/f9c7e5b6-6aab-480f-8739-47f0fe6b84af" />


---

## Diapositiva 2 — Problema y propuesta

<img width="1600" height="900" alt="diapositiva_02" src="https://github.com/user-attachments/assets/0cda22e3-70b8-44cc-826f-c1129447f939" />


Las lecturas de los sensores necesitan una interfaz clara para observar cambios y consultar su historial.

Nuestro prototipo integra adquisición, almacenamiento y visualización en un **dashboard web**.

**MEDIR → REGISTRAR → VISUALIZAR**

**Dirigido a:** personas, adultos mayores o cuidadores que requieren monitoreo continuo de pulso, SpO₂ y movimiento con alertas remotas.

---

## Diapositiva 3 — Diagrama ER y tablas de relaciones

<img width="1600" height="900" alt="diapositiva_03" src="https://github.com/user-attachments/assets/bd910a37-875d-499b-9aa9-fe0959d1bf23" />


Diagrama Entidad-Relación y diseñador de relaciones de phpMyAdmin de la base `reto_iot`. El detalle completo está en [`base_de_datos_reto.md`](base_de_datos_reto.md).

---

## Diapositiva 4 — Arquitectura del sistema

<img width="1600" height="900" alt="diapositiva_04" src="https://github.com/user-attachments/assets/6b4bdaf4-79e3-42d4-b9c5-3ff30c61ba5a" />


El ESP32 obtiene las lecturas, las envía al servidor y el dashboard consulta los registros almacenados.

```
MAX30102 (sensor de pulso) ─┐
                            ├─► ESP32 ─► Wi-Fi / HTTP POST ─► PHP y MariaDB ─► Dashboard web
MPU6050 (sensor de movimiento) ┘                                   │
                                                                   └─► Notificaciones (Telegram Bot @MonitorIotDani_bot)
```

| Componente | Función |
|---|---|
| **MAX30102** | Sensor de pulso |
| **MPU6050** | Sensor de movimiento |
| **ESP32** | Obtiene lecturas y las envía |
| **Wi-Fi / HTTP POST** | Envío de datos al servidor |
| **PHP y MariaDB** | Procesa y almacena los registros |
| **Dashboard web** | Consulta y visualiza los registros |
| **Notificaciones** | Activas vía Telegram Bot (`@MonitorIotDani_bot`) |

---

## Diapositiva 5 — Demostración en vivo

<img width="1600" height="900" alt="diapositiva_05" src="https://github.com/user-attachments/assets/f05c04d0-a85c-4ae9-995f-bc7e4c2f2374" />


**En tres pasos:** 1. Medición real → 2. Nuevo registro → 3. Actualización del dashboard.

**Indicadores en tiempo real:**
- Pulso
- SpO₂
- Temperatura interna
- Actividad/inactividad
- Temperatura mínima/máxima

> SpO₂ experimental. La temperatura corresponde al interior del MPU6050.

---

## Diapositiva 6 — Alarmas y funcionamiento del prototipo

<img width="1600" height="900" alt="diapositiva_06" src="https://github.com/user-attachments/assets/35d723fe-5591-47a5-923b-5b1589713756" />


**Evento de alarma · Notificación recibida · Prototipo ensamblado**

| | |
|---|---|
| **Condición de prueba** | Colocar y retirar el dedo en el MAX30102 y evaluar lecturas fuera de rango (SpO₂ menor a 92 % o pulso mayor a 100 lpm). |
| **Resultado observado** | Lecturas estables (60–80 lpm), registro automático de alarmas en el dashboard y notificación inmediata en Telegram al detectar o retirar el dedo. |

**Repositorio del proyecto:** código, README y arquitectura.

---

## Diapositiva 7 — Aprendizajes y mejoras

<img width="1600" height="900" alt="diapositiva_07" src="https://github.com/user-attachments/assets/33845900-398c-45d1-a899-c6dd264ff8f5" />


Aprendimos a integrar sensores, comunicación, base de datos e interfaz en un mismo sistema.

Las siguientes mejoras se enfocan en la calidad de las mediciones, la comodidad del prototipo y el manejo de desconexiones.

**Prototipo construido** → **Prototipo a futuro** (propuesta de diseño).

**Gracias. ¿Preguntas?**
