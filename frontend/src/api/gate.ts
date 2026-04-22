import client from './client';
import type { ApiResponse } from '../types';

export const getGateStatus = async (): Promise<{ status: string }> => {
  const { data } = await client.get<ApiResponse<{ status: string }>>('/gate/status');
  return data.data;
};

export const openGate = async (): Promise<void> => {
  await client.post('/gate/open');
};

export const closeGate = async (): Promise<void> => {
  await client.post('/gate/close');
};
