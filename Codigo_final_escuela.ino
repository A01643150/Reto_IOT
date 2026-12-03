#include <WiFi.h>
#include <HTTPClient.h>
#include <Wire.h>
#include <ArduinoJson.h>
#include <math.h>
#include "MAX30105.h"

// ==========================================
// 1. CONFIGURACIÓN WI-FI (RED TEC-IOT)
// ==========================================
const char* WIFI_SSID = "Tec-IoT";
const char* WIFI_PASS = "spotless.magnetic.bridge";

// ==========================================
// 2. CONFIGURACIÓN DE TU SERVIDOR XAMPP (TEC)
// ==========================================
// IMPORTANTE MAÑANA: corre `ipconfig` en tu laptop y actualiza esta IP si cambió
const char* SERVER_URL = "http://10.48.78.251/reto_iot/recibir.php";
const char* DEVICE_CODE = "ESP32-REAL-001";
const int DEVICE_ID = 4;

#define SDA_PIN 21
#define SCL_PIN 22

MAX30105 particleSensor;
const int MPU_ADDR = 0x68;
bool max30102Ok = false;
bool mpu6050Ok = false;

// Promedio y detector adaptativo de pulso (BPM)
const byte RATE_SIZE = 4;
byte rates[RATE_SIZE];
byte rateSpot = 0;
byte rateCount = 0;
unsigned long lastBeat = 0;
int beatAvg = 0;
int lastValidSpO2 = 0;

float dcBeat = 0.0f;
float acFilt = 0.0f;
float prevPulse1 = 0.0f;
float prevPulse2 = 0.0f;
float acEnv = 15.0f;
bool envInitialized = false;

// Detección de contacto y filtro pasa-altas para SpO2
const uint32_t IR_CONTACT_THRESHOLD = 15000;
bool fingerPresent = false;
uint32_t lastIR = 0;
uint32_t lastRed = 0;
unsigned long lastSampleTime = 0;

float dcIR = 0.0f;
float dcRed = 0.0f;
double sumSqIR = 0.0;
double sumSqRed = 0.0;
double sumDcIR = 0.0;
double sumDcRed = 0.0;
uint32_t sampleCount = 0;
uint32_t warmupSamples = 0;

unsigned long lastSendTime = 0;
unsigned long lastWifiRetry = 0;
const unsigned long SEND_INTERVAL = 3000;

void resetVentanaSpO2() {
  sumSqIR = 0.0;
  sumSqRed = 0.0;
  sumDcIR = 0.0;
  sumDcRed = 0.0;
  sampleCount = 0;
}

void desbloquearI2C() {
  pinMode(SDA_PIN, INPUT_PULLUP);
  pinMode(SCL_PIN, OUTPUT);
  for (int i = 0; i < 9; i++) {
    digitalWrite(SCL_PIN, HIGH);
    delayMicroseconds(10);
    digitalWrite(SCL_PIN, LOW);
    delayMicroseconds(10);
  }
  pinMode(SCL_PIN, INPUT_PULLUP);
}

bool initMAX30102() {
  if (particleSensor.begin(Wire, I2C_SPEED_STANDARD)) {
    // Misma config estable del MAX30102: brillo=0x45, promedio=4, modo=Red+IR, 200Hz (=50Hz reales)
    particleSensor.setup(0x45, 4, 2, 200, 411, 16384);
    particleSensor.setPulseAmplitudeRed(0x45);
    particleSensor.setPulseAmplitudeIR(0x45);
    particleSensor.clearFIFO();
    lastSampleTime = millis();
    return true;
  }
  return false;
}

bool initMPU6050() {
  Wire.beginTransmission(MPU_ADDR);
  Wire.write(0x6B);
  Wire.write(0);
  return (Wire.endTransmission(true) == 0);
}

void conectarWiFi() {
  WiFi.disconnect(true);
  delay(200);
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);

  Serial.print("Conectando a Wi-Fi: ");
  Serial.println(WIFI_SSID);
  WiFi.begin(WIFI_SSID, WIFI_PASS);

  int intentos = 0;
  while (WiFi.status() != WL_CONNECTED && intentos < 20) {
    delay(500);
    Serial.print(".");
    intentos++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWi-Fi conectado!");
    Serial.print("IP del ESP32: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.print("\nFallo al conectar. Codigo WiFi.status(): ");
    Serial.println(WiFi.status());
  }
}

void setup() {
  Serial.begin(115200);
  delay(800);

  desbloquearI2C();
  Wire.begin(SDA_PIN, SCL_PIN);
  Wire.setClock(100000);

  max30102Ok = initMAX30102();
  Serial.println(max30102Ok ? "MAX30102 iniciado correctamente." : "AVISO: MAX30102 no detectado.");

  mpu6050Ok = initMPU6050();
  Serial.println(mpu6050Ok ? "MPU6050 iniciado correctamente." : "AVISO: MPU6050 no detectado.");

  conectarWiFi();

  if (max30102Ok) {
    particleSensor.clearFIFO();
    lastSampleTime = millis();
  }
  lastSendTime = millis();
  lastWifiRetry = millis();
}

