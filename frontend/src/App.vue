<script setup>
import { onMounted } from 'vue';
import { RouterView, RouterLink, useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';
import { 
  PlusCircle, 
  User, 
  LogOut, 
  Search, 
  Menu, 
  X, 
  MessageSquare,
  Shield,
  Heart,
  Briefcase,
  Grid
} from 'lucide-vue-next';
import { ref } from 'vue';

const authStore = useAuthStore();
const router = useRouter();
const mobileMenuOpen = ref(false);

const handleLogout = async () => {
  await authStore.logout();
  router.push('/');
  mobileMenuOpen.value = false;
};

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value;
};

onMounted(() => {
  if (authStore.token) {
    authStore.fetchProfile().catch(() => {});
  }
});
</script>

<template>
  <div class="min-h-screen bg-slate-50 font-sans text-slate-800 flex flex-col antialiased">
    <!-- Navbar -->
    <header class="bg-brand-blue text-white sticky top-0 z-50 shadow-md">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 sm:h-20">
          <!-- Logo -->
          <div class="flex items-center">
            <RouterLink to="/" class="flex items-center space-x-2 sm:space-x-3 group">
              <div class="bg-brand-green p-2 rounded-lg text-white font-bold tracking-tight text-xl transform group-hover:scale-105 transition-all animate-pulse">
                ዶክማ
              </div>
              <div>
                <span class="text-lg sm:text-xl font-extrabold tracking-tight block leading-tight">DOKMA GEBYA</span>
                <span class="text-[10px] text-brand-gold font-semibold tracking-wider uppercase block">Classified Platform</span>
              </div>
            </RouterLink>
          </div>

          <!-- Desktop Navigation -->
          <nav class="hidden md:flex items-center space-x-6">
            <RouterLink to="/" class="text-sm font-medium hover:text-brand-green transition-colors">Home</RouterLink>
            <RouterLink to="/search" class="text-sm font-medium hover:text-brand-green transition-colors">Browse Ads</RouterLink>
            <RouterLink to="/about" class="text-sm font-medium hover:text-brand-green transition-colors">About</RouterLink>
            <RouterLink to="/contact" class="text-sm font-medium hover:text-brand-green transition-colors">Contact</RouterLink>
          </nav>

          <!-- Action Buttons / User Menu -->
          <div class="hidden md:flex items-center space-x-4">
            <!-- Saved Favorites -->
            <RouterLink 
              v-if="authStore.isAuthenticated" 
              to="/dashboard?tab=favorites" 
              class="p-2 text-slate-300 hover:text-red-400 transition-colors relative"
              title="My Favorites"
            >
              <Heart class="h-6 w-6" />
              <span v-if="authStore.user?.favorite_ads_count > 0" class="absolute top-0 right-0 block h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-brand-blue"></span>
            </RouterLink>

            <!-- Inbox -->
            <RouterLink 
              v-if="authStore.isAuthenticated" 
              to="/dashboard?tab=messages" 
              class="p-2 text-slate-300 hover:text-brand-green transition-colors relative"
              title="My Inbox"
            >
              <MessageSquare class="h-6 w-6" />
              <span v-if="authStore.user?.unread_messages_count > 0" class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-brand-green text-[10px] font-bold text-white ring-2 ring-brand-blue">
                {{ authStore.user.unread_messages_count }}
              </span>
            </RouterLink>

            <!-- Admin Panel -->
            <RouterLink 
              v-if="authStore.isAdmin" 
              to="/admin" 
              class="flex items-center space-x-1.5 bg-brand-gold/20 text-brand-gold px-3 py-1.5 rounded-md border border-brand-gold/30 text-xs font-semibold hover:bg-brand-gold hover:text-brand-blue transition-all"
            >
              <Shield class="h-4 w-4" />
              <span>Admin Hub</span>
            </RouterLink>

            <!-- User Auth Controls -->
            <div v-if="authStore.isAuthenticated" class="flex items-center space-x-3">
              <RouterLink to="/dashboard" class="flex items-center space-x-2 hover:text-brand-green transition-colors">
                <img 
                  v-if="authStore.user?.avatar" 
                  :src="authStore.user.avatar" 
                  class="h-8 w-8 rounded-full border-2 border-brand-green object-cover" 
                  alt="Avatar"
                />
                <div v-else class="h-8 w-8 rounded-full border-2 border-brand-green bg-brand-green/20 flex items-center justify-center text-brand-green">
                  <User class="h-4 w-4" />
                </div>
                <span class="text-sm font-medium">{{ authStore.userName }}</span>
              </RouterLink>
              <button @click="handleLogout" class="text-slate-300 hover:text-red-400 p-1.5 transition-colors" title="Sign Out">
                <LogOut class="h-5 w-5" />
              </button>
            </div>
            <div v-else class="flex items-center space-x-3">
              <RouterLink to="/login" class="text-sm font-semibold hover:text-brand-green transition-colors">Sign In</RouterLink>
              <RouterLink to="/register" class="bg-white/10 hover:bg-white/20 border border-white/20 px-4 py-2 rounded-lg text-sm font-semibold transition-colors">Register</RouterLink>
            </div>

            <!-- Post Ad Button -->
            <RouterLink to="/post-ad" class="flex items-center space-x-2 bg-brand-green hover:bg-brand-green-hover text-white px-4 py-2.5 rounded-lg text-sm font-bold shadow-lg shadow-brand-green/20 transform hover:-translate-y-0.5 transition-all">
              <PlusCircle class="h-5 w-5" />
              <span>Post Ad</span>
            </RouterLink>
          </div>

          <!-- Mobile menu button -->
          <div class="md:hidden flex items-center space-x-3">
            <RouterLink v-if="authStore.isAuthenticated" to="/post-ad" class="flex items-center space-x-1 bg-brand-green hover:bg-brand-green-hover text-white px-3 py-1.5 rounded-md text-xs font-bold transition-all">
              <PlusCircle class="h-4 w-4" />
              <span>Post</span>
            </RouterLink>
            <button @click="toggleMobileMenu" class="text-slate-300 hover:text-white p-2 rounded-md transition-colors">
              <Menu v-if="!mobileMenuOpen" class="h-6 w-6" />
              <X v-else class="h-6 w-6" />
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Menu -->
      <div v-if="mobileMenuOpen" class="md:hidden bg-brand-blue-hover border-t border-white/10">
        <div class="px-2 pt-2 pb-4 space-y-1 sm:px-3 text-sm">
          <RouterLink to="/" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-medium text-slate-200 hover:bg-brand-blue hover:text-white transition-all">Home</RouterLink>
          <RouterLink to="/search" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-medium text-slate-200 hover:bg-brand-blue hover:text-white transition-all">Browse Ads</RouterLink>
          <RouterLink to="/about" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-medium text-slate-200 hover:bg-brand-blue hover:text-white transition-all">About Us</RouterLink>
          <RouterLink to="/contact" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-medium text-slate-200 hover:bg-brand-blue hover:text-white transition-all">Contact Support</RouterLink>
          
          <hr class="border-white/10 my-2">
          
          <div v-if="authStore.isAuthenticated" class="space-y-1">
            <RouterLink to="/dashboard" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-semibold text-brand-green flex items-center space-x-2">
              <User class="h-4 w-4" />
              <span>My Profile ({{ authStore.userName }})</span>
            </RouterLink>
            <RouterLink v-if="authStore.isAdmin" to="/admin" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-semibold text-brand-gold flex items-center space-x-2">
              <Shield class="h-4 w-4" />
              <span>Admin Hub</span>
            </RouterLink>
            <RouterLink to="/dashboard?tab=messages" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-medium text-slate-200 hover:bg-brand-blue hover:text-white flex items-center justify-between">
              <span class="flex items-center space-x-2">
                <MessageSquare class="h-4 w-4" />
                <span>Inbox Messages</span>
              </span>
              <span v-if="authStore.user?.unread_messages_count > 0" class="bg-brand-green text-white text-xs px-2 py-0.5 rounded-full font-bold">
                {{ authStore.user.unread_messages_count }}
              </span>
            </RouterLink>
            <RouterLink to="/dashboard?tab=favorites" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-md font-medium text-slate-200 hover:bg-brand-blue hover:text-white flex items-center space-x-2">
              <Heart class="h-4 w-4" />
              <span>Saved Favorites</span>
            </RouterLink>
            <button @click="handleLogout" class="w-full text-left block px-3 py-2.5 rounded-md font-medium text-red-400 hover:bg-brand-blue transition-all flex items-center space-x-2">
              <LogOut class="h-4 w-4" />
              <span>Sign Out</span>
            </button>
          </div>
          <div v-else class="grid grid-cols-2 gap-2 pt-2 px-3">
            <RouterLink to="/login" @click="mobileMenuOpen = false" class="bg-white/5 border border-white/10 hover:bg-white/10 text-center py-2.5 rounded-lg font-semibold text-white transition-all">Sign In</RouterLink>
            <RouterLink to="/register" @click="mobileMenuOpen = false" class="bg-brand-green hover:bg-brand-green-hover text-center py-2.5 rounded-lg font-semibold text-white transition-all">Register</RouterLink>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-grow">
      <RouterView />
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 pt-16 pb-8 border-t border-slate-800">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
          <!-- Column 1: Intro -->
          <div>
            <div class="flex items-center space-x-2 mb-4">
              <div class="bg-brand-green px-2 py-1 rounded text-white font-bold text-lg">ዶ</div>
              <span class="text-white text-lg font-bold tracking-wider">DOKMA GEBYA</span>
            </div>
            <p class="text-sm text-slate-400 leading-relaxed mb-4">
              The premier digital classifieds marketplace in Ethiopia. Buy, sell, trade, and find real estate, cars, electronics, services, and jobs in Addis Ababa and beyond. Fast, lightweight, and fully optimized for local connections.
            </p>
          </div>

          <!-- Column 2: Categories -->
          <div>
            <h3 class="text-white font-semibold text-sm tracking-wider uppercase mb-4">Categories</h3>
            <ul class="space-y-2 text-sm">
              <li><RouterLink to="/search?category=vehicles" class="hover:text-white transition-colors">Vehicles & Cars</RouterLink></li>
              <li><RouterLink to="/search?category=real-estate" class="hover:text-white transition-colors">Real Estate & Houses</RouterLink></li>
              <li><RouterLink to="/search?category=electronics" class="hover:text-white transition-colors">Phones & Electronics</RouterLink></li>
              <li><RouterLink to="/search?category=jobs" class="hover:text-white transition-colors">Jobs & Positions</RouterLink></li>
              <li><RouterLink to="/search?category=agriculture" class="hover:text-white transition-colors">Agriculture products</RouterLink></li>
            </ul>
          </div>

          <!-- Column 3: Platform -->
          <div>
            <h3 class="text-white font-semibold text-sm tracking-wider uppercase mb-4">Platform</h3>
            <ul class="space-y-2 text-sm">
              <li><RouterLink to="/about" class="hover:text-white transition-colors">About Our Platform</RouterLink></li>
              <li><RouterLink to="/contact" class="hover:text-white transition-colors">Contact Support</RouterLink></li>
              <li><RouterLink to="/post-ad" class="hover:text-white transition-colors">Post a Free Listing</RouterLink></li>
              <li><RouterLink to="/dashboard" class="hover:text-white transition-colors">My Seller Dashboard</RouterLink></li>
            </ul>
          </div>

          <!-- Column 4: Safe Buying -->
          <div>
            <h3 class="text-white font-semibold text-sm tracking-wider uppercase mb-4">Safe Trading Tips</h3>
            <ul class="space-y-2 text-sm leading-relaxed">
              <li>🤝 Always meet in public places (e.g. malls, banks)</li>
              <li>🔍 Thoroughly inspect items before paying</li>
              <li>❌ NEVER make advance payments (deposit)</li>
              <li>📲 Verify CBE Birr or Telebirr transactions in your app directly</li>
            </ul>
          </div>
        </div>

        <hr class="border-slate-800 my-8">

        <!-- Bottom details -->
        <div class="flex flex-col sm:flex-row items-center justify-between text-xs space-y-4 sm:space-y-0">
          <div>
            &copy; 2026 Dokma Gebya Classifieds Platform. All rights reserved.
          </div>
          <div class="flex space-x-6">
            <span class="flex items-center text-slate-500">
              ⚡ Highly Optimized for Low-Speed Network Coverage
            </span>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>
