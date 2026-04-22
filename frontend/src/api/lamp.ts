import client from './client';
import type { ApiResponse, LampStatus } from '../types';

export const getAllLampStatus = async (): Promise<Record<string, LampStatus>> => {
  const { data } = await client.get<ApiResponse<Record<string, LampStatus>>>('/lamp');
  return data.data;
};

export const toggleLamp = async (room: string, state: boolean): Promise<void> => {
  await client.post('/lamp/toggle', { room, state });
};
