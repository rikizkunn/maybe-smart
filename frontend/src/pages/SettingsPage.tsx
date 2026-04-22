import React, { useEffect, useState } from 'react';
import client from '../api/client';
import { Settings, Wifi, Save, CheckCircle } from 'lucide-react';

const SettingsPage: React.FC = () => {
  const [configs, setConfigs] = useState<Record<string, { value: unknown; tipe: string; deskripsi: string }>>({});
  const [devices, setDevices] = useState<{ id: number; nama: string; tipe: string; lokasi: string; status: string }[]>([]);
  const [saving, setSaving] = useState(false);
  const [msg, setMsg] = useState('');

  useEffect(() => {
    client.get('/konfigurasi').then(r => setConfigs(r.data.data)).catch(() => {});
    client.get('/kamera').then(r => setDevices(r.data.data)).catch(() => {});
  }, []);

  const handleSave = async () => {
    setSaving(true);
    const items = Object.entries(configs).map(([key, v]) => ({ key, value: String(v.value ?? '') }));
    try {
      await client.put('/konfigurasi', { configs: items });
      setMsg('Settings saved');
      setTimeout(() => setMsg(''), 3000);
    } catch { setMsg('Failed to save'); }
    setSaving(false);
  };

  const updateVal = (key: string, val: string) => {
    setConfigs(prev => ({ ...prev, [key]: { ...prev[key], value: val } }));
  };

  const statusDot = (s: string) =>
    s === 'online' ? 'bg-emerald-400' : s === 'error' ? 'bg-rose-400' : 'bg-surface-500';

  const editableKeys = ['telegram_bot_token', 'weather_api_key', 'capture_on_motion', 'telegram_enabled'];

  return (
    <div className="space-y-6">
      <div className="flex items-center gap-2">
        <Settings size={18} className="text-surface-400" />
        <h2 className="text-lg font-semibold text-surface-100">Settings</h2>
      </div>

      {msg && (
        <div className="flex items-center gap-2 bg-emerald-500/8 border border-emerald-500/20 rounded-lg p-3 text-emerald-400 text-sm">
          <CheckCircle size={14} /> {msg}
        </div>
      )}

      <div className="bg-surface-900 rounded-xl p-5 border border-surface-700/40 space-y-4">
        <h3 className="text-sm font-semibold text-surface-200">Configuration</h3>
        {Object.entries(configs)
          .filter(([k]) => editableKeys.includes(k))
          .map(([key, conf]) => (
            <div key={key}>
              <label className="block text-xs text-surface-400 mb-1">{conf.deskripsi || key}</label>
              <input
                type="text"
                value={String(conf.value ?? '')}
                onChange={e => updateVal(key, e.target.value)}
                className="w-full bg-surface-800 border border-surface-700/60 rounded-lg px-3.5 py-2.5 text-sm text-white focus:outline-none focus:ring-1 focus:ring-accent-500/50"
              />
            </div>
          ))}
        <button
          onClick={handleSave}
          disabled={saving}
          className="flex items-center gap-2 bg-accent-600 hover:bg-accent-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium disabled:opacity-50 transition-colors"
        >
          <Save size={14} />
          {saving ? 'Saving...' : 'Save Settings'}
        </button>
      </div>

      <div className="bg-surface-900 rounded-xl p-5 border border-surface-700/40">
        <div className="flex items-center gap-2 mb-4">
          <Wifi size={16} className="text-surface-400" />
          <h3 className="text-sm font-semibold text-surface-200">Devices</h3>
        </div>
        <div className="space-y-1.5">
          {devices.map(d => (
            <div key={d.id} className="flex items-center justify-between py-2.5 px-3.5 bg-surface-800/50 rounded-lg">
              <div>
                <p className="text-[13px] font-medium text-surface-200">{d.nama}</p>
                <p className="text-[11px] text-surface-500">{d.lokasi} &middot; {d.tipe}</p>
              </div>
              <span className={`w-2.5 h-2.5 rounded-full ${statusDot(d.status)}`} />
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};

export default SettingsPage;
