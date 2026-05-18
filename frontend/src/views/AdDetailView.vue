<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import { useRoute, useRouter, RouterLink } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';
import AdCard from '../components/AdCard.vue';
import { 
  MapPin, 
  Clock, 
  Eye, 
  Phone, 
  Mail, 
  MessageSquare,
  MessageCircle,
  ShieldAlert,
  ChevronLeft,
  ChevronRight,
  User,
  Heart,
  Share2,
  Send,
  Loader
} from 'lucide-vue-next';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

// State
const ad = ref(null);
const relatedAds = ref([]);
const loading = ref(true);
const activeImageIndex = ref(0);
const phoneRevealed = ref(false);
const isFavorited = ref(false);
const favLoading = ref(false);

// Chat / Messaging
const chatMessage = ref('');
const chatSending = ref(false);
const chatStatus = ref(null); // success, error

// Price formatting
const formattedPrice = computed(() => {
  if (!ad.value) return '';
  if (ad.value.price === null || ad.value.price === undefined) return 'Contact for Price';
  if (parseFloat(ad.value.price) === 0) return 'Free';
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'ETB',
    maximumFractionDigits: 0
  }).format(ad.value.price).replace('ETB', 'ETB ');
});

const whatsappUrl = computed(() => {
  if (!ad.value || !ad.value.phone) return '';
  let raw = ad.value.phone.replace(/\D/g, ''); // keep only digits
  if (raw.startsWith('0')) {
    raw = '251' + raw.substring(1);
  } else if (raw.startsWith('+')) {
    raw = raw.substring(1);
  } else if (!raw.startsWith('251')) {
    raw = '251' + raw;
  }
  return `https://wa.me/${raw}?text=${encodeURIComponent('Hello, I am interested in your listing on Dokma Gebya: ' + ad.value.title + ' (http://127.0.0.1:5173/ads/' + ad.value.id + ')')}`;
});

const loadAdDetails = async () => {
  loading.value = true;
  phoneRevealed.value = false;
  activeImageIndex.value = 0;
  chatStatus.value = null;
  chatMessage.value = '';

  try {
    const res = await api.get(`/ads/${route.params.id}`);
    ad.value = res.data.ad;
    relatedAds.value = res.data.related;

    // Check if favorited
    if (authStore.user && ad.value.favorited_by) {
      isFavorited.value = ad.value.favorited_by.some(u => u.id === authStore.user.id);
    }
  } catch (err) {
    console.error('Error loading ad details:', err);
    router.push('/');
  } finally {
    loading.value = false;
  }
};

