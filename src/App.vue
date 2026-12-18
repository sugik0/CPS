<template>
  <div class="min-h-screen bg-slate-100 text-slate-800 font-sans antialiased">
    <Navbar />
    <main>
      <router-view />
    </main>
  </div>
</template>

<script setup>
import Navbar from '@/components/Navbar.vue';
</script>