void loop() {
  // 1. Muestreo continuo del MAX30102
  if (max30102Ok) {
    particleSensor.check();
    if (!particleSensor.available()) {
      delay(2);
    }
    while (particleSensor.available()) {
      uint32_t red = particleSensor.getFIFORed();
      uint32_t ir = particleSensor.getFIFOIR();
      particleSensor.nextSample();

      lastIR = ir;
      lastRed = red;
      lastSampleTime = millis();

      if (ir > IR_CONTACT_THRESHOLD) {
        if (!fingerPresent) {
          fingerPresent = true;
          dcIR = (float)ir;
          dcRed = (float)red;
          dcBeat = (float)red;
          acFilt = 0.0f;
          prevPulse1 = 0.0f;
          prevPulse2 = 0.0f;
          acEnv = 15.0f;
          envInitialized = false;
          warmupSamples = 0;
          lastBeat = 0;
          rateCount = 0;
          rateSpot = 0;
          beatAvg = 0;
          lastValidSpO2 = 0;
          resetVentanaSpO2();
        }

        // Filtro pasa-altas para SpO2
        dcIR = 0.94f * dcIR + 0.06f * (float)ir;
        dcRed = 0.94f * dcRed + 0.06f * (float)red;
        float acIR = (float)ir - dcIR;
        float acRed = (float)red - dcRed;

        // Filtro de pulso sobre el canal fuerte (red = IR físico en tu módulo)
        dcBeat = 0.94f * dcBeat + 0.06f * (float)red;
        float rawPulse = -((float)red - dcBeat); // Pico positivo en cada latido sistólico
        acFilt = 0.65f * acFilt + 0.35f * rawPulse;

        if (warmupSamples < 15) {
          warmupSamples++;
          if (warmupSamples == 15) {
            if (!envInitialized) {
              acEnv = 15.0f;
              envInitialized = true;
            }
            prevPulse1 = acFilt;
            prevPulse2 = acFilt;
          }
        } else {
          sumSqIR += (double)acIR * acIR;
          sumSqRed += (double)acRed * acRed;
          sumDcIR += dcIR;
          sumDcRed += dcRed;
          sampleCount++;

          // Envolvente adaptativa (ignora sacudidas bruscas > 600)
          float mag = fabsf(acFilt);
          if (mag < 600.0f) {
            if (mag > acEnv) {
              acEnv = 0.70f * acEnv + 0.30f * mag;
            } else {
              acEnv = 0.990f * acEnv + 0.010f * mag;
            }
          }

          float thresh = constrain(acEnv * 0.45f, 6.0f, 250.0f);

          // Detector de pico sistólico con periodo refractario de 350 ms (máx 171 BPM)
          if (prevPulse1 > prevPulse2 && prevPulse1 >= acFilt && prevPulse1 > thresh && prevPulse1 < 800.0f) {
            unsigned long now = millis();
            if (lastBeat == 0 || (now - lastBeat) >= 350) {
              if (lastBeat > 0) {
                unsigned long delta = now - lastBeat;
                if (delta <= 1333) { // 45 a 171 BPM
                  float bpm = 60000.0f / (float)delta;
                  rates[rateSpot++] = (byte)round(bpm);
                  rateSpot %= RATE_SIZE;
                  if (rateCount < RATE_SIZE) rateCount++;

                  int sum = 0;
                  for (byte x = 0; x < rateCount; x++) {
                    sum += rates[x];
                  }
                  beatAvg = sum / rateCount;
                }
              }
              lastBeat = now;
            }
          }

          prevPulse2 = prevPulse1;
          prevPulse1 = acFilt;
        }
      } else {
        fingerPresent = false;
        beatAvg = 0;
        lastValidSpO2 = 0;
        rateCount = 0;
        rateSpot = 0;
        lastBeat = 0;
        warmupSamples = 0;
        envInitialized = false;
        resetVentanaSpO2();
      }
    }
  } else {
    delay(5);
  }

  // 2. Cada 3 segundos completos de lectura, procesar SpO2, leer MPU6050 y enviar a XAMPP
  if (millis() - lastSendTime >= SEND_INTERVAL) {
    if (!max30102Ok || (millis() - lastSampleTime > 3500)) {
      Wire.end();
      desbloquearI2C();
      Wire.begin(SDA_PIN, SCL_PIN);
      Wire.setClock(100000);
      max30102Ok = initMAX30102();
      mpu6050Ok = initMPU6050();
      if (!max30102Ok) {
        lastIR = 0;
        beatAvg = 0;
        lastValidSpO2 = 0;
        fingerPresent = false;
        resetVentanaSpO2();
      }
    }

    int spo2 = 0;
    float R = 0.0f;

    if (max30102Ok && fingerPresent && sampleCount >= 20) {
      float rmsIR = sqrt(sumSqIR / sampleCount);
      float rmsRed = sqrt(sumSqRed / sampleCount);
      float avgDcIR = sumDcIR / sampleCount;
      float avgDcRed = sumDcRed / sampleCount;

      if (rmsIR > 5.0f && rmsRed > 5.0f && avgDcIR > 0.0f && avgDcRed > 0.0f) {
        // Proporción invertida calibrada para tu placa MAX30102
        R = (rmsIR / avgDcIR) / (rmsRed / avgDcRed);
        if (R > 0.25f && R < 1.10f) {
          float spo2Calc = -45.060f * R * R + 30.354f * R + 94.845f;
          lastValidSpO2 = constrain((int)round(spo2Calc), 85, 100);
        }
      }
      spo2 = lastValidSpO2;
    }

    resetVentanaSpO2();

    if (fingerPresent && lastBeat > 0 && (millis() - lastBeat > 8000)) {
      beatAvg = 0;
      rateCount = 0;
    }

    float ax = 0, ay = 0, az = 0;
    float gx = 0, gy = 0, gz = 0;
    float temperatura = 0;

    if (!mpu6050Ok) {
      mpu6050Ok = initMPU6050();
    }

    if (mpu6050Ok) {
      Wire.beginTransmission(MPU_ADDR);
      Wire.write(0x3B);
      if (Wire.endTransmission(false) == 0 && Wire.requestFrom(MPU_ADDR, 14, true) >= 14) {
        int16_t rawAx = Wire.read() << 8 | Wire.read();
        int16_t rawAy = Wire.read() << 8 | Wire.read();
        int16_t rawAz = Wire.read() << 8 | Wire.read();
        int16_t rawTemp = Wire.read() << 8 | Wire.read();
        int16_t rawGx = Wire.read() << 8 | Wire.read();
        int16_t rawGy = Wire.read() << 8 | Wire.read();
        int16_t rawGz = Wire.read() << 8 | Wire.read();

        ax = rawAx / 16384.0f;
        ay = rawAy / 16384.0f;
        az = rawAz / 16384.0f;
        temperatura = (rawTemp / 340.00f) + 36.53f;
        gx = rawGx / 131.0f;
        gy = rawGy / 131.0f;
        gz = rawGz / 131.0f;
      } else {
        mpu6050Ok = false;
      }
    } else if (max30102Ok) {
      temperatura = particleSensor.readTemperature();
    }

    JsonDocument doc;
    doc["codigo_dispositivo"] = DEVICE_CODE;
    doc["dispositivo_id"] = DEVICE_ID;
    doc["bpm"] = beatAvg;
    doc["spo2"] = spo2;
    doc["temperatura"] = round(temperatura * 10.0f) / 10.0f;
    doc["ax"] = round(ax * 100.0f) / 100.0f;
    doc["ay"] = round(ay * 100.0f) / 100.0f;
    doc["az"] = round(az * 100.0f) / 100.0f;
    doc["gx"] = round(gx * 100.0f) / 100.0f;
    doc["gy"] = round(gy * 100.0f) / 100.0f;
    doc["gz"] = round(gz * 100.0f) / 100.0f;

    String jsonPayload;
    serializeJson(doc, jsonPayload);

    Serial.print("MAX:");
    Serial.print(max30102Ok ? "OK" : "NO");
    Serial.print(" MPU:");
    Serial.print(mpu6050Ok ? "OK" : "NO");
    Serial.print(" | IR:");
    Serial.print(lastIR);
    Serial.print(" | R:");
    Serial.print(R, 2);
    Serial.print(" | BPM:");
    Serial.print(beatAvg);
    Serial.print(" | SpO2:");
    Serial.print(spo2);
    Serial.print(" | Temp:");
    Serial.println(temperatura, 1);
    Serial.print("JSON enviado: ");
    Serial.println(jsonPayload);

    if (WiFi.status() == WL_CONNECTED) {
      HTTPClient http;
      http.setTimeout(2500);
      http.begin(SERVER_URL);
      http.addHeader("Content-Type", "application/json");

      int httpResponseCode = http.POST(jsonPayload);
      Serial.print("Respuesta XAMPP [");
      Serial.print(httpResponseCode);
      Serial.print("]: ");
      if (httpResponseCode > 0) {
        Serial.println(http.getString());
      } else {
        Serial.println(http.errorToString(httpResponseCode));
      }
      http.end();
    } else if (millis() - lastWifiRetry >= 15000) {
      Serial.println("Wi-Fi desconectado. Reintentando...");
      conectarWiFi();
      lastWifiRetry = millis();
    }

    if (max30102Ok) {
      particleSensor.clearFIFO();
      warmupSamples = 10; // Solo 5 muestras (0.1 s) tras el envío HTTP
    }

    lastSampleTime = millis();
    lastSendTime = millis();
  }
}