# Base de datos del RETO (reto_iot)

**Tecnológico de Monterrey · Campus Estado de México**
**Implementación del internet de las cosas (IoT) · TC1004B.501 · Equipo 07 · Proyecto LATIVO**

Fecha de entrega original: 4 de noviembre de 2026 | Actualización final: 3 de diciembre de 2026

**Integrantes:**
- Daniel Isaac Flores Cabanillas - A01643150
- Emilio Xavier Sánchez Cerezo - A01805177

---

## 1. Diagrama Entidad-Relación (E-R) completo

<img width="1376" height="768" alt="diagrama_er" src="https://github.com/user-attachments/assets/8a296f49-0c47-4618-b274-68274d09ab99" />


> Notación (mín,máx): junto a cada entidad indica cuántas veces participa una ocurrencia suya en la relación. (0,N) = cero o muchas · (1,1) = exactamente una. PK subrayada. Las llaves foráneas no se dibujan: salen de las relaciones.

---

## 2. Modelo Relacional

- `usuario`(**id** (PK), nombre)
- `dispositivo`(**id** (PK), usuario_id (FK), codigo, nombre, origen)
- `sensor_temperatura`(**id** (PK), dispositivo_id (FK), medido_en, temperatura_c)
- `sensor_pulso_spo2`(**id** (PK), dispositivo_id (FK), medido_en, rojo, ir, pulso_bpm, spo2_pct)
- `sensor_movimiento`(**id** (PK), dispositivo_id (FK), medido_en, actividad_g, inactividad_s)
- `alarma`(**id** (PK), dispositivo_id (FK), tipo, valor, activada_en, cerrada_en)

**Restricciones:**

- UNIQUE en `dispositivo`: `codigo` (`uq_dispositivo_codigo`).
- `dispositivo`: `usuario_id` → `usuario.id`.
- `sensor_temperatura`: `dispositivo_id` → `dispositivo.id`.
- UNIQUE en `sensor_temperatura`: (`dispositivo_id`, `medido_en`), restricción `uq_sensor_temperatura_dispositivo_medido`.
- `sensor_pulso_spo2`: `dispositivo_id` → `dispositivo.id`.
- UNIQUE en `sensor_pulso_spo2`: (`dispositivo_id`, `medido_en`), restricción `uq_sensor_pulso_spo2_dispositivo_medido`.
- `sensor_movimiento`: `dispositivo_id` → `dispositivo.id`.
- UNIQUE en `sensor_movimiento`: (`dispositivo_id`, `medido_en`), restricción `uq_sensor_movimiento_dispositivo_medido`.
- `alarma`: `dispositivo_id` → `dispositivo.id`.

### Verificación de normalización (3FN)

El modelo se revisó con las tres primeras formas normales y cumple las tres; además cumple la forma normal de Boyce-Codd. No fue necesario cambiar la estructura de las tablas.

- **1FN:** todos los atributos son atómicos (un solo valor por celda), no hay grupos repetidos y cada tabla tiene llave primaria.
- **2FN:** las seis tablas tienen llave primaria de una sola columna (`id`), por lo que no existen dependencias parciales. En las tablas de sensores también existe la clave candidata (`dispositivo_id`, `medido_en`), y los valores medidos dependen de la combinación completa.
- **3FN:** ningún atributo que no es llave depende de otro atributo que tampoco lo es. Los únicos determinantes de cada tabla son sus claves candidatas: `id` en todas, `codigo` en `dispositivo` y (`dispositivo_id`, `medido_en`) en cada tabla de sensor.

**Casos que se revisaron con cuidado:**

- `pulso_bpm` y `spo2_pct` son estimaciones que se calculan fuera de la base a partir de la señal óptica procesada; no se obtienen solo de los valores `rojo` e `ir` de la misma fila, por lo que no hay dependencia funcional entre ellos. Lo mismo ocurre con `inactividad_s`, que se acumula en el tiempo.
- `alarma.valor` repite a propósito la lectura que originó la alarma, porque la alarma se enlaza con el dispositivo y no con una fila de sensor. Es una redundancia controlada de datos entre tablas, no una dependencia entre atributos de la misma tabla.
- `tipo` (en `alarma`) y `origen` (en `dispositivo`) son texto con restricción CHECK y no determinan ningún otro atributo, por lo que no necesitan una tabla aparte.

