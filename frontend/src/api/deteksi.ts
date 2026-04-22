import client from './client';
import type { PaginatedResponse, Deteksi } from '../types';

interface DeteksiFilters {
  kamera_id?: number;
  jenis_deteksi?: string;
  date_from?: string;
  date_to?: string;
  page?: number;
  per_page?: number;
}

export const getDeteksi = async (filters: DeteksiFilters = {}): Promise<PaginatedResponse<Deteksi>> => {
  const { data } = await client.get<PaginatedResponse<Deteksi>>('/deteksi', { params: filters });
  return data;
};

export const getDeteksiById = async (id: number): Promise<Deteksi> => {
  const { data } = await client.get(`/deteksi/${id}`);
  return data.data;
};
