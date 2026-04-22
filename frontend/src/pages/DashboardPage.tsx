import React, { useEffect, useState } from 'react';
import { useDashboardStore } from '../stores/dashboardStore';
import { useMqttStatus } from '../hooks/useMqttStatus';
import { openGate, closeGate } from '../api/gate';
import { toggleLamp } from '../api/lamp';
import { getWeather } from '../api/weather';
import StatCard from '../components/StatCard';
import ControlSwitch from '../components/ControlSwitch';
import ActivityBadge from '../components/ActivityBadge';
import {
  Thermometer, Droplets, Radar, Wifi, SlidersHorizontal,
  CloudSun, Activity, DoorOpen, Lightbulb, Wind, ClipboardList,
} from 'lucide-react';
import type { WeatherData } from '../types';

const DashboardPage: React.FC = () => {
  const store = useDashboardStore();
  const [weather, setWeather] = useState<WeatherData | null>(null);
  useMqttStatus();

  useEffect(() => {
    store.fetchDashboard();
    getWeather().then(setWeather).catch(() => {});
  }, []);

  const handleGateToggle = async (open: boolean) => {
    if (open) await openGate(); else await closeGate();
    store.setGateStatus(open ? 'open' : 'closed');
  };

  const handleLampToggle = async (room: string, state: boolean) => {
    await toggleLamp(room, state);
    store.setLampStatus(room, state);
  };

  if (store.loading) {
    return <div className="flex items-center justify-center h-64"><div className="w-7 h-7 border-2 border-accent-500 border-t-transparent rounded-full animate-spin" /></div>;
  }

  return (
    <div className="space-y-6">
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard title="Temperature" value={store.temperature ? `${store.temperature}°C` : '—'} icon={Thermometer} iconBg="bg-orange-500/10 text-orange-400" />
        <StatCard title="Humidity" value={store.humidity ? `${store.humidity}%` : '—'} icon={Droplets} iconBg="bg-sky-500/10 text-sky-400" />
        <StatCard title="Motion Today" value={store.motionToday} icon={Radar} iconBg="bg-rose-500/10 text-rose-400" />
        <StatCard title="Devices Online" value={store.devicesOnline} icon={Wifi} iconBg="bg-emerald-500/10 text-emerald-400" />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div className="bg-surface-900 rounded-xl p-5 border border-surface-700/40">
          <div className="flex items-center gap-2 mb-4"><SlidersHorizontal size={16} className="text-surface-400" /><h3 className="text-sm font-semibold text-surface-200">Device Controls</h3></div>
          <div className="space-y-2">
            <ControlSwitch label="Gate" icon={<DoorOpen size={14} />} checked={store.gateStatus === 'open'} onToggle={(s) => handleGateToggle(s)} />
            {Object.entries(store.lampStatus).map(([room, on]) => (
              <ControlSwitch key={room} label={room.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())} icon={<Lightbulb size={14} />} checked={on} onToggle={(s) => handleLampToggle(room, s)} />
            ))}
          </div>
        </div>

        <div className="bg-surface-900 rounded-xl p-5 border border-surface-700/40">
          <div className="flex items-center gap-2 mb-4"><CloudSun size={16} className="text-surface-400" /><h3 className="text-sm font-semibold text-surface-200">Weather</h3></div>
          {weather ? (
            <div className="text-center py-2">
              <p className="text-3xl font-semibold text-surface-50">{Math.round(weather.temp)}°C</p>
              <p className="text-surface-400 capitalize text-sm mt-1">{weather.description}</p>
              <div className="flex justify-center gap-5 mt-4 text-xs text-surface-500">
                <span className="flex items-center gap-1"><Droplets size={12} />{weather.humidity}%</span>
                <span className="flex items-center gap-1"><Wind size={12} />{weather.wind_speed} m/s</span>
                <span className="flex items-center gap-1"><Thermometer size={12} />Feels {Math.round(weather.feels_like)}°C</span>
              </div>
            </div>
          ) : <p className="text-surface-600 text-sm text-center py-4">Loading...</p>}
        </div>

        <div className="bg-surface-900 rounded-xl p-5 border border-surface-700/40">
          <div className="flex items-center gap-2 mb-4"><Activity size={16} className="text-surface-400" /><h3 className="text-sm font-semibold text-surface-200">Today</h3></div>
          <div className="space-y-4">
            <div className="flex justify-between items-center"><span className="text-surface-400 text-sm">Events</span><span className="text-xl font-semibold text-surface-100">{store.eventsToday}</span></div>
            <div className="flex justify-between items-center"><span className="text-surface-400 text-sm">Motion</span><span className="text-xl font-semibold text-rose-400">{store.motionToday}</span></div>
            <div className="flex justify-between items-center"><span className="text-surface-400 text-sm">Gate</span><span className={`text-xs font-medium px-2.5 py-1 rounded-md ${store.gateStatus === 'open' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400'}`}>{store.gateStatus.toUpperCase()}</span></div>
          </div>
        </div>
      </div>

      <div className="bg-surface-900 rounded-xl p-5 border border-surface-700/40">
        <div className="flex items-center gap-2 mb-4"><ClipboardList size={16} className="text-surface-400" /><h3 className="text-sm font-semibold text-surface-200">Recent Activity</h3></div>
        <table className="w-full text-sm">
          <thead><tr className="text-surface-500 border-b border-surface-700/40"><th className="text-left py-2.5 px-2 text-xs font-medium">Type</th><th className="text-left py-2.5 px-2 text-xs font-medium">Description</th><th className="text-left py-2.5 px-2 text-xs font-medium">Time</th></tr></thead>
          <tbody>
            {store.recentLogs.map((log) => (
              <tr key={log.id} className="border-b border-surface-800/60 hover:bg-surface-800/30"><td className="py-2.5 px-2"><ActivityBadge type={log.jenis} /></td><td className="py-2.5 px-2 text-surface-300 text-[13px]">{log.deskripsi}</td><td className="py-2.5 px-2 text-surface-500 text-[13px]">{new Date(log.created_at).toLocaleTimeString()}</td></tr>
            ))}
            {store.recentLogs.length === 0 && <tr><td colSpan={3} className="py-8 text-center text-surface-600">No recent activity</td></tr>}
          </tbody>
        </table>
      </div>
    </div>
  );
};

export default DashboardPage;