---

## 3. Diccionario de Datos

Las fechas se registran con precisión de microsegundos (`DATETIME(6)` mediante `NOW(6)` en el servidor local MariaDB/XAMPP). El sensor MPU6050 mide la temperatura interna del encapsulado dentro de la carcasa (no sustituye un termómetro corporal); el pulso y la SpO₂ obtenidos con el MAX30102 son estimaciones experimentales de un prototipo académico, sin uso diagnóstico. En las lecturas de los sensores, `NULL` indica que no se dispone de un dato válido (por ejemplo, al retirar el dedo) y no equivale a cero. El modelo definitivo de la base de datos `reto_iot` consta de 6 tablas normalizadas (tras depurar las tablas heredadas redundantes `sensor_max30102` y `sensor_mpu6050`) y 29 atributos.

### Tabla: `usuario`

| Columna | Tipo | Nulo | Defecto | Restricciones | Descripción |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | NOT NULL | AUTO_INCREMENT | PK | Identificador interno del usuario. |
| `nombre` | VARCHAR(80) | NOT NULL | Sin valor | CHECK: no vacío | Nombre de la persona que usa el dispositivo. |

### Tabla: `dispositivo`

| Columna | Tipo | Nulo | Defecto | Restricciones | Descripción |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | NOT NULL | AUTO_INCREMENT | PK | Identificador interno del dispositivo. |
| `usuario_id` | INT UNSIGNED | NOT NULL | Sin valor | FK → `usuario.id` | Usuario al que pertenece el dispositivo. |
| `codigo` | VARCHAR(32) | NOT NULL | Sin valor | UNIQUE `uq_dispositivo_codigo`; CHECK: no vacío | Identificador único del microcontrolador ESP32. |
| `nombre` | VARCHAR(80) | NOT NULL | Sin valor | CHECK: no vacío | Nombre asignado al dispositivo. |
| `origen` | VARCHAR(10) | NOT NULL | Sin valor | CHECK: solo `real` o `simulada` | Procedencia de los datos del dispositivo. |

### Tabla: `sensor_temperatura`

| Columna | Tipo | Nulo | Defecto | Restricciones | Descripción |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | AUTO_INCREMENT | PK | Identificador de la lectura de temperatura. |
| `dispositivo_id` | INT UNSIGNED | NOT NULL | Sin valor | FK → `dispositivo.id`; UNIQUE `uq_sensor_temperatura_dispositivo_medido` (con `medido_en`) | Dispositivo que realizó la lectura. |
| `medido_en` | DATETIME(6) | NOT NULL | Sin valor | UNIQUE `uq_sensor_temperatura_dispositivo_medido` (con `dispositivo_id`) | Instante de adquisición de la lectura. La combinación con `dispositivo_id` evita registros duplicados. |
| `temperatura_c` | DECIMAL(5,2) | Permite NULL | NULL | CHECK: entre −55 y 125 si hay dato | Temperatura interna del encapsulado medida por el sensor MPU6050, en °C. |

### Tabla: `sensor_pulso_spo2`

