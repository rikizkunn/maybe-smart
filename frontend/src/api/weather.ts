import client from './client';
import type { ApiResponse, WeatherData } from '../types';

export const getWeather = async (): Promise<WeatherData> => {
  const { data } = await client.get<ApiResponse<WeatherData>>('/weather');
  return data.data;
};
