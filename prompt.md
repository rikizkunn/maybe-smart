=====START OF MODELS PROMPT=====
You are a senior Laravel developer. Generate all Eloquent models for this Smart Home IoT system.

=== RULES ===
- Laravel 11 model syntax, strict_types=1
- All fillable arrays must be complete
- All relationships must be defined (hasMany, belongsTo, etc.)
- Use proper casts array for dates, enums, JSON fields
- Add query scopes for common filters
- Add PHPDoc @property annotations for IDE support
- Output full file path before each model

=== MODELS TO GENERATE ===

1. app/Models/User.php
   - fillable: name, email, password, telegram_chat_id
   - relationships: hasMany(Kamera), hasMany(Notifikasi), hasMany(LogAktivitas)
   - method: sendTelegramNotification(string $message)

2. app/Models/Kamera.php
   - fillable: nama_kamera, lokasi, ip_address, stream_url, status, user_id
   - casts: status as enum KameraStatus
   - relationships: belongsTo(User), hasMany(Rekaman), hasMany(Deteksi)
   - scopes: scopeAktif, scopeByLokasi(string $lokasi)

3. app/Models/Rekaman.php
   - fillable: kamera_id, waktu_mulai, waktu_selesai, file_path, ukuran_file
   - casts: waktu_mulai datetime, waktu_selesai datetime
   - relationships: belongsTo(Kamera)
   - accessor: getDurasiAttribute() — returns human-readable duration

4. app/Models/Deteksi.php
   - fillable: kamera_id, waktu_deteksi, jenis_deteksi, gambar, konfiden
   - casts: waktu_deteksi datetime, jenis_deteksi enum DeteksiJenis
   - relationships: belongsTo(Kamera), hasMany(Notifikasi)
   - scope: scopeGerakan(), scopeToday()
   - accessor: getGambarUrlAttribute() — returns full storage URL

5. app/Models/Notifikasi.php
   - fillable: user_id, deteksi_id, waktu_kirim, status, channel, pesan
   - casts: waktu_kirim datetime, status enum NotifikasiStatus
   - relationships: belongsTo(User), belongsTo(Deteksi)
   - scopes: scopePending(), scopeSent(), scopeFailed()

6. app/Models/LogAktivitas.php
   - fillable: user_id, jenis, deskripsi, metadata
   - casts: metadata array, jenis enum LogJenis
   - relationships: belongsTo(User)
   - static method: record(string $jenis, string $deskripsi, array $metadata = [], ?int $userId = null)

7. app/Models/Perangkat.php
   - fillable: nama, tipe, lokasi, status, last_seen, metadata
   - casts: last_seen datetime, metadata array
   - scopes: scopeOnline(), scopeByTipe(string $tipe)
   - method: markOnline(), markOffline()

8. app/Models/Konfigurasi.php
   - fillable: key, value, tipe, deskripsi
   - static method: get(string $key, mixed $default = null): mixed
   - static method: set(string $key, mixed $value): void
   - Cast value based on tipe field automatically

Also generate PHP Enums in app/Enums/:
- KameraStatus: Aktif, Nonaktif, Error
- DeteksiJenis: Gerakan, Wajah, Objek
- NotifikasiStatus: Pending, Sent, Failed
- LogJenis: GateOpen, GateClose, LampOn, LampOff, RfidScan, Motion, System
- PerangkatStatus: Online, Offline, Error

====END OF MODELS PROMPT=====



=====START OF CONTROLLERS PROMPT=====
You are a senior Laravel developer. Generate all API controllers for this Smart Home IoT system.

=== RULES ===
- Laravel 11 controller syntax, strict_types=1
- Use constructor injection for services
- Return JsonResponse with consistent format: {success, data, message, meta}
- Use FormRequest classes for validation
- Use API Resources for response transformation
- Handle exceptions with proper HTTP status codes
- Add PHPDoc on all public methods
- Output full file path before each controller

=== HELPER RESPONSE TRAIT ===
First generate: app/Traits/ApiResponseTrait.php
Methods: success($data, $message, $code), error($message, $errors, $code), paginated($resource)

