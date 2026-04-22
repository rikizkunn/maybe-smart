import { create } from 'zustand';
import type { LogAktivitas, Kamera } from '../types';
import { getDashboardStats } from '../api/dashboard';

interface DashboardState {
  temperature: string | null;
  humidity: string | null;
  gateStatus: string;
  lampStatus: Record<string, boolean>;
  devicesOnline: number;
  recentLogs: LogAktivitas[];
  motionToday: number;
  eventsToday: number;
  cameras: Kamera[];
  loading: boolean;
  error: string | null;

  setTemperature: (temp: string, humidity: string) => void;
  setGateStatus: (status: string) => void;
  setLampStatus: (room: string, on: boolean) => void;
  addLog: (log: LogAktivitas) => void;
  incrementMotion: () => void;
  fetchDashboard: () => Promise<void>;
}

export const useDashboardStore = create<DashboardState>((set) => ({
  temperature: null,
  humidity: null,
  gateStatus: 'closed',
  lampStatus: {},
  devicesOnline: 0,
  recentLogs: [],
  motionToday: 0,
  eventsToday: 0,
  cameras: [],
  loading: false,
  error: null,

  setTemperature: (temp, humidity) => set({ temperature: temp, humidity }),

  setGateStatus: (status) => set({ gateStatus: status }),

  setLampStatus: (room, on) =>
    set((state) => ({
      lampStatus: { ...state.lampStatus, [room]: on },
    })),

  addLog: (log) =>
    set((state) => ({
      recentLogs: [log, ...state.recentLogs].slice(0, 10),
      eventsToday: state.eventsToday + 1,
    })),

  incrementMotion: () =>
    set((state) => ({ motionToday: state.motionToday + 1 })),

  fetchDashboard: async () => {
    set({ loading: true, error: null });
    try {
      const stats = await getDashboardStats();
      set({
        temperature: stats.temperature,
        humidity: stats.humidity,
        gateStatus: stats.gate_status,
        lampStatus: stats.lamps,
        devicesOnline: stats.devices_online,
        recentLogs: stats.recent_logs,
        motionToday: stats.motion_today,
        eventsToday: stats.events_today,
        cameras: stats.cameras,
        loading: false,
      });
    } catch (err) {
      set({ error: 'Failed to load dashboard data', loading: false });
    }
  },
}));
