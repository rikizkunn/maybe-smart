export interface User {
  id: number;
  name: string;
  email: string;
  telegram_chat_id: string | null;
  has_telegram: boolean;
  created_at: string;
  updated_at: string;
}

export interface Kamera {
  id: number;
  nama_kamera: string;
  lokasi: string;
  ip_address: string;
  stream_url: string | null;
  snapshot_url: string;
  status: 'aktif' | 'nonaktif' | 'error';
  user_id: number;
  user?: User;
  rekaman_count?: number;
  deteksi_count?: number;
  created_at: string;
  updated_at: string;
}

export interface Deteksi {
  id: number;
  kamera_id: number;
  kamera?: Kamera;
  waktu_deteksi: string;
  jenis_deteksi: 'gerakan' | 'wajah' | 'objek';
  gambar: string | null;
  gambar_url: string | null;
  konfiden: number | null;
  created_at: string;
}

export interface LogAktivitas {
  id: number;
  user_id: number | null;
  user?: User;
  jenis: 'gate_open' | 'gate_close' | 'lamp_on' | 'lamp_off' | 'rfid_scan' | 'motion' | 'system';
  deskripsi: string;
  metadata: Record<string, unknown> | null;
  created_at: string;
}

export interface Notifikasi {
  id: number;
  user_id: number;
  deteksi_id: number | null;
  deteksi?: Deteksi;
  waktu_kirim: string;
  status: 'pending' | 'sent' | 'failed';
  channel: 'telegram' | 'push';
  pesan: string;
  created_at: string;
}

export interface Perangkat {
  id: number;
  nama: string;
  tipe: 'nodemcu' | 'rfid' | 'pir' | 'dht' | 'relay' | 'servo';
  lokasi: string;
  status: 'online' | 'offline' | 'error';
  last_seen: string | null;
  metadata: Record<string, unknown> | null;
  is_online: boolean;
  created_at: string;
  updated_at: string;
}

export interface DashboardStats {
  temperature: string | null;
  humidity: string | null;
  gate_status: string;
  lamps: Record<string, boolean>;
  motion_today: number;
  events_today: number;
  devices_online: number;
  recent_logs: LogAktivitas[];
  cameras: Kamera[];
}

export interface WeatherData {
  temp: number;
  feels_like: number;
  humidity: number;
  description: string;
  icon: string;
  wind_speed: number;
  city: string;
}

export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data: T;
}

export interface PaginatedResponse<T> {
  success: boolean;
  message: string;
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
  };
}

export interface LoginResponse {
  user: User;
  token: string;
  token_type: string;
}

export interface LampStatus {
  room: string;
  status: boolean;
}
