import React, { useEffect, useState } from 'react';
import { getLogs } from '../api/logs';
import ActivityBadge from '../components/ActivityBadge';
import { ClipboardList, ChevronLeft, ChevronRight } from 'lucide-react';
import type { LogAktivitas } from '../types';

const LogsPage: React.FC = () => {
  const [logs, setLogs] = useState<LogAktivitas[]>([]);
  const [loading, setLoading] = useState(true);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [jenis, setJenis] = useState('');

  const fetchLogs = () => {
    getLogs({ jenis: jenis || undefined, page, per_page: 20 })
      .then(r => { setLogs(r.data); setLastPage(r.meta.last_page); })
      .catch(() => { })
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    setLoading(true);
    fetchLogs();
  }, [page, jenis]);

  // Auto-refresh every 5 seconds
  useEffect(() => {
    const interval = setInterval(fetchLogs, 5000);
    return () => clearInterval(interval);
  }, [page, jenis]);

  return (
    <div className="space-y-5">
      <div className="flex items-center gap-2">
        <ClipboardList size={18} className="text-surface-400" />
        <h2 className="text-lg font-semibold text-surface-100">Activity Logs</h2>
      </div>

      <select value={jenis} onChange={e => { setJenis(e.target.value); setPage(1); }}
        className="bg-surface-800 border border-surface-700/60 rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:ring-1 focus:ring-accent-500/50">
        <option value="">All Types</option>
        {['gate_open', 'gate_close', 'lamp_on', 'lamp_off', 'rfid_scan', 'motion', 'system'].map(t =>
          <option key={t} value={t}>{t.replace(/_/g, ' ')}</option>
        )}
      </select>

      <div className="bg-surface-900 rounded-xl border border-surface-700/40 overflow-hidden">
        {loading ? (
          <div className="flex justify-center py-12">
            <div className="w-7 h-7 border-2 border-accent-500 border-t-transparent rounded-full animate-spin" />
          </div>
        ) : (
          <table className="w-full text-sm">
            <thead>
              <tr className="text-surface-500 border-b border-surface-700/40">
                <th className="text-left py-2.5 px-4 text-xs font-medium">Type</th>
                <th className="text-left py-2.5 px-4 text-xs font-medium">Description</th>
                <th className="text-left py-2.5 px-4 text-xs font-medium">Time</th>
              </tr>
            </thead>
            <tbody>
              {logs.map(l => (
                <tr key={l.id} className="border-b border-surface-800/60 hover:bg-surface-800/30">
                  <td className="py-2.5 px-4"><ActivityBadge type={l.jenis} /></td>
                  <td className="py-2.5 px-4 text-surface-300 text-[13px]">{l.deskripsi}</td>
                  <td className="py-2.5 px-4 text-surface-500 text-[13px]">{new Date(l.created_at).toLocaleString()}</td>
                </tr>
              ))}
              {logs.length === 0 && (
                <tr><td colSpan={3} className="py-8 text-center text-surface-600">No logs</td></tr>
              )}
            </tbody>
          </table>
        )}
      </div>

      <div className="flex justify-center items-center gap-2">
        <button disabled={page <= 1} onClick={() => setPage(page - 1)}
          className="p-2 bg-surface-800 text-surface-400 rounded-lg disabled:opacity-30 hover:bg-surface-700">
          <ChevronLeft size={16} />
        </button>
        <span className="px-3 text-xs text-surface-500">{page} / {lastPage}</span>
        <button disabled={page >= lastPage} onClick={() => setPage(page + 1)}
          className="p-2 bg-surface-800 text-surface-400 rounded-lg disabled:opacity-30 hover:bg-surface-700">
          <ChevronRight size={16} />
        </button>
      </div>
    </div>
  );
};

export default LogsPage;
