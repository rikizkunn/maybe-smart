import client from './client';
import type { ApiResponse, DashboardStats } from '../types';

export const getDashboardStats = async (): Promise<DashboardStats> => {
  const { data } = await client.get<ApiResponse<DashboardStats>>('/dashboard');
  return data.data;
};
