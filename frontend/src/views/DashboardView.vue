<script setup>
import { ref, onMounted, computed, watch, nextTick } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';
import { 
  User, 
  Grid, 
  MessageSquare, 
  Heart, 
  CreditCard, 
  Loader, 
  Trash2, 
  Edit3, 
  CheckCircle, 
  Send,
  PlusCircle,
  Coins,
  Sparkles,
  Upload,
  Calendar,
  Lock
} from 'lucide-vue-next';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

// Tab mapping: profile, my-ads, messages, favorites, payments
const activeTab = ref(route.query.tab || 'profile');

// State
const myAds = ref([]);
const favoriteAds = ref([]);
const payments = ref([]);
const chatThreads = ref([]);
const loading = ref(false);

// Chat Conversation State
const activeThread = ref(null); // { ad, partner, messages }
const activeThreadMessages = ref([]);
const chatInput = ref('');
const chatSending = ref(false);
const chatScrollContainer = ref(null);

// Payment boost claims
const selectedAdId = ref('');
const promoAmount = ref('150'); // featured standard price
const promoMethod = ref('telebirr');
const promoTxnId = ref('');
const promoType = ref('featured');
const promoLoading = ref(false);
const promoMessage = ref(null);

// Profile Updates
const profileName = ref('');
const profilePhone = ref('');
const profileEmail = ref('');
const profilePassword = ref('');
const avatarFile = ref(null);
const profileSaving = ref(false);
const profileStatus = ref(null);

const locations = [
  'Addis Ababa', 'Dire Dawa', 'Bahir Dar', 'Hawassa', 
  'Adama', 'Mekelle', 'Gondar', 'Jimma', 'Dessie', 'Jigjiga'
];

// Helper price formatting
const formatPrice = (price) => {
  if (price === null) return 'Contact Price';
  if (price === 0) return 'Free';
  return new Intl.NumberFormat('en-US', {
    style: 'currency', currency: 'ETB', maximumFractionDigits: 0
  }).format(price).replace('ETB', 'ETB ');
};

// Scroll inbox conversation to bottom
const scrollToBottom = async () => {
  await nextTick();
  if (chatScrollContainer.value) {
    chatScrollContainer.value.scrollTop = chatScrollContainer.value.scrollHeight;
  }
};

// Load tab contents dynamically
const loadTabData = async () => {
  if (!authStore.isAuthenticated) return;
  loading.value = true;
  
  try {
    if (activeTab.value === 'profile') {
      await authStore.fetchProfile();
      profileName.value = authStore.user.name;
      profilePhone.value = authStore.user.phone || '';
      profileEmail.value = authStore.user.email;
    } else if (activeTab.value === 'my-ads') {
      const res = await api.get('/my-ads');
      myAds.value = res.data;
    } else if (activeTab.value === 'favorites') {
      const res = await api.get('/my-favorites');
      favoriteAds.value = res.data;
    } else if (activeTab.value === 'payments') {
      // Fetch both my payments and my ads (to populate selection dropdown)
      const payRes = await api.get('/my-payments');
      payments.value = payRes.data;
      const adsRes = await api.get('/my-ads');
      myAds.value = adsRes.data;
    } else if (activeTab.value === 'messages') {
      const res = await api.get('/messages');
      chatThreads.value = res.data;
      activeThread.value = null;
      activeThreadMessages.value = [];
    }
  } catch (err) {
    console.error('Failed to load dashboard tab details:', err);
  } finally {
    loading.value = false;
  }
};

// Handle tab toggling (Updates URL query param)
const changeTab = (tab) => {
  activeTab.value = tab;
  router.push({ name: 'Dashboard', query: { tab } });
};

// Sync profile updates
const handleProfileUpdate = async () => {
  profileSaving.value = true;
  profileStatus.value = null;

  const formData = new FormData();
  formData.append('name', profileName.value);
  formData.append('phone', profilePhone.value);
  if (profilePassword.value) {
    formData.append('password', profilePassword.value);
  }
  if (avatarFile.value) {
    formData.append('avatar', avatarFile.value);
  }

  try {
    await authStore.updateProfile(formData);
    profileStatus.value = { type: 'success', text: 'Profile updated successfully!' };
    profilePassword.value = '';
    avatarFile.value = null;
  } catch (err) {
    profileStatus.value = {
      type: 'error',
      text: err.response?.data?.message || 'Failed to update profile.'
    };
  } finally {
    profileSaving.value = false;
  }
};

