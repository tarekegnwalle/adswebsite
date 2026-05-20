<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';
import { 
  PlusCircle, 
  MapPin, 
  Car, 
  Image as ImageIcon, 
  X, 
  Loader, 
  AlertTriangle,
  FileText
} from 'lucide-vue-next';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

const isEditMode = computed(() => !!route.params.id);

// Form Fields
const title = ref('');
const categoryId = ref('');
const description = ref('');
const price = ref('');
const isNegotiable = ref(false);
const location = ref('');
const phone = ref('');
const email = ref('');

// Payment Fields (for creating standard ads)
const paymentMethod = ref('telebirr');
const transactionId = ref('');

// Specifications Fields
const specifications = ref({
  condition: '',
  storage: '',
  ram: '',
  sim: '',
  year: '',
  transmission: '',
  fuel_type: ''
});

// Categories & Locations
const categories = ref([]);
const locations = [
  'Addis Ababa', 'Dire Dawa', 'Bahir Dar', 'Hawassa', 
  'Adama', 'Mekelle', 'Gondar', 'Jimma', 'Dessie', 'Jigjiga'
];

const selectedCategorySlug = computed(() => {
  const cat = categories.value.find(c => c.id === parseInt(categoryId.value));
  return cat ? cat.slug : '';
});

// State & Feedback
const formLoading = ref(false);
const dataFetching = ref(false);
const errorMessage = ref('');
const categoriesLoading = ref(true);

// Image uploading state
const selectedFiles = ref([]);
const filePreviews = ref([]);

const fetchCategories = async () => {
  try {
    const res = await api.get('/categories');
    categories.value = res.data;
  } catch (err) {
    console.error('Failed to fetch categories:', err);
  } finally {
    categoriesLoading.value = false;
  }
};

const fetchAdDetailsForEdit = async () => {
  if (!isEditMode.value) return;
  
  dataFetching.value = true;
  try {
    const res = await api.get(`/ads/${route.params.id}`);
    const ad = res.data.ad;
    
    // Security check: User must own this ad
    const currentUserId = JSON.parse(atob(localStorage.getItem('auth_token').split('.')[1])).sub; 
    // Wait, let's just let the backend handle the ownership check or verify user matches ad.user_id
    
    title.value = ad.title;
    categoryId.value = ad.category_id;
    description.value = ad.description;
    price.value = ad.price;
    isNegotiable.value = ad.is_negotiable;
    location.value = ad.location;
    phone.value = ad.phone;
    email.value = ad.email;
    
    if (ad.images) {
      filePreviews.value = ad.images.map(img => `http://127.0.0.1:8000${img}`);
    }

    if (ad.specifications) {
      specifications.value = {
        condition: ad.specifications.condition || '',
        storage: ad.specifications.storage || '',
        ram: ad.specifications.ram || '',
        sim: ad.specifications.sim || '',
        year: ad.specifications.year || '',
        transmission: ad.specifications.transmission || '',
        fuel_type: ad.specifications.fuel_type || ''
      };
    }
  } catch (err) {
    console.error('Error fetching ad details for editing:', err);
    errorMessage.value = 'Failed to load ad details.';
  } finally {
    dataFetching.value = false;
  }
};

