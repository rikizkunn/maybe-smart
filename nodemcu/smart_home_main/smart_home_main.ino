/*
 * ============================================
 * Smart Home IoT — Production Firmware
 * ============================================
 *
 * Board: NodeMCU v3 (ESP8266)
 *
 * Features:
 *   - WiFi auto-reconnect
 *   - MQTT with auto-reconnect + heartbeat
 *   - EEPROM-stored broker IP (survives reboot)
 *   - DHT11 temp/humidity  → publishes to home/temp
 *   - PIR motion detection → publishes to home/pir
 *   - RFID card scan       → publishes to home/gate/rfid
 *   - Servo gate control   ← subscribes to home/gate/set
 *   - Relay lamp control   ← subscribes to home/lamp/{room}/set
 *   - Gate/lamp status feedback → publishes status topics
 *   - Device heartbeat     → publishes to home/device/{id}/heartbeat
 *
 * Pin assignments (matching debug_test.ino):
 *   D1/GPIO5   Servo signal
 *   D2/GPIO4   PIR sensor OUT
 *   D3/GPIO0   DHT11 DATA (on-board 10k pull-up — no ext resistor needed)
 *   D4/GPIO2   Relay 1 (active-LOW; init HIGH for safe boot)
 *   D5/GPIO14  SPI CLK  (RFID)
 *   D6/GPIO12  SPI MISO (RFID)
 *   D7/GPIO13  SPI MOSI (RFID)
 *   D8/GPIO15  RFID SS  (add 10k pull-down to GND for reliable boot)
 *   D0/GPIO16  RFID RST
 *
 * Libraries:
 *   - ESP8266WiFi (built-in)
 *   - PubSubClient by Nick O'Leary
 *   - DHT sensor library for ESPx (DHTesp) by beegee_tokyo
 *   - MFRC522 by GithubCommunity
 *   - ArduinoJson by Benoit Blanchon
 *   - Servo (ESP8266 built-in)
 *
 * Serial commands (while running):
 *   Send 'i' + Enter  → print system info
 *   Send 'b' + Enter  → change MQTT broker IP (saved to EEPROM)
 *
 * MQTT Topics (matching Laravel config/mqtt.php):
 *   PUBLISH:
 *     home/temp                           {"temp":25.5,"humidity":60.2}
 *     home/pir                            {"kamera_id":1,"lokasi":"Front Door"}
 *     home/gate/rfid                      {"card_id":"AB:CD:EF:12"}
 *     home/gate/status                    {"status":"open"|"closed"}
 *     home/lamp/living_room/status        {"state":"on"|"off"}
 *     home/device/NodeMCU-Main/heartbeat  {"device_id":1}
 *   SUBSCRIBE:
 *     home/gate/set                       {"action":"open"|"close"}
 *     home/lamp/+/set                     {"state":"on"|"off","room":"living_room"}
 */

#include <ESP8266WiFi.h>
#include <PubSubClient.h>
#include <EEPROM.h>
#include "DHTesp.h"
#include <SPI.h>
#include <MFRC522.h>
#include <Servo.h>
#include <ArduinoJson.h>

// ============================================
// CONFIGURATION — CHANGE THESE!
// ============================================
const char* WIFI_SSID     = "YOUR_WIFI_SSID";
const char* WIFI_PASSWORD = "YOUR_WIFI_PASSWORD";
const char* MQTT_BROKER   = "192.168.1.100";   // default if EEPROM empty
const int   MQTT_PORT     = 1883;
const char* MQTT_USER     = "";
const char* MQTT_PASS     = "";
const char* DEVICE_NAME   = "NodeMCU-Main";
const int   DEVICE_DB_ID  = 1;   // matches perangkat.id in database

// Camera ID for PIR association
const int   CAMERA_ID     = 1;
const char* PIR_LOCATION  = "Front Door";

// ============================================
// EEPROM layout (broker IP persisted here)
// ============================================
#define EEPROM_SIZE       64
#define EEPROM_MAGIC_ADDR 0
#define EEPROM_IP_ADDR    1
#define EEPROM_MAGIC_VAL  0xA5

char mqttBrokerIP[16];

// ============================================
// PIN DEFINITIONS
// ============================================
// NOTE: D8/GPIO15 must be LOW at boot.
//       Add a 10kΩ pull-down resistor from D8 to GND.
#define PIN_PIR       D2    // GPIO4  — digital input
#define PIN_DHT       D3    // GPIO0  — DHT11 DATA (on-board 10k pull-up)
#define PIN_RELAY1    D4    // GPIO2  — active-LOW relay; init HIGH
#define PIN_SERVO     D1    // GPIO5  — servo PWM
#define PIN_RFID_RST  D0    // GPIO16
#define PIN_RFID_SS   D8    // GPIO15 — add 10k pull-down to GND!
// SPI (RFID): CLK=D5, MISO=D6, MOSI=D7

