<script setup>
import { defineProps, computed, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';
import { 
  MapPin, 
  Clock, 
  Heart, 
  Smartphone,
  Award,
  Sparkles,
  Phone,
  MessageCircle,
  MessageSquare
} from 'lucide-vue-next';

const props = defineProps({
  ad: {
    type: Object,
    required: true
  }
});

const authStore = useAuthStore();
const router = useRouter();
const isFavorited = ref(false);
const favLoading = ref(false);

const whatsappUrl = computed(() => {
  if (!props.ad.phone) return '#';
  // Strip all non-digits
  let cleanNum = props.ad.phone.replace(/\D/g, '');
  
  if (cleanNum.length === 10 && (cleanNum.startsWith('09') || cleanNum.startsWith('07'))) {
    cleanNum = '251' + cleanNum.substring(1);
  } else if (cleanNum.startsWith('9') || cleanNum.startsWith('7')) {
    cleanNum = '251' + cleanNum;
  }
  
  const text = `Hello, I saw your listing "${props.ad.title}" on Dokma Gebya. Is it still available? http://localhost:5173/ads/${props.ad.id}`;
  return `https://wa.me/${cleanNum}?text=${encodeURIComponent(text)}`;
});

// Format date nicely
const timeAgo = computed(() => {
  if (!props.ad.created_at) return '';
  const date = new Date(props.ad.created_at);
  const now = new Date();
  const diffMs = now - date;
  const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
  
  if (diffDays === 0) {
    const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
    if (diffHours === 0) return 'Just now';
    return `${diffHours} hrs ago`;
  }
  if (diffDays === 1) return 'Yesterday';
  return `${diffDays} days ago`;
});

// Format pricing nicely
const formattedPrice = computed(() => {
  if (props.ad.price === null || props.ad.price === undefined) {
    return 'Contact for Price';
  }
  if (parseFloat(props.ad.price) === 0) {
    return 'Free';
  }
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'ETB',
    maximumFractionDigits: 0
  }).format(props.ad.price).replace('ETB', 'ETB ');
});

// Sync local favorited state on mount / update
onMounted(() => {
  if (authStore.user && props.ad.favorited_by) {
    isFavorited.value = props.ad.favorited_by.some(u => u.id === authStore.user.id);
  }
});

// Helper for local default category background illustrations if uploaded image is missing
const fallbackImage = computed(() => {
  // Return standard placeholders based on category slug
  const slug = props.ad.category?.slug || '';
  if (slug === 'vehicles') return 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=600&q=80';
  if (slug === 'real-estate') return 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=600&q=80';
  if (slug === 'electronics') return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=600&q=80';
  if (slug === 'jobs') return 'https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=600&q=80';
  if (slug === 'agriculture') return 'https://images.unsplash.com/photo-1500937386664-56d1dfef3854?auto=format&fit=crop&w=600&q=80';
  return 'https://images.unsplash.com/photo-1513151233558-d860c5398176?auto=format&fit=crop&w=600&q=80';
});

const handleFavorite = async (e) => {
  e.preventDefault();
  e.stopPropagation();
  
  if (!authStore.isAuthenticated) {
    router.push('/login');
    return;
  }

  favLoading.value = true;
  try {
    const res = await api.post(`/ads/${props.ad.id}/favorite`);
    isFavorited.value = res.data.favorited;
    
    // Sync store profile favorite count locally if available
    if (authStore.user) {
      if (res.data.favorited) {
        authStore.user.favorite_ads_count++;
      } else {
        authStore.user.favorite_ads_count = Math.max(0, authStore.user.favorite_ads_count - 1);
      }
    }
  } catch (err) {
    console.error('Error toggling favorite:', err);
  } finally {
    favLoading.value = false;
  }
};

import { onMounted } from 'vue';
</script>

