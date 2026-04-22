import React from 'react';
import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useNotificationStore } from '../stores/notificationStore';
import { logout } from '../api/auth';
import {
  LayoutDashboard,
  Camera,
  ScanSearch,
  ClipboardList,
  Settings,
  LogOut,
  Bell,
  Cpu,
} from 'lucide-react';

const navItems = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/cameras', label: 'Cameras', icon: Camera },
  { to: '/deteksi', label: 'Detections', icon: ScanSearch },
  { to: '/logs', label: 'Activity Logs', icon: ClipboardList },
  { to: '/settings', label: 'Settings', icon: Settings },
];

const Layout: React.FC = () => {
  const navigate = useNavigate();
  const unreadCount = useNotificationStore((s) => s.unreadCount);

  const handleLogout = async () => {
    try {
      await logout();
    } catch { /* ignore */ }
    navigate('/login');
  };

  return (
    <div className="flex h-screen bg-surface-950">
      {/* Sidebar */}
      <aside className="w-64 bg-surface-900 border-r border-surface-700/40 flex flex-col">
        <div className="p-6 border-b border-surface-700/40">
          <div className="flex items-center gap-3">
            <div className="w-9 h-9 rounded-lg bg-accent-600 flex items-center justify-center">
              <Cpu size={18} className="text-white" />
            </div>
            <div>
              <h1 className="text-base font-semibold text-surface-50 tracking-tight">Smart Home</h1>
              <p className="text-[11px] text-surface-400 leading-none mt-0.5">IoT Control Panel</p>
            </div>
          </div>
        </div>
        <nav className="flex-1 p-3 space-y-0.5">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              className={({ isActive }) =>
                `flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium transition-all duration-150 ${
                  isActive
                    ? 'bg-accent-600/10 text-accent-400'
                    : 'text-surface-400 hover:text-surface-200 hover:bg-surface-800/60'
                }`
              }
            >
              <item.icon size={17} strokeWidth={1.8} />
              {item.label}
            </NavLink>
          ))}
        </nav>
        <div className="p-3 border-t border-surface-700/40">
          <button
            onClick={handleLogout}
            className="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] text-surface-400 hover:text-red-400 hover:bg-red-500/8 transition-all"
          >
            <LogOut size={17} strokeWidth={1.8} />
            Sign Out
          </button>
        </div>
      </aside>

      {/* Main */}
      <div className="flex-1 flex flex-col overflow-hidden">
        {/* Topbar */}
        <header className="h-14 bg-surface-900/70 backdrop-blur-xl border-b border-surface-700/40 flex items-center justify-end px-6">
          <button className="relative p-2 rounded-lg hover:bg-surface-800/60 transition-colors">
            <Bell size={18} strokeWidth={1.8} className="text-surface-400" />
            {unreadCount > 0 && (
              <span className="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-[10px] rounded-full flex items-center justify-center font-semibold">
                {unreadCount}
              </span>
            )}
          </button>
        </header>

        {/* Content */}
        <main className="flex-1 overflow-y-auto p-6">
          <Outlet />
        </main>
      </div>
    </div>
  );
};

export default Layout;