// ============================================
// MQTT TOPICS
// ============================================
#define TOPIC_TEMP           "home/temp"
#define TOPIC_PIR            "home/pir"
#define TOPIC_GATE_RFID      "home/gate/rfid"
#define TOPIC_GATE_STATUS    "home/gate/status"
#define TOPIC_GATE_SET       "home/gate/set"
#define TOPIC_LAMP_SET       "home/lamp/+/set"
#define TOPIC_HEARTBEAT      "home/device/NodeMCU-Main/heartbeat"
#define TOPIC_LAMP_LR_SET    "home/lamp/living_room/set"
#define TOPIC_LAMP_LR_STATUS "home/lamp/living_room/status"

// ============================================
// TIMING (milliseconds)
// ============================================
#define DHT_INTERVAL            10000   // read temp every 10s
#define HEARTBEAT_INTERVAL      30000   // heartbeat every 30s
#define MQTT_RECONNECT_INTERVAL 5000
#define PIR_COOLDOWN            5000    // 5s between PIR triggers
#define GATE_AUTO_CLOSE_DELAY   10000   // auto-close gate after 10s

// ============================================
// COMPONENT INSTANCES
// ============================================
DHTesp dht;
MFRC522 rfid(PIN_RFID_SS, PIN_RFID_RST);
Servo gateServo;
WiFiClient espClient;
PubSubClient mqtt(espClient);

// ============================================
// STATE VARIABLES
// ============================================
unsigned long lastDhtRead       = 0;
unsigned long lastHeartbeat     = 0;
unsigned long lastMqttReconnect = 0;
unsigned long lastPirTrigger    = 0;
unsigned long gateOpenedAt      = 0;

bool gateOpen        = false;
bool lampLivingRoom  = false;
bool pirLastState    = false;

float lastTemp     = 0;
float lastHumidity = 0;

// ============================================
// EEPROM helpers
// ============================================
void loadBrokerIP() {
  EEPROM.begin(EEPROM_SIZE);
  if (EEPROM.read(EEPROM_MAGIC_ADDR) == EEPROM_MAGIC_VAL) {
    for (int i = 0; i < 15; i++) {
      mqttBrokerIP[i] = EEPROM.read(EEPROM_IP_ADDR + i);
      if (mqttBrokerIP[i] == '\0') break;
    }
    mqttBrokerIP[15] = '\0';
    Serial.printf("[EEPROM] Broker IP: %s\n", mqttBrokerIP);
  } else {
    strncpy(mqttBrokerIP, MQTT_BROKER, 15);
    mqttBrokerIP[15] = '\0';
    Serial.printf("[EEPROM] No saved IP, using default: %s\n", mqttBrokerIP);
  }
  EEPROM.end();
}

void saveBrokerIP(const char* ip) {
  EEPROM.begin(EEPROM_SIZE);
  EEPROM.write(EEPROM_MAGIC_ADDR, EEPROM_MAGIC_VAL);
  for (int i = 0; i < 16; i++) {
    EEPROM.write(EEPROM_IP_ADDR + i, ip[i]);
    if (ip[i] == '\0') break;
  }
  EEPROM.commit();
  EEPROM.end();
}

bool isValidIP(const char* ip) {
  int val = 0, dots = 0;
  bool hasDigit = false;
  for (int i = 0; ip[i] != '\0'; i++) {
    char c = ip[i];
    if (c >= '0' && c <= '9') {
      val = val * 10 + (c - '0');
      hasDigit = true;
      if (val > 255) return false;
    } else if (c == '.') {
      if (!hasDigit) return false;
      dots++;
      val = 0;
      hasDigit = false;
    } else {
      return false;
    }
  }
  return hasDigit && dots == 3;
}