<template>
  <div 
    class="bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-xl border transition-all duration-300 flex flex-col group relative"
    :class="[
      ad.premium_type === 'highlighted' ? 'border-brand-green border-2 ring-4 ring-brand-green/5' : 'border-slate-200/80',
      ad.premium_type === 'featured' ? 'ring-2 ring-brand-gold/30 border-brand-gold/50' : ''
    ]"
  >
    <!-- Premium Badges -->
    <div class="absolute top-3 left-3 z-10 flex flex-col space-y-1">
      <span 
        v-if="ad.premium_type === 'highlighted'" 
        class="flex items-center space-x-1 bg-brand-green text-white text-[10px] font-bold px-2.5 py-1 rounded-full shadow-md"
      >
        <Sparkles class="h-3 w-3 animate-pulse text-brand-gold" />
        <span>TOP</span>
      </span>
      <span 
        v-if="ad.premium_type === 'featured'" 
        class="flex items-center space-x-1 bg-brand-gold text-brand-blue text-[10px] font-extrabold px-2.5 py-1 rounded-full shadow-md"
      >
        <Award class="h-3 w-3" />
        <span>FEATURED</span>
      </span>
    </div>

    <!-- Favorite Button -->
    <button 
      @click="handleFavorite"
      class="absolute top-3 right-3 z-10 bg-white/90 hover:bg-white p-2 rounded-full shadow-md text-slate-400 hover:text-red-500 transition-all focus:outline-none"
      :class="{'text-red-500 scale-110': isFavorited}"
      :disabled="favLoading"
      title="Add to Favorites"
    >
      <Heart class="h-4.5 w-4.5" :fill="isFavorited ? '#ef4444' : 'none'" />
    </button>

    <!-- Thumbnail Section -->
    <RouterLink :to="`/ads/${ad.id}`" class="relative block pt-[65%] overflow-hidden bg-slate-100">
      <img 
        :src="ad.images && ad.images.length > 0 ? `http://127.0.0.1:8000${ad.images[0]}` : fallbackImage" 
        class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
        alt="Listing image"
        loading="lazy"
      />
      <!-- Negotiable Overlay -->
      <span v-if="ad.is_negotiable" class="absolute bottom-2 left-2 bg-slate-900/70 backdrop-blur-xs text-white text-[10px] font-medium px-2 py-0.5 rounded">
        Negotiable
      </span>
    </RouterLink>

    <!-- Details Section -->
    <div class="p-4 flex-grow flex flex-col justify-between">
      <div>
        <!-- Category & Time -->
        <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1.5">
          <span class="font-semibold text-brand-green uppercase tracking-wider">{{ ad.category?.name || 'General' }}</span>
          <span class="flex items-center space-x-1">
            <Clock class="h-3 w-3" />
            <span>{{ timeAgo }}</span>
          </span>
        </div>

        <!-- Title -->
        <RouterLink :to="`/ads/${ad.id}`" class="block">
          <h3 class="font-bold text-slate-800 text-sm sm:text-base leading-snug hover:text-brand-green line-clamp-2 min-h-[2.75rem] transition-colors mb-2">
            {{ ad.title }}
          </h3>
        </RouterLink>
      </div>

      <div>
        <!-- Pricing -->
        <div class="text-base sm:text-lg font-extrabold text-brand-blue mb-2.5">
          {{ formattedPrice }}
        </div>

        <!-- Custom Specification Badges (RAM, Storage, Condition, Year, etc.) -->
        <div v-if="ad.specifications && Object.keys(ad.specifications).length > 0" class="flex flex-wrap gap-1 mb-3">
          <span 
            v-if="ad.specifications.condition" 
            class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wide shrink-0"
          >
            {{ ad.specifications.condition }}
          </span>
          <span 
            v-if="ad.specifications.storage" 
            class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wide shrink-0"
          >
            {{ ad.specifications.storage }}
          </span>
          <span 
            v-if="ad.specifications.ram" 
            class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wide shrink-0"
          >
            {{ ad.specifications.ram }} Ram
          </span>
          <span 
            v-if="ad.specifications.sim" 
            class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wide shrink-0"
          >
            {{ ad.specifications.sim }}
          </span>
          
          <!-- Vehicle specific properties -->
          <span 
            v-if="ad.specifications.year" 
            class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wide shrink-0"
          >
            {{ ad.specifications.year }}
          </span>
          <span 
            v-if="ad.specifications.transmission" 
            class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wide shrink-0"
          >
            {{ ad.specifications.transmission }}
          </span>
          <span 
            v-if="ad.specifications.fuel_type" 
            class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wide shrink-0"
          >
            {{ ad.specifications.fuel_type }}
          </span>
        </div>

        <!-- Quick Action Communication Shortcuts at card bottom -->
        <div class="flex items-center space-x-2 pt-3 border-t border-slate-100 mt-2">
          <!-- Direct Call -->
          <a 
            :href="`tel:${ad.phone}`"
            class="h-8 w-8 rounded-full bg-brand-green hover:bg-brand-green-hover text-white flex items-center justify-center transition-all shadow-xs cursor-pointer shrink-0"
            title="Call Seller Direct"
            @click.stop
          >
            <Phone class="h-3.5 w-3.5" />
          </a>
          <!-- Direct WhatsApp -->
          <a 
            :href="whatsappUrl"
            target="_blank"
            class="h-8 w-8 rounded-full bg-[#25D366] hover:opacity-90 text-white flex items-center justify-center transition-all shadow-xs cursor-pointer shrink-0"
            title="Chat on WhatsApp"
            @click.stop
          >
            <MessageCircle class="h-3.5 w-3.5" />
          </a>
          <!-- In-app Chat Link (Redirects to ad detail with chat anchor) -->
          <RouterLink 
            :to="`/ads/${ad.id}#chat`"
            class="h-8 w-8 rounded-full bg-[#F28C28] hover:bg-[#E37A17] text-white flex items-center justify-center transition-all shadow-xs shrink-0"
            title="Send Message"
            @click.stop
          >
            <MessageSquare class="h-3.5 w-3.5" />
          </RouterLink>

          <!-- Location Badge -->
          <div class="flex-grow flex items-center justify-end text-[11px] text-slate-500 overflow-hidden pl-2">
            <span class="flex items-center space-x-0.5 truncate max-w-[95%]">
              <MapPin class="h-3.5 w-3.5 text-slate-400 shrink-0" />
              <span class="truncate">{{ ad.location }}</span>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
