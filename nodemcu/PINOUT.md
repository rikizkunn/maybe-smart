# NodeMCU v3 (ESP8266) — Pin Mapping & Wiring Guide

## Board: NodeMCU v3 (ESP-12E / ESP8266)

---

## Pin Assignments

| NodeMCU Pin | GPIO | Component | Notes |
|-------------|------|-----------|-------|
| **D0** | GPIO16 | RFID RC522 — RST | Output only |
| **D1** | GPIO5 | Servo Motor — Signal | PWM output |
| **D2** | GPIO4 | PIR Sensor — OUT | Digital input |
| **D3** | GPIO0 | DHT11 — DATA | On-board 10k pull-up (no ext resistor needed) |
| **D4** | GPIO2 | Relay 1 — Lamp | Active-LOW; init HIGH for safe boot |
| **D5** | GPIO14 | RFID RC522 — SCK | SPI CLK (hardware) |
| **D6** | GPIO12 | RFID RC522 — MISO | SPI MISO (hardware) |
| **D7** | GPIO13 | RFID RC522 — MOSI | SPI MOSI (hardware) |
| **D8** | GPIO15 | RFID RC522 — SDA/SS | **Add 10k pull-down to GND!** |
| **3V3** | — | DHT11 VCC, RFID VCC, PIR VCC | |
| **GND** | — | All GND | |
| **VIN (5V)** | — | Relay VCC, Servo VCC | Use external PSU for large servos |

---

## Boot-Critical Pin Notes

| Pin | Boot requirement | Our usage | Safe? |
|-----|-----------------|-----------|-------|
| D3 (GPIO0) | Must be HIGH | DHT11 — on-board 10k pull-up keeps it HIGH | Yes |
| D4 (GPIO2) | Must be HIGH | Relay init HIGH (relay OFF) | Yes |
| D8 (GPIO15) | Must be LOW | RFID SS — **add 10k pull-down to GND** | Yes with pull-down |

> Without the D8 pull-down resistor, the ESP8266 may fail to boot when
> the RFID board is connected because GPIO15 floats HIGH.

---

## Component Wiring

### 1. DHT11 Temperature/Humidity Sensor
```
DHT11 VCC  → 3V3
DHT11 GND  → GND
DHT11 DATA → D3 (GPIO0)
```
- D3 has a **built-in 10k pull-up** on NodeMCU — no external resistor needed
- Library: **DHTesp** ("DHT sensor library for ESPx" in Arduino Library Manager)

### 2. PIR Sensor (HC-SR501)
```
PIR VCC → 3V3 (or VIN for 5V models)
PIR GND → GND
PIR OUT → D2 (GPIO4)
```
- Set jumper to **H** (repeatable trigger mode)
- 60-second warmup time after power on

### 3. RFID RC522 (SPI)
```
RC522 3.3V → 3V3       !! NEVER 5V !!
RC522 GND  → GND
RC522 RST  → D0 (GPIO16)
RC522 SDA  → D8 (GPIO15)  + 10k pull-down to GND
RC522 MOSI → D7 (GPIO13)
RC522 MISO → D6 (GPIO12)
RC522 SCK  → D5 (GPIO14)
RC522 IRQ  → Not connected
```

### 4. Servo Motor (SG90 / MG996R)
```
Servo VCC    → VIN (5V)   !! External PSU for MG996R !!
Servo GND    → GND
Servo Signal → D1 (GPIO5)
```

### 5. Relay Module (1-Channel, Active LOW)
```
Relay VCC → VIN (5V)
Relay GND → GND
Relay IN1 → D4 (GPIO2)
```

---

## Power Notes

- NodeMCU runs on **3.3V logic** — never connect 5V signals to GPIO
- RFID RC522 **must** use 3.3V
- Servo + Relay need **5V** from VIN or external supply
- For stable operation: **external 5V 2A power supply** recommended

---

## Schematic (ASCII)

```
                    NodeMCU v3
                 ┌──────────────┐
      RFID RST──│D0          3V│──DHT VCC, RFID VCC, PIR VCC
  Servo Signal──│D1         GND│──All GND
     PIR OUT────│D2         VIN│──Relay VCC, Servo VCC
   DHT11 DATA───│D3          D8│──RFID SDA (+10k to GND)
   Relay IN1────│D4          D7│──RFID MOSI
    RFID SCK────│D5          D6│──RFID MISO
                └──────────────┘
```

---

## Required External Resistors

| Resistor | From | To | Purpose |
|----------|------|----|---------|
| 10kΩ pull-down | D8 (GPIO15) | GND | Reliable boot with RFID connected |

DHT11 on D3 does **NOT** need an external pull-up (NodeMCU has one built in).