// ============================================
// SETUP
// ============================================
void setup() {
  Serial.begin(115200);
  delay(1000);

  Serial.println();
  Serial.println("============================================");
  Serial.println("  Smart Home IoT — Production Firmware");
  Serial.printf("  Device: %s  (DB ID: %d)\n", DEVICE_NAME, DEVICE_DB_ID);
  Serial.println("============================================");
  Serial.println();

  // Load persisted broker IP
  loadBrokerIP();

  // Initialize pins
  pinMode(PIN_PIR, INPUT);
  pinMode(PIN_RELAY1, OUTPUT);
  digitalWrite(PIN_RELAY1, HIGH);  // relay off; GPIO2 HIGH at boot

  // Initialize components
  dht.setup(PIN_DHT, DHTesp::DHT11);
  Serial.printf("[DHT] Pin D3, interval %dms\n", dht.getMinimumSamplingPeriod());

  SPI.begin();
  rfid.PCD_Init();
  byte rfidVer = rfid.PCD_ReadRegister(rfid.VersionReg);
  Serial.printf("[RFID] Firmware 0x%02X %s\n", rfidVer,
                (rfidVer == 0x00 || rfidVer == 0xFF) ? "(NOT DETECTED!)" : "(OK)");

  // Connect WiFi
  connectWiFi();

  // Prompt user for broker IP on boot
  changeBrokerIP();

  // Configure MQTT
  mqtt.setServer(mqttBrokerIP, MQTT_PORT);
  mqtt.setCallback(mqttCallback);
  mqtt.setBufferSize(512);

  connectMQTT();

  Serial.println("[BOOT] System ready");
  Serial.println("[BOOT] Serial commands: 'i'=info  'b'=change broker IP\n");
}

// ============================================
// MAIN LOOP
// ============================================
void loop() {
  // ── Connection maintenance ──
  if (WiFi.status() != WL_CONNECTED) {
    connectWiFi();
  }

  if (!mqtt.connected()) {
    unsigned long now = millis();
    if (now - lastMqttReconnect > MQTT_RECONNECT_INTERVAL) {
      lastMqttReconnect = now;
      connectMQTT();
    }
  }

  mqtt.loop();

  unsigned long now = millis();

  // ── Periodic sensor reads ──
  if (now - lastDhtRead > DHT_INTERVAL) {
    lastDhtRead = now;
    readAndPublishDHT();
  }

  checkPIR();
  checkRFID();

  // ── Heartbeat ──
  if (now - lastHeartbeat > HEARTBEAT_INTERVAL) {
    lastHeartbeat = now;
    sendHeartbeat();
  }

  // ── Auto-close gate after delay ──
  if (gateOpen && gateOpenedAt > 0 && (now - gateOpenedAt > GATE_AUTO_CLOSE_DELAY)) {
    Serial.println("[GATE] Auto-closing...");
    closeGate();
  }

  // ── Serial commands ──
  handleSerialCommands();

  yield();
}

// ============================================
// Serial commands (runtime config)
// ============================================
void handleSerialCommands() {
  if (!Serial.available()) return;

  char c = Serial.read();
  // Flush trailing newlines
  delay(50);
  while (Serial.available()) Serial.read();

  if (c == '\n' || c == '\r' || c == ' ') return;

  if (c == 'i' || c == 'I') {
    printSystemInfo();
  } else if (c == 'b' || c == 'B') {
    changeBrokerIP();
  }
}

void printSystemInfo() {
  Serial.println();
  Serial.println("=== SYSTEM INFO ===");
  Serial.printf("  Device:    %s (ID %d)\n", DEVICE_NAME, DEVICE_DB_ID);
  Serial.printf("  WiFi:      %s  RSSI=%d dBm\n",
                WiFi.status() == WL_CONNECTED ? WiFi.localIP().toString().c_str() : "DISCONNECTED",
                WiFi.RSSI());
  Serial.printf("  MQTT:      %s:%d  %s\n", mqttBrokerIP, MQTT_PORT,
                mqtt.connected() ? "CONNECTED" : "DISCONNECTED");
  Serial.printf("  Temp:      %.1fC  Hum: %.1f%%\n", lastTemp, lastHumidity);
  Serial.printf("  Gate:      %s\n", gateOpen ? "OPEN" : "CLOSED");
  Serial.printf("  Lamp:      %s\n", lampLivingRoom ? "ON" : "OFF");
  Serial.printf("  Uptime:    %lus\n", millis() / 1000);
  Serial.println();
}

