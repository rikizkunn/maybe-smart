import { create } from 'zustand';
import type { Notifikasi } from '../types';

interface NotificationState {
  notifications: Notifikasi[];
  unreadCount: number;

  addNotification: (n: Notifikasi) => void;
  markRead: (id: number) => void;
  setNotifications: (list: Notifikasi[]) => void;
  clearAll: () => void;
}

export const useNotificationStore = create<NotificationState>((set) => ({
  notifications: [],
  unreadCount: 0,

  addNotification: (n) =>
    set((state) => ({
      notifications: [n, ...state.notifications],
      unreadCount: state.unreadCount + 1,
    })),

  markRead: (id) =>
    set((state) => ({
      notifications: state.notifications.map((n) =>
        n.id === id ? { ...n, status: 'sent' as const } : n
      ),
      unreadCount: Math.max(0, state.unreadCount - 1),
    })),

  setNotifications: (list) =>
    set({
      notifications: list,
      unreadCount: list.filter((n) => n.status === 'pending').length,
    }),

  clearAll: () => set({ notifications: [], unreadCount: 0 }),
}));
