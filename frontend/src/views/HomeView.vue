<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';
import AdCard from '../components/AdCard.vue';
import { 
  Search, 
  MapPin, 
  Car, 
  Home, 
  Briefcase, 
  Laptop, 
  Wrench, 
  Shirt, 
  Leaf, 
  ShoppingBag,
  TrendingUp,
  ShieldCheck,
  CheckCircle,
  Building
} from 'lucide-vue-next';

const router = useRouter();
const searchKeyword = ref('');
const searchLocation = ref('');
const categories = ref([]);
const featuredAds = ref([]);
const latestAds = ref([]);
const loadingCategories = ref(true);
const loadingFeatured = ref(true);
const loadingLatest = ref(true);

const locations = [
  'Addis Ababa', 'Dire Dawa', 'Bahir Dar', 'Hawassa', 
  'Adama', 'Mekelle', 'Gondar', 'Jimma', 'Dessie', 'Jigjiga'
];

// Map icon names to Lucide Icon classes
const getCategoryIcon = (iconName) => {
  switch (iconName) {
    case 'Car': return Car;
    case 'Home': return Home;
    case 'Briefcase': return Briefcase;
    case 'Laptop': return Laptop;
    case 'Wrench': return Wrench;
    case 'Shirt': return Shirt;
    case 'Leaf': return Leaf;
    default: return ShoppingBag;
  }
};

const handleSearch = () => {
  router.push({
    name: 'Search',
    query: {
      search: searchKeyword.value || undefined,
      location: searchLocation.value || undefined
    }
  });
};

const filterByCategory = (categorySlug) => {
  router.push({
    name: 'Search',
    query: { category: categorySlug }
  });
};

const filterByLocation = (loc) => {
  router.push({
    name: 'Search',
    query: { location: loc }
  });
};

onMounted(async () => {
  // Fetch categories
  try {
    const catRes = await api.get('/categories');
    categories.value = catRes.data;
  } catch (err) {
    console.error('Failed to load categories:', err);
  } finally {
    loadingCategories.value = false;
  }

  // Fetch featured/premium ads
  try {
    const featRes = await api.get('/ads/featured');
    featuredAds.value = featRes.data;
  } catch (err) {
    console.error('Failed to load featured ads:', err);
  } finally {
    loadingFeatured.value = false;
  }

  // Fetch latest ads
  try {
    const latRes = await api.get('/ads/latest');
    latestAds.value = latRes.data;
  } catch (err) {
    console.error('Failed to load latest ads:', err);
  } finally {
    loadingLatest.value = false;
  }
});
</script>

