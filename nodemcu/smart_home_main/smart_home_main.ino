/*
 * ============================================
 * Smart Home IoT — Main Production Firmware
 * ============================================
 * 
 * Board: NodeMCU v3 (ESP8266)
 * 
 * Features:
 *   - WiFi auto-reconnect
 *   - MQTT with auto-reconnect + heartbeat
 *   - DHT11 temp/humidity → publishes to home/temp
 *   - PIR motion detection → publishes to home/pir
 *   - RFID card scan → publishes to home/gate/rfid
 *   - Servo gate control ← subscribes to home/gate/set
 *   - Relay lamp control ← subscribes to home/lamp/{room}/set
 *   - Gate status feedback → publishes to home/gate/status
 *   - Lamp status feedback → publishes to home/lamp/{room}/status
 *   - Device heartbeat → publishes to home/device/{id}/heartbeat
 * 
 * Libraries:
 *   - ESP8266WiFi, PubSubClient, DHTesp, MFRC522, Servo
 * 
 * MQTT Topics (matching Laravel config/mqtt.php):
 *   PUBLISH:
 *     home/temp              {"temp":25.5,"humidity":60.2}
 *     home/pir               {"kamera_id":1,"lokasi":"Front Door"}
 *     home/gate/rfid         {"card_id":"AB:CD:EF:12"}
 *     home/gate/status       {"status":"open"|"closed"}
 *     home/lamp/living_room/status  {"state":"on"|"off"}
 *     home/device/NodeMCU-Main/heartbeat  {"device_id":1}
 * 
 *   SUBSCRIBE:
 *     home/gate/set          {"action":"open"|"close"}
 *     home/lamp/+/set        {"state":"on"|"off","room":"living_room"}
 */

#include <ESP8266WiFi.h>
#include <PubSubClient.h>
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
const char* MQTT_BROKER   = "192.168.1.100";
const int   MQTT_PORT     = 1883;
const char* MQTT_USER     = "";
const char* MQTT_PASS     = "";
const char* DEVICE_NAME   = "NodeMCU-Main";
const int   DEVICE_DB_ID  = 1;  // Matches perangkat.id in database

// Camera ID for PIR association
const int   CAMERA_ID     = 1;
const char* PIR_LOCATION  = "Front Door";

// ============================================
// PIN DEFINITIONS
// ============================================
#define PIN_PIR       D2    // GPIO4
#define PIN_DHT       D5    // GPIO14 — avoid D3/GPIO0 (FLASH pin)
#define PIN_RELAY1    D4    // GPIO2  - Living Room Lamp
#define PIN_SERVO     D1    // GPIO5  - Gate Servo
#define PIN_RFID_RST  D0    // GPIO16
#define PIN_RFID_SS   D8    // GPIO15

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

// Room-specific lamp topics
#define TOPIC_LAMP_LR_SET    "home/lamp/living_room/set"
#define TOPIC_LAMP_LR_STATUS "home/lamp/living_room/status"

// ============================================
// TIMING (milliseconds)
// ============================================
#define DHT_INTERVAL       10000   // Read temp every 10s
#define HEARTBEAT_INTERVAL 30000   // Heartbeat every 30s
#define MQTT_RECONNECT_INTERVAL 5000
#define PIR_COOLDOWN       5000    // 5s between PIR triggers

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
unsigned long lastDhtRead = 0;
unsigned long lastHeartbeat = 0;
unsigned long lastMqttReconnect = 0;
unsigned long lastPirTrigger = 0;

bool gateOpen = false;
bool lampLivingRoom = false;
bool pirLastState = false;

float lastTemp = 0;
float lastHumidity = 0;

// ============================================
// SETUP
// ============================================
void setup() {
  Serial.begin(115200);
  delay(500);
  
  Serial.println("\n[BOOT] Smart Home IoT — Main Firmware");
  Serial.printf("[BOOT] Device: %s (ID: %d)\n", DEVICE_NAME, DEVICE_DB_ID);
  
  // Initialize pins
  pinMode(PIN_PIR, INPUT);
  pinMode(PIN_RELAY1, OUTPUT);
  digitalWrite(PIN_RELAY1, HIGH);  // Relay OFF (active LOW)
  
  // Initialize components
  dht.setup(PIN_DHT, DHTesp::DHT11);
  SPI.begin();
  rfid.PCD_Init();
  
  // Connect WiFi
  connectWiFi();
  
  // Configure MQTT
  mqtt.setServer(MQTT_BROKER, MQTT_PORT);
  mqtt.setCallback(mqttCallback);
  mqtt.setBufferSize(512);
  
  connectMQTT();
  
  Serial.println("[BOOT] System ready!\n");
}

// ============================================
// MAIN LOOP
// ============================================
void loop() {
  // Maintain connections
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
  
  // Read DHT11 periodically
  if (now - lastDhtRead > DHT_INTERVAL) {
    lastDhtRead = now;
    readAndPublishDHT();
  }
  
  // Check PIR sensor
  checkPIR();
  
  // Check RFID
  checkRFID();
  
  // Send heartbeat
  if (now - lastHeartbeat > HEARTBEAT_INTERVAL) {
    lastHeartbeat = now;
    sendHeartbeat();
  }
  
  yield();  // Feed ESP8266 watchdog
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
    Serial.printf("\n[WiFi] Connected! IP: %s\n", WiFi.localIP().toString().c_str());
  } else {
    Serial.println("\n[WiFi] FAILED! Will retry...");
  }
}

