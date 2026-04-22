import { useEffect } from 'react';
import echo from '../lib/echo';
import { useDashboardStore } from '../stores/dashboardStore';
import { useNotificationStore } from '../stores/notificationStore';

/**
 * Custom hook that subscribes to Laravel Echo WebSocket events
 * and updates the Zustand stores in real-time.
 */
export function useMqttStatus() {
  const { setTemperature, setGateStatus, setLampStatus, incrementMotion, addLog } = useDashboardStore();
  const { addNotification } = useNotificationStore();

  useEffect(() => {
    const channel = echo.channel('smarthome');

    channel.listen('.temperature.updated', (e: { temp: number; humidity: number }) => {
      setTemperature(String(e.temp), String(e.humidity));
    });

    channel.listen('.gate.status', (e: { status: string }) => {
      setGateStatus(e.status);
    });

    channel.listen('.lamp.status', (e: { room: string; status: string }) => {
      setLampStatus(e.room, e.status === 'on');
    });

    channel.listen('.motion.detected', (e: { id: number; kamera_id: number; waktu_deteksi: string; jenis_deteksi: string; gambar_url: string | null }) => {
      incrementMotion();
      addNotification({
        id: Date.now(),
        user_id: 0,
        deteksi_id: e.id,
        waktu_kirim: e.waktu_deteksi,
        status: 'pending',
        channel: 'telegram',
        pesan: `Motion detected at ${e.waktu_deteksi}`,
        created_at: e.waktu_deteksi,
      });
    });

    channel.listen('.device.status', (e: { device_id: number; nama: string; status: string }) => {
      addLog({
        id: Date.now(),
        user_id: null,
        jenis: 'system',
        deskripsi: `Device ${e.nama}: ${e.status}`,
        metadata: null,
        created_at: new Date().toISOString(),
      });
    });

    return () => {
      echo.leaveChannel('smarthome');
    };
  }, [setTemperature, setGateStatus, setLampStatus, incrementMotion, addLog, addNotification]);
}
