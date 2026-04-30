/*
 * ============================================
 * Smart Home IoT — Component Debug & Test
 * ============================================
 *
 * Board: NodeMCU v3 (ESP8266)
 * Serial Monitor: 115200 baud
 *
 * Commands:
 *   0 = Configure MQTT broker IP
 *   1 = Test WiFi        2 = Test MQTT
 *   3 = Test DHT11       4 = Test PIR (15s)
 *   5 = Test RFID (15s)  6 = Test Servo
 *   7 = Test Relay       8 = Test ALL
 *   9 = Continuous monitor (any key to stop)
 *
 * Pin changes vs original:
 *   DHT11 moved D5 → D3 (GPIO0)
 *   D5/GPIO14 is now dedicated SPI CLK for RFID
 *   Pull-down 10kΩ on D8/GPIO15 recommended (see note below)
 */

#include <ESP8266WiFi.h>
#include <PubSubClient.h>
#include <EEPROM.h>
#include "DHTesp.h"
#include <SPI.h>
#include <MFRC522.h>
#include <Servo.h>

// ============================================
// CONFIGURATION
// ============================================
const char* WIFI_SSID     = "Icha_Iba";
const char* WIFI_PASSWORD = "moody123";
const char* MQTT_BROKER   = "192.168.1.100";  // default if EEPROM is empty
const int   MQTT_PORT     = 1883;
const char* MQTT_USER     = "";
const char* MQTT_PASS     = "";
const char* DEVICE_ID     = "nodemcu-debug";

// ============================================
// EEPROM layout
// ============================================
#define EEPROM_SIZE       64
#define EEPROM_MAGIC_ADDR 0   // 1 byte magic number to detect valid data
#define EEPROM_IP_ADDR    1   // up to 16 bytes for the IP string (null-terminated)
#define EEPROM_MAGIC_VAL  0xA5

char mqttBrokerIP[16];  // active broker IP, loaded at boot

// ============================================
// PIN DEFINITIONS
// ============================================
// NOTE: D8/GPIO15 (RFID SS) must be LOW at boot.
//       Add a 10kΩ pull-down resistor from D8 to GND so the
//       ESP8266 boots reliably even with the RFID board connected.
#define PIN_PIR       D2   // GPIO4  — digital input, no conflicts
#define PIN_DHT       D3   // GPIO0  — moved from D5; free 1-wire pin
                           //          (D3 has an on-board 10kΩ pull-up — perfect for DHT11)
#define PIN_RELAY1    D4   // GPIO2  — active-LOW; init HIGH so boot is safe
#define PIN_SERVO     D1   // GPIO5  — software PWM, no conflicts
#define PIN_RFID_RST  D0   // GPIO16 — output only; no IRQ/PWM needed
#define PIN_RFID_SS   D8   // GPIO15 — SPI CS; add 10kΩ pull-down to GND!
// SPI bus (used by RFID only now that DHT11 moved off D5):
//   CLK  = D5 / GPIO14
//   MISO = D6 / GPIO12
//   MOSI = D7 / GPIO13

// ============================================
// COMPONENT INSTANCES
// ============================================
DHTesp dht;
MFRC522 rfid(PIN_RFID_SS, PIN_RFID_RST);
Servo gateServo;
WiFiClient espClient;
PubSubClient mqttClient(espClient);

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
    Serial.printf("  Loaded broker IP from EEPROM: %s\n", mqttBrokerIP);
  } else {
    strncpy(mqttBrokerIP, MQTT_BROKER, 15);
    mqttBrokerIP[15] = '\0';
    Serial.printf("  No saved IP found. Using default: %s\n", mqttBrokerIP);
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

// ============================================
// IP validation
// ============================================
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
// Helper: read one valid command char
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
  Serial.println("============================================");
  Serial.println();

  loadBrokerIP();  // load saved IP before configuring MQTT

  pinMode(PIN_PIR, INPUT);
  pinMode(PIN_RELAY1, OUTPUT);
  digitalWrite(PIN_RELAY1, HIGH);  // relay off; keeps GPIO2 HIGH at boot

  dht.setup(PIN_DHT, DHTesp::DHT11);  // now on D3/GPIO0

  SPI.begin();
  rfid.PCD_Init();

  mqttClient.setServer(mqttBrokerIP, MQTT_PORT);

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
      case '0': configureMQTT(); break;
      case '1': testWiFi();      break;
      case '2': testMQTT();      break;
      case '3': testDHT();       break;
      case '4': testPIR();       break;
      case '5': testRFID();      break;
      case '6': testServo();     break;
      case '7': testRelay();     break;
      case '8': testAll();       break;
      case '9': continuousMode(); break;
      default:
        Serial.print("[!] Unknown command: '");
        Serial.print(cmd);
        Serial.println("'");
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
  Serial.printf("  Current MQTT broker: %s:%d\n", mqttBrokerIP, MQTT_PORT);
  Serial.println("--------------------------------------------");
  Serial.println("  0 = Config MQTT broker IP");
  Serial.println("  1 = WiFi    2 = MQTT     3 = DHT11");
  Serial.println("  4 = PIR     5 = RFID     6 = Servo");
  Serial.println("  7 = Relay   8 = ALL      9 = Monitor");
  Serial.println("--------------------------------------------");
}

