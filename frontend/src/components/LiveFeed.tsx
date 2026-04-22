import React, { useState, useEffect } from 'react';
import { VideoOff } from 'lucide-react';

interface LiveFeedProps {
  url: string;
  name: string;
  refreshInterval?: number;
}

const LiveFeed: React.FC<LiveFeedProps> = ({ url, name, refreshInterval = 2000 }) => {
  const [src, setSrc] = useState(url);
  const [error, setError] = useState(false);

  useEffect(() => {
    const interval = setInterval(() => {
      setSrc(`${url}?t=${Date.now()}`);
    }, refreshInterval);
    return () => clearInterval(interval);
  }, [url, refreshInterval]);

  return (
    <div className="relative rounded-xl overflow-hidden border border-surface-700/40 bg-surface-950">
      {error ? (
        <div className="w-full h-48 flex items-center justify-center bg-surface-800">
          <div className="text-center">
            <VideoOff size={28} className="text-surface-600 mx-auto" />
            <p className="text-surface-500 text-xs mt-2">Feed unavailable</p>
          </div>
        </div>
      ) : (
        <img
          src={src}
          alt={name}
          className="w-full h-48 object-cover"
          onError={() => setError(true)}
        />
      )}
      <div className="absolute top-2 left-2 bg-black/50 backdrop-blur-sm rounded-md px-2 py-1">
        <span className="text-[11px] text-white font-medium">{name}</span>
      </div>
      <div className="absolute top-2 right-2 flex items-center gap-1 bg-black/50 backdrop-blur-sm rounded-md px-2 py-1">
        <span className="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse" />
        <span className="text-[10px] text-white font-medium">LIVE</span>
      </div>
    </div>
  );
};

export default LiveFeed;
