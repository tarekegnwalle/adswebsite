<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';
import { 
  ShieldCheck, 
  Users, 
  Grid, 
  CreditCard, 
  TrendingUp, 
  Check, 
  X, 
  AlertOctagon,
  Loader,
  Ban,
  Calendar,
  Sparkles,
  ShoppingBag,
  Trash2,
  Search,
  List,
  User
} from 'lucide-vue-next';

const authStore = useAuthStore();
const router = useRouter();

// Tabs: stats, ads, users, payments
const activeTab = ref('stats');

// State
const metrics = ref({});
const recentAds = ref([]);
const recentUsers = ref([]);
const adsList = ref([]);
const usersList = ref([]);
const paymentsList = ref([]);
const loading = ref(true);
const actionLoading = ref(null); // id of item running an async operation

// Filter State for Admin Ads List
const filterUserId = ref(null);
const filterUserObj = ref(null);
const adsSearch = ref('');
const adsStatus = ref('');

// Load admin dashboard statistics and records
const loadDashboardStats = async () => {
  loading.value = true;
  try {
    const res = await api.get('/admin/stats');
    metrics.value = res.data.metrics;
    recentAds.value = res.data.recent_ads;
    recentUsers.value = res.data.recent_users;
  } catch (err) {
    console.error('Failed to load admin metrics:', err);
    router.push('/dashboard');
  } finally {
    loading.value = false;
  }
};

const loadAdsList = async () => {
  loading.value = true;
  try {
    const params = {};
    if (filterUserId.value) params.user_id = filterUserId.value;
    if (adsSearch.value) params.search = adsSearch.value;
    if (adsStatus.value) params.status = adsStatus.value;

    const res = await api.get('/admin/ads', { params });
    adsList.value = res.data.data;
  } catch (err) {
    console.error(err);
  } finally {
    loading.value = false;
  }
};

const loadUsersList = async () => {
  loading.value = true;
  try {
    const res = await api.get('/admin/users');
    usersList.value = res.data;
  } catch (err) {
    console.error(err);
  } finally {
    loading.value = false;
  }
};

const loadPaymentsList = async () => {
  loading.value = true;
  try {
    const res = await api.get('/admin/payments');
    paymentsList.value = res.data;
  } catch (err) {
    console.error(err);
  } finally {
    loading.value = false;
  }
};

// Moderation Triggers
const handleApproveAd = async (adId) => {
  actionLoading.value = adId;
  try {
    await api.post(`/admin/ads/${adId}/approve`);
    
    // Update local state arrays
    adsList.value = adsList.value.map(a => a.id === adId ? { ...a, status: 'active' } : a);
    recentAds.value = recentAds.value.map(a => a.id === adId ? { ...a, status: 'active' } : a);
    if (metrics.value.pending_ads > 0) metrics.value.pending_ads--;
  } catch (err) {
    console.error(err);
  } finally {
    actionLoading.value = null;
  }
};

const handleRejectAd = async (adId) => {
  actionLoading.value = adId;
  try {
    await api.post(`/admin/ads/${adId}/reject`);
    adsList.value = adsList.value.map(a => a.id === adId ? { ...a, status: 'rejected' } : a);
    recentAds.value = recentAds.value.map(a => a.id === adId ? { ...a, status: 'rejected' } : a);
    if (metrics.value.pending_ads > 0) metrics.value.pending_ads--;
  } catch (err) {
    console.error(err);
  } finally {
    actionLoading.value = null;
  }
};

const handleBanUser = async (user) => {
  actionLoading.value = user.id;
  try {
    const res = await api.post(`/admin/users/${user.id}/ban`);
    user.status = res.data.user.status;
  } catch (err) {
    console.error(err);
  } finally {
    actionLoading.value = null;
  }
};