const handleFavorite = async () => {
  if (!authStore.isAuthenticated) {
    router.push('/login');
    return;
  }

  favLoading.value = true;
  try {
    const res = await api.post(`/ads/${ad.value.id}/favorite`);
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

// Send direct inbox message to seller
const sendChatMessage = async () => {
  if (!authStore.isAuthenticated) {
    router.push('/login');
    return;
  }

  if (!chatMessage.value.trim()) return;

  chatSending.value = true;
  chatStatus.value = null;

  try {
    await api.post('/messages', {
      ad_id: ad.value.id,
      receiver_id: ad.value.user_id,
      message: chatMessage.value.trim()
    });

    chatStatus.value = {
      type: 'success',
      text: 'Your message has been sent successfully! Check your inbox in the dashboard for replies.'
    };
    chatMessage.value = '';
  } catch (err) {
    chatStatus.value = {
      type: 'error',
      text: err.response?.data?.message || 'Failed to send your message. Please try again.'
    };
  } finally {
    chatSending.value = false;
  }
};

const fallbackImage = computed(() => {
  if (!ad.value) return '';
  const slug = ad.value.category?.slug || '';
  if (slug === 'vehicles') return 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=800&q=80';
  if (slug === 'real-estate') return 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=800&q=80';
  if (slug === 'electronics') return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=800&q=80';
  if (slug === 'jobs') return 'https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=800&q=80';
  if (slug === 'agriculture') return 'https://images.unsplash.com/photo-1500937386664-56d1dfef3854?auto=format&fit=crop&w=800&q=80';
  return 'https://images.unsplash.com/photo-1513151233558-d860c5398176?auto=format&fit=crop&w=800&q=80';
});

const copyLink = () => {
  navigator.clipboard.writeText(window.location.href);
  alert('Ad page link copied to clipboard!');
};

// Listen for route parameter changes (e.g. clicking related ads)
watch(() => route.params.id, () => {
  loadAdDetails();
});

onMounted(() => {
  loadAdDetails();
});
</script>

<template>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <!-- Breadcrumbs -->
    <div v-if="ad" class="text-xs sm:text-sm text-slate-500 mb-6 flex items-center space-x-2">
      <RouterLink to="/" class="hover:text-brand-green">Home</RouterLink>
      <span>/</span>
      <RouterLink :to="`/search?category=${ad.category?.slug}`" class="hover:text-brand-green">{{ ad.category?.name }}</RouterLink>
      <span>/</span>
      <span class="text-slate-700 truncate font-semibold">{{ ad.title }}</span>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="loading" class="animate-pulse space-y-8">
      <div class="h-8 bg-slate-200 rounded w-1/2"></div>
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 h-[450px] bg-slate-200 rounded-2xl"></div>
        <div class="h-[400px] bg-slate-200 rounded-2xl"></div>
      </div>
    </div>

    <div v-else-if="ad" class="space-y-12">
      <!-- Main Content Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        
        <!-- Left Side: Images & Ad details -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden p-4 sm:p-6">
            
            <!-- Ad Header details -->
            <div class="flex items-start justify-between mb-6">
              <div>
                <span class="inline-block text-[10px] sm:text-xs font-bold text-brand-green uppercase tracking-wider bg-brand-green/10 px-2.5 py-1 rounded-full mb-3">
                  {{ ad.category?.name }}
                </span>
                <h1 class="text-xl sm:text-3xl font-extrabold text-brand-blue tracking-tight leading-tight mb-2">
                  {{ ad.title }}
                </h1>
                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500">
                  <span class="flex items-center space-x-1">
                    <MapPin class="h-4 w-4" />
                    <span>{{ ad.location }}</span>
                  </span>
                  <span class="flex items-center space-x-1">
                    <Clock class="h-4 w-4" />
                    <span>Published: {{ new Date(ad.created_at).toLocaleDateString() }}</span>
                  </span>
                  <span class="flex items-center space-x-1">
                    <Eye class="h-4 w-4" />
                    <span>{{ ad.views }} views</span>
                  </span>
                </div>
              </div>

              <!-- Premium Boost indicator in details -->
              <span v-if="ad.premium_type !== 'free'" class="bg-brand-gold text-brand-blue font-bold px-3 py-1.5 rounded-xl text-xs flex items-center space-x-1 select-none">
                <span>PREMIUM</span>
              </span>
            </div>

            <!-- Image Gallery Container -->
            <div class="space-y-4">
              <!-- Main view box -->
              <div class="relative pt-[56%] bg-slate-100 rounded-2xl overflow-hidden border border-slate-100">
                <img 
                  :src="ad.images && ad.images.length > 0 ? `http://127.0.0.1:8000${ad.images[activeImageIndex]}` : fallbackImage"
                  class="absolute inset-0 w-full h-full object-contain"
                  alt="Product Image"
                />
                
                <!-- Navigation buttons (only if multiple images) -->
                <div v-if="ad.images && ad.images.length > 1" class="absolute inset-y-0 inset-x-4 flex items-center justify-between pointer-events-none">
                  <button 
                    @click="activeImageIndex = (activeImageIndex === 0 ? ad.images.length - 1 : activeImageIndex - 1)"
                    class="bg-white/80 p-2 rounded-full shadow-md text-slate-800 pointer-events-auto hover:bg-white"
                  >
                    <ChevronLeft class="h-5 w-5" />
                  </button>
                  <button 
                    @click="activeImageIndex = (activeImageIndex === ad.images.length - 1 ? 0 : activeImageIndex + 1)"
                    class="bg-white/80 p-2 rounded-full shadow-md text-slate-800 pointer-events-auto hover:bg-white"
                  >
                    <ChevronRight class="h-5 w-5" />
                  </button>
                </div>
              </div>

              <!-- Thumbnails row -->
              <div v-if="ad.images && ad.images.length > 1" class="flex flex-wrap gap-2 pt-2">
                <button 
                  v-for="(img, idx) in ad.images" 
                  :key="idx"
                  @click="activeImageIndex = idx"
                  class="w-16 h-12 sm:w-20 sm:h-16 rounded-lg overflow-hidden border-2 bg-slate-100 shrink-0"
                  :class="idx === activeImageIndex ? 'border-brand-green' : 'border-transparent'"
                >
                  <img :src="`http://127.0.0.1:8000${img}`" class="w-full h-full object-cover" />
                </button>
              </div>
            </div>

            <!-- Product Specifications Table -->
            <div v-if="ad.specifications && Object.keys(ad.specifications).length > 0" class="mt-8 border-t border-slate-100 pt-6">
              <h3 class="font-extrabold text-brand-blue text-lg mb-4">Product Specifications</h3>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div v-if="ad.specifications.condition" class="bg-slate-50 border border-slate-100 rounded-2xl p-3">
                  <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Condition</span>
                  <span class="text-xs font-black text-slate-800 mt-1 block">{{ ad.specifications.condition }}</span>
                </div>
                <div v-if="ad.specifications.storage" class="bg-slate-50 border border-slate-100 rounded-2xl p-3">
                  <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Storage Capacity</span>
                  <span class="text-xs font-black text-slate-800 mt-1 block">{{ ad.specifications.storage }}</span>
                </div>
                <div v-if="ad.specifications.ram" class="bg-slate-50 border border-slate-100 rounded-2xl p-3">
                  <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">RAM size</span>
                  <span class="text-xs font-black text-slate-800 mt-1 block">{{ ad.specifications.ram }} Ram</span>
                </div>
                <div v-if="ad.specifications.sim" class="bg-slate-50 border border-slate-100 rounded-2xl p-3">
                  <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">SIM Slot</span>
                  <span class="text-xs font-black text-slate-800 mt-1 block">{{ ad.specifications.sim }}</span>
                </div>
                
                <!-- Vehicle specific properties -->
                <div v-if="ad.specifications.year" class="bg-slate-50 border border-slate-100 rounded-2xl p-3">
                  <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Model Year</span>
                  <span class="text-xs font-black text-slate-800 mt-1 block">{{ ad.specifications.year }}</span>
                </div>
                <div v-if="ad.specifications.transmission" class="bg-slate-50 border border-slate-100 rounded-2xl p-3">
                  <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Transmission</span>
                  <span class="text-xs font-black text-slate-800 mt-1 block">{{ ad.specifications.transmission }}</span>
                </div>
                <div v-if="ad.specifications.fuel_type" class="bg-slate-50 border border-slate-100 rounded-2xl p-3">
                  <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">Fuel type</span>
                  <span class="text-xs font-black text-slate-800 mt-1 block">{{ ad.specifications.fuel_type }}</span>
                </div>
              </div>
            </div>

            <!-- Ad Details Text -->
            <div class="mt-8 border-t border-slate-100 pt-6">
              <h3 class="font-extrabold text-brand-blue text-lg mb-3">Item Description</h3>
              <p class="text-slate-600 text-sm sm:text-base leading-relaxed whitespace-pre-line">
                {{ ad.description }}
              </p>
            </div>
          </div>
        </div>

        <!-- Right Side: Contact, Price, Actions -->
        <div class="space-y-6">
          <!-- Price & Primary Actions Card -->
          <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 space-y-6">
            <div>
              <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Price</span>
              <div class="text-2xl sm:text-3xl font-black text-brand-blue leading-none mt-1">
                {{ formattedPrice }}
              </div>
              <span v-if="ad.is_negotiable" class="inline-block mt-2 bg-brand-green/10 text-brand-green text-xs font-semibold px-2.5 py-1 rounded-md">
                Negotiable
              </span>
            </div>

            <!-- Favorite / Share buttons -->
            <div class="grid grid-cols-2 gap-3">
              <button 
                @click="handleFavorite"
                class="flex items-center justify-center space-x-1.5 border border-slate-200 hover:bg-slate-50 py-2.5 rounded-xl text-xs font-bold text-slate-600 transition-all cursor-pointer"
                :class="{'text-red-500 border-red-200 bg-red-50/50': isFavorited}"
              >
                <Heart class="h-4.5 w-4.5" :fill="isFavorited ? '#ef4444' : 'none'" />
                <span>{{ isFavorited ? 'Saved' : 'Save Ad' }}</span>
              </button>
              <button 
                @click="copyLink"
                class="flex items-center justify-center space-x-1.5 border border-slate-200 hover:bg-slate-50 py-2.5 rounded-xl text-xs font-bold text-slate-600 transition-all cursor-pointer"
              >
                <Share2 class="h-4.5 w-4.5" />
                <span>Share Ad</span>
              </button>
            </div>

            <!-- Phone Reveal Panel -->
            <div class="space-y-3 pt-2 border-t border-slate-100 animate-fade-in">
              <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Seller Phone Contact</span>
              
              <button 
                v-if="!phoneRevealed"
                @click="phoneRevealed = true"
                class="w-full bg-brand-green hover:bg-brand-green-hover text-white py-3.5 rounded-xl font-bold transition-all shadow-md shadow-brand-green/10 flex items-center justify-center space-x-2 cursor-pointer text-sm"
              >
                <Phone class="h-4.5 w-4.5 animate-pulse" />
                <span>Reveal Phone Number</span>
              </button>
              
              <div v-else class="space-y-2">
                <!-- Large Active Number Badge -->
                <div class="w-full bg-slate-900 text-brand-gold py-3.5 rounded-xl font-extrabold text-center block shadow-md text-base tracking-wide border border-slate-800">
                  {{ ad.phone }}
                </div>
                
                <!-- Action Shortcuts Grid -->
                <div class="grid grid-cols-3 gap-2">
                  <!-- Direct Call -->
                  <a 
                    :href="`tel:${ad.phone}`"
                    class="bg-brand-green hover:bg-brand-green-hover text-white py-2.5 rounded-xl text-[11px] font-black text-center transition-all flex flex-col items-center justify-center space-y-1 shadow-sm cursor-pointer"
                  >
                    <Phone class="h-4 w-4" />
                    <span>Call Seller</span>
                  </a>
                  <!-- Direct SMS -->
                  <a 
                    :href="`sms:${ad.phone}?body=${encodeURIComponent('Hello, I am interested in your listing: ' + ad.title + ' on Dokma Gebya.')}`"
                    class="bg-slate-100 hover:bg-slate-200 text-slate-700 py-2.5 rounded-xl text-[11px] font-black text-center transition-all flex flex-col items-center justify-center space-y-1 shadow-xs border border-slate-200 cursor-pointer"
                  >
                    <MessageSquare class="h-4 w-4" />
                    <span>Send SMS</span>
                  </a>
                  <!-- WhatsApp Direct -->
                  <a 
                    :href="whatsappUrl"
                    target="_blank"
                    class="bg-[#25D366] hover:opacity-90 text-white py-2.5 rounded-xl text-[11px] font-black text-center transition-all flex flex-col items-center justify-center space-y-1 shadow-sm cursor-pointer"
                  >
                    <MessageCircle class="h-4 w-4" />
                    <span>WhatsApp</span>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- Seller Info Card -->
          <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6">
            <h3 class="font-extrabold text-brand-blue text-sm uppercase tracking-wider border-b border-slate-100 pb-3 mb-4">
              Seller Information
            </h3>
            
            <div class="flex items-center space-x-3 mb-4">
              <div class="h-12 w-12 bg-slate-100 rounded-full border-2 border-brand-green flex items-center justify-center text-brand-green shrink-0">
                <User class="h-6 w-6" />
              </div>
              <div class="truncate">
                <h4 class="font-extrabold text-slate-800 truncate leading-snug">{{ ad.user?.name }}</h4>
                <p class="text-xs text-slate-400 mt-0.5">Joined: {{ new Date(ad.user?.created_at).getFullYear() }}</p>
              </div>
            </div>

            <!-- Inbox Chatting form -->
            <div class="border-t border-slate-100 pt-4 space-y-4">
              <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Send Inbox Message</span>
              
              <!-- Success / Error notification -->
              <div 
                v-if="chatStatus" 
                class="p-3 text-xs rounded-xl"
                :class="chatStatus.type === 'success' ? 'bg-green-50 text-green-700 border border-green-100' : 'bg-red-50 text-red-700 border border-red-100'"
              >
                {{ chatStatus.text }}
              </div>

              <!-- Message Textarea -->
              <div class="relative">
                <textarea 
                  v-model="chatMessage"
                  placeholder="Ask a question about this item... (e.g. Is price negotiable? Where can I inspect this?)"
                  rows="3"
                  class="w-full bg-slate-50 border border-slate-200 focus:border-brand-green focus:outline-none rounded-xl p-3 text-xs font-medium placeholder:text-slate-400"
                ></textarea>
              </div>

              <!-- Submit Button -->
              <button 
                @click="sendChatMessage"
                :disabled="chatSending || !chatMessage.trim()"
                class="w-full bg-brand-blue hover:bg-brand-blue-hover text-white py-3 rounded-xl text-xs font-bold transition-all flex items-center justify-center space-x-1.5 cursor-pointer disabled:opacity-50"
              >
                <Loader v-if="chatSending" class="h-4 w-4 animate-spin text-white" />
                <Send v-else class="h-3.5 w-3.5" />
                <span>Send Message</span>
              </button>
            </div>
          </div>

          <!-- Safe Buying Alert Card -->
          <div class="bg-amber-50/50 border border-amber-200/80 text-amber-900 rounded-3xl p-6 space-y-3">
            <h4 class="font-extrabold text-amber-800 flex items-center space-x-1.5 text-sm uppercase tracking-wider">
              <ShieldAlert class="h-5 w-5 text-amber-600 shrink-0" />
              <span>Safe Trading Guide</span>
            </h4>
            <ul class="text-xs space-y-2 leading-relaxed text-amber-800 font-medium">
              <li>🤝 <strong>Meet in Public:</strong> Malls, coffee shops or active banks are best.</li>
              <li>🔎 <strong>Verify CBE/Telebirr:</strong> Check transaction SMS directly on your own device rather than relying on their phone screen.</li>
              <li>❌ <strong>No Deposits:</strong> Never pay before examining the item, no matter the story.</li>
            </ul>
          </div>

        </div>
      </div>

      <!-- Related Ads Row -->
      <div v-if="relatedAds.length > 0" class="border-t border-slate-200 pt-10">
        <h3 class="font-extrabold text-brand-blue text-xl sm:text-2xl tracking-tight mb-6">
          Related Listings
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          <AdCard v-for="rad in relatedAds" :key="rad.id" :ad="rad" />
        </div>
      </div>

    </div>
  </div>
</template>
