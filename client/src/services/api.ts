import axios from 'axios';
import type { AxiosInstance, AxiosError } from 'axios';
import type {
  User,
  AuthResponse,
  RegisterData
} from '../types';

const API_BASE_URL = import.meta.env.VITE_API_URL || '/api';

class ApiService {
  private axios: AxiosInstance;

  constructor() {
    this.axios = axios.create({
      baseURL: API_BASE_URL,
      headers: {
        'Content-Type': 'application/json',
      },
    });

    // Request interceptor to add auth token
    this.axios.interceptors.request.use(
      (config) => {
        const token = localStorage.getItem('auth_token');
        if (token) {
          config.headers.Authorization = `Bearer ${token}`;
        }
        return config;
      },
      (error) => {
        return Promise.reject(error);
      }
    );

    // Response interceptor for error handling
    this.axios.interceptors.response.use(
      (response) => response,
      (error: AxiosError) => {
        if (error.response?.status === 401) {
          // Token expired or invalid
          localStorage.removeItem('auth_token');
          localStorage.removeItem('user');
          window.location.href = '/app/login';
        }
        return Promise.reject(error);
      }
    );
  }

  // Auth endpoints
  auth = {
    register: async (data: RegisterData): Promise<AuthResponse> => {
      const response = await this.axios.post<AuthResponse>('/auth/register', data);
      return response.data;
    },

    login: async (email: string, password: string): Promise<AuthResponse> => {
      const response = await this.axios.post<AuthResponse>('/auth/login', {
        email,
        password,
      });
      return response.data;
    },

    logout: async (): Promise<void> => {
      await this.axios.post('/auth/logout');
    },

    getCurrentUser: async (): Promise<User> => {
      const response = await this.axios.get<{ success: boolean; data: { user: User } }>(
        '/auth/me'
      );
      return response.data.data.user;
    },
  };

  // Example: Items endpoints (replace with your own)
  items = {
    list: async (): Promise<any> => {
      const response = await this.axios.get('/items');
      return response.data;
    },

    get: async (id: number): Promise<any> => {
      const response = await this.axios.get(`/items/${id}`);
      return response.data;
    },

    create: async (data: any): Promise<any> => {
      const response = await this.axios.post('/items', data);
      return response.data;
    },

    update: async (id: number, data: any): Promise<any> => {
      const response = await this.axios.put(`/items/${id}`, data);
      return response.data;
    },

    delete: async (id: number): Promise<void> => {
      await this.axios.delete(`/items/${id}`);
    },
  };
}

export const api = new ApiService();
export default api;
