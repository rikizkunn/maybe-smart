/*
 * ============================================
 * Smart Home IoT — Component Debug & Test
 * ============================================
 * 
 * Board: NodeMCU v3 (ESP8266)
 * 
 * Serial Monitor: 115200 baud
 * 
 * Commands:
 *   1 = Test WiFi        2 = Test MQTT
 *   3 = Test DHT11       4 = Test PIR (15s)
 *   5 = Test RFID (15s)  6 = Test Servo
 *   7 = Test Relay       8 = Test ALL
 *   9 = Continuous monitor (any key to stop)
 * 
 * Libraries to install via Arduino Library Manager:
 *   - PubSubClient by Nick O'Leary
 *   - DHT sensor library for ESPx by beegee_tokyo  <-- IMPORTANT
 *   - MFRC522 by GithubCommunity
 *   - Servo (ESP8266 built-in)
 * 
 * Wiring for DHT11:
 *   VCC -> 3.3V (NOT 5V on NodeMCU!)
 *   DATA -> D5 (GPIO14) — avoid D3/GPIO0 (FLASH pin)
 *   GND -> GND
 *   10k pull-up between DATA and VCC recommended
 *   (some 3-pin modules have it built in)
 */

#include <ESP8266WiFi.h>
#include <PubSubClient.h>
#include "DHTesp.h"
#include <SPI.h>
#include <MFRC522.h>
#include <Servo.h>

// ============================================
// CONFIGURATION
// ============================================
const char* WIFI_SSID     = "YOUR_WIFI_SSID";
const char* WIFI_PASSWORD = "YOUR_WIFI_PASSWORD";
const char* MQTT_BROKER   = "192.168.1.100";
const int   MQTT_PORT     = 1883;
const char* MQTT_USER     = "";
const char* MQTT_PASS     = "";
const char* DEVICE_ID     = "nodemcu-debug";

// ============================================
// PIN DEFINITIONS
// ============================================
#define PIN_PIR       D2    // GPIO4
#define PIN_DHT       D5    // GPIO14 — changed from D3 (GPIO0 is FLASH pin!)
#define PIN_RELAY1    D4    // GPIO2
#define PIN_SERVO     D1    // GPIO5
#define PIN_RFID_RST  D0    // GPIO16
#define PIN_RFID_SS   D8    // GPIO15

// ============================================
// COMPONENT INSTANCES
// ============================================
DHTesp dht;
MFRC522 rfid(PIN_RFID_SS, PIN_RFID_RST);
Servo gateServo;
WiFiClient espClient;
PubSubClient mqttClient(espClient);

// ============================================
// Helper: read one valid command char from Serial
// Skips newline/carriage return characters
// ============================================
char readCommand() {
  while (true) {
    if (Serial.available()) {
      char c = Serial.read();
      if (c == '\n' || c == '\r' || c == ' ') continue;
      delay(50);
      while (Serial.available()) Serial.read();
      return c;
    }
    yield();
  }
}

// ============================================
// SETUP
// ============================================
void setup() {
  Serial.begin(115200);
  delay(1000);
  
  Serial.println();
  Serial.println("============================================");
  Serial.println("  Smart Home IoT - Debug & Test Suite");
  Serial.println("  DHT: DHT11 via DHTesp library");
  Serial.println("  DHT Pin: D5 (GPIO14)");
  Serial.println("============================================");
  Serial.println();
  
  pinMode(PIN_PIR, INPUT);
  pinMode(PIN_RELAY1, OUTPUT);
  digitalWrite(PIN_RELAY1, HIGH);  // Relay OFF (active LOW)
  
  // DHTesp setup — much more reliable on ESP8266 than Adafruit lib
  dht.setup(PIN_DHT, DHTesp::DHT11);
  Serial.printf("  DHT min interval: %dms\n", dht.getMinimumSamplingPeriod());
  
  SPI.begin();
  rfid.PCD_Init();
  
  mqttClient.setServer(MQTT_BROKER, MQTT_PORT);
  
  printMenu();
}

