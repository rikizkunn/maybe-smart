/*
 * ============================================
 * Smart Home IoT — MQTT Simulator / Full Debug
 * ============================================
 * 
 * Board: NodeMCU v3 (ESP8266)
 * Purpose: Send dummy/simulated sensor data to MQTT broker
 *          to test the full pipeline WITHOUT real sensors.
 * 
 *          NodeMCU → MQTT → Laravel (mqtt:listen) → Database → Frontend
 * 
 * Serial Monitor: 115200 baud
 * Commands:
 *   1 = Send temperature + humidity reading
 *   2 = Trigger PIR motion detection
 *   3 = Simulate RFID card scan
 *   4 = Send gate OPEN status
 *   5 = Send gate CLOSE status
 *   6 = Send lamp ON (living_room)
 *   7 = Send lamp OFF (living_room)
 *   8 = Send device heartbeat
 *   9 = Auto-mode: send ALL data every 5 seconds
 *   0 = Stop auto-mode
 * 
 * This sketch only needs WiFi + MQTT.
 * NO sensors, servos, relays, or RFID reader required!
 * 
 * Libraries needed:
 *   - ESP8266WiFi (built-in)
 *   - PubSubClient by Nick O'Leary
 *   - ArduinoJson by Benoit Blanchon
 */

#include <ESP8266WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>

// ============================================
// CONFIGURATION — CHANGE THESE!
// ============================================
const char* WIFI_SSID     = "YOUR_WIFI_SSID";
const char* WIFI_PASSWORD = "YOUR_WIFI_PASSWORD";
const char* MQTT_BROKER   = "192.168.1.100";  // Your PC's local IP
const int   MQTT_PORT     = 1883;
const char* MQTT_USER     = "";
const char* MQTT_PASS     = "";
const char* DEVICE_NAME   = "NodeMCU-Simulator";
const int   DEVICE_DB_ID  = 1;

// ============================================
// MQTT TOPICS (must match Laravel config/mqtt.php)
// ============================================
#define TOPIC_TEMP              "home/temp"
#define TOPIC_PIR               "home/pir"
#define TOPIC_GATE_RFID         "home/gate/rfid"
#define TOPIC_GATE_STATUS       "home/gate/status"
#define TOPIC_GATE_SET          "home/gate/set"
#define TOPIC_LAMP_LR_STATUS    "home/lamp/living_room/status"
#define TOPIC_LAMP_SET          "home/lamp/+/set"
#define TOPIC_HEARTBEAT         "home/device/NodeMCU-Main/heartbeat"

// ============================================
// SIMULATION STATE
// ============================================
WiFiClient espClient;
PubSubClient mqtt(espClient);

bool autoMode = false;
unsigned long lastAutoSend = 0;
unsigned long autoInterval = 5000;
int autoStep = 0;

float simTemp = 25.0;
float simHumidity = 60.0;
bool simGateOpen = false;
bool simLampOn = false;
int simMotionCount = 0;

// Simulated RFID card UIDs
const char* fakeCards[] = { "AB:CD:EF:01", "12:34:56:78", "FF:00:AA:BB", "DE:AD:BE:EF" };
int cardIndex = 0;

// ============================================
// SETUP
// ============================================
void setup() {
  Serial.begin(115200);
  delay(500);

  Serial.println();
  Serial.println("=============================================");
  Serial.println("  Smart Home IoT — MQTT Simulator");
  Serial.println("  No sensors needed! Sends dummy data.");
  Serial.println("=============================================");
  Serial.println();

  // Connect WiFi
  connectWiFi();

  // Setup MQTT
  mqtt.setServer(MQTT_BROKER, MQTT_PORT);
  mqtt.setCallback(onMqttMessage);
  mqtt.setBufferSize(512);

  connectMQTT();

  printMenu();
}

// ============================================
// MAIN LOOP
// ============================================
void loop() {
  // Maintain MQTT
  if (!mqtt.connected()) {
    connectMQTT();
  }
  mqtt.loop();

  // Handle serial commands
  if (Serial.available()) {
    char cmd = Serial.read();
    while (Serial.available()) Serial.read();

    Serial.println();
    handleCommand(cmd);
  }

  // Auto-mode
  if (autoMode && millis() - lastAutoSend > autoInterval) {
    lastAutoSend = millis();
    runAutoStep();
  }

  yield();
}

// ============================================
// WIFI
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
    Serial.println("\n[WiFi] FAILED! Check credentials.");
  }
}

// ============================================
// MQTT
// ============================================
void connectMQTT() {
  if (WiFi.status() != WL_CONNECTED) return;

  Serial.printf("[MQTT] Connecting to %s:%d ... ", MQTT_BROKER, MQTT_PORT);

  bool ok;
  if (strlen(MQTT_USER) > 0) {
    ok = mqtt.connect(DEVICE_NAME, MQTT_USER, MQTT_PASS);
  } else {
    ok = mqtt.connect(DEVICE_NAME);
  }

  if (ok) {
    Serial.println("OK!");
    // Subscribe to control topics to show incoming commands
    mqtt.subscribe(TOPIC_GATE_SET);
    mqtt.subscribe(TOPIC_LAMP_SET);
    Serial.println("[MQTT] Subscribed to gate/set and lamp/+/set");
  } else {
    Serial.printf("FAILED (rc=%d)\n", mqtt.state());
  }
}

// ============================================
// MQTT incoming message handler
// ============================================
void onMqttMessage(char* topic, byte* payload, unsigned int length) {
  char msg[length + 1];
  memcpy(msg, payload, length);
  msg[length] = '\0';

  Serial.println();
  Serial.println("  ========== INCOMING COMMAND ==========");
  Serial.printf("  Topic: %s\n", topic);
  Serial.printf("  Payload: %s\n", msg);
  Serial.println("  ======================================");
  Serial.println();
}

