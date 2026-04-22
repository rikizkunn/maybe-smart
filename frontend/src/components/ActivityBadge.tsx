import React from 'react';
import type { LucideIcon } from 'lucide-react';
import {
  DoorOpen, DoorClosed, Lightbulb, LightbulbOff,
  CreditCard, Radar, Server,
} from 'lucide-react';

const typeConfig: Record<string, { label: string; bg: string; text: string; icon: LucideIcon }> = {
  gate_open: { label: 'Gate Open', bg: 'bg-emerald-500/10', text: 'text-emerald-400', icon: DoorOpen },
  gate_close: { label: 'Gate Close', bg: 'bg-rose-500/10', text: 'text-rose-400', icon: DoorClosed },
  lamp_on: { label: 'Lamp On', bg: 'bg-amber-500/10', text: 'text-amber-400', icon: Lightbulb },
  lamp_off: { label: 'Lamp Off', bg: 'bg-surface-500/10', text: 'text-surface-400', icon: LightbulbOff },
  rfid_scan: { label: 'RFID', bg: 'bg-violet-500/10', text: 'text-violet-400', icon: CreditCard },
  motion: { label: 'Motion', bg: 'bg-orange-500/10', text: 'text-orange-400', icon: Radar },
  system: { label: 'System', bg: 'bg-sky-500/10', text: 'text-sky-400', icon: Server },
};

interface ActivityBadgeProps {
  type: string;
}

const ActivityBadge: React.FC<ActivityBadgeProps> = ({ type }) => {
  const config = typeConfig[type] || { label: type, bg: 'bg-surface-500/10', text: 'text-surface-400', icon: Server };
  const Icon = config.icon;

  return (
    <span className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium ${config.bg} ${config.text}`}>
      <Icon size={12} strokeWidth={2} />
      {config.label}
    </span>
  );
};

export default ActivityBadge;
