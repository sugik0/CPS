import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import './assets/main.css'; // pastikan Tailwind CSS di-import di sini

const app = createApp(App);
app.use(router);
app.mount('#app');