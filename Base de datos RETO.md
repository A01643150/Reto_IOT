Tecnológico de Monterrey

CAMPUS ESTADO DE MÉXICO

Implementación del internet de las cosas (IOT)

Base de datos del RETO. (En equipo)

Fecha de entrega: 4 de noviembre de 2026

Daniel Isaac Flores Cabanillas - A01643150

Emilio Xavier Sánchez Cerezo - A01805177

1. Diagrama Entidad-Relación (E-R) COMPLETO

<img width="1491" height="892" alt="image" src="https://github.com/user-attachments/assets/5395ff60-7b22-4892-a575-ccc16b356a19" />

2. Modelo Relacional

usuario(id (PK), nombre)

dispositivo(id (PK), usuario_id (FK), codigo, nombre, origen)

sensor_temperatura(id (PK), dispositivo_id (FK), medido_en, temperatura_c)

sensor_pulso_spo2(id (PK), dispositivo_id (FK), medido_en, rojo, ir, pulso_bpm, spo2_pct)

sensor_movimiento(id (PK), dispositivo_id (FK), medido_en, actividad_g, inactividad_s)

alarma(id (PK), dispositivo_id (FK), tipo, valor, activada_en, cerrada_en)

UNIQUE en dispositivo: codigo (uq_dispositivo_codigo).

dispositivo: usuario_id → usuario.id.

sensor_temperatura: dispositivo_id → dispositivo.id.

UNIQUE en sensor_temperatura: (dispositivo_id, medido_en), restricción uq_sensor_temperatura_dispositivo_medido.

sensor_pulso_spo2: dispositivo_id → dispositivo.id.

UNIQUE en sensor_pulso_spo2: (dispositivo_id, medido_en), restricción uq_sensor_pulso_spo2_dispositivo_medido.

sensor_movimiento: dispositivo_id → dispositivo.id.

UNIQUE en sensor_movimiento: (dispositivo_id, medido_en), restricción uq_sensor_movimiento_dispositivo_medido.

alarma: dispositivo_id → dispositivo.id.

Verificación de normalización (3FN)

El modelo se revisó con las tres primeras formas normales y cumple las tres; además cumple la forma normal de Boyce-Codd. No fue necesario cambiar la estructura de las tablas.
1FN: todos los atributos son atómicos (un solo valor por celda), no hay grupos repetidos y cada tabla tiene llave primaria.
2FN: las seis tablas tienen llave primaria de una sola columna (id), por lo que no existen dependencias parciales. En las tablas de sensores también existe la clave candidata (dispositivo_id, medido_en), y los valores medidos dependen de la combinación completa.
3FN: ningún atributo que no es llave depende de otro atributo que tampoco lo es. Los únicos determinantes de cada tabla son sus claves candidatas: id en todas, codigo en dispositivo y (dispositivo_id, medido_en) en cada tabla de sensor.
Casos que se revisaron con cuidado:
pulso_bpm y spo2_pct son estimaciones que se calculan fuera de la base a partir de la señal óptica procesada; no se obtienen solo de los valores rojo e ir de la misma fila, por lo que no hay dependencia funcional entre ellos. Lo mismo ocurre con inactividad_s, que se acumula en el tiempo.
alarma.valor repite a propósito la lectura que originó la alarma, porque la alarma se enlaza con el dispositivo y no con una fila de sensor. Es una redundancia controlada de datos entre tablas, no una dependencia entre atributos de la misma tabla.
tipo (en alarma) y origen (en dispositivo) son texto con restricción CHECK y no determinan ningún otro atributo, por lo que no necesitan una tabla aparte.


3. Diccionario de Datos

Las fechas se registran en UTC. El DS18B20 mide temperatura superficial por contacto; el pulso y la SpO₂ son estimaciones de un prototipo académico, sin uso diagnóstico. En las lecturas de los sensores, NULL indica que no se dispone de un dato válido y no equivale a cero. El modelo tiene 6 tablas y 29 atributos.

Tabla: usuario

id: INT UNSIGNED; NOT NULL; AUTO_INCREMENT; PK. Identificador interno del usuario.

nombre: VARCHAR(80); NOT NULL; Sin valor por defecto; CHECK: no vacío. Nombre de la persona que usa el dispositivo.

Tabla: dispositivo

id: INT UNSIGNED; NOT NULL; AUTO_INCREMENT; PK. Identificador interno del dispositivo.