// ============================================
// MQTT CONNECTION + SUBSCRIPTIONS
// ============================================
void connectMQTT() {
  if (WiFi.status() != WL_CONNECTED) return;
  
  Serial.printf("[MQTT] Connecting to %s:%d...\n", MQTT_BROKER, MQTT_PORT);
  
  bool connected;
  if (strlen(MQTT_USER) > 0) {
    connected = mqtt.connect(DEVICE_NAME, MQTT_USER, MQTT_PASS);
  } else {
    connected = mqtt.connect(DEVICE_NAME);
  }
  
  if (connected) {
    Serial.println("[MQTT] Connected!");
    
    // Subscribe to control topics
    mqtt.subscribe(TOPIC_GATE_SET);
    mqtt.subscribe(TOPIC_LAMP_SET);
    Serial.println("[MQTT] Subscribed to gate/set and lamp/+/set");
    
    // Publish current status on connect
    publishGateStatus();
    publishLampStatus("living_room", lampLivingRoom);
    sendHeartbeat();
  } else {
    Serial.printf("[MQTT] Failed (rc=%d). Will retry...\n", mqtt.state());
  }
}

// ============================================
// MQTT CALLBACK — Handle incoming commands
// ============================================
void mqttCallback(char* topic, byte* payload, unsigned int length) {
  // Parse payload to string
  char msg[length + 1];
  memcpy(msg, payload, length);
  msg[length] = '\0';
  
  Serial.printf("[MQTT] Received: %s → %s\n", topic, msg);
  
  // Parse JSON
  StaticJsonDocument<256> doc;
  DeserializationError err = deserializeJson(doc, msg);
  if (err) {
    Serial.printf("[MQTT] JSON parse error: %s\n", err.c_str());
    return;
  }
  
  String topicStr = String(topic);
  
  // Gate control: home/gate/set
  if (topicStr == TOPIC_GATE_SET) {
    const char* action = doc["action"];
    if (action) {
      if (strcmp(action, "open") == 0) {
        openGate();
      } else if (strcmp(action, "close") == 0) {
        closeGate();
      }
    }
  }
  
  // Lamp control: home/lamp/{room}/set
  if (topicStr.startsWith("home/lamp/") && topicStr.endsWith("/set")) {
    const char* state = doc["state"];
    const char* room = doc["room"];
    
    if (state) {
      bool on = (strcmp(state, "on") == 0);
      
      // Route to correct relay based on room
      if (room && strcmp(room, "living_room") == 0) {
        setLamp(PIN_RELAY1, on);
        lampLivingRoom = on;
        publishLampStatus("living_room", on);
      }
    }
  }
}

// ============================================
// DHT11 — Read & Publish Temperature/Humidity
// ============================================
void readAndPublishDHT() {
  float temp = dht.getTemperature();
  float humidity = dht.getHumidity();
  
  if (dht.getStatus() != DHTesp::ERROR_NONE) {
    Serial.printf("[DHT] Read error: %s\n", dht.getStatusString().c_str());
    return;
  }
  
  lastTemp = temp;
  lastHumidity = humidity;
  
  StaticJsonDocument<128> doc;
  doc["temp"] = round(temp * 10.0) / 10.0;
  doc["humidity"] = round(humidity * 10.0) / 10.0;
  
  char buffer[128];
  serializeJson(doc, buffer);
  
  mqtt.publish(TOPIC_TEMP, buffer);
  Serial.printf("[DHT] Temp=%.1fC Humidity=%.1f%% published\n", temp, humidity);
}

// ============================================
// PIR — Motion Detection
// ============================================
void checkPIR() {
  bool motion = digitalRead(PIN_PIR) == HIGH;
  unsigned long now = millis();
  
  // Detect rising edge with cooldown
  if (motion && !pirLastState && (now - lastPirTrigger > PIR_COOLDOWN)) {
    lastPirTrigger = now;
    
    Serial.println("[PIR] Motion detected!");
    
    StaticJsonDocument<128> doc;
    doc["kamera_id"] = CAMERA_ID;
    doc["lokasi"] = PIR_LOCATION;
    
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
  
  Serial.printf("[RFID] Card scanned: %s\n", uid.c_str());
  
  StaticJsonDocument<128> doc;
  doc["card_id"] = uid;
  
  char buffer[128];
  serializeJson(doc, buffer);
  
  mqtt.publish(TOPIC_GATE_RFID, buffer);
  
  // Auto-open gate on any card (you can add whitelist logic here)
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
  digitalWrite(pin, on ? LOW : HIGH);  // Active LOW relay
  Serial.printf("[LAMP] Pin %d → %s\n", pin, on ? "ON" : "OFF");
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
  StaticJsonDocument<64> doc;
  doc["device_id"] = DEVICE_DB_ID;
  doc["nama"] = DEVICE_NAME;
  
  char buffer[64];
  serializeJson(doc, buffer);
  
  mqtt.publish(TOPIC_HEARTBEAT, buffer);
  Serial.println("[HEARTBEAT] Sent");
}
