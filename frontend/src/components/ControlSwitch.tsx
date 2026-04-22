import React, { useState } from 'react';

interface ControlSwitchProps {
  label: string;
  icon?: React.ReactNode;
  checked: boolean;
  onToggle: (state: boolean) => Promise<void>;
  disabled?: boolean;
}

const ControlSwitch: React.FC<ControlSwitchProps> = ({ label, icon, checked, onToggle, disabled = false }) => {
  const [loading, setLoading] = useState(false);
  const [optimistic, setOptimistic] = useState(checked);

  React.useEffect(() => { setOptimistic(checked); }, [checked]);

  const handleToggle = async () => {
    if (loading || disabled) return;
    const newState = !optimistic;
    setOptimistic(newState);
    setLoading(true);
    try { await onToggle(newState); } catch { setOptimistic(!newState); } finally { setLoading(false); }
  };

  return (
    <div className="flex items-center justify-between py-2.5 px-3.5 bg-surface-800/50 rounded-lg border border-surface-700/30">
      <span className="flex items-center gap-2 text-[13px] font-medium text-surface-300">
        {icon && <span className="text-surface-500">{icon}</span>}
        {label}
      </span>
      <button
        onClick={handleToggle}
        disabled={disabled || loading}
        className={`relative inline-flex h-6 w-10 items-center rounded-full transition-colors duration-200 focus:outline-none ${
          optimistic ? 'bg-accent-600' : 'bg-surface-700'
        } ${loading ? 'opacity-50' : ''}`}
      >
        <span className={`inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200 ${optimistic ? 'translate-x-5' : 'translate-x-1'}`} />
      </button>
    </div>
  );
};

export default ControlSwitch;
