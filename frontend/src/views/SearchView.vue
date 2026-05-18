<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../services/api';
import AdCard from '../components/AdCard.vue';
import { 
  Filter, 
  Search as SearchIcon, 
  MapPin, 
  SlidersHorizontal,
  ChevronLeft,
  ChevronRight,
  RefreshCw,
  ShoppingBag
} from 'lucide-vue-next';

const route = useRoute();
const router = useRouter();

// State
const ads = ref([]);
const categories = ref([]);
const loading = ref(true);
const loadingCategories = ref(true);

// Active Filters (synced with route query params)
const filterSearch = ref(route.query.search || '');
const filterCategory = ref(route.query.category || '');
const filterLocation = ref(route.query.location || '');
const filterPriceMin = ref(route.query.price_min || '');
const filterPriceMax = ref(route.query.price_max || '');
const filterSort = ref(route.query.sort || 'newest');
const currentPage = ref(parseInt(route.query.page) || 1);
const totalPages = ref(1);

const locations = [
  'Addis Ababa', 'Dire Dawa', 'Bahir Dar', 'Hawassa', 
  'Adama', 'Mekelle', 'Gondar', 'Jimma', 'Dessie', 'Jigjiga'
];

// Load Categories
const fetchCategories = async () => {
  try {
    const res = await api.get('/categories');
    categories.value = res.data;
  } catch (err) {
    console.error('Error fetching categories:', err);
  } finally {
    loadingCategories.value = false;
  }
};

// Fetch Ads matching active filters
const fetchAds = async () => {
  loading.value = true;
  try {
    const params = {
      search: filterSearch.value || undefined,
      category: filterCategory.value || undefined,
      location: filterLocation.value || undefined,
      price_min: filterPriceMin.value || undefined,
      price_max: filterPriceMax.value || undefined,
      sort: filterSort.value,
      page: currentPage.value
    };

    const res = await api.get('/ads', { params });
    ads.value = res.data.data;
    currentPage.value = res.data.current_page;
    totalPages.value = res.data.last_page;
  } catch (err) {
    console.error('Error fetching ads:', err);
  } finally {
    loading.value = false;
  }
};

// Apply filters (Update Route Query Params)
const applyFilters = () => {
  router.push({
    name: 'Search',
    query: {
      search: filterSearch.value || undefined,
      category: filterCategory.value || undefined,
      location: filterLocation.value || undefined,
      price_min: filterPriceMin.value || undefined,
      price_max: filterPriceMax.value || undefined,
      sort: filterSort.value || undefined,
      page: 1 // Reset to page 1 on filter change
    }
  });
};

const clearFilters = () => {
  filterSearch.value = '';
  filterCategory.value = '';
  filterLocation.value = '';
  filterPriceMin.value = '';
  filterPriceMax.value = '';
  filterSort.value = 'newest';
  
  router.push({ name: 'Search' });
};

const goToPage = (page) => {
  if (page < 1 || page > totalPages.value) return;
  router.push({
    name: 'Search',
    query: {
      ...route.query,
      page
    }
  });
};

// Watch for route changes to re-fetch and sync input models
watch(
  () => route.query,
  (newQuery) => {
    filterSearch.value = newQuery.search || '';
    filterCategory.value = newQuery.category || '';
    filterLocation.value = newQuery.location || '';
    filterPriceMin.value = newQuery.price_min || '';
    filterPriceMax.value = newQuery.price_max || '';
    filterSort.value = newQuery.sort || 'newest';
    currentPage.value = parseInt(newQuery.page) || 1;
    
    fetchAds();
  }
);

onMounted(() => {
  fetchCategories();
  fetchAds();
});
</script>

