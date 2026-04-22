# NodeMCU v3 (ESP8266) — Pin Mapping & Wiring Guide

## Board: NodeMCU v3 (ESP-12E / ESP8266)

---

## Pin Assignments

| NodeMCU Pin | GPIO | Component | Wire Color (suggested) |
|-------------|------|-----------|----------------------|
| **D0** | GPIO16 | RFID RC522 — RST | Orange |
| **D1** | GPIO5 | Servo Motor — Signal (Gate) | Yellow |
| **D2** | GPIO4 | PIR Sensor — OUT | Green |
| **D4** | GPIO2 | Relay 1 — Living Room Lamp | Blue |
| **D5** | GPIO14 | DHT11 — DATA | White |
| **D6** | GPIO12 | RFID RC522 — MISO | Yellow |
| **D7** | GPIO13 | RFID RC522 — MOSI | Green |
| **D8** | GPIO15 | RFID RC522 — SDA/SS | Purple |
| **3V3** | — | DHT11 VCC, RFID VCC, PIR VCC | Red |
| **GND** | — | All GND | Black |
| **VIN (5V)** | — | Relay VCC, Servo VCC | Red |

> **Note:** D3 (GPIO0) is the FLASH button pin — avoided for DHT because it has
> boot-time behavior that causes timing issues with the DHT protocol.
> D5 is shared with RFID SCK on some wiring guides, but since we use
> the hardware SPI pins (D5=SCK, D6=MISO, D7=MOSI), DHT11 goes on D5
> and RFID SCK uses the default SPI SCK which is also D5.

> **IMPORTANT:** RFID RC522 uses hardware SPI. The SPI pins (SCK=D5, MISO=D6,
> MOSI=D7) are fixed by the ESP8266 hardware. Since DHT11 now uses D5,
> there is a conflict. To resolve this, you have two options:
>
> **Option A (recommended):** Move DHT11 to a different free pin like **D3** if
> you add a 10k pull-up resistor, or use **A0** (analog pin, requires different library).
>
> **Option B:** The SPI SCK on D5 is a clock line — DHT11 may coexist if the
> SPI bus is not active during DHT reads (works in practice since RFID reads
> and DHT reads don't happen simultaneously).

---

## Conflict-Free Pin Assignment (REVISED)

If RFID + DHT11 both need to work, use this assignment:

| NodeMCU Pin | GPIO | Component |
|-------------|------|-----------|
| **D0** | GPIO16 | RFID RC522 — RST |
| **D1** | GPIO5 | Servo Motor — Signal |
| **D2** | GPIO4 | PIR Sensor — OUT |
| **D3** | GPIO0 | DHT11 — DATA (with 10k pull-up to 3.3V) |
| **D4** | GPIO2 | Relay 1 — Lamp |
| **D5** | GPIO14 | RFID RC522 — SCK (SPI) |
| **D6** | GPIO12 | RFID RC522 — MISO (SPI) |
| **D7** | GPIO13 | RFID RC522 — MOSI (SPI) |
| **D8** | GPIO15 | RFID RC522 — SDA/SS |

> Use `DHTesp` library — it handles GPIO0 (D3) better than Adafruit DHT.
> The 10k pull-up resistor is REQUIRED for D3.

---

## Component Wiring Details

### 1. PIR Sensor (HC-SR501)
```
PIR VCC  → NodeMCU 3V3 (or VIN for 5V models)
PIR GND  → NodeMCU GND
PIR OUT  → NodeMCU D2 (GPIO4)
```
- Adjust sensitivity and delay potentiometers on the PIR module
- Set jumper to **H** (repeatable trigger mode)

### 2. DHT11 Temperature/Humidity Sensor
```
DHT11 VCC  → NodeMCU 3V3
DHT11 GND  → NodeMCU GND
DHT11 DATA → NodeMCU D5 (GPIO14)
```
- **10kΩ pull-up resistor** between DATA and VCC is REQUIRED for
  the raw 4-pin sensor. 3-pin breakout modules have it built in.
- If you also use RFID, move DHT to D3 with pull-up (see table above)
- Library: **DHTesp** (search "DHT sensor library for ESPx" in Arduino Library Manager)

### 3. RFID RC522 Reader (SPI)
```
RC522 3.3V → NodeMCU 3V3  !! DO NOT use 5V!
RC522 GND  → NodeMCU GND
RC522 RST  → NodeMCU D0 (GPIO16)
RC522 SDA  → NodeMCU D8 (GPIO15)
RC522 MOSI → NodeMCU D7 (GPIO13)
RC522 MISO → NodeMCU D6 (GPIO12)
RC522 SCK  → NodeMCU D5 (GPIO14)
RC522 IRQ  → Not connected
```

### 4. Servo Motor (SG90 / MG996R for Gate)
```
Servo VCC    → NodeMCU VIN (5V)  !! Use external 5V for large servos
Servo GND    → NodeMCU GND
Servo Signal → NodeMCU D1 (GPIO5)
```

### 5. Relay Module (1-Channel, Active LOW)
```
Relay VCC → NodeMCU VIN (5V)
Relay GND → NodeMCU GND
Relay IN1 → NodeMCU D4 (GPIO2) — Living Room
```

---

## Power Notes
- NodeMCU runs on **3.3V logic** — never connect 5V signals directly to GPIO
- RFID RC522 **must** use 3.3V VCC
- Servo and Relay need **5V** from VIN or external supply
- For stable operation with servo + relay: use **external 5V 2A power supply**

---

## Schematic (ASCII)

```
                    NodeMCU v3
                 ┌──────────────┐
      RFID RST──│D0          3V│──DHT VCC, RFID VCC, PIR VCC
  Servo Signal──│D1          GND│──All GND
     PIR OUT────│D2          VIN│──Relay VCC, Servo VCC
  (DHT11 alt)───│D3           D8│──RFID SDA
   Relay IN1────│D4           D7│──RFID MOSI
 DHT11 DATA ────│D5           D6│──RFID MISO
   (RFID SCK)   └──────────────┘
```