// ============================================
// MAIN LOOP
// ============================================
void loop() {
  if (Serial.available()) {
    char cmd = readCommand();
    Serial.println();
    
    switch (cmd) {
      case '1': testWiFi(); break;
      case '2': testMQTT(); break;
      case '3': testDHT(); break;
      case '4': testPIR(); break;
      case '5': testRFID(); break;
      case '6': testServo(); break;
      case '7': testRelay(); break;
      case '8': testAll(); break;
      case '9': continuousMode(); break;
      default:
        Serial.print("[!] Unknown command: '");
        Serial.print(cmd);
        Serial.print("' (0x");
        Serial.print((int)cmd, HEX);
        Serial.println(")");
        printMenu();
        break;
    }
  }
  yield();
}

// ============================================
// MENU
// ============================================
void printMenu() {
  Serial.println("--------------------------------------------");
  Serial.println("  Send a number to test:");
  Serial.println("  1 = WiFi    2 = MQTT     3 = DHT11");
  Serial.println("  4 = PIR     5 = RFID     6 = Servo");
  Serial.println("  7 = Relay   8 = ALL      9 = Monitor");
  Serial.println("--------------------------------------------");
}

// ============================================
// TEST 1: WiFi
// ============================================
void testWiFi() {
  Serial.println("=== TEST: WiFi Connection ===");
  Serial.printf("  SSID: %s\n", WIFI_SSID);
  
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  
  Serial.print("  Connecting");
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 30) {
    delay(500);
    Serial.print(".");
    attempts++;
  }
  Serial.println();
  
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("  [OK] WiFi CONNECTED!");
    Serial.printf("  IP: %s\n", WiFi.localIP().toString().c_str());
    Serial.printf("  RSSI: %d dBm\n", WiFi.RSSI());
    Serial.printf("  MAC: %s\n", WiFi.macAddress().c_str());
  } else {
    Serial.println("  [FAIL] WiFi connection failed.");
  }
  Serial.println();
  printMenu();
}

// ============================================
// TEST 2: MQTT
// ============================================
void testMQTT() {
  Serial.println("=== TEST: MQTT Connection ===");
  Serial.printf("  Broker: %s:%d\n", MQTT_BROKER, MQTT_PORT);
  
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("  [!] WiFi not connected. Running WiFi test first...");
    testWiFi();
    if (WiFi.status() != WL_CONNECTED) return;
  }
  
  Serial.print("  Connecting to MQTT...");
  
  bool connected;
  if (strlen(MQTT_USER) > 0) {
    connected = mqttClient.connect(DEVICE_ID, MQTT_USER, MQTT_PASS);
  } else {
    connected = mqttClient.connect(DEVICE_ID);
  }
  
  if (connected) {
    Serial.println(" OK!");
    
    String testMsg = "{\"device\":\"" + String(DEVICE_ID) + "\",\"test\":true}";
    bool pubOk = mqttClient.publish("home/debug/test", testMsg.c_str());
    Serial.printf("  Publish: %s\n", pubOk ? "[OK]" : "[FAIL]");
    
    bool subOk = mqttClient.subscribe("home/debug/response");
    Serial.printf("  Subscribe: %s\n", subOk ? "[OK]" : "[FAIL]");
    
    mqttClient.disconnect();
    Serial.println("  Disconnected.");
  } else {
    Serial.printf(" FAILED (rc=%d)\n", mqttClient.state());
    Serial.println("  Codes: -1=timeout, -2=network, -4=credentials");
  }
  Serial.println();
  printMenu();
}