const resizeAndCompressImage = (file, maxWidth = 1200, maxHeight = 1200, quality = 0.75) => {
  return new Promise((resolve, reject) => {
    // If the file is already small (under 150KB), bypass resizing/compression to save CPU/battery
    if (file.size < 150 * 1024) {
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

const handleFileSelect = async (e) => {
  const files = Array.from(e.target.files);
  const remainingSlots = 10 - selectedFiles.value.length;
  const slicedFiles = files.slice(0, remainingSlots);

  for (const file of slicedFiles) {
    try {
      // Compress the image asynchronously before saving/rendering
      const processedFile = await resizeAndCompressImage(file);
      selectedFiles.value.push(processedFile);
      
      // Generate preview for Vue UI binding
      const reader = new FileReader();
      reader.onload = (event) => {
        filePreviews.value.push(event.target.result);
      };
      reader.readAsDataURL(processedFile);
    } catch (err) {
      console.error('Image compression failed, using original file:', err);
      selectedFiles.value.push(file);
      
      const reader = new FileReader();
      reader.onload = (event) => {
        filePreviews.value.push(event.target.result);
      };
      reader.readAsDataURL(file);
    }
  }
};

const removeImage = (index) => {
  // If editing and preview was already uploaded (contains http URL)
  if (isEditMode.value && typeof filePreviews.value[index] === 'string' && filePreviews.value[index].startsWith('http')) {
    filePreviews.value.splice(index, 1);
  } else {
    // Local uploaded files
    const localIdx = index - (isEditMode.value ? (filePreviews.value.length - selectedFiles.value.length) : 0);
    filePreviews.value.splice(index, 1);
    if (localIdx >= 0) {
      selectedFiles.value.splice(localIdx, 1);
    }
  }
};

const handleSubmit = async () => {
  formLoading.value = true;
  errorMessage.value = '';

  const formData = new FormData();
  formData.append('title', title.value);
  formData.append('category_id', categoryId.value);
  formData.append('description', description.value);
  if (price.value) formData.append('price', price.value);
  formData.append('is_negotiable', isNegotiable.value ? '1' : '0');
  formData.append('location', location.value);
  formData.append('phone', phone.value);
  if (email.value) formData.append('email', email.value);

  // Filter and append specifications if selected category supports specs
  if (selectedCategorySlug.value === 'electronics' || selectedCategorySlug.value === 'vehicles') {
    const activeSpecs = {};
    Object.keys(specifications.value).forEach(key => {
      if (specifications.value[key]) {
        activeSpecs[key] = specifications.value[key];
      }
    });
    if (Object.keys(activeSpecs).length > 0) {
      formData.append('specifications', JSON.stringify(activeSpecs));
    }
  }

  selectedFiles.value.forEach((file, index) => {
    formData.append(`images[${index}]`, file);
  });

  // No payment verification payload is required for free standard listings

  try {
    let res;
    if (isEditMode.value) {
      // In Laravel, PUT/PATCH method does not support multipart/form-data natively.
      // So we can send a POST request with `_method = PUT` parameter! This is extremely robust!
      formData.append('_method', 'PUT');
      res = await api.post(`/ads/${route.params.id}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      });
    } else {
      res = await api.post('/ads', formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      });
    }

    router.push({ name: 'AdDetails', params: { id: res.data.ad.id } });
  } catch (err) {
    console.error('Error saving ad:', err);
    errorMessage.value = err.response?.data?.message || 'Failed to submit the form. Please check all fields.';
  } finally {
    formLoading.value = false;
  }
};

onMounted(() => {
  fetchCategories();
  fetchAdDetailsForEdit();
});
</script>

<template>
  <div class="max-w-3xl mx-auto px-4 py-8 sm:py-12">
    <!-- Header title -->
    <div class="border-b border-slate-200 pb-5 mb-8 flex items-center space-x-3">
      <div class="h-10 w-10 bg-brand-green/10 text-brand-green rounded-xl flex items-center justify-center shrink-0">
        <PlusCircle class="h-5 w-5" />
      </div>
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-brand-blue tracking-tight">
          {{ isEditMode ? 'Edit Classified Listing' : 'Post a Classified Listing' }}
        </h1>
        <p class="text-sm text-slate-500 mt-1">Provide accurate details to reach interested local buyers in Ethiopia</p>
      </div>
    </div>

    <!-- Loading data spinner -->
    <div v-if="dataFetching" class="py-20 flex flex-col items-center justify-center">
      <Loader class="h-10 w-10 text-brand-green animate-spin mb-3" />
      <span class="text-slate-500 text-sm font-semibold">Loading details...</span>
    </div>

    <div v-else class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
      
      <!-- Error Message -->
      <div v-if="errorMessage" class="p-4 bg-red-50 border border-red-100 text-red-700 text-sm font-semibold rounded-xl text-center flex items-center justify-center space-x-2">
        <AlertTriangle class="h-5 w-5 text-red-500 shrink-0" />
        <span>{{ errorMessage }}</span>
      </div>

      <!-- Form Grid -->
      <form @submit.prevent="handleSubmit" class="space-y-6">
        
        <!-- Category & Title -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="md:col-span-1 space-y-1.5">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Category <span class="text-red-500">*</span></label>
            <select 
              v-model="categoryId"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-sm font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              required
            >
              <option value="">Select Category</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
          </div>

          <div class="md:col-span-2 space-y-1.5">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Listing Title <span class="text-red-500">*</span></label>
            <input 
              v-model="title" 
              type="text" 
              placeholder="e.g. Toyota Corolla 2018 Clean Taxi" 
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-sm font-semibold focus:outline-none focus:border-brand-green"
              required
            />
          </div>
        </div>

        <!-- Custom Specifications Dynamic Form Card -->
        <div 
          v-if="selectedCategorySlug === 'electronics' || selectedCategorySlug === 'vehicles'"
          class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4 sm:p-5 space-y-4 animate-fade-in"
        >
          <div class="flex items-center space-x-2 border-b pb-2">
            <span class="text-xs font-black text-brand-green uppercase tracking-wider block">Listing Specifications</span>
            <span class="text-[9px] bg-brand-green/10 text-brand-green font-bold px-2 py-0.5 rounded uppercase">Recommended</span>
          </div>

          <!-- Electronics / Phone Specs -->
          <div v-if="selectedCategorySlug === 'electronics'" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Condition</label>
              <select 
                v-model="specifications.condition"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select Condition</option>
                <option value="New">New</option>
                <option value="Used - Like New">Used - Like New</option>
                <option value="Used">Used</option>
              </select>
            </div>
            
            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Storage Capacity</label>
              <select 
                v-model="specifications.storage"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select Storage</option>
                <option value="16GB">16GB</option>
                <option value="32GB">32GB</option>
                <option value="64GB">64GB</option>
                <option value="128GB">128GB</option>
                <option value="256GB">256GB</option>
                <option value="512GB">512GB</option>
                <option value="1TB">1TB</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">RAM Size</label>
              <select 
                v-model="specifications.ram"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select RAM</option>
                <option value="2GB">2GB</option>
                <option value="4GB">4GB</option>
                <option value="6GB">6GB</option>
                <option value="8GB">8GB</option>
                <option value="12GB">12GB</option>
                <option value="16GB">16GB</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">SIM Slots</label>
              <select 
                v-model="specifications.sim"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select SIM</option>
                <option value="Single Sim">Single Sim</option>
                <option value="Dual Sim">Dual Sim</option>
                <option value="eSIM">eSIM</option>
              </select>
            </div>
          </div>

          <!-- Vehicles Specs -->
          <div v-else-if="selectedCategorySlug === 'vehicles'" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Condition</label>
              <select 
                v-model="specifications.condition"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select Condition</option>
                <option value="New">Brand New</option>
                <option value="Used - Excellent">Used (Ethiopian plate)</option>
                <option value="Used - Standard">Used (Standard)</option>
              </select>
            </div>
            
            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Model Year</label>
              <select 
                v-model="specifications.year"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select Year</option>
                <option v-for="y in Array.from({length: 37}, (_, i) => 2026 - i)" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Transmission</label>
              <select 
                v-model="specifications.transmission"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select Gear</option>
                <option value="Manual">Manual</option>
                <option value="Automatic">Automatic</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Fuel Type</label>
              <select 
                v-model="specifications.fuel_type"
                class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              >
                <option value="">Select Fuel</option>
                <option value="Benzene">Benzene</option>
                <option value="Diesel">Diesel</option>
                <option value="Electric">Electric</option>
                <option value="Hybrid">Hybrid</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Description -->
        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Description <span class="text-red-500">*</span></label>
          <textarea 
            v-model="description" 
            rows="5"
            placeholder="Describe your item details: condition, year, options, specifications..." 
            class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-sm font-medium focus:outline-none focus:border-brand-green"
            required
          ></textarea>
        </div>

        <!-- Pricing details -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
          <div class="space-y-1.5 md:col-span-2">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Price (ETB)</label>
            <input 
              v-model="price" 
              type="number" 
              placeholder="e.g. 150000" 
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-sm font-semibold focus:outline-none focus:border-brand-green"
              :disabled="isNegotiable && price === 0"
            />
          </div>
          
          <div class="flex items-center h-[46px] pb-3 md:col-span-1">
            <label class="flex items-center space-x-2 text-sm font-bold text-slate-700 select-none cursor-pointer">
              <input 
                v-model="isNegotiable" 
                type="checkbox" 
                class="rounded text-brand-green focus:ring-brand-green h-5 w-5 border-slate-300"
              />
              <span>Price is Negotiable</span>
            </label>
          </div>
        </div>

        <!-- Location details -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Location / City <span class="text-red-500">*</span></label>
            <select 
              v-model="location"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-sm font-semibold text-slate-700 focus:outline-none focus:border-brand-green"
              required
            >
              <option value="">Select City</option>
              <option v-for="loc in locations" :key="loc" :value="loc">{{ loc }}</option>
            </select>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Contact Phone <span class="text-red-500">*</span></label>
            <input 
              v-model="phone" 
              type="tel" 
              placeholder="e.g. 0911223344" 
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-sm font-semibold focus:outline-none focus:border-brand-green"
              required
            />
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Contact Email (Optional)</label>
            <input 
              v-model="email" 
              type="email" 
              placeholder="e.g. test@example.com" 
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-3 text-sm font-semibold focus:outline-none focus:border-brand-green"
            />
          </div>
        </div>

        <!-- Multi Photo Upload Section -->
        <div class="space-y-3">
          <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Upload Item Photos (Up to 10)</label>
          
          <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-3">
            <!-- Selector Box -->
            <label 
              v-if="filePreviews.length < 10"
              class="border-2 border-dashed border-slate-300 rounded-2xl h-24 sm:h-28 flex flex-col items-center justify-center cursor-pointer hover:border-brand-green hover:bg-slate-50/50 transition-all shrink-0 select-none text-slate-400 hover:text-brand-green"
            >
              <ImageIcon class="h-6 w-6 mb-1" />
              <span class="text-[10px] font-bold uppercase tracking-wider">Add Photo</span>
              <input 
                type="file" 
                multiple 
                accept="image/*" 
                class="hidden" 
                @change="handleFileSelect"
              />
            </label>

            <!-- Previews -->
            <div 
              v-for="(preview, index) in filePreviews" 
              :key="index"
              class="relative rounded-2xl h-24 sm:h-28 overflow-hidden border border-slate-200 group shadow-xs shrink-0 bg-slate-100"
            >
              <img :src="preview" class="w-full h-full object-cover" />
              <button 
                type="button"
                @click="removeImage(index)"
                class="absolute top-1.5 right-1.5 bg-black/60 hover:bg-black text-white p-1 rounded-full shadow transition-colors"
              >
                <X class="h-3 w-3" />
              </button>
            </div>
          </div>
        </div>



        <!-- Submit Button -->
        <button 
          type="submit"
          :disabled="formLoading"
          class="w-full bg-brand-green hover:bg-brand-green-hover text-white py-4 rounded-xl font-bold transition-all shadow-md shadow-brand-green/10 flex items-center justify-center space-x-2 text-sm cursor-pointer disabled:opacity-50"
        >
          <Loader v-if="formLoading" class="h-5 w-5 animate-spin" />
          <span v-else>{{ isEditMode ? 'Update Listing' : 'Publish Listing' }}</span>
        </button>

      </form>
    </div>
  </div>
</template>
