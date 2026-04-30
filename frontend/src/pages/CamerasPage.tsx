import React, { useEffect, useState } from 'react';
import { getKameras, createKamera, deleteKamera, toggleKameraStatus } from '../api/kamera';
import LiveFeed from '../components/LiveFeed';
import { Camera, Plus, Trash2, Power, MapPin, Globe, X, VideoOff } from 'lucide-react';
import type { Kamera } from '../types';

const CamerasPage: React.FC = () => {
  const [cameras, setCameras] = useState<Kamera[]>([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [form, setForm] = useState({ nama_kamera: '', lokasi: '', ip_address: '', stream_url: '' });

  const fetchCameras = async () => {
    try { setCameras(await getKameras()); } catch {}
    setLoading(false);
  };

  useEffect(() => { fetchCameras(); }, []);

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      await createKamera(form);
      setShowModal(false);
      setForm({ nama_kamera: '', lokasi: '', ip_address: '', stream_url: '' });
      fetchCameras();
    } catch {}
  };

  const handleDelete = async (id: number) => {
    if (!confirm('Delete this camera?')) return;
    try { await deleteKamera(id); fetchCameras(); } catch {}
  };

  const handleToggle = async (id: number) => {
    try { await toggleKameraStatus(id); fetchCameras(); } catch {}
  };

  const statusDot = (s: string) =>
    s === 'aktif' ? 'bg-emerald-400' : s === 'error' ? 'bg-rose-400' : 'bg-surface-500';

  const inputCls = "w-full bg-surface-800 border border-surface-700/60 rounded-lg px-3.5 py-2.5 text-sm text-white placeholder-surface-600 focus:outline-none focus:ring-1 focus:ring-accent-500/50";

  if (loading) {
    return <div className="flex justify-center py-20"><div className="w-7 h-7 border-2 border-accent-500 border-t-transparent rounded-full animate-spin" /></div>;
  }

  return (
    <div className="space-y-6">
      <div className="flex justify-between items-center">
        <div className="flex items-center gap-2">
          <Camera size={18} className="text-surface-400" />
          <h2 className="text-lg font-semibold text-surface-100">Cameras</h2>
        </div>
        <button onClick={() => setShowModal(true)}
          className="flex items-center gap-1.5 bg-accent-600 hover:bg-accent-700 text-white px-3.5 py-2 rounded-lg text-xs font-medium transition-colors">
          <Plus size={14} />Add Camera
        </button>
      </div>

      {cameras.length === 0 && (
        <div className="bg-surface-900 rounded-xl border border-surface-700/40 p-12 text-center">
          <VideoOff size={32} className="text-surface-600 mx-auto mb-3" />
          <p className="text-surface-400 text-sm">No cameras added yet</p>
          <p className="text-surface-600 text-xs mt-1">Click "Add Camera" to connect your IP Webcam</p>
        </div>
      )}

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        {cameras.map((cam) => (
          <div key={cam.id} className="bg-surface-900 rounded-xl border border-surface-700/40 overflow-hidden">
            {cam.stream_url ? (
              <LiveFeed url={cam.stream_url} name={cam.nama_kamera} />
            ) : (
              <div className="h-48 bg-surface-800 flex items-center justify-center">
                <VideoOff size={28} className="text-surface-600" />
              </div>
            )}
            <div className="p-4">
              <div className="flex items-center justify-between mb-1.5">
                <h3 className="text-sm font-medium text-surface-100">{cam.nama_kamera}</h3>
                <span className={`w-2 h-2 rounded-full ${statusDot(cam.status)}`} />
              </div>
              <div className="text-xs text-surface-500 space-y-0.5">
                <p className="flex items-center gap-1.5"><MapPin size={11} />{cam.lokasi}</p>
                <p className="flex items-center gap-1.5"><Globe size={11} />{cam.ip_address}</p>
              </div>
              <div className="flex gap-2 mt-3">
                <button onClick={() => handleToggle(cam.id)}
                  className="flex-1 flex items-center justify-center gap-1 text-xs bg-surface-800 hover:bg-surface-700 text-surface-300 py-2 rounded-lg transition-colors">
                  <Power size={12} />
                  {cam.status === 'aktif' ? 'Deactivate' : 'Activate'}
                </button>
                <button onClick={() => handleDelete(cam.id)}
                  className="text-xs bg-rose-500/8 hover:bg-rose-500/15 text-rose-400 px-3 py-2 rounded-lg transition-colors">
                  <Trash2 size={13} />
                </button>
              </div>
            </div>
          </div>
        ))}
      </div>

      {/* Add Camera Modal */}
      {showModal && (
        <div className="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50">
          <form onSubmit={handleCreate} className="bg-surface-900 rounded-xl p-6 w-full max-w-md border border-surface-700/40 space-y-4">
            <div className="flex justify-between items-center">
              <h3 className="text-sm font-semibold text-surface-100">Add Camera</h3>
              <button type="button" onClick={() => setShowModal(false)} className="text-surface-500 hover:text-surface-300">
                <X size={16} />
              </button>
            </div>

            <div>
              <label className="block text-xs text-surface-400 mb-1">Camera Name</label>
              <input type="text" value={form.nama_kamera} onChange={e => setForm({ ...form, nama_kamera: e.target.value })}
                className={inputCls} placeholder="e.g. Front Door Camera" required />
            </div>

            <div>
              <label className="block text-xs text-surface-400 mb-1">Location</label>
              <input type="text" value={form.lokasi} onChange={e => setForm({ ...form, lokasi: e.target.value })}
                className={inputCls} placeholder="e.g. Front Door" required />
            </div>

            <div>
              <label className="block text-xs text-surface-400 mb-1">IP Address (for snapshots)</label>
              <input type="text" value={form.ip_address} onChange={e => setForm({ ...form, ip_address: e.target.value })}
                className={inputCls} placeholder="192.168.1.5:8080" required />
              <p className="text-[10px] text-surface-600 mt-1">Used by server to capture snapshots via /shot.jpg</p>
            </div>

            <div>
              <label className="block text-xs text-surface-400 mb-1">Stream URL (for live view)</label>
              <input type="text" value={form.stream_url} onChange={e => setForm({ ...form, stream_url: e.target.value })}
                className={inputCls} placeholder="http://192.168.1.5:8080/video" />
              <p className="text-[10px] text-surface-600 mt-1">MJPEG stream URL from IP Webcam app. Leave empty if no live view.</p>
            </div>

            <div className="flex gap-2 pt-1">
              <button type="button" onClick={() => setShowModal(false)}
                className="flex-1 bg-surface-800 text-surface-300 py-2.5 rounded-lg text-sm">Cancel</button>
              <button type="submit"
                className="flex-1 bg-accent-600 text-white py-2.5 rounded-lg text-sm font-medium">Create</button>
            </div>
          </form>
        </div>
      )}
    </div>
  );
};

export default CamerasPage;