| Columna | Tipo | Nulo | Defecto | Restricciones | Descripción |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | AUTO_INCREMENT | PK | Identificador de la lectura óptica. |
| `dispositivo_id` | INT UNSIGNED | NOT NULL | Sin valor | FK → `dispositivo.id`; UNIQUE `uq_sensor_pulso_spo2_dispositivo_medido` (con `medido_en`) | Dispositivo que realizó la lectura. |
| `medido_en` | DATETIME(6) | NOT NULL | Sin valor | UNIQUE `uq_sensor_pulso_spo2_dispositivo_medido` (con `dispositivo_id`) | Instante de adquisición de la lectura. |
| `rojo` | INT | Permite NULL | NULL | CHECK: de 0 a 262143 si hay dato | Lectura del canal rojo del MAX30102, en cuentas del sensor (opcional; puede registrarse como NULL cuando el filtrado óptico se ejecuta directamente en el ESP32). |
| `ir` | INT | Permite NULL | NULL | CHECK: de 0 a 262143 si hay dato | Lectura del canal infrarrojo del MAX30102, en cuentas del sensor (opcional; puede registrarse como NULL cuando el filtrado óptico se ejecuta directamente en el ESP32). |
| `pulso_bpm` | DECIMAL(6,2) | Permite NULL | NULL | CHECK: mayor que 0 si hay dato | Frecuencia cardíaca estimada, en latidos por minuto. |
| `spo2_pct` | DECIMAL(5,2) | Permite NULL | NULL | CHECK: de 0 a 100 si hay dato | Estimación de SpO₂, en porcentaje. |

### Tabla: `sensor_movimiento`

| Columna | Tipo | Nulo | Defecto | Restricciones | Descripción |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | AUTO_INCREMENT | PK | Identificador de la lectura de movimiento. |
| `dispositivo_id` | INT UNSIGNED | NOT NULL | Sin valor | FK → `dispositivo.id`; UNIQUE `uq_sensor_movimiento_dispositivo_medido` (con `medido_en`) | Dispositivo que realizó la lectura. |
| `medido_en` | DATETIME(6) | NOT NULL | Sin valor | UNIQUE `uq_sensor_movimiento_dispositivo_medido` (con `dispositivo_id`) | Instante de adquisición de la lectura. |
| `actividad_g` | DECIMAL(9,4) | Permite NULL | NULL | CHECK: mayor o igual a 0 si hay dato | Indicador de movimiento calculado a partir de la aceleración, en g. |
| `inactividad_s` | INT | Permite NULL | NULL | CHECK: mayor o igual a 0 si hay dato | Segundos acumulados de inactividad según el criterio del prototipo. |

### Tabla: `alarma`

| Columna | Tipo | Nulo | Defecto | Restricciones | Descripción |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | AUTO_INCREMENT | PK | Identificador de la alarma. |
| `dispositivo_id` | INT UNSIGNED | NOT NULL | Sin valor | FK → `dispositivo.id` | Dispositivo que generó la alarma. |
| `tipo` | VARCHAR(40) | NOT NULL | Sin valor | CHECK: no vacío | Tipo de alarma registrada automáticamente por el servidor ante lecturas fuera de umbral, por ejemplo «SpO2 bajo (< 92%)», «Pulso alto (> 100 lpm)» o «Pulso bajo (< 60 lpm)». |
| `valor` | DECIMAL(12,4) | NOT NULL | Sin valor | — | Lectura que activó la alarma, en la unidad de la variable correspondiente. |
| `activada_en` | DATETIME(6) | NOT NULL | Sin valor | — | Fecha y hora de activación. |
| `cerrada_en` | DATETIME(6) | Permite NULL | NULL | CHECK: no anterior a `activada_en` | Fecha y hora de cierre; NULL identifica una alarma abierta. |

---

## 4. Consultas y utilidad

### a) Últimas lecturas de un dispositivo

Se consultan las diez lecturas más recientes de un dispositivo en cada sensor (temperatura, pulso y SpO₂, y movimiento), ordenadas de la más nueva a la más antigua. Incluyen fecha, temperatura, canales rojo e IR, pulso, SpO₂, actividad e inactividad. Esta vista permite revisar la última prueba y reconocer sensores sin lectura.

### b) Historial de lecturas por dispositivo y periodo

El código del dispositivo y un intervalo de fechas permiten recuperar sus lecturas de cada sensor. El intervalo incluye la fecha inicial y excluye la final. El historial sirve para localizar pruebas y comparar el comportamiento del mismo dispositivo en distintos momentos.

### c) Temperatura interna (MPU6050) mínima, máxima y promedio en un periodo