const handleVerifyPayment = async (paymentId, status) => {
  actionLoading.value = paymentId;
  try {
    const res = await api.post(`/admin/payments/${paymentId}/verify`, { status });
    
    // Update payment record in the list
    paymentsList.value = paymentsList.value.map(
      p => p.id === paymentId ? { ...p, status: res.data.payment.status } : p
    );

    // Refresh metrics on verify to show updated income
    const statsRes = await api.get('/admin/stats');
    metrics.value = statsRes.data.metrics;
  } catch (err) {
    console.error(err);
  } finally {
    actionLoading.value = null;
  }
};

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency', currency: 'ETB', maximumFractionDigits: 0
  }).format(amount).replace('ETB', 'ETB ');
};

const changeTab = (tab) => {
  activeTab.value = tab;
  if (tab === 'stats') loadDashboardStats();
  if (tab === 'ads') loadAdsList();
  if (tab === 'users') loadUsersList();
  if (tab === 'payments') loadPaymentsList();
};

const clearAdsFilter = () => {
  filterUserId.value = null;
  filterUserObj.value = null;
  adsSearch.value = '';
  adsStatus.value = '';
  loadAdsList();
};

const viewUserAds = (user) => {
  filterUserId.value = user.id;
  filterUserObj.value = user;
  adsSearch.value = '';
  adsStatus.value = '';
  changeTab('ads');
};

const handleDeleteAd = async (adId) => {
  if (!confirm('Are you sure you want to permanently delete this listing? This cannot be undone.')) return;
  actionLoading.value = adId;
  try {
    await api.delete(`/admin/ads/${adId}`);
    adsList.value = adsList.value.filter(a => a.id !== adId);
    recentAds.value = recentAds.value.filter(a => a.id !== adId);
    if (metrics.value.total_ads > 0) metrics.value.total_ads--;
  } catch (err) {
    console.error(err);
    alert(err.response?.data?.message || 'Failed to delete listing.');
  } finally {
    actionLoading.value = null;
  }
};

const handleDeleteUser = async (userId) => {
  if (!confirm('WARNING: Are you sure you want to permanently remove this user and all of their listings? This action cannot be undone.')) return;
  actionLoading.value = userId;
  try {
    await api.delete(`/admin/users/${userId}`);
    usersList.value = usersList.value.filter(u => u.id !== userId);
    recentUsers.value = recentUsers.value.filter(u => u.id !== userId);
    
    // Refresh admin stats to update overall metrics
    const statsRes = await api.get('/admin/stats');
    metrics.value = statsRes.data.metrics;
  } catch (err) {
    console.error(err);
    alert(err.response?.data?.message || 'Failed to delete user.');
  } finally {
    actionLoading.value = null;
  }
};

onMounted(() => {
  if (!authStore.isAdmin) {
    router.push('/dashboard');
    return;
  }
  loadDashboardStats();
});
</script>