=== CONTROLLERS TO GENERATE ===

1. app/Http/Controllers/Api/V1/AuthController.php
   - login(LoginRequest): validate, attempt auth, return Sanctum token + UserResource
   - logout(): revoke current token
   - me(): return current user

2. app/Http/Controllers/Api/V1/DashboardController.php
   - index(): return {
       temperature: latest DHT reading from konfigurasi cache,
       humidity: latest humidity,
       gate_status: from konfigurasi,
       lamps: array of room => status from konfigurasi,
       motion_today: count of today's deteksi,
       events_today: count of today's log_aktivitas,
       recent_logs: last 10 LogAktivitas with LogAktivitasResource,
       devices_online: count of online perangkat,
       cameras: all KameraResource
     }

3. app/Http/Controllers/Api/V1/KameraController.php
   - Full CRUD (index, store, show, update, destroy)
   - toggleStatus(Kamera): toggle aktif/nonaktif
   - Extra: getStream(Kamera): return stream_url

4. app/Http/Controllers/Api/V1/DeteksiController.php
   - index(): paginated, filter by kamera_id, jenis_deteksi, date_from, date_to
   - show(Deteksi): with related kamera
   - destroy(Deteksi): delete with image file cleanup

5. app/Http/Controllers/Api/V1/LogAktivitasController.php
   - index(): paginated, filter by jenis, date_from, date_to, per_page

6. app/Http/Controllers/Api/V1/GateController.php
   - status(): get gate status from konfigurasi
   - open(GateActionRequest): publish to MQTT home/gate/set {open:true}, log activity, broadcast event
   - close(GateActionRequest): publish to MQTT home/gate/set {open:false}, log activity, broadcast event

7. app/Http/Controllers/Api/V1/LampController.php
   - index(): get all lamps status from konfigurasi
   - toggle(LampToggleRequest): room param, publish to MQTT home/lamp/{room}/set, log activity, broadcast event

8. app/Http/Controllers/Api/V1/NotifikasiController.php
   - index(): paginated, filter by status
   - markRead(Notifikasi): update status
   - destroyAll(): delete all for current user

9. app/Http/Controllers/Api/V1/KonfigurasiController.php
   - index(): return all config as key=>value map
   - bulkUpdate(UpdateKonfigurasiRequest): update multiple keys at once

10. app/Http/Controllers/Api/V1/WeatherController.php
    - index(): fetch OpenWeatherMap for Purwakarta (city_id: 1625822), cache 10 minutes, return simplified {temp, feels_like, humidity, description, icon, wind_speed}

Also generate routes/api.php with all routes under prefix api/v1, auth:sanctum middleware, and rate limiting.
====END OF MODELS PROMPT=====





=====START OF MQTT SERVICE PROMPT=====
You are a senior Laravel developer. Generate the complete MQTT integration for this Smart Home IoT system.

=== PACKAGE ===
Use: php-mqtt/client (composer require php-mqtt/client)

=== FILES TO GENERATE ===

1. app/Services/MqttService.php
   Full service class with:
   - __construct: reads config from env/konfigurasi table
   - connect(): establish connection to broker with reconnect logic
   - disconnect()
   - publish(string $topic, string $payload, int $qos = 0): bool
   - subscribe(string $topic, callable $callback): void
   - publishGateCommand(bool $open): void — publishes to home/gate/set
   - publishLampCommand(string $room, bool $on): void — publishes to home/lamp/{room}/set
   - All methods throw MqttConnectionException on failure