Para el dispositivo y periodo elegidos, se calcula la temperatura mínima, máxima y promedio. Se excluyen los valores NULL y se informa cuántas lecturas participaron en el cálculo. Un promedio semanal debe indicar su intervalo; por ejemplo, del lunes 9 de noviembre de 2026 a las 00:00 hrs (hora local del servidor) al lunes 16 de noviembre de 2026 a las 00:00 hrs (hora local del servidor), sin incluir el extremo final. Así se comparan las variaciones de temperatura sin perder de vista la cantidad de datos disponible.

### d) Tendencia de pulso y SpO₂

Las estimaciones de pulso y SpO₂ de un dispositivo se ordenan por fecha para graficar su evolución. Solo se incluyen filas con al menos una estimación válida; si falta la otra, se conserva como NULL y nunca como cero. La búsqueda puede acotarse por periodo u origen de los datos. Sirve para ver cómo cambiaron las estimaciones cuando hubo señal suficiente.

### e) Evolución de actividad e inactividad

La consulta de un dispositivo y un periodo permite revisar el movimiento desde dos niveles:

- Detalle cronológico de actividad, en g, e inactividad acumulada, en segundos.
- Resumen del número de lecturas de actividad, su promedio y máximo, y el mayor tiempo de inactividad. Estos resultados ayudan a distinguir periodos de movimiento y reposo durante la prueba.

### f) Alarmas abiertas y resumen histórico por tipo

Las alarmas abiertas se identifican por la ausencia de fecha de cierre. Se muestra el tipo de alarma, el valor que la activó y el momento de activación, junto con el dispositivo, su origen y el usuario. Esto facilita revisar cada evento pendiente.

El resumen por tipo presenta el total de alarmas, las abiertas y cerradas, y la primera y última activación. Permite comparar qué eventos se activaron con mayor frecuencia. Para separar pruebas reales y simuladas se utiliza `dispositivo.origen`.

### g) Dispositivos de cada usuario

Se listan los dispositivos asociados a cada usuario, con su código, nombre y origen, y cuántas alarmas abiertas tiene cada uno. Sirve para saber quién usa cada dispositivo y cuáles requieren atención.

---

## 5. Estructura de las tablas

Capturas de la pestaña *Estructura* de phpMyAdmin de cada tabla de la base `reto_iot` (las seis tablas definitivas: `usuario`, `dispositivo`, `sensor_temperatura`, `sensor_pulso_spo2`, `sensor_movimiento` y `alarma`).

### `alarma`
<img width="2048" height="1316" alt="estructura_alarma" src="https://github.com/user-attachments/assets/cba581e4-2238-41de-9766-5461db03d93e" />

### `dispositivo`
<img width="2048" height="1073" alt="estructura_dispositivo" src="https://github.com/user-attachments/assets/8e1c072e-0fa0-4d4e-8391-5228dfcf7bd6" />

### `sensor_movimiento`
<img width="2000" height="1060" alt="estructura_sensor_movimiento" src="https://github.com/user-attachments/assets/509d39b2-b172-4870-aa30-36e2b13238a4" />

### `sensor_pulso_spo2`
<img width="1972" height="1099" alt="estructura_sensor_pulso_spo2" src="https://github.com/user-attachments/assets/2ebaf770-5224-403f-89f0-2e08c20399d3" />

### `sensor_temperatura`
<img width="2048" height="949" alt="estructura_sensor_temperatura" src="https://github.com/user-attachments/assets/f1a7c94a-f5c9-46a7-aaf3-023e0cf5f820" />

### `usuario`
<img width="1965" height="911" alt="estructura_usuario" src="https://github.com/user-attachments/assets/31af7a95-79d9-4e32-8a44-16dc1b9fadc0" />

---

## 6. Relaciones de las tablas

Captura del Diseñador de phpMyAdmin de la base `reto_iot` (esquema depurado con seis tablas y cinco relaciones de llave foránea, tras eliminar tablas heredadas duplicadas).

<img width="1415" height="1190" alt="relaciones_disenador" src="https://github.com/user-attachments/assets/c68f8c80-78c0-45c0-9ab7-4e330db7d79e" />

