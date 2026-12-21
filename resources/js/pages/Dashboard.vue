<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Wallet, ShoppingBag, PiggyBank, Landmark, CalendarDays, ChevronDown, Plus, ArrowUpRight, ArrowRight, Utensils, Heart, Shield, House, ChartNoAxesCombined, ReceiptText, Zap, CircleHelp } from 'lucide-vue-next';
import { useFinance } from '../store';
import { categories, money, dateLabel, shiftDate, isoToday } from '../services/finance';
import CashChart from '../components/CashChart.vue';
const store=useFinance(), periodOpen=ref(false);
const closePeriod=()=>{periodOpen.value=false;};
onMounted(()=>document.addEventListener('click',closePeriod));
onUnmounted(()=>document.removeEventListener('click',closePeriod));
const metrics=computed(()=>[
  { label:'Pendapatan Periode Ini', value:store.income, icon:Wallet, path:'/transactions', tone:'mint', note:'Pendapatan terkonfirmasi' },
  { label:'Total Pengeluaran', value:store.expense, icon:ShoppingBag, path:'/reports', tone:'rose', note:'Setelah pengembalian dana' },
  { label:'Sisa Anggaran', value:store.allocated-store.expense, icon:PiggyBank, path:'/budget', tone:'violet', note:'Dari total alokasi' },
  { label:'Saldo Akun', value:store.balance, icon:Landmark, path:'/accounts', tone:'blue', note:'Total semua akun' },
]);
const biggest=computed(()=>categories.map(c=>({...c,amount:store.categorySpend[c.key]})).sort((a,b)=>b.amount-a.amount)[0]);
const share=computed(()=>store.expense>0?Math.round(biggest.value.amount/store.expense*100):0);
const recent=computed(()=>[...store.periodTransactions].sort((a,b)=>b.date.localeCompare(a.date)).slice(0,5));
const periodText=computed(()=>dateLabel(store.activePeriod.start,{day:'numeric',month:'short'})+' – '+dateLabel(store.activePeriod.end));
function dueText(date) { const d=Math.round((new Date(date)-new Date(isoToday()))/86400000); return d<0?'Lewat tempo':d===0?'Hari ini':d+' hari lagi'; }
</script>
<template>
  <div class="dashboard">
    <div class="page-heading">
      <div><div class="eyebrow"><span class="eyebrow-line"></span> RINGKASAN KEUANGAN</div><h1>Halo, {{store.profile.name}} <span class="wave">👋</span></h1><p>Semoga harimu menyenangkan. Berikut ringkasan keuanganmu.</p></div>
      <div class="heading-actions">
        <div class="popover-anchor" @click.stop>
          <button class="button secondary period-button" :aria-expanded="periodOpen" @click="periodOpen=!periodOpen"><CalendarDays :size="17"/>{{periodText}}<ChevronDown :size="15"/></button>
          <div v-if="periodOpen" class="popover period-pop">
            <template v-if="store.liveMode">
              <button v-for="p in store.remotePeriods" :key="p.id" @click="store.selectPeriod(p.id);periodOpen=false"><span>{{p.label||p.start}}</span><small v-if="store.activePeriod.id===p.id">Aktif</small></button>
              <p v-if="!store.remotePeriods.length" class="muted">Belum ada periode.</p>
            </template>
            <button v-else v-for="offset in [-2,-1,0,1]" :key="offset" @click="store.setPeriod(offset);periodOpen=false"><span>{{({ '-2':'Dua periode lalu','-1':'Periode lalu','0':'Periode ini','1':'Periode berikutnya'})[offset]}}</span><small v-if="store.periodOffset===offset">Aktif</small></button>
          </div>
        </div>
        <button class="button primary" @click="store.open('transaction')"><Plus :size="18"/> Tambah Transaksi</button>
      </div>
    </div>
    <div class="metric-grid">
      <RouterLink v-for="m in metrics" :key="m.label" :to="m.path" class="metric-card" :class="m.tone">
        <div class="metric-top"><span class="metric-icon"><component :is="m.icon" :size="22" :stroke-width="1.9"/></span><ArrowUpRight class="metric-arrow" :size="17"/></div>
        <div class="metric-label">{{m.label}}</div><strong class="metric-value">{{money(m.value)}}</strong>
        <div class="metric-note"><span class="note-dot"></span>{{m.note}}</div>
      </RouterLink>
    </div>
    <div class="dashboard-grid">
      <section class="panel chart-panel">
        <div class="panel-heading"><div><div class="section-kicker"><ChartNoAxesCombined :size="15"/> ANALISIS</div><h2>Ringkasan Keuangan</h2></div>
          <RouterLink class="subtle-link" to="/reports">Laporan <ArrowRight :size="15"/></RouterLink>
        </div>
        <div class="chart-legend"><span><i class="legend-dot income"></i>Pemasukan</span><span><i class="legend-dot expense"></i>Pengeluaran</span><small>Akumulasi periode</small></div>
        <CashChart/>
      </section>
      <div class="insight-stack">
        <section class="panel insight-panel">
          <div class="panel-heading"><h2>Pengeluaran Terbesar</h2><RouterLink to="/reports" class="round-link" aria-label="Lihat laporan"><ArrowUpRight :size="17"/></RouterLink></div>
          <div class="big-category"><span class="category-icon needs"><House :size="22"/></span><div><strong>{{store.expense>0?biggest.label:'Belum ada pengeluaran'}}</strong><small>Periode terpilih</small></div><b>{{share}}%</b></div>
          <div class="progress"><i :style="{width:share+'%',background:'#e7a15e'}"></i></div>
          <div class="progress-caption"><span>Proporsi pengeluaran</span><strong>{{money(store.expense>0?biggest.amount:0)}}</strong></div>
        </section>
        <section class="panel bills-panel">
          <div class="panel-heading"><h2>Tagihan Mendatang</h2><RouterLink to="/budget" class="subtle-link">Lihat semua <ArrowRight :size="14"/></RouterLink></div>
          <div v-for="(b,i) in store.upcoming.slice(0,2)" :key="b.id" class="bill-line">
            <span class="bill-icon" :class="i?'violet':'blue'"><Zap v-if="!i" :size="19"/><CalendarDays v-else :size="19"/></span>
            <div class="bill-info"><strong>{{b.name}}</strong><small>{{dateLabel(b.due)}} · {{money(b.amount)}}</small></div>
            <span class="status-pill">{{dueText(b.due)}}</span>
          </div>
          <p v-if="!store.upcoming.length" class="muted">Tidak ada tagihan mendatang.</p>
        </section>
      </div>
    </div>
    <section class="panel recent-panel">
      <div class="panel-heading"><div><div class="section-kicker"><ReceiptText :size="15"/> AKTIVITAS</div><h2>Transaksi Terakhir</h2></div><RouterLink class="subtle-link" to="/transactions">Semua transaksi <ArrowRight :size="15"/></RouterLink></div>
      <button v-for="t in recent" :key="t.id" class="transaction-line row-button" @click="store.openTransaction(t)">
        <span class="category-icon" :class="t.type==='income'?'mint':t.category==='wants'?'violet':'peach'"><Wallet v-if="t.type==='income'" :size="19"/><Heart v-else-if="t.category==='wants'" :size="19"/><Utensils v-else :size="19"/></span>
        <div class="bill-info"><strong>{{t.name}}</strong><small>{{t.account}} · {{dateLabel(t.date)}}</small></div>
        <strong :class="t.type==='income'?'positive':''">{{t.type==='income'?'+':t.type==='expense'?'−':''}}{{money(t.amount)}}</strong>
      </button>
      <p v-if="!recent.length" class="muted">Belum ada transaksi pada periode ini.</p>
    </section>
  </div>
</template>