2. app/Console/Commands/MqttListenCommand.php
   Artisan command: php artisan mqtt:listen
   - Connects to broker
   - Subscribes to ALL topics:
     * home/pir → calls handlePir(payload)
     * home/temp → calls handleTemp(payload)
     * home/gate/rfid → calls handleRfid(payload)
     * home/gate/status → calls handleGateStatus(payload)
     * home/lamp/+/status → calls handleLampStatus(topic, payload)
     * home/device/+/heartbeat → calls handleHeartbeat(topic, payload)
   - Loops forever, reconnects on disconnect
   - Logs all received messages via Log facade
   - Graceful shutdown on SIGTERM

   Handler methods:
   - handlePir(array $payload): Creates Deteksi record, dispatches MotionDetectedJob, broadcasts MotionDetected event
   - handleTemp(array $payload): Updates konfigurasi for temp/humidity cache, broadcasts TemperatureUpdated event
   - handleRfid(array $payload): Checks card_id, logs to log_aktivitas, broadcasts GateStatusChanged
   - handleGateStatus(array $payload): Updates konfigurasi gate_status, broadcasts GateStatusChanged
   - handleLampStatus(string $topic, array $payload): Parses room from topic, updates konfigurasi, logs, broadcasts LampStatusChanged
   - handleHeartbeat(string $topic, array $payload): Updates perangkat.last_seen and status to online

3. app/Jobs/MotionDetectedJob.php
   Queue job (queue: detections):
   - Receives Deteksi model
   - Calls CameraService::triggerCapture(kamera)
   - Saves returned image to deteksi.gambar
   - Creates Notifikasi record
   - Dispatches SendTelegramNotificationJob

4. app/Events/TemperatureUpdated.php — broadcast on channel: smarthome, event: temperature.updated, data: {temp, humidity, timestamp}
5. app/Events/MotionDetected.php — broadcast on channel: smarthome, event: motion.detected, data: DeteksiResource
6. app/Events/GateStatusChanged.php — broadcast: {status: open|closed, timestamp}
7. app/Events/LampStatusChanged.php — broadcast: {room, status: on|off, timestamp}
8. app/Events/DeviceStatusChanged.php — broadcast: {device_id, nama, status, last_seen}

Also generate config/mqtt.php with host, port, username, password, client_id pulled from .env, and add the .env variables needed.

====END OF MQTT SERVICE PROMPT=====





=====START OF TELEGRAM PROMPT=====
You are a senior Laravel developer. Generate the complete Telegram notification system for this Smart Home IoT system.

=== PACKAGE ===
Use: irazasyed/telegram-bot-sdk (composer require irazasyed/telegram-bot-sdk)

=== FILES TO GENERATE ===

1. app/Services/TelegramService.php
   - __construct(Telegram $telegram)
   - sendMessage(string $chatId, string $text): bool
   - sendPhoto(string $chatId, string $imagePath, string $caption): bool
     * Uses InputFile::create() for local files
     * Falls back to sendMessage if image fails
   - sendMotionAlert(User $user, Deteksi $deteksi, Kamera $kamera): bool
     * Formats message: "Motion detected at {kamera.lokasi}
Camera: {kamera.nama_kamera}
Type: {deteksi.jenis_deteksi}
Time: {waktu_deteksi formatted}"
     * Sends photo if gambar exists, else sends text
   - All methods return bool success, log failures

2. app/Jobs/SendTelegramNotificationJob.php
   Queue job (queue: notifications):
   - Receives Notifikasi model ID
   - Loads notifikasi with user and deteksi relationships
   - Calls TelegramService::sendMotionAlert()
   - Updates notifikasi.status to sent or failed
   - Retries 3 times with 30s backoff on failure
   - On final failure: logs error, marks as failed

3. app/Http/Controllers/Api/V1/TelegramController.php
   - webhook(Request): handle incoming Telegram webhook (for future bot commands)
   - test(Request): send a test message to authenticated user's telegram_chat_id
   - setWebhook(): register webhook URL with Telegram

4. config/telegram.php — pull bot_token from env

Generate the .env variables needed:
TELEGRAM_BOT_TOKEN=
TELEGRAM_WEBHOOK_URL=

Also generate a Telegram bot command handler for:
- /status — returns current gate, lamp, temp status
- /gate open|close — sends MQTT command via GateController logic
- /lamp {room} on|off — sends MQTT command

====END OF TELEGRAM PROMPT=====





