import React, { useState } from 'react';
import { VideoOff } from 'lucide-react';

interface LiveFeedProps {
  url: string;
  name: string;
}

/**
 * LiveFeed — displays an MJPEG stream or snapshot from IP Webcam (Android).
 *
 * Pass the full stream URL directly, e.g.:
 *   http://192.168.1.5:8080/video     (MJPEG stream — live)
 *   http://192.168.1.5:8080/shot.jpg  (single snapshot)
 *
 * Browsers can decode MJPEG natively in an <img> tag.
 */
const LiveFeed: React.FC<LiveFeedProps> = ({ url, name }) => {
  const [error, setError] = useState(false);

  return (
    <div className="relative rounded-xl overflow-hidden border border-surface-700/40 bg-surface-950">
      {error ? (
        <div className="w-full h-48 flex items-center justify-center bg-surface-800">
          <div className="text-center">
            <VideoOff size={28} className="text-surface-600 mx-auto" />
            <p className="text-surface-500 text-xs mt-2">Feed unavailable</p>
            <p className="text-surface-600 text-[10px] mt-1">{url}</p>
          </div>
        </div>
      ) : (
        <img
          src={url}
          alt={name}
          className="w-full h-48 object-cover bg-surface-900"
          onError={() => setError(true)}
        />
      )}
      <div className="absolute top-2 left-2 bg-black/50 backdrop-blur-sm rounded-md px-2 py-1">
        <span className="text-[11px] text-white font-medium">{name}</span>
      </div>
      {!error && (
        <div className="absolute top-2 right-2 flex items-center gap-1 bg-black/50 backdrop-blur-sm rounded-md px-2 py-1">
          <span className="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse" />
          <span className="text-[10px] text-white font-medium">LIVE</span>
        </div>
      )}
    </div>
  );
};

export default LiveFeed;
