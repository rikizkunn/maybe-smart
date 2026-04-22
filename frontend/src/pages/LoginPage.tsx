import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { login } from '../api/auth';
import { Cpu, Mail, Lock, ArrowRight } from 'lucide-react';

const LoginPage: React.FC = () => {
  const navigate = useNavigate();
  const [email, setEmail] = useState('admin@smarthome.local');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const data = await login(email, password);
      localStorage.setItem('auth_token', data.token);
      navigate('/dashboard');
    } catch {
      setError('Invalid email or password');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen bg-surface-950 flex items-center justify-center px-4">
      <div className="w-full max-w-sm">
        <div className="text-center mb-8">
          <div className="w-12 h-12 rounded-xl bg-accent-600 flex items-center justify-center mx-auto mb-4">
            <Cpu size={22} className="text-white" />
          </div>
          <h1 className="text-xl font-semibold text-surface-50 tracking-tight">Smart Home IoT</h1>
          <p className="text-surface-500 text-sm mt-1">Sign in to your dashboard</p>
        </div>

        <form onSubmit={handleSubmit} className="bg-surface-900 rounded-xl p-6 border border-surface-700/40 space-y-4">
          {error && (
            <div className="bg-rose-500/8 border border-rose-500/20 rounded-lg p-3 text-rose-400 text-sm text-center">
              {error}
            </div>
          )}

          <div>
            <label className="block text-xs font-medium text-surface-400 mb-1.5">Email</label>
            <div className="relative">
              <Mail size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-surface-500" />
              <input
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="w-full bg-surface-800 border border-surface-700/60 rounded-lg pl-9 pr-4 py-2.5 text-sm text-white placeholder-surface-600 focus:outline-none focus:ring-1 focus:ring-accent-500/50 focus:border-accent-500/50 transition-all"
                placeholder="admin@smarthome.local"
                required
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-medium text-surface-400 mb-1.5">Password</label>
            <div className="relative">
              <Lock size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-surface-500" />
              <input
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="w-full bg-surface-800 border border-surface-700/60 rounded-lg pl-9 pr-4 py-2.5 text-sm text-white placeholder-surface-600 focus:outline-none focus:ring-1 focus:ring-accent-500/50 focus:border-accent-500/50 transition-all"
                placeholder="Enter password"
                required
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={loading}
            className="w-full flex items-center justify-center gap-2 bg-accent-600 hover:bg-accent-700 text-white text-sm font-medium py-2.5 rounded-lg transition-colors duration-150 disabled:opacity-50"
          >
            {loading ? 'Signing in...' : (<>Sign In <ArrowRight size={14} /></>)}
          </button>
        </form>
      </div>
    </div>
  );
};

export default LoginPage;