// ============================================
// TEST 3: DHT11 Temperature/Humidity
// ============================================
void testDHT() {
  Serial.println("=== TEST: DHT11 Sensor (DHTesp) ===");
  Serial.printf("  Pin: D5 (GPIO%d)\n", PIN_DHT);
  Serial.printf("  Min sample interval: %dms\n", dht.getMinimumSamplingPeriod());
  Serial.println();
  
  Serial.println("  Troubleshooting checklist:");
  Serial.println("    - VCC to 3.3V (NOT 5V)");
  Serial.println("    - DATA to D5 (GPIO14)");
  Serial.println("    - GND to GND");
  Serial.println("    - 10k resistor between DATA and VCC (if 4-pin sensor)");
  Serial.println("    - 3-pin module usually has built-in pull-up");
  Serial.println();
  
  // Take 5 readings with proper delay
  int success = 0;
  int fail = 0;
  
  for (int i = 1; i <= 5; i++) {
    // Wait the minimum sampling period
    delay(dht.getMinimumSamplingPeriod() + 100);
    
    float temp = dht.getTemperature();
    float humidity = dht.getHumidity();
    
    String status = dht.getStatusString();
    
    if (dht.getStatus() == DHTesp::ERROR_NONE) {
      success++;
      float heatIndex = dht.computeHeatIndex(temp, humidity, false);
      Serial.printf("  Reading %d: [OK] Temp=%.1fC  Hum=%.1f%%  HeatIdx=%.1fC\n",
                     i, temp, humidity, heatIndex);
    } else {
      fail++;
      Serial.printf("  Reading %d: [FAIL] Status: %s\n", i, status.c_str());
    }
  }
  
  Serial.println();
  Serial.printf("  Result: %d OK, %d FAIL out of 5\n", success, fail);
  
  if (fail == 5) {
    Serial.println();
    Serial.println("  ALL readings failed! Try:");
    Serial.println("  1) Check wiring (VCC=3.3V, DATA=D5, GND=GND)");
    Serial.println("  2) Add 10k pull-up resistor between DATA and VCC");
    Serial.println("  3) Try a different data pin (change PIN_DHT)");
    Serial.println("  4) Test with a different DHT11 sensor");
    Serial.println("  5) Make sure it's DHT11, not DHT22");
  }
  
  Serial.println();
  printMenu();
}

// ============================================
// TEST 4: PIR Motion
// ============================================
void testPIR() {
  Serial.println("=== TEST: PIR Sensor ===");
  Serial.printf("  Pin: D2 (GPIO%d)\n", PIN_PIR);
  Serial.println("  Monitoring for 15 seconds...");
  Serial.println();
  
  unsigned long start = millis();
  int detections = 0;
  bool lastState = false;
  
  while (millis() - start < 15000) {
    bool motion = digitalRead(PIN_PIR) == HIGH;
    
    if (motion && !lastState) {
      detections++;
      unsigned long elapsed = (millis() - start) / 1000;
      Serial.printf("  [!] Motion #%d at %lus\n", detections, elapsed);
    }
    
    lastState = motion;
    delay(100);
    yield();
  }
  
  Serial.printf("\n  Result: %d motion events in 15s\n", detections);
  Serial.println(detections > 0 ? "  [OK] PIR working!" : "  [?] No motion. Check wiring or wait 60s warmup.");
  Serial.println();
  printMenu();
}

// ============================================
// TEST 5: RFID RC522
// ============================================
void testRFID() {
  Serial.println("=== TEST: RFID RC522 ===");
  Serial.printf("  SS=D8  RST=D0\n");
  
  byte version = rfid.PCD_ReadRegister(rfid.VersionReg);
  Serial.printf("  Firmware: 0x%02X", version);
  
  if (version == 0x00 || version == 0xFF) {
    Serial.println(" [FAIL] Not detected! Check SPI wiring.");
    Serial.println();
    printMenu();
    return;
  }
  Serial.println(" [OK]");
  Serial.println("  Waiting 15s for card...");
  
  unsigned long start = millis();
  bool found = false;
  
  while (millis() - start < 15000) {
    if (rfid.PICC_IsNewCardPresent() && rfid.PICC_ReadCardSerial()) {
      found = true;
      
      Serial.print("  Card UID: ");
      for (byte i = 0; i < rfid.uid.size; i++) {
        if (rfid.uid.uidByte[i] < 0x10) Serial.print("0");
        Serial.print(rfid.uid.uidByte[i], HEX);
        if (i < rfid.uid.size - 1) Serial.print(":");
      }
      Serial.println();
      
      MFRC522::PICC_Type type = rfid.PICC_GetType(rfid.uid.sak);
      Serial.printf("  Type: %s\n", rfid.PICC_GetTypeName(type));
      Serial.println("  [OK] RFID working!");
      
      rfid.PICC_HaltA();
      rfid.PCD_StopCrypto1();
      break;
    }
    delay(100);
    yield();
  }
  
  if (!found) Serial.println("  [?] No card detected. Hold card closer.");
  Serial.println();
  printMenu();
}

