import React from 'react';
import { AlertTriangle, MapPin, Clock, X } from 'lucide-react';

interface MotionAlertProps {
  location: string;
  time: string;
  imageUrl?: string | null;
  onDismiss?: () => void;
}

const MotionAlert: React.FC<MotionAlertProps> = ({ location, time, imageUrl, onDismiss }) => (
  <div className="bg-rose-500/5 border border-rose-500/20 rounded-xl p-4 flex items-start gap-3">
    <div className="w-8 h-8 rounded-lg bg-rose-500/10 flex items-center justify-center flex-shrink-0 mt-0.5">
      <AlertTriangle size={15} className="text-rose-400" />
    </div>
    <div className="flex-1 min-w-0">
      <p className="text-sm font-medium text-rose-300">Motion Detected</p>
      <div className="flex items-center gap-3 mt-1 text-xs text-surface-400">
        <span className="flex items-center gap-1"><MapPin size={11} />{location}</span>
        <span className="flex items-center gap-1"><Clock size={11} />{new Date(time).toLocaleTimeString()}</span>
      </div>
      {imageUrl && (
        <img src={imageUrl} alt="Detection" className="mt-2 rounded-lg w-full max-w-[200px] h-20 object-cover border border-surface-700/40" />
      )}
    </div>
    {onDismiss && (
      <button onClick={onDismiss} className="text-surface-500 hover:text-surface-300 transition-colors p-1">
        <X size={14} />
      </button>
    )}
  </div>
);

export default MotionAlert;