<template>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    <!-- Header Page Info -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 pb-5 mb-8">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-blue tracking-tight">Browse Listings</h1>
        <p class="text-sm text-slate-500 mt-1">Discover, filter, and buy items in your local area</p>
      </div>
      <div class="flex items-center space-x-3 mt-4 sm:mt-0">
        <label class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Sort By</label>
        <select 
          v-model="filterSort"
          @change="applyFilters"
          class="bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 focus:border-brand-green focus:outline-none"
        >
          <option value="newest">Newest Ads</option>
          <option value="price_asc">Price: Low to High</option>
          <option value="price_desc">Price: High to Low</option>
          <option value="popular">Popular (Views)</option>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
      <!-- Desktop Sidebar Filter Panel -->
      <aside class="lg:col-span-1 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs h-fit space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <span class="font-extrabold text-brand-blue flex items-center space-x-2">
            <Filter class="h-4.5 w-4.5 text-brand-green" />
            <span>Filters</span>
          </span>
          <button 
            @click="clearFilters"
            class="text-xs text-slate-400 hover:text-brand-green font-bold uppercase transition-colors"
          >
            Clear All
          </button>
        </div>

        <!-- Search Keyword -->
        <div class="space-y-2">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Keywords</label>
          <div class="flex items-center bg-slate-50 border border-slate-200 rounded-lg px-3 py-2.5 text-slate-700">
            <SearchIcon class="h-4.5 w-4.5 text-slate-400 mr-2 shrink-0" />
            <input 
              v-model="filterSearch"
              type="text" 
              placeholder="Search..." 
              class="w-full bg-transparent focus:outline-none text-xs placeholder:text-slate-400 font-medium"
              @keyup.enter="applyFilters"
            />
          </div>
        </div>

        <!-- Category -->
        <div class="space-y-2">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Category</label>
          <select 
            v-model="filterCategory"
            @change="applyFilters"
            class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none"
          >
            <option value="">All Categories</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.slug">{{ cat.name }}</option>
          </select>
        </div>

        <!-- Location -->
        <div class="space-y-2">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Location</label>
          <select 
            v-model="filterLocation"
            @change="applyFilters"
            class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none"
          >
            <option value="">All Locations</option>
            <option v-for="loc in locations" :key="loc" :value="loc">{{ loc }}</option>
          </select>
        </div>

        <!-- Price Range -->
        <div class="space-y-2">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Price Range (ETB)</label>
          <div class="grid grid-cols-2 gap-2">
            <input 
              v-model="filterPriceMin"
              type="number" 
              placeholder="Min" 
              class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-medium focus:outline-none"
              @keyup.enter="applyFilters"
            />
            <input 
              v-model="filterPriceMax"
              type="number" 
              placeholder="Max" 
              class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-medium focus:outline-none"
              @keyup.enter="applyFilters"
            />
          </div>
        </div>

        <!-- Filter Submit Button -->
        <button 
          @click="applyFilters"
          class="w-full bg-brand-green hover:bg-brand-green-hover text-white py-2.5 rounded-xl text-xs font-bold transition-all shadow-md shadow-brand-green/10 flex items-center justify-center space-x-1.5 cursor-pointer"
        >
          <span>Apply Filters</span>
        </button>
      </aside>

      <!-- Main Results Grid Section -->
      <section class="lg:col-span-3">
        <!-- Skeleton Grid -->
        <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <div v-for="i in 6" :key="i" class="bg-white rounded-2xl border border-slate-100 overflow-hidden shadow-sm animate-pulse">
            <div class="pt-[65%] bg-slate-200"></div>
            <div class="p-4 space-y-3">
              <div class="h-3 w-1/3 bg-slate-200 rounded"></div>
              <div class="h-5 w-3/4 bg-slate-200 rounded"></div>
              <div class="h-6 w-1/2 bg-slate-200 rounded"></div>
            </div>
          </div>
        </div>

        <!-- Real Ads Content -->
        <div v-else-if="ads.length > 0">
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
            <AdCard v-for="ad in ads" :key="ad.id" :ad="ad" />
          </div>

          <!-- Pagination Control Panel -->
          <div v-if="totalPages > 1" class="flex justify-center items-center space-x-2">
            <button 
              @click="goToPage(currentPage - 1)"
              :disabled="currentPage === 1"
              class="p-2 border rounded-lg hover:bg-slate-100 disabled:opacity-50 disabled:hover:bg-transparent transition-colors"
            >
              <ChevronLeft class="h-5 w-5" />
            </button>
            
            <button 
              v-for="page in totalPages" 
              :key="page"
              @click="goToPage(page)"
              class="px-4 py-2 border rounded-lg text-sm font-bold transition-colors"
              :class="currentPage === page ? 'bg-brand-green border-brand-green text-white shadow-md shadow-brand-green/10' : 'bg-white text-slate-700 hover:bg-slate-100'"
            >
              {{ page }}
            </button>

            <button 
              @click="goToPage(currentPage + 1)"
              :disabled="currentPage === totalPages"
              class="p-2 border rounded-lg hover:bg-slate-100 disabled:opacity-50 disabled:hover:bg-transparent transition-colors"
            >
              <ChevronRight class="h-5 w-5" />
            </button>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="text-center py-20 bg-white rounded-3xl border border-slate-200/80">
          <ShoppingBag class="h-16 w-16 text-slate-300 mx-auto mb-4" />
          <h3 class="font-extrabold text-slate-800 text-lg mb-1">No matches found</h3>
          <p class="text-slate-500 text-sm max-w-xs mx-auto mb-6">
            We couldn't find any ads matching your active search filters. Try clearing some values!
          </p>
          <button 
            @click="clearFilters"
            class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-6 py-2.5 rounded-xl text-xs font-bold transition-all inline-flex items-center space-x-1"
          >
            <RefreshCw class="h-3.5 w-3.5" />
            <span>Reset Search Filters</span>
          </button>
        </div>
      </section>
    </div>
  </div>
</template>