// ============================================
// TEST 6: Servo
// ============================================
void testServo() {
  Serial.println("=== TEST: Servo Motor ===");
  Serial.printf("  Pin: D1 (GPIO%d)\n", PIN_SERVO);
  
  gateServo.attach(PIN_SERVO);
  delay(200);
  
  Serial.println("  -> 0 deg (closed)");
  gateServo.write(0);
  delay(1000);
  
  Serial.println("  -> 45 deg");
  gateServo.write(45);
  delay(1000);
  
  Serial.println("  -> 90 deg (open)");
  gateServo.write(90);
  delay(1000);
  
  Serial.println("  -> 0 deg (closed)");
  gateServo.write(0);
  delay(1000);
  
  gateServo.detach();
  
  Serial.println("  [OK] Servo test done.");
  Serial.println();
  printMenu();
}

// ============================================
// TEST 7: Relay
// ============================================
void testRelay() {
  Serial.println("=== TEST: Relay Module ===");
  Serial.printf("  Pin: D4 (GPIO%d) - Active LOW\n", PIN_RELAY1);
  
  Serial.println("  ON...");
  digitalWrite(PIN_RELAY1, LOW);
  delay(2000);
  
  Serial.println("  OFF...");
  digitalWrite(PIN_RELAY1, HIGH);
  delay(1000);
  
  Serial.println("  Toggle 3x...");
  for (int i = 0; i < 3; i++) {
    digitalWrite(PIN_RELAY1, LOW);
    delay(500);
    digitalWrite(PIN_RELAY1, HIGH);
    delay(500);
  }
  
  Serial.println("  [OK] Relay test done. Did you hear clicking?");
  Serial.println();
  printMenu();
}

// ============================================
// TEST 8: ALL
// ============================================
void testAll() {
  Serial.println("========================================");
  Serial.println("  RUNNING ALL TESTS");
  Serial.println("========================================\n");
  
  testWiFi(); delay(500);
  testMQTT(); delay(500);
  testDHT();  delay(500);
  testServo(); delay(500);
  testRelay(); delay(500);
  
  Serial.println("========================================");
  Serial.println("  AUTO TESTS DONE.");
  Serial.println("  Use 4 (PIR) and 5 (RFID) manually.");
  Serial.println("========================================\n");
  printMenu();
}

// ============================================
// TEST 9: Continuous Monitor
// ============================================
void continuousMode() {
  Serial.println("=== CONTINUOUS MONITOR ===");
  Serial.println("  Reading sensors every 3s.");
  Serial.println("  Type any character to stop.\n");
  
  // Flush any leftover serial data
  delay(200);
  while (Serial.available()) Serial.read();
  
  unsigned long lastRead = 0;
  
  while (true) {
    // Check if user wants to stop
    if (Serial.available()) {
      while (Serial.available()) Serial.read();
      break;
    }
    
    // Read sensors every 3 seconds
    if (millis() - lastRead >= 3000) {
      lastRead = millis();
      
      // DHT11
      float temp = dht.getTemperature();
      float humidity = dht.getHumidity();
      
      // PIR
      bool motion = digitalRead(PIN_PIR) == HIGH;
      
      // Print
      Serial.printf("[%lus] ", millis() / 1000);
      
      if (dht.getStatus() == DHTesp::ERROR_NONE) {
        Serial.printf("Temp=%.1fC Hum=%.1f%% ", temp, humidity);
      } else {
        Serial.printf("DHT=%s ", dht.getStatusString().c_str());
      }
      
      Serial.printf("PIR=%s ", motion ? "MOTION!" : "quiet");
      
      // RFID check (non-blocking)
      if (rfid.PICC_IsNewCardPresent() && rfid.PICC_ReadCardSerial()) {
        Serial.print("RFID=");
        for (byte i = 0; i < rfid.uid.size; i++) {
          if (rfid.uid.uidByte[i] < 0x10) Serial.print("0");
          Serial.print(rfid.uid.uidByte[i], HEX);
        }
        Serial.print(" ");
        rfid.PICC_HaltA();
        rfid.PCD_StopCrypto1();
      }
      
      Serial.println();
    }
    
    delay(50);
    yield();
  }
  
  Serial.println("\n  Monitor stopped.\n");
  printMenu();
}