// ============================================
// COMMAND 0: Configure MQTT broker IP
// ============================================
void configureMQTT() {
  Serial.println("=== CONFIG: MQTT Broker IP ===");
  Serial.printf("  Current: %s\n", mqttBrokerIP);
  Serial.println("  Enter new broker IP and press Enter:");
  Serial.println("  (e.g. 192.168.1.50)");
  Serial.println();

  delay(200);
  while (Serial.available()) Serial.read();

  char inputBuf[32] = {0};
  int idx = 0;
  unsigned long start = millis();

  while (millis() - start < 30000) {
    if (Serial.available()) {
      char c = Serial.read();
      if (c == '\n' || c == '\r') {
        if (idx > 0) break;
      } else if (idx < 31) {
        inputBuf[idx++] = c;
        Serial.print(c);  // echo back
      }
    }
    yield();
  }
  inputBuf[idx] = '\0';
  Serial.println();

  if (idx == 0) {
    Serial.println("  [!] No input received. Keeping current IP.");
    Serial.println();
    printMenu();
    return;
  }

  if (!isValidIP(inputBuf)) {
    Serial.printf("  [FAIL] '%s' is not a valid IPv4 address.\n", inputBuf);
    Serial.println("  Format: A.B.C.D  where each part is 0-255");
    Serial.println();
    printMenu();
    return;
  }

  strncpy(mqttBrokerIP, inputBuf, 15);
  mqttBrokerIP[15] = '\0';
  saveBrokerIP(mqttBrokerIP);
  mqttClient.setServer(mqttBrokerIP, MQTT_PORT);

  Serial.printf("  [OK] Broker IP updated to: %s\n", mqttBrokerIP);
  Serial.println("  Saved to EEPROM - survives reboot.");
  Serial.println("  Run test 2 (MQTT) to verify the connection.");
  Serial.println();
  printMenu();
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
    Serial.printf("  IP:   %s\n", WiFi.localIP().toString().c_str());
    Serial.printf("  RSSI: %d dBm\n", WiFi.RSSI());
    Serial.printf("  MAC:  %s\n", WiFi.macAddress().c_str());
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
  // FIX: was logging const MQTT_BROKER instead of the active mqttBrokerIP
  Serial.printf("  Broker: %s:%d\n", mqttBrokerIP, MQTT_PORT);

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
    Serial.printf("  Publish:   %s\n", pubOk ? "[OK]" : "[FAIL]");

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
  Serial.printf("  Pin: D3 (GPIO0)\n");  // updated pin reference
  Serial.printf("  Min sample interval: %dms\n", dht.getMinimumSamplingPeriod());
  Serial.println();

  Serial.println("  Wiring:");
  Serial.println("    VCC  -> 3.3V");
  Serial.println("    DATA -> D3 (GPIO0)  [on-board 10k pull-up present]");
  Serial.println("    GND  -> GND");
  Serial.println("    No external pull-up resistor needed on NodeMCU D3.");
  Serial.println();

  int success = 0;
  int fail = 0;

  for (int i = 1; i <= 5; i++) {
    delay(dht.getMinimumSamplingPeriod() + 100);

    float temp     = dht.getTemperature();
    float humidity = dht.getHumidity();
    const char* status = dht.getStatusString();

    if (dht.getStatus() == DHTesp::ERROR_NONE) {
      success++;
      float heatIndex = dht.computeHeatIndex(temp, humidity, false);
      Serial.printf("  Reading %d: [OK] Temp=%.1fC  Hum=%.1f%%  HeatIdx=%.1fC\n",
                    i, temp, humidity, heatIndex);
    } else {
      fail++;
      Serial.printf("  Reading %d: [FAIL] Status: %s\n", i, status);
    }
  }

  Serial.println();
  Serial.printf("  Result: %d OK, %d FAIL out of 5\n", success, fail);

  if (fail == 5) {
    Serial.println();
    Serial.println("  ALL readings failed! Try:");
    Serial.println("  1) Check wiring (VCC=3.3V, DATA=D3, GND=GND)");
    Serial.println("  2) D3 already has pull-up — no external resistor needed");
    Serial.println("  3) Make sure it's DHT11, not DHT22");
    Serial.println("  4) Try a different DHT11 module");
  }

  Serial.println();
  printMenu();
}

// ============================================
// TEST 4: PIR Motion
// ============================================
void testPIR() {
  Serial.println("=== TEST: PIR Sensor ===");
  Serial.printf("  Pin: D2 (GPIO4)\n");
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
  Serial.println("  SPI pins: CLK=D5  MISO=D6  MOSI=D7  SS=D8  RST=D0");
  Serial.println("  REMINDER: 10k pull-down on D8 (GPIO15) to GND recommended.");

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
  Serial.printf("  Pin: D1 (GPIO5)\n");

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
  Serial.printf("  Pin: D4 (GPIO2) - Active LOW\n");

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

  testWiFi();  delay(500);
  testMQTT();  delay(500);
  testDHT();   delay(500);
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

  delay(200);
  while (Serial.available()) Serial.read();

  unsigned long lastRead = 0;

  while (true) {
    if (Serial.available()) {
      while (Serial.available()) Serial.read();
      break;
    }

    if (millis() - lastRead >= 3000) {
      lastRead = millis();

      float temp     = dht.getTemperature();
      float humidity = dht.getHumidity();
      bool  motion   = digitalRead(PIN_PIR) == HIGH;

      Serial.printf("[%lus] ", millis() / 1000);

      if (dht.getStatus() == DHTesp::ERROR_NONE) {
        Serial.printf("Temp=%.1fC Hum=%.1f%% ", temp, humidity);
      }

      Serial.printf("PIR=%s ", motion ? "MOTION!" : "quiet");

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
