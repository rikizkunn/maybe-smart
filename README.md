# Smart Home IoT

A full-stack smart home monitoring and control system built with **Laravel 11**, **React (TypeScript)**, **MQTT**, and **NodeMCU (ESP8266)**.

## Features

- **Real-time sensor monitoring** — Temperature, humidity, motion detection via MQTT
- **Gate control** — Servo-based gate with RFID card access
- **Lamp control** — Relay-based lamp switching per room
- **IP Camera integration** — Snapshot capture on motion detection
- **Telegram notifications** — Instant alerts for motion events
- **Activity logging** — Full event history with filtering
- **Responsive dashboard** — React frontend with live data polling

## Architecture

```
┌─────────────┐     MQTT      ┌──────────────┐     API      ┌──────────────┐
│   NodeMCU   │──────────────>│   Mosquitto  │<────────────>│    Laravel   │
│  (ESP8266)  │<──────────────│  MQTT Broker │              │   Backend    │
│             │               └──────────────┘              │              │
│ - DHT11     │                                             │ - REST API   │
│ - PIR       │                                             │ - MQTT Client│
│ - RFID      │                                             │ - Queue Jobs │
│ - Servo     │                                             │ - Telegram   │
│ - Relay     │                                             └──────┬───────┘
└─────────────┘                                                    │
                                                                   │ HTTP
                                                              ┌────┴───────┐
                                                              │   React    │
                                                              │  Frontend  │
                                                              │            │
                                                              │ - Dashboard│
                                                              │ - Cameras  │
                                                              │ - Logs     │
                                                              │ - Settings │
                                                              └────────────┘
```

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Microcontroller | NodeMCU v3 (ESP8266) |
| Sensors | DHT11, PIR (HC-SR501), RFID RC522, Servo SG90, Relay |
| Message Broker | Mosquitto MQTT |
| Backend | Laravel 11 (PHP 8.2+) |
| Frontend | React 18 + TypeScript + Vite + TailwindCSS |
| Database | MySQL 8.0 |
| Notifications | Telegram Bot API |
| Icons | Lucide React |

---

## Prerequisites

Install the following before setup:

### 1. PHP 8.2+

