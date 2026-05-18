import { defineStore } from 'pinia';
import api from '../services/api';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('auth_token') || null,
    loading: false,
    error: null,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token,
    isAdmin: (state) => state.user?.role === 'admin',
    userName: (state) => state.user?.name || 'User',
    userRole: (state) => state.user?.role || 'guest',
  },

  actions: {
    async register(name, phone, password, password_confirmation) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.post('/register', {
          name,
          phone,
          password,
          password_confirmation,
        });

        const { access_token, user } = response.data;
        this.token = access_token;
        this.user = user;
        localStorage.setItem('auth_token', access_token);
        localStorage.setItem('user_role', user.role);
        return true;
      } catch (err) {
        this.error = err.response?.data?.message || 'Registration failed.';
        throw err;
      } finally {
        this.loading = false;
      }
    },

    async login(login, password) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.post('/login', { login, password });
        const { access_token, user } = response.data;
        this.token = access_token;
        this.user = user;
        localStorage.setItem('auth_token', access_token);
        localStorage.setItem('user_role', user.role);
        return true;
      } catch (err) {
        this.error = err.response?.data?.message || 'Login failed. Please check credentials.';
        throw err;
      } finally {
        this.loading = false;
      }
    },

    async logout() {
      try {
        await api.post('/logout');
      } catch (err) {
        console.error('Logout error on server:', err);
      } finally {
        this.token = null;
        this.user = null;
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user_role');
      }
    },

    async fetchProfile() {
      if (!this.token) return null;
      this.loading = true;
      try {
        const response = await api.get('/profile');
        this.user = response.data;
        localStorage.setItem('user_role', this.user.role);
        return this.user;
      } catch (err) {
        console.error('Failed to fetch user profile:', err);
        this.logout();
        throw err;
      } finally {
        this.loading = false;
      }
    },

    async updateProfile(formData) {
      this.loading = true;
      this.error = null;
      try {
        const response = await api.post('/profile', formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        });
        this.user = response.data.user;
        return true;
      } catch (err) {
        this.error = err.response?.data?.message || 'Profile update failed.';
        throw err;
      } finally {
        this.loading = false;
      }
    },
  },
});
