<script setup>
import { ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { UserPlus, Mail, Phone, Lock, User, Loader } from 'lucide-vue-next';

const authStore = useAuthStore();
const router = useRouter();

const name = ref('');
const phone = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const formError = ref('');
const loading = ref(false);

const handleRegister = async () => {
  if (!name.value || !phone.value || !password.value || !passwordConfirmation.value) {
    formError.value = 'Please fill out all required fields.';
    return;
  }

  if (password.value !== passwordConfirmation.value) {
    formError.value = 'Passwords do not match.';
    return;
  }

  loading.value = true;
  formError.value = '';

  try {
    const success = await authStore.register(
      name.value,
      phone.value,
      password.value,
      passwordConfirmation.value
    );
    if (success) {
      router.push('/dashboard');
    }
  } catch (err) {
    formError.value = err.response?.data?.message || 'Registration failed. This phone number may already be registered.';
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div class="max-w-md mx-auto px-4 py-12 sm:py-20">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl overflow-hidden p-6 sm:p-8 space-y-6 animate-slide-up">
      <!-- Title header -->
      <div class="text-center">
        <div class="h-12 w-12 bg-brand-green/10 text-brand-green rounded-2xl flex items-center justify-center mx-auto mb-4">
          <UserPlus class="h-6 w-6" />
        </div>
        <h1 class="text-2xl font-black text-brand-blue tracking-tight">Register Account</h1>
        <p class="text-xs text-slate-400 mt-1 uppercase font-semibold tracking-wider">Join our classifieds community</p>
      </div>

      <!-- Auth error alert -->
      <div 
        v-if="formError" 
        class="p-4 bg-red-50 border border-red-100 text-red-700 text-xs font-semibold rounded-xl text-center"
      >
        {{ formError }}
      </div>

      <!-- Form -->
      <form @submit.prevent="handleRegister" class="space-y-4">
        <!-- Full Name -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Full Name <span class="text-red-500">*</span></label>
          <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-700 focus-within:border-brand-green transition-colors">
            <User class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <input 
              v-model="name" 
              type="text" 
              placeholder="e.g. Almaz Abebe" 
              class="w-full bg-transparent focus:outline-none text-sm placeholder:text-slate-400 font-semibold"
              required
            />
          </div>
        </div>

        <!-- Phone -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Phone Number <span class="text-red-500">*</span></label>
          <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-700 focus-within:border-brand-green transition-colors">
            <Phone class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <input 
              v-model="phone" 
              type="tel" 
              placeholder="e.g. 0911223344" 
              class="w-full bg-transparent focus:outline-none text-sm placeholder:text-slate-400 font-semibold"
              required
            />
          </div>
        </div>

        <!-- Password -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Password <span class="text-red-500">*</span></label>
          <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-700 focus-within:border-brand-green transition-colors">
            <Lock class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <input 
              v-model="password" 
              type="password" 
              placeholder="Min 6 characters" 
              class="w-full bg-transparent focus:outline-none text-sm placeholder:text-slate-400 font-semibold"
              required
            />
          </div>
        </div>

        <!-- Confirm Password -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Confirm Password <span class="text-red-500">*</span></label>
          <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-700 focus-within:border-brand-green transition-colors">
            <Lock class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <input 
              v-model="passwordConfirmation" 
              type="password" 
              placeholder="Repeat password" 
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
          <span v-else>Register</span>
        </button>
      </form>

      <hr class="border-slate-100">

      <!-- Redirect to Login -->
      <div class="text-center text-xs text-slate-500 font-medium">
        Already have an account?
        <RouterLink to="/login" class="text-brand-green hover:text-brand-green-hover font-bold ml-1 hover:underline">
          Sign in here
        </RouterLink>
      </div>

    </div>
  </div>
</template>