=====START OF REACT FRONTEND PROMPT=====
You are a senior React developer. Generate the complete React frontend for this Smart Home IoT system.

=== TECH STACK ===
- React 18 with TypeScript
- Vite build tool
- Axios for API calls (base URL from .env VITE_API_URL)
- Laravel Echo + Pusher-js for WebSocket (Reverb)
- React Router v6 for routing
- Zustand for global state (devices status, lamp/gate state, notifications)
- TailwindCSS for styling
- Recharts for temperature history chart

=== PROJECT STRUCTURE ===
src/
  api/          — axios instance + all API call functions
  components/   — reusable UI components
  pages/        — page-level components
  stores/       — Zustand stores
  hooks/        — custom React hooks
  types/        — TypeScript interfaces
  lib/          — echo.ts (Laravel Echo setup)

=== FILES TO GENERATE ===

1. src/types/index.ts — TypeScript interfaces for: User, Kamera, Deteksi, LogAktivitas, Notifikasi, Perangkat, DashboardStats, WeatherData

2. src/api/client.ts — Axios instance with base URL, auth token interceptor (reads from localStorage), error interceptor (401 redirect to login)

3. src/api/dashboard.ts — getDashboardStats()
   src/api/gate.ts — openGate(), closeGate(), getGateStatus()
   src/api/lamp.ts — toggleLamp(room), getAllLampStatus()
   src/api/kamera.ts — getKameras(), createKamera(), updateKamera(), deleteKamera(), toggleKameraStatus()
   src/api/deteksi.ts — getDeteksi(filters), getDeteksiById(id)
   src/api/logs.ts — getLogs(filters)
   src/api/weather.ts — getWeather()
   src/api/auth.ts — login(email, password), logout(), getMe()

4. src/lib/echo.ts — Configure Laravel Echo with Reverb/Pusher, export echo instance, export useEchoChannel hook

5. src/stores/dashboardStore.ts — Zustand store:
   State: temperature, humidity, gateStatus, lampStatus (Record<string,boolean>), devicesOnline, recentLogs, motionToday
   Actions: setTemperature, setGateStatus, setLampStatus, fetchDashboard
   Auto-updates via Echo events

6. src/stores/notificationStore.ts — unread count, notifications array, markRead, addNotification

7. src/hooks/useMqttStatus.ts — custom hook subscribing to Echo events, updating dashboardStore

8. src/pages/LoginPage.tsx — email/password form, calls auth.login, stores token, redirects to dashboard

9. src/pages/DashboardPage.tsx
   - Stats cards: temperature, humidity, gate status, events today
   - Controls section: gate toggle, lamp toggles per room (Living Room, Bedroom, etc.)
   - Recent activity log table
   - Weather widget (Purwakarta)
   - Motion alerts feed

10. src/pages/CamerasPage.tsx
    - Camera list with status badges
    - Live feed embed (img src={camera.stream_url} with refresh)
    - Camera CRUD modal

11. src/pages/DeteksiPage.tsx
    - Table with filters (date range, type, camera)
    - Thumbnail preview of gambar
    - Pagination

12. src/pages/LogsPage.tsx
    - Activity log table, filterable, paginated

13. src/pages/SettingsPage.tsx
    - Form for konfigurasi (telegram token, enable capture, weather API key)
    - Perangkat status list

14. src/components/Layout.tsx — sidebar nav + topbar with notification bell
    src/components/ControlSwitch.tsx — toggle switch component calling API + optimistic update
    src/components/LiveFeed.tsx — img tag auto-refreshing every 2s
    src/components/StatCard.tsx — metric card component
    src/components/ActivityBadge.tsx — colored badge by log type
    src/components/MotionAlert.tsx — alert banner component

For each file, generate complete TypeScript code with proper types, error handling, and loading states.

Also generate:
- .env.example with VITE_API_URL, VITE_REVERB_APP_KEY, VITE_REVERB_HOST, VITE_REVERB_PORT
- src/App.tsx with React Router routes and auth guard

====END OF REACT FRONTEND PROMPT=====







