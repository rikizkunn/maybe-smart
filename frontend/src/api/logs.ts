import client from './client';
import type { PaginatedResponse, LogAktivitas } from '../types';

interface LogFilters {
  jenis?: string;
  date_from?: string;
  date_to?: string;
  page?: number;
  per_page?: number;
}

export const getLogs = async (filters: LogFilters = {}): Promise<PaginatedResponse<LogAktivitas>> => {
  const { data } = await client.get<PaginatedResponse<LogAktivitas>>('/log-aktivitas', { params: filters });
  return data;
};