// ============================================
// COMMAND HANDLER
// ============================================
void handleCommand(char cmd) {
  switch (cmd) {
    case '1': sendTemperature(); break;
    case '2': sendMotion(); break;
    case '3': sendRFID(); break;
    case '4': sendGateStatus(true); break;
    case '5': sendGateStatus(false); break;
    case '6': sendLampStatus(true); break;
    case '7': sendLampStatus(false); break;
    case '8': sendHeartbeat(); break;
    case '9': startAutoMode(); break;
    case '0': stopAutoMode(); break;
    default:
      Serial.println("[!] Unknown command");
      printMenu();
      break;
  }
}

// ============================================
// PRINT MENU
// ============================================
void printMenu() {
  Serial.println("---------------------------------------------");
  Serial.println("  Commands:");
  Serial.println("  1 = Temperature   2 = Motion    3 = RFID");
  Serial.println("  4 = Gate OPEN     5 = Gate CLOSE");
  Serial.println("  6 = Lamp ON       7 = Lamp OFF");
  Serial.println("  8 = Heartbeat     9 = Auto Mode  0 = Stop");
  Serial.println("---------------------------------------------");
}

// ============================================
// 1. SEND TEMPERATURE + HUMIDITY
// ============================================
void sendTemperature() {
  // Randomize slightly around base values
  simTemp += random(-10, 11) / 10.0;
  simHumidity += random(-5, 6) / 10.0;
  simTemp = constrain(simTemp, 18.0, 40.0);
  simHumidity = constrain(simHumidity, 30.0, 95.0);

  StaticJsonDocument<128> doc;
  doc["temp"] = round(simTemp * 10.0) / 10.0;
  doc["humidity"] = round(simHumidity * 10.0) / 10.0;

  char buffer[128];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_TEMP, buffer);
  Serial.printf("[TEMP] %.1f C / %.1f%% -> %s  %s\n",
    simTemp, simHumidity, TOPIC_TEMP, ok ? "OK" : "FAIL");
}

// ============================================
// 2. SEND PIR MOTION DETECTION
// ============================================
void sendMotion() {
  simMotionCount++;

  StaticJsonDocument<128> doc;
  doc["kamera_id"] = 1;
  doc["lokasi"] = "Front Door";

  char buffer[128];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_PIR, buffer);
  Serial.printf("[PIR] Motion #%d -> %s  %s\n",
    simMotionCount, TOPIC_PIR, ok ? "OK" : "FAIL");
}

// ============================================
// 3. SEND RFID CARD SCAN
// ============================================
void sendRFID() {
  const char* uid = fakeCards[cardIndex % 4];
  cardIndex++;

  StaticJsonDocument<128> doc;
  doc["card_id"] = uid;

  char buffer[128];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_GATE_RFID, buffer);
  Serial.printf("[RFID] Card %s -> %s  %s\n",
    uid, TOPIC_GATE_RFID, ok ? "OK" : "FAIL");
}

// ============================================
// 4-5. SEND GATE STATUS
// ============================================
void sendGateStatus(bool open) {
  simGateOpen = open;

  StaticJsonDocument<64> doc;
  doc["status"] = open ? "open" : "closed";

  char buffer[64];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_GATE_STATUS, buffer);
  Serial.printf("[GATE] %s -> %s  %s\n",
    open ? "OPEN" : "CLOSED", TOPIC_GATE_STATUS, ok ? "OK" : "FAIL");
}

// ============================================
// 6-7. SEND LAMP STATUS
// ============================================
void sendLampStatus(bool on) {
  simLampOn = on;

  StaticJsonDocument<64> doc;
  doc["state"] = on ? "on" : "off";

  char buffer[64];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_LAMP_LR_STATUS, buffer);
  Serial.printf("[LAMP] living_room %s -> %s  %s\n",
    on ? "ON" : "OFF", TOPIC_LAMP_LR_STATUS, ok ? "OK" : "FAIL");
}

// ============================================
// 8. SEND HEARTBEAT
// ============================================
void sendHeartbeat() {
  StaticJsonDocument<128> doc;
  doc["device_id"] = DEVICE_DB_ID;
  doc["nama"] = DEVICE_NAME;

  char buffer[128];
  serializeJson(doc, buffer);

  bool ok = mqtt.publish(TOPIC_HEARTBEAT, buffer);
  Serial.printf("[HEARTBEAT] -> %s  %s\n", TOPIC_HEARTBEAT, ok ? "OK" : "FAIL");
}

// ============================================
// 9. AUTO MODE — cycles through all messages
// ============================================
void startAutoMode() {
  autoMode = true;
  autoStep = 0;
  lastAutoSend = 0;
  Serial.println("[AUTO] Started! Sending all data every 5s.");
  Serial.println("[AUTO] Press 0 to stop.");
  Serial.println();
}

void stopAutoMode() {
  autoMode = false;
  Serial.println("[AUTO] Stopped.");
  printMenu();
}

void runAutoStep() {
  Serial.printf("[AUTO] Step %d/6 | ", autoStep + 1);

  switch (autoStep) {
    case 0:
      sendTemperature();
      break;
    case 1:
      sendHeartbeat();
      break;
    case 2:
      // Toggle gate
      sendGateStatus(!simGateOpen);
      break;
    case 3:
      // Toggle lamp
      sendLampStatus(!simLampOn);
      break;
    case 4:
      sendMotion();
      break;
    case 5:
      sendRFID();
      break;
  }

  autoStep = (autoStep + 1) % 6;
}
