import { createApp } from 'vue';
import { createPinia } from 'pinia';
import { createRouter, createWebHashHistory } from 'vue-router';
import App from './App.vue';
import Dashboard from './pages/Dashboard.vue';
const Workspace = () => import('./pages/Workspace.vue');
const Entry = () => import('./pages/Entry.vue');
import '../css/app.css';
const router = createRouter({
    history: createWebHashHistory(),
    routes: [
        { path: '/', component: Dashboard },
        ...['budget','calendar','transactions','wishlist','simulator','accounts','settings','reports'].map(name => ({ path: '/'+name, component: Workspace, props: { page: name } })),
        { path: '/welcome', component: Entry },
        { path: '/:pathMatch(.*)*', redirect: '/' },
    ],
    scrollBehavior: () => ({ top: 0 }),
});
createApp(App).use(createPinia()).use(router).mount('#app');
// Register only in production so Vite development assets remain live.
if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/finance-sw.js').catch(() => {}));
}