void changeBrokerIP() {
  Serial.println();
  Serial.println("=== CHANGE MQTT BROKER IP ===");
  Serial.printf("  Current: %s\n", mqttBrokerIP);
  Serial.println("  Enter new IP (e.g. 192.168.1.50):");

  delay(200);
  while (Serial.available()) Serial.read();

  char buf[32] = {0};
  int idx = 0;
  unsigned long start = millis();

  while (millis() - start < 30000) {
    if (Serial.available()) {
      char ch = Serial.read();
      if (ch == '\n' || ch == '\r') {
        if (idx > 0) break;
      } else if (idx < 31) {
        buf[idx++] = ch;
        Serial.print(ch);
      }
    }
    yield();
  }
  buf[idx] = '\0';
  Serial.println();

  if (idx == 0) {
    Serial.println("  No input. Keeping current IP.");
    return;
  }

  if (!isValidIP(buf)) {
    Serial.printf("  Invalid IP: '%s'\n", buf);
    return;
  }

  strncpy(mqttBrokerIP, buf, 15);
  mqttBrokerIP[15] = '\0';
  saveBrokerIP(mqttBrokerIP);
  mqtt.setServer(mqttBrokerIP, MQTT_PORT);

  Serial.printf("  [OK] Broker IP set to: %s (saved to EEPROM)\n", mqttBrokerIP);
  Serial.println("  Reconnecting...");
  mqtt.disconnect();
  connectMQTT();
}

// ============================================
// WiFi CONNECTION
// ============================================
void connectWiFi() {
  Serial.printf("[WiFi] Connecting to %s", WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 40) {
    delay(500);
    Serial.print(".");
    attempts++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("\n[WiFi] Connected! IP: %s  RSSI: %d dBm\n",
                  WiFi.localIP().toString().c_str(), WiFi.RSSI());
  } else {
    Serial.println("\n[WiFi] FAILED! Will retry...");
  }
}

// ============================================
// MQTT CONNECTION + SUBSCRIPTIONS
// ============================================
void connectMQTT() {
  if (WiFi.status() != WL_CONNECTED) return;

  Serial.printf("[MQTT] Connecting to %s:%d ... ", mqttBrokerIP, MQTT_PORT);

  bool connected;
  if (strlen(MQTT_USER) > 0) {
    connected = mqtt.connect(DEVICE_NAME, MQTT_USER, MQTT_PASS);
  } else {
    connected = mqtt.connect(DEVICE_NAME);
  }

  if (connected) {
    Serial.println("OK!");

    // Subscribe to control topics
    mqtt.subscribe(TOPIC_GATE_SET);
    mqtt.subscribe(TOPIC_LAMP_SET);
    Serial.println("[MQTT] Subscribed: gate/set, lamp/+/set");

    // Publish current status on reconnect
    publishGateStatus();
    publishLampStatus("living_room", lampLivingRoom);
    sendHeartbeat();
  } else {
    Serial.printf("FAILED (rc=%d)\n", mqtt.state());
  }
}

// ============================================
// MQTT CALLBACK — Handle incoming commands
// ============================================
void mqttCallback(char* topic, byte* payload, unsigned int length) {
  char msg[length + 1];
  memcpy(msg, payload, length);
  msg[length] = '\0';

  Serial.printf("[MQTT] << %s : %s\n", topic, msg);

  // Parse JSON
  StaticJsonDocument<256> doc;
  DeserializationError err = deserializeJson(doc, msg);
  if (err) {
    Serial.printf("[MQTT] JSON error: %s\n", err.c_str());
    return;
  }

  String topicStr = String(topic);

  // Gate control: home/gate/set → {"action":"open"|"close"}
  if (topicStr == TOPIC_GATE_SET) {
    const char* action = doc["action"];
    if (action) {
      if (strcmp(action, "open") == 0)  openGate();
      if (strcmp(action, "close") == 0) closeGate();
    }
  }

  // Lamp control: home/lamp/{room}/set → {"state":"on"|"off","room":"..."}
  if (topicStr.startsWith("home/lamp/") && topicStr.endsWith("/set")) {
    const char* state = doc["state"];
    const char* room  = doc["room"];

    if (state) {
      bool on = (strcmp(state, "on") == 0);

      if (room && strcmp(room, "living_room") == 0) {
        setLamp(PIN_RELAY1, on);
        lampLivingRoom = on;
        publishLampStatus("living_room", on);
      }
      // Add more rooms here when you add more relays
    }
  }
}

