<script setup>
import { ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { Mail, Lock, LogIn, Loader } from 'lucide-vue-next';

const authStore = useAuthStore();
const router = useRouter();

const email = ref('');
const password = ref('');
const formError = ref('');
const loading = ref(false);

const handleLogin = async () => {
  if (!email.value || !password.value) {
    formError.value = 'Please fill out all fields.';
    return;
  }

  loading.value = true;
  formError.value = '';

  try {
    const success = await authStore.login(email.value, password.value);
    if (success) {
      // Redirect based on role
      if (authStore.isAdmin) {
        router.push('/admin');
      } else {
        router.push('/dashboard');
      }
    }
  } catch (err) {
    formError.value = err.response?.data?.message || 'Login failed. Please verify your credentials.';
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div class="max-w-md mx-auto px-4 py-16 sm:py-24">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl overflow-hidden p-6 sm:p-8 space-y-6 animate-slide-up">
      <!-- Title header -->
      <div class="text-center">
        <div class="h-12 w-12 bg-brand-green/10 text-brand-green rounded-2xl flex items-center justify-center mx-auto mb-4">
          <LogIn class="h-6 w-6" />
        </div>
        <h1 class="text-2xl font-black text-brand-blue tracking-tight">Sign In</h1>
        <p class="text-xs text-slate-400 mt-1 uppercase font-semibold tracking-wider">Welcome back to Dokma Gebya</p>
      </div>

      <!-- Auth error alert -->
      <div 
        v-if="formError" 
        class="p-4 bg-red-50 border border-red-100 text-red-700 text-xs font-semibold rounded-xl text-center"
      >
        {{ formError }}
      </div>

      <!-- Form -->
      <form @submit.prevent="handleLogin" class="space-y-4">
        <!-- Phone or Email -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Phone number or Email</label>
          <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-slate-700 focus-within:border-brand-green transition-colors">
            <Mail class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <input 
              v-model="email" 
              type="text" 
              placeholder="e.g. 0911223344 or admin@ads.com" 
              class="w-full bg-transparent focus:outline-none text-sm placeholder:text-slate-400 font-semibold"
              required
            />
          </div>
        </div>

        <!-- Password -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Password</label>
          <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-slate-700 focus-within:border-brand-green transition-colors">
            <Lock class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <input 
              v-model="password" 
              type="password" 
              placeholder="••••••••" 
              class="w-full bg-transparent focus:outline-none text-sm placeholder:text-slate-400 font-semibold"
              required
            />
          </div>
        </div>

        <!-- Submit Button -->
        <button 
          type="submit"
          :disabled="loading"
          class="w-full bg-brand-green hover:bg-brand-green-hover text-white py-3.5 rounded-xl font-bold transition-all shadow-md shadow-brand-green/10 flex items-center justify-center space-x-2 text-sm cursor-pointer disabled:opacity-50"
        >
          <Loader v-if="loading" class="h-5 w-5 animate-spin" />
          <span v-else>Sign In</span>
        </button>
      </form>

      <hr class="border-slate-100">

      <!-- Redirect to Register -->
      <div class="text-center text-xs text-slate-500 font-medium">
        Don't have an account yet?
        <RouterLink to="/register" class="text-brand-green hover:text-brand-green-hover font-bold ml-1 hover:underline">
          Register here
        </RouterLink>
      </div>

    </div>
  </div>
</template>