<template>
  <div class="space-y-12 sm:space-y-16 pb-16">
    <!-- Hero Section -->
    <section class="bg-gradient-to-br from-brand-blue via-brand-blue-hover to-slate-900 text-white py-16 sm:py-24 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
      <!-- Background Abstract Accents -->
      <div class="absolute top-0 right-0 transform translate-x-1/3 -translate-y-1/3 w-[500px] h-[500px] bg-brand-green/10 rounded-full blur-3xl pointer-events-none"></div>
      <div class="absolute bottom-0 left-0 transform -translate-x-1/3 translate-y-1/3 w-[300px] h-[300px] bg-brand-gold/10 rounded-full blur-3xl pointer-events-none"></div>

      <div class="max-w-4xl mx-auto text-center relative z-10 animate-fade-in">
        <span class="text-xs sm:text-sm font-bold tracking-widest text-brand-gold uppercase bg-brand-gold/10 px-3.5 py-1.5 rounded-full border border-brand-gold/20 mb-6 inline-block">
          🇪🇹 Modern Classifieds Marketplace for Ethiopia
        </span>
        <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight leading-none mb-6">
          Find What You Need in <span class="text-brand-green">Ethiopia</span>
        </h1>
        <p class="text-base sm:text-lg text-slate-300 max-w-2xl mx-auto mb-10">
          Search thousands of active verified listings: cars, properties, phones, jobs, farming items, and services. Post your free listing in minutes!
        </p>

        <!-- Search Bar Container -->
        <div class="bg-white p-2.5 sm:p-4 rounded-2xl shadow-2xl flex flex-col md:flex-row gap-3 items-stretch max-w-3xl mx-auto">
          <!-- Keyword -->
          <div class="flex-grow flex items-center bg-slate-50 border border-slate-200/80 rounded-xl px-3.5 py-2.5 sm:py-3.5 text-slate-700">
            <Search class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <input 
              v-model="searchKeyword" 
              type="text" 
              placeholder="What are you looking for? (e.g. Toyota, iPhone, Bole Apartment)" 
              class="w-full bg-transparent focus:outline-none text-sm placeholder:text-slate-400 font-medium"
              @keyup.enter="handleSearch"
            />
          </div>

          <!-- Location -->
          <div class="flex-grow flex items-center bg-slate-50 border border-slate-200/80 rounded-xl px-3.5 py-2.5 sm:py-3.5 text-slate-700 md:max-w-[240px]">
            <MapPin class="h-5 w-5 text-slate-400 mr-2.5 shrink-0" />
            <select 
              v-model="searchLocation" 
              class="w-full bg-transparent focus:outline-none text-sm font-medium"
            >
              <option value="">All Locations</option>
              <option v-for="loc in locations" :key="loc" :value="loc">{{ loc }}</option>
            </select>
          </div>

          <!-- Search Button -->
          <button 
            @click="handleSearch"
            class="bg-brand-green hover:bg-brand-green-hover text-white px-6 sm:px-8 py-3.5 rounded-xl font-bold transition-all shadow-lg shadow-brand-green/20 text-sm flex items-center justify-center space-x-2 shrink-0 cursor-pointer"
          >
            <Search class="h-4.5 w-4.5" />
            <span>Search</span>
          </button>
        </div>
      </div>
    </section>

    <!-- Categories Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center md:text-left mb-8 flex flex-col md:flex-row items-center justify-between">
        <div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-blue tracking-tight">Explore Categories</h2>
          <p class="text-sm text-slate-500 mt-1">Browse what people are posting across major marketplaces</p>
        </div>
      </div>

      <!-- Categories Grid -->
      <div v-if="loadingCategories" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-4">
        <div v-for="i in 8" :key="i" class="bg-white p-6 rounded-2xl border border-slate-100 flex flex-col items-center justify-center space-y-3 animate-pulse">
          <div class="h-10 w-10 bg-slate-200 rounded-full"></div>
          <div class="h-4 w-16 bg-slate-200 rounded"></div>
        </div>
      </div>

      <div v-else class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 sm:gap-4">
        <button 
          v-for="cat in categories" 
          :key="cat.id" 
          @click="filterByCategory(cat.slug)"
          class="bg-white border border-slate-200/80 rounded-2xl p-5 flex flex-col items-center justify-center text-center hover:border-brand-green hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 group cursor-pointer"
        >
          <div class="p-3 bg-brand-green/5 text-brand-green rounded-xl group-hover:bg-brand-green group-hover:text-white transition-all duration-300 mb-3.5">
            <component :is="getCategoryIcon(cat.icon)" class="h-6 w-6" />
          </div>
          <span class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight leading-tight block mb-1 group-hover:text-brand-green transition-colors">
            {{ cat.name }}
          </span>
          <span class="text-[10px] text-slate-400 font-semibold bg-slate-100 px-2 py-0.5 rounded-full block">
            {{ cat.ads_count || 0 }} Ads
          </span>
        </button>
      </div>
    </section>

    <!-- Premium/Featured Slider Section -->
    <section v-if="featuredAds.length > 0" class="bg-brand-blue/5 py-12 border-y border-brand-blue/10">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between text-center sm:text-left">
          <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-blue flex items-center justify-center sm:justify-start space-x-2">
              <TrendingUp class="h-7 w-7 text-brand-gold animate-bounce" />
              <span>Premium Highlights</span>
            </h2>
            <p class="text-sm text-slate-500 mt-1">Verified premium promoted deals and top listings</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          <AdCard v-for="ad in featuredAds" :key="ad.id" :ad="ad" />
        </div>
      </div>
    </section>

    <!-- Latest Listings Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between text-center sm:text-left">
        <div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-blue tracking-tight">Latest Classified Listings</h2>
          <p class="text-sm text-slate-500 mt-1">Freshly published classified ads in Ethiopia</p>
        </div>
        <RouterLink to="/search" class="mt-4 sm:mt-0 text-sm font-bold text-brand-green hover:text-brand-green-hover flex items-center justify-center space-x-1 uppercase tracking-wider">
          <span>See all listings</span>
        </RouterLink>
      </div>

      <!-- Loading skeleton -->
      <div v-if="loadingLatest" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="i in 4" :key="i" class="bg-white rounded-2xl border border-slate-100 overflow-hidden shadow-sm animate-pulse">
          <div class="pt-[65%] bg-slate-200"></div>
          <div class="p-4 space-y-3">
            <div class="h-3 w-1/3 bg-slate-200 rounded"></div>
            <div class="h-5 w-3/4 bg-slate-200 rounded"></div>
            <div class="h-6 w-1/2 bg-slate-200 rounded"></div>
          </div>
        </div>
      </div>

      <!-- Grid -->
      <div v-else-if="latestAds.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <AdCard v-for="ad in latestAds" :key="ad.id" :ad="ad" />
      </div>

      <!-- Empty state -->
      <div v-else class="text-center py-12 bg-white rounded-2xl border border-slate-200/80">
        <ShoppingBag class="h-12 w-12 text-slate-300 mx-auto mb-3" />
        <h3 class="font-bold text-slate-700 text-lg">No active ads yet</h3>
        <p class="text-slate-400 text-sm mt-1">Be the first to list an ad on the platform!</p>
      </div>
    </section>

    <!-- Popular Locations Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 bg-brand-blue text-white rounded-3xl py-12 px-6 sm:px-12 relative overflow-hidden shadow-xl">
      <div class="absolute top-0 right-0 transform translate-x-1/3 -translate-y-1/3 w-[300px] h-[300px] bg-brand-gold/10 rounded-full blur-3xl pointer-events-none"></div>

      <div class="relative z-10 grid grid-cols-1 lg:grid-cols-3 gap-8 items-center">
        <div class="lg:col-span-1 text-center lg:text-left">
          <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight mb-3">Popular Regions & Cities</h2>
          <p class="text-slate-300 text-sm max-w-sm">
            Quickly filter deals based on geographic locations. Addis Ababa, Bole, Hawassa and other commercial hubs are active hubs.
          </p>
        </div>
        <div class="lg:col-span-2 grid grid-cols-2 sm:grid-cols-3 gap-3">
          <button 
            v-for="loc in locations.slice(0, 6)" 
            :key="loc"
            @click="filterByLocation(loc)"
            class="bg-white/10 hover:bg-white/20 border border-white/15 px-4 py-3.5 rounded-xl font-bold text-sm tracking-tight text-white hover:text-brand-gold text-center transition-all duration-300 flex items-center justify-center space-x-2 cursor-pointer"
          >
            <MapPin class="h-4 w-4 shrink-0 text-brand-green" />
            <span class="truncate">{{ loc }}</span>
          </button>
        </div>
      </div>
    </section>

    <!-- Why Choose Us / Quality Pillars -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-sm flex space-x-4 items-start">
          <div class="p-3 bg-brand-green/10 text-brand-green rounded-xl shrink-0">
            <ShieldCheck class="h-6 w-6" />
          </div>
          <div>
            <h3 class="font-extrabold text-brand-blue text-base sm:text-lg mb-1.5">Admin Ad Moderation</h3>
            <p class="text-slate-500 text-sm leading-relaxed">
              Every flagged or paid listing is screened to eliminate spam, keeping you safe from fraud.
            </p>
          </div>
        </div>

        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-sm flex space-x-4 items-start">
          <div class="p-3 bg-brand-green/10 text-brand-green rounded-xl shrink-0">
            <CheckCircle class="h-6 w-6" />
          </div>
          <div>
            <h3 class="font-extrabold text-brand-blue text-base sm:text-lg mb-1.5">Direct Chat & Reveal</h3>
            <p class="text-slate-500 text-sm leading-relaxed">
              Contact sellers through our high-speed, instant in-app messenger or tap to instantly reveal verified mobile phone numbers.
            </p>
          </div>
        </div>

        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-sm flex space-x-4 items-start">
          <div class="p-3 bg-brand-green/10 text-brand-green rounded-xl shrink-0">
            <Building class="h-6 w-6" />
          </div>
          <div>
            <h3 class="font-extrabold text-brand-blue text-base sm:text-lg mb-1.5">Premium Boost Offers</h3>
            <p class="text-slate-500 text-sm leading-relaxed">
              Support for Telebirr & CBE Birr claims allows businesses to pin high-visibility ads at the top.
            </p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