usuario_id: INT UNSIGNED; NOT NULL; Sin valor por defecto; FK → usuario.id. Usuario al que pertenece el dispositivo.

codigo: VARCHAR(32); NOT NULL; Sin valor por defecto; UNIQUE uq_dispositivo_codigo; CHECK: no vacío. Identificador único del microcontrolador ESP32.

nombre: VARCHAR(80); NOT NULL; Sin valor por defecto; CHECK: no vacío. Nombre asignado al dispositivo.

origen: VARCHAR(10); NOT NULL; Sin valor por defecto; CHECK: solo real o simulada. Procedencia de los datos del dispositivo.


Tabla: sensor_temperatura

id: BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT; PK. Identificador de la lectura de temperatura.

dispositivo_id: INT UNSIGNED; NOT NULL; Sin valor por defecto; FK → dispositivo.id; UNIQUE uq_sensor_temperatura_dispositivo_medido (con medido_en). Dispositivo que realizó la lectura.

medido_en: DATETIME(6); NOT NULL; Sin valor por defecto; UNIQUE uq_sensor_temperatura_dispositivo_medido (con dispositivo_id). Instante de adquisición de la lectura. La combinación con dispositivo_id evita registros duplicados.

temperatura_c: DECIMAL(5,2); permite NULL; DEFAULT NULL; CHECK: entre −55 y 125 si hay dato. Temperatura superficial medida por el DS18B20, en °C.

Tabla: sensor_pulso_spo2

id: BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT; PK. Identificador de la lectura óptica.

dispositivo_id: INT UNSIGNED; NOT NULL; Sin valor por defecto; FK → dispositivo.id; UNIQUE uq_sensor_pulso_spo2_dispositivo_medido (con medido_en). Dispositivo que realizó la lectura.

medido_en: DATETIME(6); NOT NULL; Sin valor por defecto; UNIQUE uq_sensor_pulso_spo2_dispositivo_medido (con dispositivo_id). Instante de adquisición de la lectura.

rojo: INT; permite NULL; DEFAULT NULL; CHECK: de 0 a 262143 si hay dato. Lectura del canal rojo del MAX30102, en cuentas del sensor.

ir: INT; permite NULL; DEFAULT NULL; CHECK: de 0 a 262143 si hay dato. Lectura del canal infrarrojo del MAX30102, en cuentas del sensor.

pulso_bpm: DECIMAL(6,2); permite NULL; DEFAULT NULL; CHECK: mayor que 0 si hay dato. Frecuencia cardíaca estimada, en latidos por minuto.

spo2_pct: DECIMAL(5,2); permite NULL; DEFAULT NULL; CHECK: de 0 a 100 si hay dato. Estimación de SpO₂, en porcentaje.

Tabla: sensor_movimiento

id: BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT; PK. Identificador de la lectura de movimiento.

dispositivo_id: INT UNSIGNED; NOT NULL; Sin valor por defecto; FK → dispositivo.id; UNIQUE uq_sensor_movimiento_dispositivo_medido (con medido_en). Dispositivo que realizó la lectura.

medido_en: DATETIME(6); NOT NULL; Sin valor por defecto; UNIQUE uq_sensor_movimiento_dispositivo_medido (con dispositivo_id). Instante de adquisición de la lectura.

actividad_g: DECIMAL(9,4); permite NULL; DEFAULT NULL; CHECK: mayor o igual a 0 si hay dato. Indicador de movimiento calculado a partir de la aceleración, en g.

inactividad_s: INT; permite NULL; DEFAULT NULL; CHECK: mayor o igual a 0 si hay dato. Segundos acumulados de inactividad según el criterio del prototipo.

Tabla: alarma

id: BIGINT UNSIGNED; NOT NULL; AUTO_INCREMENT; PK. Identificador de la alarma.

dispositivo_id: INT UNSIGNED; NOT NULL; Sin valor por defecto; FK → dispositivo.id. Dispositivo que generó la alarma.

tipo: VARCHAR(40); NOT NULL; Sin valor por defecto; CHECK: no vacío. Tipo de alarma de demostración, por ejemplo «actividad alta (demo)».

valor: DECIMAL(12,4); NOT NULL; Sin valor por defecto. Lectura que activó la alarma, en la unidad de la variable correspondiente.

activada_en: DATETIME(6); NOT NULL; Sin valor por defecto. Fecha y hora de activación.

