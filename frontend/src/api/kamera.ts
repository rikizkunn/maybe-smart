import client from './client';
import type { ApiResponse, Kamera } from '../types';

export const getKameras = async (): Promise<Kamera[]> => {
  const { data } = await client.get<ApiResponse<Kamera[]>>('/kamera');
  return data.data;
};

export const createKamera = async (payload: { nama_kamera: string; lokasi: string; ip_address: string; stream_url?: string }): Promise<Kamera> => {
  const { data } = await client.post<ApiResponse<Kamera>>('/kamera', payload);
  return data.data;
};

export const updateKamera = async (id: number, payload: Partial<Kamera>): Promise<Kamera> => {
  const { data } = await client.put<ApiResponse<Kamera>>(`/kamera/${id}`, payload);
  return data.data;
};

export const deleteKamera = async (id: number): Promise<void> => {
  await client.delete(`/kamera/${id}`);
};

export const toggleKameraStatus = async (id: number): Promise<Kamera> => {
  const { data } = await client.post<ApiResponse<Kamera>>(`/kamera/${id}/toggle-status`);
  return data.data;
};
