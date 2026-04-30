import React, { useEffect, useState } from 'react';
import { getDeteksi } from '../api/deteksi';
import ActivityBadge from '../components/ActivityBadge';
import { ScanSearch, ChevronLeft, ChevronRight, ImageOff } from 'lucide-react';
import type { Deteksi } from '../types';

const DeteksiPage: React.FC = () => {
  const [deteksi, setDeteksi] = useState<Deteksi[]>([]);
  const [loading, setLoading] = useState(true);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [filters, setFilters] = useState({ jenis_deteksi: '', date_from: '', date_to: '' });

  const fetchDeteksi = () => {
    getDeteksi({ ...filters, page, per_page: 15 })
      .then(r => { setDeteksi(r.data); setLastPage(r.meta.last_page); })
      .catch(() => {})
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    setLoading(true);
    fetchDeteksi();
  }, [page, filters]);

  // Auto-refresh every 5 seconds
  useEffect(() => {
    const interval = setInterval(fetchDeteksi, 5000);
    return () => clearInterval(interval);
  }, [page, filters]);

  const inputCls = "bg-surface-800 border border-surface-700/60 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-accent-500/50";

  return (
    <div className="space-y-5">
      <div className="flex items-center gap-2"><ScanSearch size={18} className="text-surface-400" /><h2 className="text-lg font-semibold text-surface-100">Detections</h2></div>
      <div className="flex flex-wrap gap-2">
        <select value={filters.jenis_deteksi} onChange={e => { setFilters({ ...filters, jenis_deteksi: e.target.value }); setPage(1); }} className={inputCls}>
          <option value="">All Types</option><option value="gerakan">Gerakan</option><option value="wajah">Wajah</option><option value="objek">Objek</option>
        </select>
        <input type="date" value={filters.date_from} onChange={e => { setFilters({ ...filters, date_from: e.target.value }); setPage(1); }} className={inputCls} />
        <input type="date" value={filters.date_to} onChange={e => { setFilters({ ...filters, date_to: e.target.value }); setPage(1); }} className={inputCls} />
      </div>
      <div className="bg-surface-900 rounded-xl border border-surface-700/40 overflow-hidden">
        {loading ? <div className="flex justify-center py-12"><div className="w-7 h-7 border-2 border-accent-500 border-t-transparent rounded-full animate-spin" /></div> : (
          <table className="w-full text-sm">
            <thead><tr className="text-surface-500 border-b border-surface-700/40"><th className="text-left py-2.5 px-4 text-xs font-medium">Image</th><th className="text-left py-2.5 px-4 text-xs font-medium">Type</th><th className="text-left py-2.5 px-4 text-xs font-medium">Camera</th><th className="text-left py-2.5 px-4 text-xs font-medium">Confidence</th><th className="text-left py-2.5 px-4 text-xs font-medium">Time</th></tr></thead>
            <tbody>
              {deteksi.map(d => (
                <tr key={d.id} className="border-b border-surface-800/60 hover:bg-surface-800/30">
                  <td className="py-2.5 px-4">{d.gambar_url ? <img src={d.gambar_url} alt="" className="w-14 h-10 object-cover rounded border border-surface-700/40" /> : <ImageOff size={16} className="text-surface-600" />}</td>
                  <td className="py-2.5 px-4"><ActivityBadge type={d.jenis_deteksi === 'gerakan' ? 'motion' : d.jenis_deteksi} /></td>
                  <td className="py-2.5 px-4 text-surface-300 text-[13px]">{d.kamera?.nama_kamera || `#${d.kamera_id}`}</td>
                  <td className="py-2.5 px-4 text-surface-400 text-[13px]">{d.konfiden ? `${d.konfiden}%` : '—'}</td>
                  <td className="py-2.5 px-4 text-surface-500 text-[13px]">{new Date(d.waktu_deteksi).toLocaleString()}</td>
                </tr>
              ))}
              {deteksi.length === 0 && <tr><td colSpan={5} className="py-8 text-center text-surface-600">No detections</td></tr>}
            </tbody>
          </table>
        )}
      </div>
      <div className="flex justify-center items-center gap-2">
        <button disabled={page <= 1} onClick={() => setPage(page - 1)} className="p-2 bg-surface-800 text-surface-400 rounded-lg disabled:opacity-30 hover:bg-surface-700"><ChevronLeft size={16} /></button>
        <span className="px-3 text-xs text-surface-500">{page} / {lastPage}</span>
        <button disabled={page >= lastPage} onClick={() => setPage(page + 1)} className="p-2 bg-surface-800 text-surface-400 rounded-lg disabled:opacity-30 hover:bg-surface-700"><ChevronRight size={16} /></button>
      </div>
    </div>
  );
};

export default DeteksiPage;