const resizeAndCompressImage = (file, maxWidth = 500, maxHeight = 500, quality = 0.75) => {
  return new Promise((resolve, reject) => {
    // If the file is already small (under 100KB), bypass resizing/compression to save CPU/battery
    if (file.size < 100 * 1024) {
      resolve(file);
      return;
    }

    const reader = new FileReader();
    reader.readAsDataURL(file);
    reader.onload = (event) => {
      const img = new Image();
      img.src = event.target.result;
      img.onload = () => {
        const canvas = document.createElement('canvas');
        let width = img.width;
        let height = img.height;

        // Constraint dimensions while keeping aspect ratio
        if (width > height) {
          if (width > maxWidth) {
            height = Math.round((height * maxWidth) / width);
            width = maxWidth;
          }
        } else {
          if (height > maxHeight) {
            width = Math.round((width * maxHeight) / height);
            height = maxHeight;
          }
        }

        canvas.width = width;
        canvas.height = height;

        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, width, height);

        // Convert the canvas drawing into a compressed JPEG blob
        canvas.toBlob(
          (blob) => {
            if (blob) {
              const compressedFile = new File([blob], file.name, {
                type: 'image/jpeg',
                lastModified: Date.now(),
              });
              resolve(compressedFile);
            } else {
              resolve(file); // Fallback to original
            }
          },
          'image/jpeg',
          quality
        );
      };
      img.onerror = (err) => reject(err);
    };
    reader.onerror = (err) => reject(err);
  });
};

const handleAvatarChange = async (e) => {
  if (e.target.files.length > 0) {
    try {
      const compressed = await resizeAndCompressImage(e.target.files[0]);
      avatarFile.value = compressed;
    } catch (err) {
      console.error('Avatar compression failed, using original:', err);
      avatarFile.value = e.target.files[0];
    }
  }
};

// Inbox messaging methods
const openThread = async (thread) => {
  activeThread.value = thread;
  try {
    const res = await api.get(`/messages/${thread.ad.id}/${thread.partner.id}`);
    activeThreadMessages.value = res.data.messages;
    scrollToBottom();
    // Decrease global unread count
    if (authStore.user) {
      authStore.user.unread_messages_count = Math.max(0, authStore.user.unread_messages_count - thread.unread_count);
    }
    thread.unread_count = 0;
  } catch (err) {
    console.error('Failed to fetch conversation history:', err);
  }
};

const sendDirectMessage = async () => {
  if (!chatInput.value.trim() || !activeThread.value) return;
  chatSending.value = true;

  try {
    const res = await api.post('/messages', {
      ad_id: activeThread.value.ad.id,
      receiver_id: activeThread.value.partner.id,
      message: chatInput.value.trim()
    });

    activeThreadMessages.value.push(res.data.chat_message);
    
    // Update thread last message details in thread list
    const found = chatThreads.value.find(
      t => t.ad.id === activeThread.value.ad.id && t.partner.id === activeThread.value.partner.id
    );
    if (found) {
      found.last_message = chatInput.value.trim();
      found.last_message_time = new Date().toISOString();
    }

    chatInput.value = '';
    scrollToBottom();
  } catch (err) {
    console.error('Failed to send chat reply:', err);
  } finally {
    chatSending.value = false;
  }
};

// Quick dashboard listing triggers
const handleMarkAsSold = async (ad) => {
  if (!confirm('Mark this item as sold? It will no longer show in public searches.')) return;
  try {
    await api.post(`/ads/${ad.id}/sold`);
    ad.status = 'sold';
  } catch (err) {
    console.error(err);
  }
};

const handleDeleteAd = async (adId) => {
  if (!confirm('Are you sure you want to permanently delete this listing? This cannot be undone.')) return;
  try {
    await api.delete(`/ads/${adId}`);
    myAds.value = myAds.value.filter(a => a.id !== adId);
  } catch (err) {
    console.error(err);
  }
};

