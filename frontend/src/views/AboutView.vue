<script setup>
import { Shield, Sparkles, Zap, Heart, Award } from 'lucide-vue-next';
</script>

<template>
  <div class="max-w-4xl mx-auto px-4 py-12 sm:py-16 space-y-12 sm:space-y-16">
    <!-- Header Hero -->
    <section class="text-center space-y-4">
      <span class="text-xs font-bold text-brand-green uppercase tracking-widest bg-brand-green/10 px-3.5 py-1.5 rounded-full inline-block">
        About Dokma Gebya
      </span>
      <h1 class="text-3xl sm:text-5xl font-black text-brand-blue tracking-tight leading-none">
        Connecting Buyers & Sellers across <span class="text-brand-green">Ethiopia</span>
      </h1>
      <p class="text-base sm:text-lg text-slate-500 max-w-2xl mx-auto">
        We are building the fastest, most reliable, and secure classified ads platform in East Africa. Our mission is to facilitate easy digital trade.
      </p>
    </section>

    <!-- Mission Panel -->
    <section class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center bg-slate-50 border rounded-3xl p-6 sm:p-10 relative overflow-hidden">
      <div class="space-y-4">
        <h2 class="text-2xl font-extrabold text-brand-blue tracking-tight">Our Mission & Vision</h2>
        <p class="text-slate-600 text-sm sm:text-base leading-relaxed">
          Classified trading in Ethiopia has traditionally relied on scattered social media posts or local brokers (Delalas). We represent a unified, structured classified search engine where users can find clean deals directly without paying heavy broker cuts.
        </p>
        <p class="text-slate-600 text-sm sm:text-base leading-relaxed">
          By optimizing our data architectures, we make our frontend load incredibly fast, even under poor network coverage in remote Ethiopian regions.
        </p>
      </div>
      <div class="pt-[60%] overflow-hidden rounded-2xl relative border shadow-sm">
        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=800&q=80" class="absolute inset-0 w-full h-full object-cover" />
      </div>
    </section>

    <!-- Value pillars -->
    <section class="space-y-6">
      <h2 class="text-xl sm:text-2xl font-extrabold text-brand-blue text-center">Core Platform Strengths</h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="bg-white border rounded-2xl p-6 flex flex-col justify-between hover:shadow-md transition-shadow">
          <div class="p-3 bg-brand-green/10 text-brand-green rounded-xl shrink-0 w-fit mb-4">
            <Zap class="h-5 w-5" />
          </div>
          <div>
            <h3 class="font-extrabold text-brand-blue text-sm uppercase tracking-wider mb-2">High Speed</h3>
            <p class="text-slate-500 text-xs leading-relaxed">
              Engineered with modern single-page-app mechanics, reducing loading times to support users in low broadband connections.
            </p>
          </div>
        </div>

        <div class="bg-white border rounded-2xl p-6 flex flex-col justify-between hover:shadow-md transition-shadow">
          <div class="p-3 bg-brand-green/10 text-brand-green rounded-xl shrink-0 w-fit mb-4">
            <Shield class="h-5 w-5" />
          </div>
          <div>
            <h3 class="font-extrabold text-brand-blue text-sm uppercase tracking-wider mb-2">Safe Escrow Advices</h3>
            <p class="text-slate-500 text-xs leading-relaxed">
              Extensive guides and active screening parameters to combat fraudulent behavior, keeping listings verified.
            </p>
          </div>
        </div>

        <div class="bg-white border rounded-2xl p-6 flex flex-col justify-between hover:shadow-md transition-shadow">
          <div class="p-3 bg-brand-green/10 text-brand-green rounded-xl shrink-0 w-fit mb-4">
            <Award class="h-5 w-5" />
          </div>
          <div>
            <h3 class="font-extrabold text-brand-blue text-sm uppercase tracking-wider mb-2">Premium Promotion</h3>
            <p class="text-slate-500 text-xs leading-relaxed">
              Allowing vendors and dealers to boost visibility utilizing local mobile money references: CBE Birr and Telebirr.
            </p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
