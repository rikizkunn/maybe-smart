import React from 'react';
import type { LucideIcon } from 'lucide-react';

interface StatCardProps {
  title: string;
  value: string | number;
  icon: LucideIcon;
  iconBg?: string;
  subtitle?: string;
}

const StatCard: React.FC<StatCardProps> = ({ title, value, icon: Icon, iconBg = 'bg-accent-600/10 text-accent-400', subtitle }) => (
  <div className="bg-surface-900 rounded-xl p-5 border border-surface-700/40 hover:border-surface-600/50 transition-colors duration-200">
    <div className="flex items-center justify-between mb-3">
      <span className="text-surface-400 text-xs font-medium uppercase tracking-wider">{title}</span>
      <span className={`w-9 h-9 rounded-lg flex items-center justify-center ${iconBg}`}>
        <Icon size={17} strokeWidth={1.8} />
      </span>
    </div>
    <p className="text-2xl font-semibold text-surface-50 tracking-tight">{value}</p>
    {subtitle && <p className="text-[11px] text-surface-500 mt-1">{subtitle}</p>}
  </div>
);

export default StatCard;