// Payment Promotions Trigger
const submitPromo = async () => {
  if (!selectedAdId.value || !promoTxnId.value) return;
  promoLoading.value = true;
  promoMessage.value = null;

  try {
    const res = await api.post('/payments', {
      ad_id: selectedAdId.value,
      amount: promoAmount.value,
      payment_method: promoMethod.value,
      transaction_id: promoTxnId.value,
      premium_type: promoType.value
    });

    payments.value.unshift(res.data.payment);
    promoMessage.value = {
      type: 'success',
      text: res.data.message
    };

    // Reset inputs
    selectedAdId.value = '';
    promoTxnId.value = '';
  } catch (err) {
    promoMessage.value = {
      type: 'error',
      text: err.response?.data?.message || 'Transaction claim failed.'
    };
  } finally {
    promoLoading.value = false;
  }
};

// Sync promo prices when type changes
watch(promoType, (newType) => {
  promoAmount.value = newType === 'featured' ? '150' : '80'; // Featured 150 ETB, Highlighted 80 ETB
});

// Watch route query parameters to trigger tab loads
watch(() => route.query.tab, (newTab) => {
  if (newTab) {
    activeTab.value = newTab;
    loadTabData();
  }
});

onMounted(() => {
  loadTabData();
});
</script>

<template>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
      
      <!-- Left Dashboard navigation Sidebar -->
      <aside class="lg:col-span-1 bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs space-y-6 h-fit">
        <div class="flex items-center space-x-3 border-b border-slate-100 pb-4">
          <img 
            v-if="authStore.user?.avatar" 
            :src="authStore.user.avatar" 
            class="h-12 w-12 rounded-full border-2 border-brand-green object-cover" 
            alt="Avatar"
          />
          <div v-else class="h-12 w-12 rounded-full border-2 border-brand-green bg-brand-green/20 flex items-center justify-center text-brand-green shrink-0">
            <User class="h-6 w-6" />
          </div>
          <div class="truncate">
            <h2 class="font-extrabold text-slate-800 truncate leading-snug">{{ authStore.userName }}</h2>
            <p class="text-xs text-slate-400 capitalize">{{ authStore.userRole }} Account</p>
          </div>
        </div>

        <nav class="space-y-1">
          <button 
            @click="changeTab('profile')"
            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-bold text-left transition-all cursor-pointer"
            :class="activeTab === 'profile' ? 'bg-brand-green text-white shadow-md shadow-brand-green/10' : 'text-slate-600 hover:bg-slate-50'"
          >
            <span class="flex items-center space-x-2.5">
              <User class="h-4.5 w-4.5" />
              <span>Profile Settings</span>
            </span>
          </button>

          <button 
            @click="changeTab('my-ads')"
            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-bold text-left transition-all cursor-pointer"
            :class="activeTab === 'my-ads' ? 'bg-brand-green text-white shadow-md shadow-brand-green/10' : 'text-slate-600 hover:bg-slate-50'"
          >
            <span class="flex items-center space-x-2.5">
              <Grid class="h-4.5 w-4.5" />
              <span>My Ad Listings</span>
            </span>
            <span 
              class="text-xs px-2 py-0.5 rounded-full"
              :class="activeTab === 'my-ads' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
            >
              {{ authStore.user?.ads_count || 0 }}
            </span>
          </button>

          <button 
            @click="changeTab('messages')"
            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-bold text-left transition-all cursor-pointer"
            :class="activeTab === 'messages' ? 'bg-brand-green text-white shadow-md shadow-brand-green/10' : 'text-slate-600 hover:bg-slate-50'"
          >
            <span class="flex items-center space-x-2.5">
              <MessageSquare class="h-4.5 w-4.5" />
              <span>Inbox Chat</span>
            </span>
            <span 
              v-if="authStore.user?.unread_messages_count > 0" 
              class="text-xs px-2 py-0.5 rounded-full bg-brand-gold text-brand-blue font-extrabold"
            >
              {{ authStore.user.unread_messages_count }}
            </span>
          </button>

          <button 
            @click="changeTab('favorites')"
            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-bold text-left transition-all cursor-pointer"
            :class="activeTab === 'favorites' ? 'bg-brand-green text-white shadow-md shadow-brand-green/10' : 'text-slate-600 hover:bg-slate-50'"
          >
            <span class="flex items-center space-x-2.5">
              <Heart class="h-4.5 w-4.5" />
              <span>Saved Favorites</span>
            </span>
            <span 
              class="text-xs px-2 py-0.5 rounded-full"
              :class="activeTab === 'favorites' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
            >
              {{ authStore.user?.favorite_ads_count || 0 }}
            </span>
          </button>

          <button 
            @click="changeTab('payments')"
            class="w-full flex items-center justify-between px-3.5 py-3 rounded-xl text-sm font-bold text-left transition-all cursor-pointer"
            :class="activeTab === 'payments' ? 'bg-brand-green text-white shadow-md shadow-brand-green/10' : 'text-slate-600 hover:bg-slate-50'"
          >
            <span class="flex items-center space-x-2.5">
              <CreditCard class="h-4.5 w-4.5" />
              <span>Promote Ads (Pay)</span>
            </span>
          </button>
        </nav>
      </aside>

      <!-- Right Tab Contents Pane -->
      <main class="lg:col-span-3">
        <div v-if="loading" class="bg-white rounded-3xl border border-slate-200/80 p-12 text-center flex flex-col items-center justify-center">
          <Loader class="h-10 w-10 text-brand-green animate-spin mb-3" />
          <span class="text-slate-500 font-semibold text-sm">Loading details...</span>
        </div>

        <div v-else class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-xs">
          
          <!-- ==================== TAB: PROFILE SETTINGS ==================== -->
          <div v-if="activeTab === 'profile'" class="space-y-6">
            <h2 class="text-xl font-extrabold text-brand-blue border-b border-slate-100 pb-3">Profile Settings</h2>
            
            <div v-if="profileStatus" class="p-4 rounded-xl text-sm font-semibold text-center" :class="profileStatus.type === 'success' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'">
              {{ profileStatus.text }}
            </div>

            <form @submit.prevent="handleProfileUpdate" class="space-y-4">
              <!-- Name & Email -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                  <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Full Name</label>
                  <input v-model="profileName" type="text" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:border-brand-green" required />
                </div>
                <div class="space-y-1.5">
                  <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider select-none">Email Address (Read-only)</label>
                  <input v-model="profileEmail" type="email" class="w-full bg-slate-100 border border-slate-200 text-slate-400 rounded-xl px-3.5 py-2.5 text-sm font-semibold focus:outline-none" readonly />
                </div>
              </div>

              <!-- Phone & Password -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                  <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Phone Contact</label>
                  <input v-model="profilePhone" type="tel" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:border-brand-green" />
                </div>
                <div class="space-y-1.5">
                  <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Change Password (Optional)</label>
                  <input v-model="profilePassword" type="password" placeholder="••••••••" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:border-brand-green" />
                </div>
              </div>

              <!-- Avatar Selection -->
              <div class="space-y-1.5 pt-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Profile Photo / Avatar</label>
                <div class="flex items-center space-x-4">
                  <div class="h-14 w-14 rounded-full border bg-slate-100 overflow-hidden shrink-0">
                    <img v-if="authStore.user?.avatar" :src="authStore.user.avatar" class="w-full h-full object-cover" />
                    <div v-else class="w-full h-full flex items-center justify-center text-slate-400"><User class="h-6 w-6" /></div>
                  </div>
                  <label class="bg-slate-50 hover:bg-slate-100 border border-slate-200 px-4 py-2.5 rounded-xl text-xs font-bold cursor-pointer flex items-center space-x-1.5 text-slate-600 transition-colors">
                    <Upload class="h-4 w-4" />
                    <span>Upload New Photo</span>
                    <input type="file" accept="image/*" class="hidden" @change="handleAvatarChange" />
                  </label>
                  <span v-if="avatarFile" class="text-xs text-brand-green font-bold truncate max-w-[150px]">{{ avatarFile.name }}</span>
                </div>
              </div>

              <!-- Save profile -->
              <button type="submit" :disabled="profileSaving" class="bg-brand-green hover:bg-brand-green-hover text-white px-6 py-3 rounded-xl font-bold text-xs transition-all shadow-md shadow-brand-green/10 flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
                <Loader v-if="profileSaving" class="h-4 w-4 animate-spin text-white" />
                <span>Save Changes</span>
              </button>
            </form>
          </div>

          <!-- ==================== TAB: MY AD LISTINGS ==================== -->
          <div v-else-if="activeTab === 'my-ads'" class="space-y-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <h2 class="text-xl font-extrabold text-brand-blue">My Ad Listings</h2>
              <RouterLink to="/post-ad" class="bg-brand-green hover:bg-brand-green-hover text-white text-xs font-bold px-4 py-2.5 rounded-xl flex items-center space-x-1 shadow-md shadow-brand-green/15">
                <PlusCircle class="h-4 w-4" />
                <span>Post Ad</span>
              </RouterLink>
            </div>

            <div v-if="myAds.length > 0" class="space-y-4">
              <div 
                v-for="ad in myAds" 
                :key="ad.id" 
                class="border border-slate-200 rounded-2xl p-4 flex flex-col sm:flex-row items-stretch sm:items-center gap-4 hover:border-slate-300 transition-all bg-slate-50/50"
              >
                <!-- Thumbnail -->
                <div class="h-20 w-28 rounded-lg overflow-hidden shrink-0 bg-slate-200 relative border">
                  <img v-if="ad.images && ad.images.length > 0" :src="`http://127.0.0.1:8000${ad.images[0]}`" class="w-full h-full object-cover" />
                </div>
                
                <!-- Info -->
                <div class="flex-grow min-w-0">
                  <div class="flex items-center space-x-2 text-[10px] uppercase font-bold tracking-wider mb-0.5">
                    <span class="text-brand-green">{{ ad.category?.name }}</span>
                    <span class="text-slate-300">•</span>
                    <span :class="{'text-amber-500': ad.status === 'pending', 'text-green-500 font-extrabold': ad.status==='active', 'text-slate-400': ad.status==='sold', 'text-red-500': ad.status==='rejected'}">{{ ad.status }}</span>
                  </div>
                  <h3 class="font-extrabold text-slate-800 text-sm truncate pr-4 leading-tight mb-1 hover:text-brand-green">
                    <RouterLink :to="`/ads/${ad.id}`">{{ ad.title }}</RouterLink>
                  </h3>
                  <div class="text-sm font-black text-brand-blue flex items-center space-x-2">
                    <span>{{ formatPrice(ad.price) }}</span>
                    <span v-if="ad.premium_type !== 'free'" class="text-[9px] font-extrabold bg-brand-gold text-brand-blue px-1.5 py-0.5 rounded uppercase">
                      {{ ad.premium_type }}
                    </span>
                  </div>
                </div>

                <!-- Controls -->
                <div class="flex items-center space-x-2 sm:self-center">
                  <button 
                    v-if="ad.status === 'active'"
                    @click="handleMarkAsSold(ad)"
                    class="p-2 border rounded-lg text-slate-600 hover:text-brand-green hover:bg-white transition-colors"
                    title="Mark as Sold"
                  >
                    <CheckCircle class="h-4 w-4" />
                  </button>
                  <RouterLink 
                    v-if="ad.status !== 'sold'"
                    :to="`/ads/${ad.id}/edit`"
                    class="p-2 border rounded-lg text-slate-600 hover:text-brand-green hover:bg-white transition-colors flex items-center justify-center"
                    title="Edit Listing"
                  >
                    <Edit3 class="h-4 w-4" />
                  </RouterLink>
                  <button 
                    @click="handleDeleteAd(ad.id)"
                    class="p-2 border rounded-lg text-slate-600 hover:text-red-500 hover:bg-white transition-colors"
                    title="Delete Ad"
                  >
                    <Trash2 class="h-4 w-4" />
                  </button>
                </div>
              </div>
            </div>

            <div v-else class="text-center py-12">
              <Grid class="h-12 w-12 text-slate-300 mx-auto mb-3" />
              <h4 class="font-bold text-slate-700">No ads posted yet</h4>
              <p class="text-slate-400 text-xs mt-1">Start selling by posting your first advertisement now!</p>
            </div>
          </div>

          <!-- ==================== TAB: INBOX CHAT SYSTEM ==================== -->
          <div v-else-if="activeTab === 'messages'" class="space-y-6">
            <h2 class="text-xl font-extrabold text-brand-blue border-b border-slate-100 pb-3">My Inbox Conversations</h2>

            <div v-if="chatThreads.length > 0" class="grid grid-cols-1 lg:grid-cols-3 gap-6 h-[500px]">
              
              <!-- Left Thread Selection Panel -->
              <div class="lg:col-span-1 border rounded-2xl overflow-y-auto divide-y">
                <button 
                  v-for="thread in chatThreads" 
                  :key="thread.ad.id + '_' + thread.partner.id"
                  @click="openThread(thread)"
                  class="w-full text-left p-4 hover:bg-slate-50 transition-colors flex space-x-3 relative focus:outline-none"
                  :class="{'bg-slate-100/80 border-r-4 border-brand-green': activeThread?.ad.id === thread.ad.id && activeThread?.partner.id === thread.partner.id}"
                >
                  <div class="h-10 w-10 bg-slate-100 rounded-full border flex items-center justify-center text-slate-500 shrink-0 relative">
                    <User class="h-5 w-5" />
                    <!-- Unread dot -->
                    <span v-if="thread.unread_count > 0" class="absolute top-0 right-0 h-3 w-3 bg-brand-green rounded-full ring-2 ring-white"></span>
                  </div>
                  <div class="truncate">
                    <div class="flex items-center justify-between text-xs mb-0.5">
                      <span class="font-extrabold text-slate-800 truncate pr-2">{{ thread.partner.name }}</span>
                    </div>
                    <p class="text-[10px] text-brand-green font-bold uppercase truncate tracking-wider mb-0.5">{{ thread.ad.title }}</p>
                    <p class="text-xs text-slate-400 truncate font-semibold">{{ thread.last_message }}</p>
                  </div>
                </button>
              </div>

              <!-- Right Conversation Screen -->
              <div class="lg:col-span-2 border rounded-2xl flex flex-col justify-between bg-slate-50/50 overflow-hidden relative">
                <div v-if="activeThread" class="flex-grow flex flex-col h-full overflow-hidden">
                  
                  <!-- Thread Header -->
                  <div class="bg-white border-b p-4 flex items-center justify-between shrink-0">
                    <div>
                      <h4 class="font-extrabold text-slate-800 text-sm leading-tight">{{ activeThread.partner.name }}</h4>
                      <RouterLink :to="`/ads/${activeThread.ad.id}`" class="text-xs text-brand-green hover:underline font-bold tracking-tight block mt-0.5">{{ activeThread.ad.title }}</RouterLink>
                    </div>
                    <span class="text-xs font-black text-brand-blue">{{ formatPrice(activeThread.ad.price) }}</span>
                  </div>

                  <!-- Chat messages scroll box -->
                  <div ref="chatScrollContainer" class="flex-grow overflow-y-auto p-4 space-y-3">
                    <div 
                      v-for="msg in activeThreadMessages" 
                      :key="msg.id"
                      class="flex flex-col max-w-[75%]"
                      :class="msg.sender_id === authStore.user.id ? 'ml-auto items-end' : 'mr-auto items-start'"
                    >
                      <div 
                        class="p-3 rounded-2xl text-xs font-semibold leading-relaxed shadow-xs"
                        :class="msg.sender_id === authStore.user.id ? 'bg-brand-green text-white rounded-br-none' : 'bg-white text-slate-800 border rounded-bl-none'"
                      >
                        {{ msg.message }}
                      </div>
                      <span class="text-[9px] text-slate-400 mt-1 font-semibold">{{ new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}</span>
                    </div>
                  </div>

                  <!-- Input text bar -->
                  <div class="bg-white border-t p-3 shrink-0 flex items-center gap-2">
                    <input 
                      v-model="chatInput"
                      type="text" 
                      placeholder="Type a message reply..." 
                      class="w-full bg-slate-50 border border-slate-200 focus:border-brand-green focus:outline-none rounded-xl px-4 py-2.5 text-xs font-medium placeholder:text-slate-400"
                      @keyup.enter="sendDirectMessage"
                    />
                    <button 
                      @click="sendDirectMessage"
                      :disabled="chatSending || !chatInput.trim()"
                      class="bg-brand-green hover:bg-brand-green-hover text-white p-2.5 rounded-xl transition-all cursor-pointer disabled:opacity-50"
                    >
                      <Send class="h-4 w-4" />
                    </button>
                  </div>

                </div>

                <div v-else class="flex-grow flex flex-col items-center justify-center p-12 text-center text-slate-400">
                  <MessageSquare class="h-12 w-12 mb-3" />
                  <h4 class="font-bold text-slate-700">Select a Thread</h4>
                  <p class="text-xs text-slate-400 mt-1 max-w-[200px]">Click on any left conversation card to inspect chat log history.</p>
                </div>
              </div>

            </div>

            <div v-else class="text-center py-12">
              <MessageSquare class="h-12 w-12 text-slate-300 mx-auto mb-3" />
              <h4 class="font-bold text-slate-700">Inbox is empty</h4>
              <p class="text-slate-400 text-xs mt-1">Inbox conversations with potential buyers and sellers will show up here.</p>
            </div>
          </div>

          <!-- ==================== TAB: SAVED FAVORITES ==================== -->
          <div v-else-if="activeTab === 'favorites'" class="space-y-6">
            <h2 class="text-xl font-extrabold text-brand-blue border-b border-slate-100 pb-3">Saved Favorite Ads</h2>
            
            <div v-if="favoriteAds.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
              <div v-for="fav in favoriteAds" :key="fav.id" class="relative group">
                <button 
                  @click="async () => { await api.post(`/ads/${fav.id}/favorite`); favoriteAds = favoriteAds.filter(a => a.id !== fav.id); if (authStore.user) authStore.user.favorite_ads_count = Math.max(0, authStore.user.favorite_ads_count - 1); }"
                  class="absolute top-2.5 right-2.5 z-10 bg-white/90 p-1.5 rounded-full shadow text-red-500 hover:bg-white transition-all"
                  title="Remove from favorites"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
                <div class="border rounded-2xl overflow-hidden shadow-xs hover:shadow bg-white flex flex-col">
                  <!-- Image -->
                  <div class="pt-[60%] overflow-hidden bg-slate-100 relative">
                    <img v-if="fav.images && fav.images.length > 0" :src="`http://127.0.0.1:8000${fav.images[0]}`" class="absolute inset-0 w-full h-full object-cover" />
                  </div>
                  <div class="p-3 flex-grow">
                    <span class="text-[9px] font-bold text-brand-green uppercase tracking-wider block mb-1">{{ fav.category?.name }}</span>
                    <RouterLink :to="`/ads/${fav.id}`" class="font-extrabold text-slate-800 hover:text-brand-green text-xs line-clamp-2 block leading-snug min-h-[2.5rem]">
                      {{ fav.title }}
                    </RouterLink>
                    <div class="text-sm font-black text-brand-blue mt-2 border-t pt-2">
                      {{ formatPrice(fav.price) }}
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="text-center py-12">
              <Heart class="h-12 w-12 text-slate-300 mx-auto mb-3" />
              <h4 class="font-bold text-slate-700">No favorites saved</h4>
              <p class="text-slate-400 text-xs mt-1">Tap the heart button on listing cards to track ads here.</p>
            </div>
          </div>

          <!-- ==================== TAB: PAYMENTS & BOOST CLAIMS ==================== -->
          <div v-else-if="activeTab === 'payments'" class="space-y-8">
            <h2 class="text-xl font-extrabold text-brand-blue border-b border-slate-100 pb-3">Ad Promotions & Payments</h2>

            <!-- Submit transaction form -->
            <div class="bg-slate-50 rounded-2xl border border-slate-200 p-6 space-y-4">
              <div class="flex items-center space-x-2">
                <Coins class="h-5 w-5 text-brand-gold animate-pulse shrink-0" />
                <h3 class="font-extrabold text-brand-blue text-sm uppercase tracking-wider">Submit Mobile Payment Claim</h3>
              </div>
              <p class="text-xs text-slate-500 leading-relaxed">
                Promote your listing in the top featured sliders or highlight it with active badges. Send the correct amount to <strong>Telebirr: 0919980619</strong> or <strong>CBE Birr: 1000140041142</strong>, then fill in details below:
              </p>

              <!-- Notifications -->
              <div v-if="promoMessage" class="p-3 text-xs font-semibold rounded-xl text-center" :class="promoMessage.type === 'success' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'">
                {{ promoMessage.text }}
              </div>

              <form @submit.prevent="submitPromo" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-end">
                <!-- Ad selector -->
                <div class="space-y-1">
                  <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">Select Ad Listing</label>
                  <select v-model="selectedAdId" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none" required>
                    <option value="">Select Ad</option>
                    <option v-for="ad in myAds.filter(a => a.status !== 'sold' && a.status !== 'rejected')" :key="ad.id" :value="ad.id">{{ ad.title }} ({{ ad.status }})</option>
                  </select>
                </div>

                <!-- Boost type -->
                <div class="space-y-1">
                  <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">Boost Promotion Type</label>
                  <select v-model="promoType" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none" required>
                    <option value="featured">Featured Slider (150 ETB)</option>
                    <option value="highlighted">Top Highlighted (80 ETB)</option>
                  </select>
                </div>

                <!-- Payment gateway -->
                <div class="space-y-1">
                  <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">Payment Method</label>
                  <select v-model="promoMethod" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none" required>
                    <option value="telebirr">Telebirr Wallet</option>
                    <option value="cbe_birr">CBE Birr Wallet</option>
                    <option value="bank_transfer">CBE Direct Transfer</option>
                  </select>
                </div>

                <!-- Amount -->
                <div class="space-y-1">
                  <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider select-none">Claim Amount (ETB)</label>
                  <input v-model="promoAmount" type="number" class="w-full bg-slate-100 border border-slate-200 text-slate-500 rounded-xl px-3 py-2 text-xs font-bold focus:outline-none" readonly />
                </div>

                <!-- Transaction Reference Code -->
                <div class="space-y-1">
                  <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">Txn ID / reference code</label>
                  <input v-model="promoTxnId" type="text" placeholder="e.g. AA11BB22CC" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none" required />
                </div>

                <!-- Submit -->
                <button type="submit" :disabled="promoLoading || !selectedAdId || !promoTxnId" class="w-full bg-brand-green hover:bg-brand-green-hover text-white py-2.5 rounded-xl font-bold text-xs transition-all shadow-md shadow-brand-green/10 flex items-center justify-center space-x-1.5 cursor-pointer disabled:opacity-50">
                  <Loader v-if="promoLoading" class="h-4 w-4 animate-spin text-white" />
                  <span>Submit Claim</span>
                </button>
              </form>
            </div>

            <!-- Previous Payment List Table -->
            <div class="space-y-3">
              <h3 class="font-extrabold text-slate-800 text-sm uppercase tracking-wider">Boost History</h3>
              <div v-if="payments.length > 0" class="border rounded-2xl overflow-hidden overflow-x-auto">
                <table class="w-full text-left text-xs">
                  <thead class="bg-slate-50 border-b text-slate-500 uppercase tracking-wider">
                    <tr>
                      <th class="p-3 font-semibold">Listing Ad</th>
                      <th class="p-3 font-semibold">Txn Code</th>
                      <th class="p-3 font-semibold text-center">Amount</th>
                      <th class="p-3 font-semibold">Gateway</th>
                      <th class="p-3 font-semibold text-center">Status</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y font-semibold text-slate-700">
                    <tr v-for="pay in payments" :key="pay.id" class="hover:bg-slate-50/50">
                      <td class="p-3 truncate max-w-[150px]">{{ pay.ad?.title }}</td>
                      <td class="p-3 font-mono text-slate-600">{{ pay.transaction_id }}</td>
                      <td class="p-3 text-center">{{ formatPrice(pay.amount) }}</td>
                      <td class="p-3 uppercase text-slate-500">{{ pay.payment_method.replace('_', ' ') }}</td>
                      <td class="p-3 text-center">
                        <span 
                          class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase"
                          :class="{'bg-yellow-50 text-yellow-600 border border-yellow-100': pay.status === 'pending', 'bg-green-50 text-green-600 border border-green-100': pay.status === 'completed', 'bg-red-50 text-red-600 border border-red-100': pay.status === 'failed'}"
                        >
                          {{ pay.status }}
                        </span>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="text-center py-6 text-slate-400 text-xs">
                No boost payment records reported yet.
              </div>
            </div>

          </div>

        </div>
      </main>

    </div>
  </div>
</template>