<template>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <!-- Header title -->
    <div class="border-b border-slate-200 pb-5 mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div class="flex items-center space-x-3">
        <div class="h-10 w-10 bg-brand-gold/10 text-brand-gold rounded-xl flex items-center justify-center shrink-0">
          <ShieldCheck class="h-6 w-6 text-brand-gold" />
        </div>
        <div>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-blue tracking-tight">Admin Moderation Hub</h1>
          <p class="text-sm text-slate-500 mt-1">Oversee users, approve listing requests, verify payment claim references</p>
        </div>
      </div>
      
      <!-- Action controls for logout/dashboards -->
      <div class="flex items-center space-x-3 shrink-0">
        <RouterLink 
          to="/dashboard" 
          class="px-4 py-2.5 border border-slate-300 text-slate-700 bg-white rounded-xl text-xs font-bold hover:bg-slate-50 transition-colors shadow-xs"
        >
          User Dashboard
        </RouterLink>
        <button 
          @click="authStore.logout().then(() => router.push('/login'))"
          class="px-4 py-2.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-xl text-xs font-bold transition-all cursor-pointer shadow-xs"
        >
          Sign Out / Logout
        </button>
      </div>
    </div>

    <!-- Admin sub-navigation tabs -->
    <div class="flex flex-wrap border-b border-slate-200 mb-8 font-bold text-sm">
      <button 
        @click="changeTab('stats')"
        class="px-5 py-3 border-b-2 transition-colors cursor-pointer"
        :class="activeTab === 'stats' ? 'border-brand-green text-brand-green' : 'border-transparent text-slate-500 hover:text-brand-blue'"
      >
        Metrics Overview
      </button>
      <button 
        @click="changeTab('ads')"
        class="px-5 py-3 border-b-2 transition-colors cursor-pointer"
        :class="activeTab === 'ads' ? 'border-brand-green text-brand-green' : 'border-transparent text-slate-500 hover:text-brand-blue'"
      >
        Classified Listings Moderation
      </button>
      <button 
        @click="changeTab('users')"
        class="px-5 py-3 border-b-2 transition-colors cursor-pointer"
        :class="activeTab === 'users' ? 'border-brand-green text-brand-green' : 'border-transparent text-slate-500 hover:text-brand-blue'"
      >
        User Base Administration
      </button>
      <button 
        @click="changeTab('payments')"
        class="px-5 py-3 border-b-2 transition-colors cursor-pointer"
        :class="activeTab === 'payments' ? 'border-brand-green text-brand-green' : 'border-transparent text-slate-500 hover:text-brand-blue'"
      >
        Boost Payments Verification
      </button>
    </div>

    <!-- Global Loader -->
    <div v-if="loading" class="bg-white border rounded-3xl p-12 text-center flex flex-col items-center justify-center shadow-xs">
      <Loader class="h-10 w-10 text-brand-green animate-spin mb-3" />
      <span class="text-slate-500 font-semibold text-sm">Loading admin data...</span>
    </div>

    <!-- Real Content Pane -->
    <div v-else class="space-y-8 animate-fade-in">
      
      <!-- ==================== TAB: METRICS OVERVIEW ==================== -->
      <div v-if="activeTab === 'stats'" class="space-y-8">
        <!-- High Level metrics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
          <!-- Total users -->
          <div class="bg-white p-5 border border-slate-200/80 rounded-2xl shadow-xs flex items-center justify-between">
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Members</span>
              <span class="text-2xl font-black text-brand-blue block mt-1">{{ metrics.total_users }}</span>
            </div>
            <div class="p-3 bg-slate-50 text-slate-600 rounded-xl shrink-0"><Users class="h-5 w-5" /></div>
          </div>

          <!-- Total Ads -->
          <div class="bg-white p-5 border border-slate-200/80 rounded-2xl shadow-xs flex items-center justify-between">
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Classifieds</span>
              <span class="text-2xl font-black text-brand-blue block mt-1">{{ metrics.total_ads }}</span>
            </div>
            <div class="p-3 bg-slate-50 text-slate-600 rounded-xl shrink-0"><Grid class="h-5 w-5" /></div>
          </div>

          <!-- Pending Ads -->
          <div class="bg-white p-5 border border-slate-200/80 rounded-2xl shadow-xs flex items-center justify-between">
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Pending Queue</span>
              <span class="text-2xl font-black text-amber-500 block mt-1">{{ metrics.pending_ads }}</span>
            </div>
            <div class="p-3 bg-amber-50 text-amber-600 rounded-xl shrink-0"><AlertOctagon class="h-5 w-5" /></div>
          </div>

          <!-- Pending Payments -->
          <div class="bg-white p-5 border border-slate-200/80 rounded-2xl shadow-xs flex items-center justify-between">
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Payment Claims</span>
              <span class="text-2xl font-black text-yellow-500 block mt-1">{{ metrics.pending_payments }}</span>
            </div>
            <div class="p-3 bg-yellow-50 text-yellow-600 rounded-xl shrink-0"><CreditCard class="h-5 w-5" /></div>
          </div>

          <!-- Total Verified Income -->
          <div class="bg-brand-blue p-5 rounded-2xl shadow-md text-white flex items-center justify-between">
            <div>
              <span class="text-[10px] font-bold text-slate-300 uppercase tracking-wider block">Verified Income</span>
              <span class="text-2xl font-black text-brand-gold block mt-1">{{ formatCurrency(metrics.total_income) }}</span>
            </div>
            <div class="p-3 bg-white/10 text-brand-gold rounded-xl shrink-0"><TrendingUp class="h-5 w-5" /></div>
          </div>
        </div>

        <!-- Recent Activities grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
          <!-- Recent Ads Posted -->
          <div class="bg-white border rounded-3xl p-6 shadow-xs space-y-4">
            <h3 class="font-extrabold text-slate-800 text-sm uppercase tracking-wider border-b pb-3">Recently Posted Listings</h3>
            <div v-if="recentAds.length > 0" class="space-y-3.5">
              <div v-for="ad in recentAds" :key="ad.id" class="flex items-center justify-between text-xs font-semibold">
                <div class="truncate max-w-[70%]">
                  <RouterLink :to="`/ads/${ad.id}`" class="font-bold text-slate-800 hover:text-brand-green truncate block pr-3">{{ ad.title }}</RouterLink>
                  <span class="text-[10px] text-slate-400 block mt-0.5">{{ ad.location }} • By {{ ad.user?.name }}</span>
                </div>
                <span 
                  class="px-2 py-0.5 rounded-[5px] text-[9px] uppercase font-extrabold"
                  :class="{'bg-yellow-50 text-yellow-600 border border-yellow-100': ad.status === 'pending', 'bg-green-50 text-green-600 border border-green-100': ad.status === 'active', 'bg-slate-50 text-slate-400': ad.status === 'sold', 'bg-red-50 text-red-600 border border-red-100': ad.status === 'rejected'}"
                >
                  {{ ad.status }}
                </span>
              </div>
            </div>
            <div v-else class="text-center py-6 text-slate-400 text-xs">No recent ads reported.</div>
          </div>

          <!-- Recent Registered Users -->
          <div class="bg-white border rounded-3xl p-6 shadow-xs space-y-4">
            <h3 class="font-extrabold text-slate-800 text-sm uppercase tracking-wider border-b pb-3">Recently Joined Members</h3>
            <div v-if="recentUsers.length > 0" class="space-y-3.5">
              <div v-for="u in recentUsers" :key="u.id" class="flex items-center justify-between text-xs font-semibold">
                <div class="truncate">
                  <h4 class="font-bold text-slate-800 leading-tight">{{ u.name }}</h4>
                  <span class="text-[10px] text-slate-400 block mt-0.5">{{ u.email }} • Joined {{ new Date(u.created_at).toLocaleDateString() }}</span>
                </div>
                <span class="bg-slate-100 text-slate-500 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase">{{ u.role }}</span>
              </div>
            </div>
            <div v-else class="text-center py-6 text-slate-400 text-xs">No recent member logins.</div>
          </div>
        </div>
      </div>

      <!-- ==================== TAB: LISTING MODERATION ==================== -->
      <div v-else-if="activeTab === 'ads'" class="space-y-5 bg-white border rounded-3xl p-6 shadow-xs">
        <h2 class="text-xl font-extrabold text-brand-blue border-b pb-3">Classified Listings Moderation Queue</h2>
        
        <!-- Active Filter Badge / Banner -->
        <div v-if="filterUserId" class="bg-brand-green/10 border border-brand-green/20 rounded-2xl p-4 flex items-center justify-between text-xs font-semibold text-brand-green">
          <div class="flex items-center space-x-2">
            <span class="p-1.5 bg-brand-green/10 text-brand-green rounded-lg">
              <User class="h-4 w-4 shrink-0" />
            </span>
            <span>Filtering ads by seller: <strong class="text-slate-800 font-extrabold">{{ filterUserObj?.name || 'User #' + filterUserId }}</strong></span>
          </div>
          <button 
            @click="clearAdsFilter"
            class="bg-brand-green text-white hover:bg-brand-green-hover px-3 py-1.5 rounded-lg font-bold text-[10px] uppercase tracking-wider transition-colors cursor-pointer"
          >
            Clear Filter
          </button>
        </div>

        <!-- Combined Search & Filters Toolbar -->
        <div class="flex flex-col sm:flex-row gap-3 items-center">
          <div class="relative w-full sm:flex-grow">
            <Search class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 shrink-0" />
            <input 
              v-model="adsSearch" 
              type="text" 
              placeholder="Search listings by title..." 
              class="w-full bg-slate-50 border border-slate-200 focus:border-brand-green focus:outline-none rounded-xl pl-10 pr-4 py-2.5 text-xs font-semibold"
              @keyup.enter="loadAdsList"
            />
          </div>
          <select 
            v-model="adsStatus" 
            class="w-full sm:w-[160px] bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold focus:outline-none focus:border-brand-green text-slate-600"
            @change="loadAdsList"
          >
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="active">Active</option>
            <option value="sold">Sold</option>
            <option value="rejected">Rejected</option>
          </select>
          <button 
            @click="loadAdsList"
            class="w-full sm:w-auto bg-brand-green hover:bg-brand-green-hover text-white px-5 py-2.5 rounded-xl font-bold text-xs transition-colors cursor-pointer"
          >
            Search
          </button>
        </div>
        
        <div v-if="adsList.length > 0" class="overflow-x-auto border rounded-2xl">
          <table class="w-full text-left text-xs font-semibold">
            <thead class="bg-slate-50 border-b text-slate-500 uppercase tracking-wider">
              <tr>
                <th class="p-3">Ad Title</th>
                <th class="p-3">Seller</th>
                <th class="p-3">Location</th>
                <th class="p-3 text-center">Category</th>
                <th class="p-3 text-center font-bold">Price</th>
                <th class="p-3 text-center">Status</th>
                <th class="p-3 text-center">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y text-slate-700">
              <tr v-for="ad in adsList" :key="ad.id" class="hover:bg-slate-50/50">
                <td class="p-3">
                  <RouterLink :to="`/ads/${ad.id}`" class="font-bold text-brand-blue hover:text-brand-green line-clamp-1 max-w-[200px]">{{ ad.title }}</RouterLink>
                  <span class="text-[10px] text-slate-400 block mt-0.5">Published: {{ new Date(ad.created_at).toLocaleDateString() }}</span>
                </td>
                <td class="p-3">{{ ad.user?.name }}</td>
                <td class="p-3">{{ ad.location }}</td>
                <td class="p-3 text-center uppercase text-[10px] text-brand-green">{{ ad.category?.name }}</td>
                <td class="p-3 text-center font-black">{{ formatCurrency(ad.price) }}</td>
                <td class="p-3 text-center">
                  <span 
                    class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase"
                    :class="{'bg-yellow-50 text-yellow-600 border border-yellow-100': ad.status==='pending', 'bg-green-50 text-green-600 border border-green-100': ad.status==='active', 'bg-red-50 text-red-600 border border-red-100': ad.status==='rejected', 'bg-slate-50 text-slate-400': ad.status==='sold'}"
                  >
                    {{ ad.status }}
                  </span>
                </td>
                <td class="p-3 text-center">
                  <div class="flex items-center justify-center space-x-1.5">
                    <button 
                      v-if="ad.status === 'pending'"
                      @click="handleApproveAd(ad.id)"
                      :disabled="actionLoading === ad.id"
                      class="p-1.5 bg-green-50 hover:bg-green-100 text-green-600 border border-green-200 rounded transition-colors cursor-pointer"
                      title="Approve Listing"
                    >
                      <Check class="h-4 w-4" />
                    </button>
                    <button 
                      v-if="ad.status === 'pending'"
                      @click="handleRejectAd(ad.id)"
                      :disabled="actionLoading === ad.id"
                      class="p-1.5 bg-yellow-50 hover:bg-yellow-100 text-yellow-600 border border-yellow-200 rounded transition-colors cursor-pointer"
                      title="Reject Listing"
                    >
                      <X class="h-4 w-4" />
                    </button>
                    
                    <!-- Permanent Delete Ad button -->
                    <button 
                      @click="handleDeleteAd(ad.id)"
                      :disabled="actionLoading === ad.id"
                      class="p-1.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded transition-colors cursor-pointer"
                      title="Delete Listing permanently"
                    >
                      <Loader v-if="actionLoading === ad.id" class="h-4 w-4 animate-spin text-red-600" />
                      <Trash2 v-else class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="text-center py-12 text-slate-400">No ads listed in moderation queue.</div>
      </div>

      <!-- ==================== TAB: USER MANAGEMENT ==================== -->
      <div v-else-if="activeTab === 'users'" class="space-y-4 bg-white border rounded-3xl p-6 shadow-xs">
        <h2 class="text-xl font-extrabold text-brand-blue border-b pb-3">User Base Administration</h2>
        
        <div v-if="usersList.length > 0" class="overflow-x-auto border rounded-2xl">
          <table class="w-full text-left text-xs font-semibold">
            <thead class="bg-slate-50 border-b text-slate-500 uppercase tracking-wider">
              <tr>
                <th class="p-3">User Name</th>
                <th class="p-3">Email Address</th>
                <th class="p-3">Phone Contact</th>
                <th class="p-3 text-center">Role</th>
                <th class="p-3 text-center">Total Listings</th>
                <th class="p-3 text-center">Status</th>
                <th class="p-3 text-center">Administrative Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y text-slate-700">
              <tr v-for="user in usersList" :key="user.id" class="hover:bg-slate-50/50">
                <td class="p-3 flex items-center space-x-2">
                  <div class="h-8 w-8 rounded-full bg-slate-100 border text-slate-500 flex items-center justify-center shrink-0">
                    <User class="h-4 w-4" />
                  </div>
                  <div>
                    <h4 class="font-extrabold text-slate-800 leading-tight">{{ user.name }}</h4>
                    <span class="text-[9px] text-slate-400 font-semibold block mt-0.5">Joined {{ new Date(user.created_at).toLocaleDateString() }}</span>
                  </div>
                </td>
                <td class="p-3">{{ user.email }}</td>
                <td class="p-3">{{ user.phone || 'None' }}</td>
                <td class="p-3 text-center"><span class="bg-slate-100 text-slate-500 px-2 py-0.5 rounded text-[9px] font-extrabold uppercase">{{ user.role }}</span></td>
                <td class="p-3 text-center font-bold">{{ user.ads_count }}</td>
                <td class="p-3 text-center">
                  <span 
                    class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase"
                    :class="user.status === 'active' ? 'bg-green-50 text-green-600 border border-green-100' : 'bg-red-50 text-red-600 border border-red-100'"
                  >
                    {{ user.status }}
                  </span>
                </td>
                <td class="p-3 text-center">
                  <div v-if="user.role !== 'admin'" class="flex items-center justify-center space-x-2">
                    <!-- See User listings filter shortcut -->
                    <button 
                      @click="viewUserAds(user)"
                      class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 rounded-lg text-xs font-bold transition-all inline-flex items-center space-x-1 cursor-pointer"
                      title="See listings posted by this user"
                    >
                      <List class="h-3.5 w-3.5" />
                      <span>See Listings</span>
                    </button>

                    <button 
                      @click="handleBanUser(user)"
                      :disabled="actionLoading === user.id"
                      class="px-2.5 py-1.5 border rounded-lg text-xs font-bold transition-all inline-flex items-center space-x-1 cursor-pointer"
                      :class="user.status === 'active' ? 'bg-amber-50 hover:bg-amber-100 text-amber-600 border-amber-200' : 'bg-green-50 hover:bg-green-100 text-green-600 border-green-200'"
                      title="Ban / Unban User"
                    >
                      <Ban class="h-3.5 w-3.5" />
                      <span>{{ user.status === 'active' ? 'Ban' : 'Activate' }}</span>
                    </button>

                    <!-- Permanent Delete User button -->
                    <button 
                      @click="handleDeleteUser(user.id)"
                      :disabled="actionLoading === user.id"
                      class="p-1.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg transition-colors cursor-pointer"
                      title="Delete User permanently and remove all products"
                    >
                      <Loader v-if="actionLoading === user.id" class="h-3.5 w-3.5 animate-spin text-red-600" />
                      <Trash2 v-else class="h-3.5 w-3.5" />
                    </button>
                  </div>
                  <span v-else class="text-[10px] text-slate-400 font-bold uppercase select-none">System Admin</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="text-center py-12 text-slate-400">No registered members found.</div>
      </div>

      <!-- ==================== TAB: PAYMENT BOOSTS VERIFICATION ==================== -->
      <div v-else-if="activeTab === 'payments'" class="space-y-4 bg-white border rounded-3xl p-6 shadow-xs">
        <h2 class="text-xl font-extrabold text-brand-blue border-b pb-3">Boost Payments & Promotions Verification</h2>

        <div v-if="paymentsList.length > 0" class="overflow-x-auto border rounded-2xl">
          <table class="w-full text-left text-xs font-semibold">
            <thead class="bg-slate-50 border-b text-slate-500 uppercase tracking-wider">
              <tr>
                <th class="p-3">Claiming User</th>
                <th class="p-3">Target Listing Ad</th>
                <th class="p-3 font-mono">Txn Code</th>
                <th class="p-3 text-center">Amount</th>
                <th class="p-3">Gateway</th>
                <th class="p-3 text-center">Boost Type</th>
                <th class="p-3 text-center">Status</th>
                <th class="p-3 text-center">Action Verification</th>
              </tr>
            </thead>
            <tbody class="divide-y text-slate-700 font-semibold">
              <tr v-for="pay in paymentsList" :key="pay.id" class="hover:bg-slate-50/50">
                <td class="p-3">{{ pay.user?.name }}</td>
                <td class="p-3 truncate max-w-[150px]">
                  <RouterLink :to="`/ads/${pay.ad?.id}`" class="text-brand-blue hover:text-brand-green truncate block">{{ pay.ad?.title }}</RouterLink>
                </td>
                <td class="p-3 font-mono text-slate-600">{{ pay.transaction_id }}</td>
                <td class="p-3 text-center font-black">{{ formatCurrency(pay.amount) }}</td>
                <td class="p-3 uppercase text-slate-500">{{ pay.payment_method.replace('_', ' ') }}</td>
                <td class="p-3 text-center font-bold text-brand-gold uppercase text-[10px]">{{ pay.premium_type }}</td>
                <td class="p-3 text-center">
                  <span 
                    class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase"
                    :class="{'bg-yellow-50 text-yellow-600 border border-yellow-100': pay.status==='pending', 'bg-green-50 text-green-600 border border-green-100': pay.status==='completed', 'bg-red-50 text-red-600 border border-red-100': pay.status==='failed'}"
                  >
                    {{ pay.status }}
                  </span>
                </td>
                <td class="p-3 text-center">
                  <div class="flex items-center justify-center space-x-1">
                    <button 
                      v-if="pay.status === 'pending'"
                      @click="handleVerifyPayment(pay.id, 'completed')"
                      :disabled="actionLoading === pay.id"
                      class="p-1.5 bg-green-50 hover:bg-green-100 text-green-600 border border-green-200 rounded transition-colors"
                      title="Confirm & Verify transaction"
                    >
                      <Check class="h-4 w-4" />
                    </button>
                    <button 
                      v-if="pay.status === 'pending'"
                      @click="handleVerifyPayment(pay.id, 'failed')"
                      :disabled="actionLoading === pay.id"
                      class="p-1.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded transition-colors"
                      title="Decline/Fail claim"
                    >
                      <X class="h-4 w-4" />
                    </button>
                    <span v-if="pay.status !== 'pending'" class="text-[10px] text-slate-400 font-bold uppercase select-none">Verified</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="text-center py-12 text-slate-400" v-else>No boost transaction claims reported.</div>
      </div>

    </div>
  </div>
</template>