// ============================================
// DHT11 — Read & Publish Temperature/Humidity
// ============================================
void readAndPublishDHT() {
  float temp, humidity;
  bool success = false;

  // Retry up to 3 times — CHECKSUM errors are common on ESP8266
  // because WiFi interrupts interfere with DHT timing
  for (int attempt = 0; attempt < 3; attempt++) {
    temp     = dht.getTemperature();
    humidity = dht.getHumidity();

    if (dht.getStatus() == DHTesp::ERROR_NONE) {
      success = true;
      break;
    }

    delay(dht.getMinimumSamplingPeriod());  // wait before retry
  }

  if (!success) {
    // Only log after all 3 retries failed
    Serial.printf("[DHT] Failed after 3 retries: %s\n", dht.getStatusString());
    return;
  }

  lastTemp     = temp;
  lastHumidity = humidity;

  StaticJsonDocument<128> doc;
  doc["temp"]     = round(temp * 10.0) / 10.0;
  doc["humidity"] = round(humidity * 10.0) / 10.0;

  char buffer[128];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_TEMP, buffer);
  Serial.printf("[DHT] %.1fC / %.1f%% %s\n", temp, humidity, ok ? ">> sent" : "FAIL");
}

// ============================================
// PIR — Motion Detection
// ============================================
void checkPIR() {
  bool motion = digitalRead(PIN_PIR) == HIGH;
  unsigned long now = millis();

  // Rising edge with cooldown
  if (motion && !pirLastState && (now - lastPirTrigger > PIR_COOLDOWN)) {
    lastPirTrigger = now;

    Serial.println("[PIR] Motion detected!");

    StaticJsonDocument<128> doc;
    doc["kamera_id"] = CAMERA_ID;
    doc["lokasi"]    = PIR_LOCATION;

    char buffer[128];
    serializeJson(doc, buffer);

    mqtt.publish(TOPIC_PIR, buffer);
  }

  pirLastState = motion;
}

// ============================================
// RFID — Card Scan Detection
// ============================================
void checkRFID() {
  if (!rfid.PICC_IsNewCardPresent() || !rfid.PICC_ReadCardSerial()) {
    return;
  }

  // Build UID string
  String uid = "";
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) uid += "0";
    uid += String(rfid.uid.uidByte[i], HEX);
    if (i < rfid.uid.size - 1) uid += ":";
  }
  uid.toUpperCase();

  Serial.printf("[RFID] Card: %s\n", uid.c_str());

  StaticJsonDocument<128> doc;
  doc["card_id"] = uid;

  char buffer[128];
  serializeJson(doc, buffer);

  mqtt.publish(TOPIC_GATE_RFID, buffer);

  // Auto-open gate on any card (add whitelist logic here if needed)
  openGate();

  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();
}

// ============================================
// GATE — Servo Control
// ============================================
void openGate() {
  if (gateOpen) return;

  Serial.println("[GATE] Opening...");
  gateServo.attach(PIN_SERVO);

  for (int pos = 0; pos <= 90; pos += 2) {
    gateServo.write(pos);
    delay(15);
  }

  gateOpen = true;
  gateOpenedAt = millis();
  gateServo.detach();
  publishGateStatus();

  Serial.println("[GATE] Open");
}

void closeGate() {
  if (!gateOpen) return;

  Serial.println("[GATE] Closing...");
  gateServo.attach(PIN_SERVO);

  for (int pos = 90; pos >= 0; pos -= 2) {
    gateServo.write(pos);
    delay(15);
  }

  gateOpen = false;
  gateOpenedAt = 0;
  gateServo.detach();
  publishGateStatus();

  Serial.println("[GATE] Closed");
}

void publishGateStatus() {
  StaticJsonDocument<64> doc;
  doc["status"] = gateOpen ? "open" : "closed";

  char buffer[64];
  serializeJson(doc, buffer);

  mqtt.publish(TOPIC_GATE_STATUS, buffer);
}

// ============================================
// LAMP — Relay Control
// ============================================
void setLamp(int pin, bool on) {
  digitalWrite(pin, on ? LOW : HIGH);  // active-LOW relay
  Serial.printf("[LAMP] Pin %d -> %s\n", pin, on ? "ON" : "OFF");
}

void publishLampStatus(const char* room, bool on) {
  char topic[64];
  snprintf(topic, sizeof(topic), "home/lamp/%s/status", room);

  StaticJsonDocument<64> doc;
  doc["state"] = on ? "on" : "off";

  char buffer[64];
  serializeJson(doc, buffer);

  mqtt.publish(topic, buffer);
}

// ============================================
// HEARTBEAT — Device Online Status
// ============================================
void sendHeartbeat() {
  StaticJsonDocument<128> doc;
  doc["device_id"] = DEVICE_DB_ID;
  doc["nama"]      = DEVICE_NAME;
  doc["uptime"]    = millis() / 1000;
  doc["rssi"]      = WiFi.RSSI();

  char buffer[128];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_HEARTBEAT, buffer);
  Serial.printf("[HEARTBEAT] %s\n", ok ? "sent" : "FAIL");
}
