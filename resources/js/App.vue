<script setup>
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { LayoutDashboard, PieChart, CalendarDays, ReceiptText, Heart, SlidersHorizontal, WalletCards, Settings, ChartNoAxesCombined, Search, Bell, Sun, Moon, ChevronDown, ChevronLeft, ChevronRight, Menu, X, House, CircleDollarSign, MoreHorizontal, Check, ArrowUpRight } from 'lucide-vue-next';
import BrandMark from './components/BrandMark.vue';
import FinanceDialog from './components/FinanceDialog.vue';
import Entry from './pages/Entry.vue';
import { useFinance } from './store';
import { money, dateLabel, periodFor, shiftDate, isoToday } from './services/finance';
const store = useFinance(), route = useRoute(), router = useRouter();
const nav = [
  { path:'/', label:'Dashboard', icon:LayoutDashboard },
  { path:'/budget', label:'Pembagian Keuangan', icon:PieChart },
  { path:'/calendar', label:'Kalender Keuangan', icon:CalendarDays },
  { path:'/transactions', label:'Catatan Transaksi', icon:ReceiptText },
  { path:'/wishlist', label:'Wishlist', icon:Heart },
  { path:'/simulator', label:'Simulator Anggaran', icon:SlidersHorizontal },
  { path:'/accounts', label:'Akun Saya', icon:WalletCards },
  { path:'/reports', label:'Laporan', icon:ChartNoAxesCombined },
];
const menu = ref(''), mobileMenu = ref(false), search = ref(''), searchOpen = ref(false), searchInput = ref(null);
const results = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return [];
  return [...nav.map(n=>({label:n.label,path:n.path,kind:'Halaman'})),
    ...store.transactions.map(t=>({label:t.name,path:'/transactions',kind:money(t.amount)})),
    ...store.goals.map(g=>({label:g.name,path:'/wishlist',kind:'Wishlist'})),
    ...store.bills.map(b=>({label:b.name,path:'/budget',kind:'Tagihan'}))]
    .filter(r=>r.label.toLowerCase().includes(q)).slice(0,7);
});
const periodText = computed(() => dateLabel(store.activePeriod.start,{day:'numeric',month:'short'})+' – '+dateLabel(store.activePeriod.end));
const periods = computed(() => [-2,-1,0,1].map(offset => {
  let p = periodFor(store.activePeriod.start,store.profile.payday);
  const diff = offset-store.periodOffset;
  for(let i=0;i<Math.abs(diff);i++) p = periodFor(diff<0 ? shiftDate(p.start,-1) : shiftDate(p.end,1),store.profile.payday);
  return {offset,...p};
}));
function choose(path) { router.push(path); search.value=''; searchOpen.value=false; menu.value=''; mobileMenu.value=false; }
function toggleMenu(name) { menu.value = menu.value===name ? '' : name; searchOpen.value=false; }
function keyHandler(e) {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase()==='k') { e.preventDefault(); searchInput.value?.focus(); searchOpen.value=true; }
  if (e.key==='Escape') { menu.value=''; searchOpen.value=false; mobileMenu.value=false; store.close(); }
}
function outside() { menu.value=''; searchOpen.value=false; }
watch(()=>route.path,()=>{ menu.value=''; mobileMenu.value=false; searchOpen.value=false; });
watch(()=>store.theme,v=>{ document.documentElement.dataset.theme=v; },{immediate:true});
let periodCheckInterval = null;
function checkPeriodBoundary() {
  if (!store.liveMode || store.remoteStatus !== 'ready' || !store.activePeriod?.end) return;
  if (store.pinnedPeriodId) return;
  const today = isoToday(store.profile.timezone);
  if (today > store.activePeriod.end || today < store.activePeriod.start) {
    store.loadLive(null).catch(() => {});
  }
}
function onVisibility() {
  if (document.visibilityState === 'visible') checkPeriodBoundary();
}
onMounted(()=>{
  window.addEventListener('keydown',keyHandler); document.addEventListener('click',outside);
  window.addEventListener('focus',checkPeriodBoundary); document.addEventListener('visibilitychange',onVisibility);
  periodCheckInterval = setInterval(checkPeriodBoundary, 60000);
  if(store.liveMode) store.loadLive().catch(()=>{});
});
onUnmounted(()=>{
  window.removeEventListener('keydown',keyHandler); document.removeEventListener('click',outside);
  window.removeEventListener('focus',checkPeriodBoundary); document.removeEventListener('visibilitychange',onVisibility);
  clearInterval(periodCheckInterval);
});
</script>
<template>
  <template v-if="store.liveMode && store.remoteStatus==='unauthenticated'">
    <Entry/>
    <div v-if="store.toast" class="toast" role="status"><Check :size="17"/>{{store.toast}}</div>
  </template>
  <div v-else-if="store.liveMode && store.remoteStatus!=='ready'" class="entry-screen">
    <section class="entry-card" role="status">
      <div class="entry-brand"><BrandMark class="brand-mark"/><strong>Mr. Management</strong></div>
      <template v-if="store.remoteStatus==='loading'"><div class="loading-indicator"></div><p class="muted">Memuat data keuangan…</p></template>
      <template v-else>
        <h2>Data belum tersedia</h2>
        <p class="muted">{{store.remoteError}}</p>
        <button class="button primary full" @click="store.loadLive().catch(()=>{})">Coba lagi</button>
        <button class="button secondary full" @click="store.logoutUser()">Kembali ke halaman masuk</button>
      </template>
    </section>
  </div>
  <div v-else-if="route.path==='/welcome' && !store.liveMode"><RouterView/><FinanceDialog/><div v-if="store.toast" class="toast" role="status">{{ store.toast }}</div></div>
  <div v-else class="app-shell">
    <div v-if="mobileMenu" class="sidebar-backdrop" @click="mobileMenu=false"></div>
    <aside class="sidebar" :class="{ 'sidebar-open':mobileMenu }">
      <button class="brand" @click="choose('/')"><BrandMark class="brand-mark"/><span><strong>Mr. Management</strong><small>Personal Finance</small></span></button>
      <button class="mobile-close icon-button" aria-label="Tutup menu" @click="mobileMenu=false"><X/></button>
      <div class="nav-caption">WORKSPACE</div>
      <nav class="side-nav" aria-label="Navigasi utama">
        <RouterLink v-for="item in nav" :key="item.path" :to="item.path" :class="{ active:route.path===item.path }" @click="mobileMenu=false">
          <component :is="item.icon" :size="19" :stroke-width="1.8"/><span>{{ item.label }}</span>
        </RouterLink>
      </nav>
      <div class="nav-divider"></div>
      <nav class="side-nav"><RouterLink to="/settings" :class="{active:route.path==='/settings'}"><Settings :size="19"/><span>Pengaturan</span></RouterLink></nav>
      <div class="sidebar-bottom">
        <button class="theme-switch" @click="store.theme=store.theme==='light'?'dark':'light'"><component :is="store.theme==='light'?Moon:Sun" :size="18"/><span>{{store.theme==='light'?'Mode Gelap':'Mode Terang'}}</span><span class="switch-track"><i></i></span></button>
        <button class="profile-button" @click="choose('/settings')"><span class="avatar">{{store.profile.name.slice(0,1).toUpperCase()}}</span><span class="profile-text"><strong>{{store.profile.name}}</strong><small>Profil pribadi</small></span><ChevronDown :size="16"/></button>
      </div>
    </aside>
    <div class="main-area">
      <header class="topbar">
        <button class="icon-button menu-toggle" aria-label="Buka menu" @click.stop="mobileMenu=true"><Menu/></button>
        <div class="search-wrap" @click.stop>
          <Search :size="19"/><input ref="searchInput" v-model="search" placeholder="Cari transaksi, wishlist, atau tagihan..." aria-label="Cari di aplikasi" @focus="searchOpen=true" @input="searchOpen=true" @keydown.enter="results[0] && choose(results[0].path)"/>
          <kbd>⌘ K</kbd>
          <div v-if="searchOpen && search.trim()" class="popover search-results">
            <button v-for="r in results" :key="r.label+r.path" @click="choose(r.path)"><span>{{r.label}}</span><small>{{r.kind}}</small></button>
            <p v-if="!results.length" class="muted">Tidak ada hasil ditemukan.</p>
          </div>
        </div>
        <div class="top-actions">
          <span class="demo-badge"><i></i> {{store.liveMode?'Terhubung':'Mode demo'}}</span>
          <div class="popover-anchor" @click.stop>
            <button class="icon-button notification" aria-label="Notifikasi" @click="toggleMenu('notifications')"><Bell :size="20"/><i v-if="store.upcoming.length"></i></button>
            <div v-if="menu==='notifications'" class="popover notification-pop"><strong>Notifikasi</strong><p class="muted">Tagihan yang perlu diperhatikan</p>
              <button v-for="b in store.upcoming.slice(0,4)" :key="b.id" @click="choose('/budget')"><span>{{b.name}}</span><small>{{dateLabel(b.due,{day:'numeric',month:'short'})}}</small></button>
              <p v-if="!store.upcoming.length" class="muted">Tidak ada tagihan mendatang.</p>
            </div>
          </div>
          <button class="top-avatar" aria-label="Buka profil" @click="choose('/settings')">{{store.profile.name.slice(0,1).toUpperCase()}}</button>
        </div>
      </header>
      <main class="content">
        <RouterView v-if="!store.liveMode || route.path!=='/welcome'"/>
        <p v-else>Halaman demo tidak tersedia dalam mode API.</p>
      </main>
      <footer class="app-footer">Mr. Management <span>Give Every Rupiah a Purpose.</span></footer>
    </div>
    <nav class="mobile-bottom" aria-label="Navigasi seluler">
      <button v-for="n in [nav[0],nav[1],nav[2],nav[4]]" :key="n.path" :class="{active:route.path===n.path}" @click="choose(n.path)"><component :is="n.icon" :size="20"/><span>{{({'/':'Beranda','/budget':'Anggaran','/calendar':'Kalender','/wishlist':'Wishlist'})[n.path]}}</span></button>
      <button @click="mobileMenu=true"><MoreHorizontal :size="21"/><span>Lainnya</span></button>
    </nav>
    <FinanceDialog/>
    <div v-if="store.toast" class="toast" role="status"><Check :size="17"/>{{store.toast}}</div>
  </div>
</template>