**Windows (via Laragon — recommended):**
- Download [Laragon Full](https://laragon.org/download/) — includes PHP, MySQL, and Apache
- Or download PHP manually from [windows.php.net](https://windows.php.net/download/)

**Linux (Ubuntu/Debian):**
```bash
sudo apt update
sudo apt install php8.2 php8.2-cli php8.2-common php8.2-mysql php8.2-xml php8.2-curl php8.2-mbstring php8.2-zip php8.2-bcmath php8.2-gd
```

**macOS:**
```bash
brew install php
```

### 2. Composer (PHP package manager)

**Windows:**
- Download [Composer-Setup.exe](https://getcomposer.org/Composer-Setup.exe)

**Linux/macOS:**
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### 3. Node.js 18+ & npm

- Download from [nodejs.org](https://nodejs.org/) (LTS recommended)

### 4. MySQL 8.0

**Windows:** Included with Laragon, or download [MySQL Installer](https://dev.mysql.com/downloads/installer/)

**Linux:**
```bash
sudo apt install mysql-server
sudo mysql_secure_installation
```

### 5. Mosquitto MQTT Broker

**Windows:**
- Download from [mosquitto.org](https://mosquitto.org/download/)

**Linux:**
```bash
sudo apt install mosquitto mosquitto-clients
sudo systemctl enable mosquitto
sudo systemctl start mosquitto
```

**macOS:**
```bash
brew install mosquitto
brew services start mosquitto
```

### 6. Arduino IDE (for NodeMCU)

- Download from [arduino.cc](https://www.arduino.cc/en/software)
- Add ESP8266 board: File → Preferences → Additional Board Manager URLs:
  ```
  https://arduino.esp8266.com/stable/package_esp8266com_index.json
  ```
- Install board: Tools → Board Manager → search "ESP8266" → Install

**Required Arduino Libraries** (install via Library Manager):
- `PubSubClient` by Nick O'Leary
- `DHT sensor library for ESPx` by beegee_tokyo
- `MFRC522` by GithubCommunity
- `ArduinoJson` by Benoit Blanchon

---

## Quick Setup

### Option A: Automated (Windows PowerShell)

```powershell
# Clone the repository
git clone https://github.com/YOUR_USERNAME/smart-home-iot.git
cd smart-home-iot

# Run the setup script
.\setup.ps1
```

### Option B: Automated (Linux/macOS)

```bash
# Clone the repository
git clone https://github.com/YOUR_USERNAME/smart-home-iot.git
cd smart-home-iot

# Make executable and run
chmod +x setup.sh
./setup.sh
```

### Option C: Manual Setup

#### 1. Clone & configure environment

```bash
git clone https://github.com/YOUR_USERNAME/smart-home-iot.git
cd smart-home-iot
cp .env.example .env
```

#### 2. Edit `.env` — update these values:

```env
DB_DATABASE=smarthome_iot
DB_USERNAME=root
DB_PASSWORD=your_password

MQTT_HOST=127.0.0.1
MQTT_PORT=1883

TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_CHAT_ID=your_chat_id

OPENWEATHERMAP_API_KEY=your_api_key
```

#### 3. Create the database

```sql
CREATE DATABASE smarthome_iot;
```

#### 4. Install Laravel dependencies

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

#### 5. Install frontend dependencies

```bash
cd frontend
npm install
cd ..
```

#### 6. Verify routes work

```bash
php artisan route:list --path=api/v1
```

---

## Running the Application

You need **4 terminals** running simultaneously:

### Terminal 1: Laravel API Server
```bash
php artisan serve
```
→ Available at `http://localhost:8000`

### Terminal 2: MQTT Listener
```bash
php artisan mqtt:listen
```
→ Bridges MQTT broker ↔ Laravel (processes sensor data)

### Terminal 3: Queue Worker
```bash
php artisan queue:work --queue=detections,notifications,default
```
→ Processes background jobs (camera capture, Telegram notifications)

### Terminal 4: React Frontend
```bash
cd frontend
npm run dev
```
→ Available at `http://localhost:3000`

### Or use the start script:

**Windows:**
```powershell
.\start.ps1
```

**Linux/macOS:**
```bash
./start.sh
```

---

## Default Login

| Field | Value |
|-------|-------|
| Email | `admin@smarthome.local` |
| Password | `password` |

---

## NodeMCU Setup

### Pin Wiring

| NodeMCU Pin | GPIO | Component |
|-------------|------|-----------|
| D0 | GPIO16 | RFID RC522 — RST |
| D1 | GPIO5 | Servo Motor — Signal |
| D2 | GPIO4 | PIR Sensor — OUT |
| D4 | GPIO2 | Relay — Lamp |
| D5 | GPIO14 | DHT11 — DATA |
| D6 | GPIO12 | RFID — MISO |
| D7 | GPIO13 | RFID — MOSI |
| D8 | GPIO15 | RFID — SDA/SS |

> See `nodemcu/PINOUT.md` for detailed wiring diagrams.

### Firmware Files

| File | Purpose |
|------|---------|
| `nodemcu/smart_home_main/` | Production firmware (all sensors + MQTT) |
| `nodemcu/debug_test/` | Component test suite (test each sensor individually) |
| `nodemcu/mqtt_simulator/` | MQTT simulator (sends fake data, no sensors needed) |

### Flashing

1. Open the `.ino` file in Arduino IDE
2. Set Board: `NodeMCU 1.0 (ESP-12E Module)`
3. Set Port: your COM port
4. Update WiFi and MQTT credentials in the sketch
5. Upload

---

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/auth/login` | Login |
| POST | `/api/v1/auth/logout` | Logout |
| GET | `/api/v1/auth/me` | Current user |
| GET | `/api/v1/dashboard` | Dashboard stats |
| GET | `/api/v1/kamera` | List cameras |
| POST | `/api/v1/kamera` | Create camera |
| GET | `/api/v1/gate/status` | Gate status |
| POST | `/api/v1/gate/open` | Open gate |
| POST | `/api/v1/gate/close` | Close gate |
| POST | `/api/v1/lamp/toggle` | Toggle lamp |
| GET | `/api/v1/deteksi` | List detections |
| GET | `/api/v1/log-aktivitas` | Activity logs |
| GET | `/api/v1/konfigurasi` | Get config |
| PUT | `/api/v1/konfigurasi` | Update config |
| GET | `/api/v1/weather` | Weather data |

All endpoints (except login) require `Authorization: Bearer {token}` header.

---

## MQTT Topics

| Topic | Direction | Payload |
|-------|-----------|---------|
| `home/temp` | NodeMCU → Server | `{"temp":25.5,"humidity":60}` |
| `home/pir` | NodeMCU → Server | `{"kamera_id":1,"lokasi":"Front Door"}` |
| `home/gate/rfid` | NodeMCU → Server | `{"card_id":"AB:CD:EF:01"}` |
| `home/gate/status` | NodeMCU → Server | `{"status":"open"}` |
| `home/gate/set` | Server → NodeMCU | `{"action":"open"}` |
| `home/lamp/+/status` | NodeMCU → Server | `{"state":"on"}` |
| `home/lamp/+/set` | Server → NodeMCU | `{"state":"on","room":"living_room"}` |
| `home/device/+/heartbeat` | NodeMCU → Server | `{"device_id":1}` |

---

## Troubleshooting

### DHT11 not reading
- Use **D5 (GPIO14)** pin, avoid D3 (GPIO0/FLASH pin)
- Use `DHTesp` library, not Adafruit DHT
- Add 10kΩ pull-up resistor between DATA and VCC (if using 4-pin sensor)
- 3-pin modules have built-in pull-up

### MQTT connection failed
- Check Mosquitto is running: `mosquitto -v`
- Verify broker IP matches your PC's local IP
- Check firewall allows port 1883

### "Route not found" errors
- Ensure `api:` is registered in `bootstrap/app.php`
- Run `php artisan route:clear && php artisan route:list`

### "personal_access_tokens table not found"
- Run `php artisan vendor:publish --tag=sanctum-migrations`
- Run `php artisan migrate`

---

## Project Structure

```
smart-home-iot/
├── app/
│   ├── Console/Commands/     # mqtt:listen command
│   ├── Enums/                # StatusKamera, JenisDeteksi, etc.
│   ├── Events/               # WebSocket broadcast events
│   ├── Http/
│   │   ├── Controllers/Api/  # REST API controllers
│   │   ├── Requests/         # Form validation
│   │   └── Resources/        # API response transformers
│   ├── Jobs/                 # Queue jobs (motion, telegram)
│   ├── Models/               # Eloquent models
│   └── Services/             # MQTT, Camera, Telegram services
├── config/
│   ├── mqtt.php              # MQTT broker configuration
│   └── telegram.php          # Telegram bot configuration
├── database/
│   ├── migrations/           # Database schema
│   └── seeders/              # Demo data seeder
├── frontend/                 # React + Vite + TypeScript
│   ├── src/
│   │   ├── api/              # Axios API modules
│   │   ├── components/       # Reusable UI components
│   │   ├── hooks/            # Custom React hooks
│   │   ├── pages/            # Page components
│   │   ├── stores/           # Zustand state stores
│   │   └── types/            # TypeScript interfaces
│   ├── package.json
│   └── tailwind.config.js
├── nodemcu/
│   ├── smart_home_main/      # Production firmware
│   ├── debug_test/           # Component test suite
│   ├── mqtt_simulator/       # MQTT data simulator
│   └── PINOUT.md             # Wiring guide
├── routes/api.php            # API route definitions
├── .env.example              # Environment template
├── setup.ps1                 # Windows setup script
├── setup.sh                  # Linux/macOS setup script
├── start.ps1                 # Windows start script
└── start.sh                  # Linux/macOS start script
```

---

## License

MIT
