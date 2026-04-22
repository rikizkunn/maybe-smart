<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Kamera;
use App\Models\Konfigurasi;
use App\Models\Perangkat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Main database seeder with admin user, sample cameras, devices, and default config.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ─── Admin User ───────────────────────────────────────────
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@smarthome.local',
            'password' => Hash::make('password'),
            'telegram_chat_id' => null,
            'email_verified_at' => now(),
        ]);

        $this->command->info('Admin user created: admin@smarthome.local / password');

        // ─── Sample Cameras ──────────────────────────────────────
        $cameras = [
            [
                'nama_kamera' => 'Front Door Camera',
                'lokasi' => 'Front Door',
                'ip_address' => '192.168.1.101',
                'stream_url' => 'http://192.168.1.101/stream',
                'status' => 'aktif',
                'user_id' => $admin->id,
            ],
            [
                'nama_kamera' => 'Backyard Camera',
                'lokasi' => 'Backyard',
                'ip_address' => '192.168.1.102',
                'stream_url' => 'http://192.168.1.102/stream',
                'status' => 'aktif',
                'user_id' => $admin->id,
            ],
            [
                'nama_kamera' => 'Garage Camera',
                'lokasi' => 'Garage',
                'ip_address' => '192.168.1.103',
                'stream_url' => 'http://192.168.1.103/stream',
                'status' => 'nonaktif',
                'user_id' => $admin->id,
            ],
        ];

        foreach ($cameras as $camera) {
            Kamera::create($camera);
        }

        $this->command->info('3 sample cameras created');

        // ─── Default Configuration ───────────────────────────────
        $configs = [
            ['key' => 'telegram_enabled', 'value' => 'true', 'tipe' => 'boolean', 'deskripsi' => 'Enable Telegram notifications'],
            ['key' => 'capture_on_motion', 'value' => 'true', 'tipe' => 'boolean', 'deskripsi' => 'Auto-capture snapshot on motion detection'],
            ['key' => 'telegram_bot_token', 'value' => '', 'tipe' => 'string', 'deskripsi' => 'Telegram Bot API token'],
            ['key' => 'weather_api_key', 'value' => '', 'tipe' => 'string', 'deskripsi' => 'OpenWeatherMap API key'],
            ['key' => 'purwakarta_city_id', 'value' => '1625822', 'tipe' => 'string', 'deskripsi' => 'OpenWeatherMap city ID for Purwakarta'],
            ['key' => 'gate_status', 'value' => 'closed', 'tipe' => 'string', 'deskripsi' => 'Current gate status'],
            ['key' => 'current_temperature', 'value' => '0', 'tipe' => 'string', 'deskripsi' => 'Latest temperature reading (°C)'],
            ['key' => 'current_humidity', 'value' => '0', 'tipe' => 'string', 'deskripsi' => 'Latest humidity reading (%)'],
            ['key' => 'lamp_living_room_status', 'value' => 'off', 'tipe' => 'string', 'deskripsi' => 'Living room lamp status'],
            ['key' => 'lamp_bedroom_status', 'value' => 'off', 'tipe' => 'string', 'deskripsi' => 'Bedroom lamp status'],
            ['key' => 'lamp_kitchen_status', 'value' => 'off', 'tipe' => 'string', 'deskripsi' => 'Kitchen lamp status'],
            ['key' => 'lamp_garage_status', 'value' => 'off', 'tipe' => 'string', 'deskripsi' => 'Garage lamp status'],
        ];

        foreach ($configs as $config) {
            Konfigurasi::create($config);
        }

        $this->command->info('12 default config entries created');

        // ─── Sample Devices (Perangkat) ──────────────────────────
        $devices = [
            ['nama' => 'NodeMCU-Main', 'tipe' => 'nodemcu', 'lokasi' => 'Living Room', 'status' => 'online', 'last_seen' => now()],
            ['nama' => 'NodeMCU-Gate', 'tipe' => 'nodemcu', 'lokasi' => 'Front Gate', 'status' => 'online', 'last_seen' => now()],
            ['nama' => 'RFID-Reader', 'tipe' => 'rfid', 'lokasi' => 'Front Gate', 'status' => 'online', 'last_seen' => now()],
            ['nama' => 'PIR-FrontDoor', 'tipe' => 'pir', 'lokasi' => 'Front Door', 'status' => 'online', 'last_seen' => now()],
            ['nama' => 'PIR-Backyard', 'tipe' => 'pir', 'lokasi' => 'Backyard', 'status' => 'offline', 'last_seen' => null],
            ['nama' => 'DHT22-Main', 'tipe' => 'dht', 'lokasi' => 'Living Room', 'status' => 'online', 'last_seen' => now()],
            ['nama' => 'Relay-LivingRoom', 'tipe' => 'relay', 'lokasi' => 'Living Room', 'status' => 'online', 'last_seen' => now()],
            ['nama' => 'Relay-Bedroom', 'tipe' => 'relay', 'lokasi' => 'Bedroom', 'status' => 'online', 'last_seen' => now()],
            ['nama' => 'Relay-Kitchen', 'tipe' => 'relay', 'lokasi' => 'Kitchen', 'status' => 'offline', 'last_seen' => null],
            ['nama' => 'Servo-Gate', 'tipe' => 'servo', 'lokasi' => 'Front Gate', 'status' => 'online', 'last_seen' => now()],
        ];

        foreach ($devices as $device) {
            Perangkat::create($device);
        }

        $this->command->info('10 sample devices created');
    }
}
