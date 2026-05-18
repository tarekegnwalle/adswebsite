<script setup>
import { ref } from 'vue';
import { Mail, Phone, MapPin, Send, Loader } from 'lucide-vue-next';

const name = ref('');
const email = ref('');
const message = ref('');
const loading = ref(false);
const status = ref(null);

const handleContactSubmit = () => {
  if (!name.value || !email.value || !message.value) return;
  loading.value = true;
  status.value = null;

  setTimeout(() => {
    loading.value = false;
    status.value = {
      type: 'success',
      text: 'Thank you! Your feedback message has been received. Our support team will respond shortly.'
    };
    name.value = '';
    email.value = '';
    message.value = '';
  }, 1000); // simulate delay
};
</script>

<template>
  <div class="max-w-5xl mx-auto px-4 py-12 sm:py-16">
    <div class="text-center space-y-4 mb-12">
      <span class="text-xs font-bold text-brand-green uppercase tracking-widest bg-brand-green/10 px-3.5 py-1.5 rounded-full inline-block">
        Contact Us
      </span>
      <h1 class="text-3xl sm:text-5xl font-black text-brand-blue tracking-tight leading-none">
        We'd love to hear from <span class="text-brand-green">You</span>
      </h1>
      <p class="text-sm sm:text-base text-slate-500 max-w-xl mx-auto font-medium">
        Have questions about listing promotions, safety concerns, or feature suggestions? Send us a message!
      </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
      <!-- Contact Info Cards -->
      <div class="lg:col-span-1 space-y-4 font-semibold text-slate-700">
        <!-- Physical Location -->
        <div class="bg-white border rounded-2xl p-5 flex space-x-3.5 items-start">
          <div class="p-2.5 bg-brand-green/10 text-brand-green rounded-xl shrink-0"><MapPin class="h-5 w-5" /></div>
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Head Office</h3>
            <p class="text-xs sm:text-sm text-slate-700 mt-1 leading-relaxed">
              3rd Floor, Mega Building, Bole Road,<br>
              Addis Ababa, Ethiopia
            </p>
          </div>
        </div>

        <!-- Phone contact -->
        <div class="bg-white border rounded-2xl p-5 flex space-x-3.5 items-start">
          <div class="p-2.5 bg-brand-green/10 text-brand-green rounded-xl shrink-0"><Phone class="h-5 w-5" /></div>
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Support Hotlines</h3>
            <p class="text-xs sm:text-sm text-slate-700 mt-1 leading-relaxed">
              0919980619<br>
              0928437826
            </p>
          </div>
        </div>

        <!-- Email contact -->
        <div class="bg-white border rounded-2xl p-5 flex space-x-3.5 items-start">
          <div class="p-2.5 bg-brand-green/10 text-brand-green rounded-xl shrink-0"><Mail class="h-5 w-5" /></div>
          <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Electronic Mail</h3>
            <p class="text-xs sm:text-sm text-slate-700 mt-1 leading-relaxed truncate">
              tarekegnwalle28@gmail.com
            </p>
          </div>
        </div>
      </div>

      <!-- Contact Feedback Form -->
      <div class="lg:col-span-2 bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
        <h3 class="font-extrabold text-brand-blue text-lg border-b pb-3 mb-2">Send Message Feedback</h3>
        
        <div v-if="status" class="p-4 text-xs font-semibold rounded-xl text-center bg-green-50 text-green-700 border border-green-100">
          {{ status.text }}
        </div>

        <form @submit.prevent="handleContactSubmit" class="space-y-4">
          <!-- Name & Email -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Your Name</label>
              <input v-model="name" type="text" placeholder="e.g. Kebede Alula" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:border-brand-green" required />
            </div>
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Email Address</label>
              <input v-model="email" type="email" placeholder="e.g. kebede@example.com" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:border-brand-green" required />
            </div>
          </div>

          <!-- Message -->
          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Message Content</label>
            <textarea v-model="message" rows="5" placeholder="Write your question or request details..." class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm font-medium focus:outline-none focus:border-brand-green" required></textarea>
          </div>

          <!-- Submit -->
          <button type="submit" :disabled="loading || !name || !email || !message" class="bg-brand-green hover:bg-brand-green-hover text-white px-6 py-3 rounded-xl font-bold text-xs transition-all shadow-md shadow-brand-green/10 flex items-center space-x-1.5 cursor-pointer disabled:opacity-50">
            <Loader v-if="loading" class="h-4 w-4 animate-spin text-white" />
            <Send v-else class="h-3.5 w-3.5" />
            <span>Submit Feedback</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</template>