cerrada_en: DATETIME(6); permite NULL; DEFAULT NULL; CHECK: no anterior a activada_en. Fecha y hora de cierre; NULL identifica una alarma abierta.


4. Consultas y Utilidad

a) Últimas lecturas de un dispositivo
Se consultan las diez lecturas más recientes de un dispositivo en cada sensor (temperatura, pulso y SpO₂, y movimiento), ordenadas de la más nueva a la más antigua. Incluyen fecha, temperatura, canales rojo e IR, pulso, SpO₂, actividad e inactividad. Esta vista permite revisar la última prueba y reconocer sensores sin lectura.

b) Historial de lecturas por dispositivo y periodo
El código del dispositivo y un intervalo de fechas permiten recuperar sus lecturas de cada sensor. El intervalo incluye la fecha inicial y excluye la final. El historial sirve para localizar pruebas y comparar el comportamiento del mismo dispositivo en distintos momentos.

c) Temperatura superficial mínima, máxima y promedio en un periodo
Para el dispositivo y periodo elegidos, se calcula la temperatura mínima, máxima y promedio. Se excluyen los valores NULL y se informa cuántas lecturas participaron en el cálculo. Un promedio semanal debe indicar su intervalo; por ejemplo, del lunes 9 de noviembre de 2026 a las 00:00 UTC al lunes 16 de noviembre de 2026 a las 00:00 UTC, sin incluir el extremo final. Así se comparan las variaciones de temperatura sin perder de vista la cantidad de datos disponible.

d) Tendencia de pulso y SpO₂
Las estimaciones de pulso y SpO₂ de un dispositivo se ordenan por fecha para graficar su evolución. Solo se incluyen filas con al menos una estimación válida; si falta la otra, se conserva como NULL y nunca como cero. La búsqueda puede acotarse por periodo u origen de los datos. Sirve para ver cómo cambiaron las estimaciones cuando hubo señal suficiente.

e) Evolución de actividad e inactividad
La consulta de un dispositivo y un periodo permite revisar el movimiento desde dos niveles:
Detalle cronológico de actividad, en g, e inactividad acumulada, en segundos.

Resumen del número de lecturas de actividad, su promedio y máximo, y el mayor tiempo de inactividad. Estos resultados ayudan a distinguir periodos de movimiento y reposo durante la prueba.
f) Alarmas abiertas y resumen histórico por tipo
Las alarmas abiertas se identifican por la ausencia de fecha de cierre. Se muestra el tipo de alarma, el valor que la activó y el momento de activación, junto con el dispositivo, su origen y el usuario. Esto facilita revisar cada evento pendiente.
El resumen por tipo presenta el total de alarmas, las abiertas y cerradas, y la primera y última activación. Permite comparar qué eventos se activaron con mayor frecuencia. Para separar pruebas reales y simuladas se utiliza dispositivo.origen.

g) Dispositivos de cada usuario
Se listan los dispositivos asociados a cada usuario, con su código, nombre y origen, y cuántas alarmas abiertas tiene cada uno. Sirve para saber quién usa cada dispositivo y cuáles requieren atención.


5. Estructura de las tablas

Capturas de la pestaña Estructura de phpMyAdmin de cada tabla de la base reto_iot_db.

<img width="1107" height="602" alt="image" src="https://github.com/user-attachments/assets/7c81a7bf-516d-4088-a646-d44315149e93" />

<img width="1109" height="607" alt="image" src="https://github.com/user-attachments/assets/b198500a-23c4-48b7-a9be-8cc3bb631f2c" />

<img width="1128" height="616" alt="image" src="https://github.com/user-attachments/assets/a0b89b91-4a69-4656-ada0-d45fa916494a" />

<img width="1123" height="616" alt="image" src="https://github.com/user-attachments/assets/15e565c1-e235-470b-a38b-6cb86deabbf6" />

<img width="1130" height="617" alt="image" src="https://github.com/user-attachments/assets/b0baede0-b4ce-4819-a5f5-f2d6f51e9213" />

<img width="1123" height="605" alt="image" src="https://github.com/user-attachments/assets/dc9a594c-0c98-445f-aad4-76b0c95564fd" />

6. Relaciones de las tablas

Captura del Diseñador de phpMyAdmin de la base reto_iot_db, con las seis tablas y las cinco relaciones.

<img width="1128" height="614" alt="image" src="https://github.com/user-attachments/assets/d2f0e126-2dc5-4af8-82c7-a896c53b9028" />
