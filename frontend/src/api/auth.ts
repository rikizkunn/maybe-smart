import client from './client';
import type { ApiResponse, LoginResponse, User } from '../types';

export const login = async (email: string, password: string): Promise<LoginResponse> => {
  const { data } = await client.post<ApiResponse<LoginResponse>>('/auth/login', { email, password });
  return data.data;
};

export const logout = async (): Promise<void> => {
  await client.post('/auth/logout');
  localStorage.removeItem('auth_token');
};

export const getMe = async (): Promise<User> => {
  const { data } = await client.get<ApiResponse<User>>('/auth/me');
  return data.data;
};
