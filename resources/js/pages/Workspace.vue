<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { House, Heart, PiggyBank, Shield, Plus, CalendarDays, ChevronLeft, ChevronRight, ReceiptText, Wallet, Landmark, Smartphone, Laptop, Target, SlidersHorizontal, CheckCircle2, ArrowRight, ArrowUpRight, Settings, UserRound, Sun, Moon, ChartNoAxesCombined, CircleDollarSign, Banknote, ArrowLeftRight, Search, Pencil } from 'lucide-vue-next';
import { useFinance } from '../store';
import { categories, money, dateLabel, isoToday, shiftDate } from '../services/finance';
import { buildTransactionsCsv } from '../services/csv';
import RupiahInput from '../components/RupiahInput.vue';
const props=defineProps({page:String}), s=useFinance();
const icons={needs:House,wants:Heart,savings:PiggyBank,reserve:Shield};
const titles={
 budget:['Pembagian Keuangan','Atur alokasi pendapatan sesuai prioritasmu.'],
 calendar:['Kalender Keuangan','Lihat jadwal tagihan dan aktivitas keuanganmu.'],
 transactions:['Catatan Transaksi','Pantau setiap pemasukan dan pengeluaranmu.'],
 wishlist:['Wishlist','Pantau tujuan tabungan dan setiap progresnya.'],
 simulator:['Simulator Anggaran','Coba berbagai skenario tanpa mengubah anggaranmu.'],
 accounts:['Akun Saya','Kelola akun dan saldo yang kamu catat secara manual.'],
 settings:['Pengaturan','Kelola profil dan preferensi tampilan.'],
 reports:['Laporan Keuangan','Jelajahi pengeluaran berdasarkan kategori pada periode ini.'],
};
const filter=ref('all'), query=ref('');
const txs=computed(()=>s.liveMode
  ? s.transactions
  : s.transactions.filter(t=>t.date>=s.activePeriod.start && t.date<=s.activePeriod.end && (filter.value==='all'||t.type===filter.value) && t.name.toLowerCase().includes(query.value.toLowerCase())).sort((a,b)=>b.date.localeCompare(a.date)));
let filterTimer=null;
function fetchTxPage(page=1) {
  if(!s.liveMode) return;
  s.loadTransactionsPage(page,{type:filter.value,search:query.value.trim()}).catch(e=>s.notify(e.message||'Gagal memuat transaksi'));
}
watch(filter,()=>{ if(s.liveMode) fetchTxPage(1); });
watch(query,()=>{
  if(!s.liveMode) return;
  clearTimeout(filterTimer);
  filterTimer=setTimeout(()=>fetchTxPage(1),300);
});
watch(()=>props.page,p=>{
 filter.value='all'; query.value='';
 if(p==='calendar') refreshCalendarRange();
},{immediate:true});
const simIncome=ref(s.income), sim=ref({...s.allocations});
const simTotal=computed(()=>Object.values(sim.value).reduce((a,b)=>a+Number(b||0),0));
const month=ref(isoToday().slice(0,7)+'-01'), chosen=ref(isoToday()), view=ref('month');
const monthLabel=computed(()=>dateLabel(month.value,{month:'long',year:'numeric'}));
const monthDays=computed(()=>{
 const d=new Date(month.value+'T12:00:00Z');
 const pad=(d.getUTCDay()+6)%7;
 const count=new Date(Date.UTC(d.getUTCFullYear(),d.getUTCMonth()+1,0)).getUTCDate();
 return Array.from({length:Math.ceil((pad+count)/7)*7},(_,i)=>shiftDate(month.value,i-pad));
});
const shownDays=computed(()=>{
 if(view.value==='month') return monthDays.value;
 const day=new Date(chosen.value+'T12:00:00Z').getUTCDay();
 const start=shiftDate(chosen.value,-((day+6)%7));
 return Array.from({length:7},(_,i)=>shiftDate(start,i));
});
const calendarError=ref('');
function refreshCalendarRange() {
 if(!s.liveMode || !shownDays.value.length) return;
 calendarError.value='';
 s.loadCalendarRange(shownDays.value[0], shownDays.value[shownDays.value.length-1])
  .catch(e=>{ calendarError.value=e.message || 'Gagal memuat jadwal kalender.'; });
}
function changeMonth(n) {
 if(view.value==='week') {chosen.value=shiftDate(chosen.value,n*7);month.value=chosen.value.slice(0,7)+'-01';refreshCalendarRange();return;}
 const d=new Date(month.value+'T12:00:00Z');d.setUTCMonth(d.getUTCMonth()+n);month.value=d.toISOString().slice(0,10);chosen.value=month.value;
 refreshCalendarRange();
}
function goToday() {
 const t=isoToday(); chosen.value=t; month.value=t.slice(0,7)+'-01';
 refreshCalendarRange();
}
const events=computed(()=>s.liveMode ? s.remoteEvents.filter(e=>e.date).map(e=>({
 id:e.id,name:e.title,date:e.date,amount:e.amount,kind:e.marker==='actual'?'Actual':'Planned',type:e.type||e.kind,
})) : [
 ...s.transactions.map(t=>({id:t.id,name:t.name,date:t.date,amount:t.amount,kind:'Actual',type:t.type})),
 ...s.bills.filter(b=>b.status==='planned'||b.status==='overdue').map(b=>({id:b.id,name:b.name,date:b.due,amount:b.amount,kind:'Planned',type:'bill'})),
]);
const onDay=d=>events.value.filter(e=>e.date===d);
const report=computed(()=>{
 const base=categories.map(c=>({...c,amount:s.categorySpend[c.key]||0}));
 if((s.categorySpend.uncategorized||0)>0) base.push({key:'uncategorized',label:'Tanpa Kategori',color:'#8f97b0',amount:s.categorySpend.uncategorized});
 return base;
});
const exporting=ref(false), simInvalidFields=reactive({});
const firstSimInvalid=computed(()=>Object.values(simInvalidFields).find(Boolean)||'');
function setSimInvalid(key, msg) { if (msg) simInvalidFields[key]=msg; else delete simInvalidFields[key]; }
async function exportCsv() {
 if(exporting.value) return;
 exporting.value=true;
 try {
  const rows = s.liveMode
    ? await s.exportAllTransactions({ type: filter.value, search: query.value.trim() })
    : txs.value;
  if(!rows.length) { s.notify('Tidak ada data transaksi pada cakupan filter ini.'); return; }
  const typeNames = { all: 'Semua jenis', expense: 'Pengeluaran', income: 'Pemasukan', transfer: 'Transfer', refund: 'Refund' };
  const filterLabel = `${typeNames[filter.value] || 'Semua'}${query.value.trim() ? ' · "' + query.value.trim() + '"' : ''}`;
  const periodLabel = `${dateLabel(s.activePeriod.start,{day:'numeric',month:'short'})} – ${dateLabel(s.activePeriod.end)}`;
  s.open('exportCsv', {
    periodLabel,
    filterLabel,
    count: rows.length,
    onConfirm: () => {
      const csv=buildTransactionsCsv(rows);
      const blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
      const url=URL.createObjectURL(blob);
      const a=document.createElement('a');
      a.href=url; a.download=`mr-management-${s.activePeriod.start}-${s.activePeriod.end}.csv`;
      document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
      s.notify(`${rows.length} baris (${periodLabel}) berhasil diekspor.`);
    },
  });
 } catch(e) {
  s.notify(e.message || 'Ekspor CSV gagal.');
 } finally {
  exporting.value=false;
 }
}
const billStatusText=b=>b.status==='paid'?'Lunas':b.status==='cancelled'?'Dibatalkan':(b.status==='overdue'||b.due<isoToday())?'Terlambat':'Terencana';
const donut=computed(()=>{
 let n=0; const total=report.value.reduce((a,c)=>a+Math.max(0,c.amount),0);
 return total ? 'conic-gradient('+report.value.map(c=>{const start=n;n+=Math.max(0,c.amount)/total*100;return c.color+' '+start+'% '+n+'%';}).join(',')+')' : 'var(--line)';
});
const goalIcon=g=>g.icon==='Smartphone'?Smartphone:g.icon==='Laptop'?Laptop:Target;
</script>
<template>
  <div class="workspace" :key="page">
    <div class="page-heading">
      <div><div class="eyebrow"><span class="eyebrow-line"></span> WORKSPACE</div><h1>{{titles[page]?.[0] || ''}}</h1><p>{{titles[page]?.[1] || ''}}<template v-if="['budget','transactions','calendar','reports'].includes(page)"> · Periode {{dateLabel(s.activePeriod.start,{day:'numeric',month:'short'})}} – {{dateLabel(s.activePeriod.end)}}</template><template v-if="s.liveMode && s.lastSyncedAt"> · Diperbarui {{s.lastSyncedAt}}</template></p></div>
      <div class="heading-actions">
        <button v-if="s.liveMode && ['budget','transactions','calendar','reports'].includes(page)" class="button secondary" @click="s.loadLive().catch(()=>{})">Muat ulang</button>
        <button v-if="page==='budget'" class="button primary" @click="s.open('budget')"><Pencil :size="17"/> Atur Alokasi</button>
        <button v-if="page==='transactions'" class="button secondary" :disabled="exporting" @click="exportCsv">{{exporting?'Mengekspor…':'Ekspor CSV'}}</button>
        <button v-if="page==='transactions'" class="button secondary" @click="s.open('import')">Impor CSV</button>
        <button v-if="page==='transactions'" class="button primary"  @click="s.open('transaction')"><Plus :size="18"/> Tambah Transaksi</button>
        <button v-if="page==='reports'" class="button secondary" :disabled="exporting" @click="exportCsv">{{exporting?'Mengekspor…':'Ekspor CSV'}}</button>
        <button v-if="page==='wishlist'" class="button primary" @click="s.open('goal')"><Plus :size="18"/> Tambah Wishlist</button>
        <button v-if="page==='accounts'" class="button primary" @click="s.open('account')"><Plus :size="18"/> Tambah Akun</button>
        <button v-if="page==='settings'" class="button secondary" @click="s.open('profile')"><Pencil :size="17"/> Ubah Profil</button>
      </div>
    </div>
    <template v-if="page==='budget'">
      <div class="summary-banner"><span class="banner-icon"><Wallet :size="24"/></span><div><small>Pendapatan aktual periode ini</small><strong>{{money(s.income)}}</strong></div><div class="banner-end"><small>Belum dialokasikan</small><strong>{{money(s.income-s.allocated)}}</strong></div></div>
      <div class="allocation-grid">
        <article v-for="c in categories" :key="c.key" class="panel allocation-card">
          <span class="category-icon" :style="{color:c.color,background:c.color+'20'}"><component :is="icons[c.key]" :size="23"/></span>
          <h3>{{c.label}}</h3><strong class="large-number">{{money(s.allocations[c.key])}}</strong>
          <div class="progress"><i :style="{width:Math.min(100,(s.categorySpend[c.key]||0)/(s.allocations[c.key]||1)*100)+'%',background:c.color}"></i></div>
          <small class="muted">{{money(s.categorySpend[c.key])}} terpakai dari {{money(s.allocations[c.key])}}</small>
        </article>
      </div>
      <section class="panel list-panel">
        <div class="panel-heading"><div><div class="section-kicker">JADWAL</div><h2>Tagihan Rutin</h2></div><button class="button secondary" @click="s.open('bill')"><Plus :size="16"/> Tambah Tagihan</button></div>
        <div v-for="b in [...s.bills].sort((a,b)=>a.due.localeCompare(b.due))" :key="b.id" class="transaction-line">
          <span class="category-icon blue"><CalendarDays :size="19"/></span><div class="bill-info"><strong>{{b.name}}</strong><small>Jatuh tempo {{dateLabel(b.due)}} · {{money(b.amount)}}<template v-if="b.transactionId"> · Transaksi #{{b.transactionId}}</template></small></div>
          <span class="status-pill" :class="{paid:b.status==='paid'}">{{billStatusText(b)}}</span>
          <button v-if="b.status!=='paid' && b.status!=='cancelled'" class="button small secondary" @click="s.open('pay',b)">Catat bayar</button>
        </div>
      </section>
    </template>
    <template v-else-if="page==='transactions'">
      <section class="panel list-panel">
        <div class="filter-bar"><div class="tabs"><button v-for="f in [['all','Semua'],['expense','Pengeluaran'],['income','Pemasukan'],['transfer','Transfer'],['refund','Refund']]" :key="f[0]" :class="{selected:filter===f[0]}" @click="filter=f[0]">{{f[1]}}</button></div>
          <label class="inline-search"><Search :size="16"/><input v-model="query" placeholder="Cari transaksi" aria-label="Cari transaksi"/></label></div>
        <button v-for="t in txs" :key="t.id" class="transaction-line row-button" @click="s.openTransaction(t)">
          <span class="category-icon" :class="t.type==='income'?'mint':t.type==='transfer'?'blue':t.category==='wants'?'violet':'peach'"><component :is="t.type==='transfer'?ArrowLeftRight:t.type==='income'?Wallet:ReceiptText" :size="19"/></span>
          <span class="bill-info"><strong>{{t.name}}</strong><small>{{t.account}} · {{dateLabel(t.date)}} · {{({income:'Pemasukan',expense:'Pengeluaran',transfer:'Transfer',refund:'Refund'})[t.type]}}{{t.status!=='confirmed'?' · '+(t.status==='pending'?'Menunggu':'Dibatalkan'):''}}</small></span>
          <strong :class="t.type==='income'||t.type==='refund'?'positive':''">{{t.type==='expense'?'−':t.type==='income'||t.type==='refund'?'+':''}}{{money(t.amount)}}</strong>
        </button>
        <p v-if="!txs.length" class="empty">Tidak ada transaksi untuk filter ini.</p>
        <div v-if="s.liveMode && s.txMeta.last_page>1" class="pagination-bar">
          <button class="button small secondary" :disabled="s.txMeta.current_page<=1" @click="fetchTxPage(s.txMeta.current_page-1)">Sebelumnya</button>
          <span class="muted">Halaman {{s.txMeta.current_page}} dari {{s.txMeta.last_page}} ({{s.txMeta.total}} transaksi)</span>
          <button class="button small secondary" :disabled="s.txMeta.current_page>=s.txMeta.last_page" @click="fetchTxPage(s.txMeta.current_page+1)">Berikutnya</button>
        </div>
      </section>
    </template>
    <template v-else-if="page==='calendar'">
      <section class="panel calendar-panel">
        <div class="panel-heading"><div class="calendar-controls"><button class="icon-button" aria-label="Sebelumnya" @click="changeMonth(-1)"><ChevronLeft :size="19"/></button><h2>{{monthLabel}}</h2><button class="icon-button" aria-label="Berikutnya" @click="changeMonth(1)"><ChevronRight :size="19"/></button><button class="button small secondary" @click="goToday">Hari ini</button></div>
          <div class="tabs"><button :class="{selected:view==='month'}" @click="view='month'">Bulan</button><button :class="{selected:view==='week'}" @click="view='week'">Minggu</button></div></div>
        <p v-if="calendarError" class="form-error" role="alert">{{calendarError}} <button class="button small secondary" @click="refreshCalendarRange">Coba lagi</button></p>
        <div class="calendar-grid"><div v-for="d in ['Sen','Sel','Rab','Kam','Jum','Sab','Min']" :key="d" class="day-header">{{d}}</div>
          <button v-for="d in shownDays" :key="d" class="day-cell" :class="{outside:d.slice(0,7)!==month.slice(0,7),chosen:d===chosen}" @click="chosen=d">
            <span>{{Number(d.slice(-2))}}</span><i v-for="e in onDay(d).slice(0,2)" :key="e.id" :class="e.kind==='Planned'?'planned-dot':'actual-dot'"></i>
          </button>
        </div>
      </section>
      <section class="panel list-panel"><div class="panel-heading"><h2>{{dateLabel(chosen)}}</h2></div>
        <div v-for="e in onDay(chosen)" :key="e.id" class="transaction-line"><span class="category-icon blue"><CalendarDays :size="19"/></span><div class="bill-info"><strong>{{e.name}}</strong><small>{{e.kind==='Planned'?'Terencana':'Aktual'}}</small></div><strong v-if="e.amount!==null && e.amount!==undefined">{{money(e.amount)}}</strong></div>
        <p v-if="!onDay(chosen).length" class="empty">Tidak ada aktivitas pada tanggal ini.</p>
      </section>
    </template>
    <template v-else-if="page==='wishlist'">
      <div class="goals-grid">
        <article v-for="(g,i) in s.goals" :key="g.id" class="panel goal-card">
          <div class="goal-art" :class="[i%2?'art-purple':'art-blue', { 'has-image': !!(g.thumbnailUrl || g.imageUrl) }]" :role="(g.thumbnailUrl || g.imageUrl) ? 'button' : undefined" :tabindex="(g.thumbnailUrl || g.imageUrl) ? 0 : undefined" :aria-label="(g.thumbnailUrl || g.imageUrl) ? 'Lihat gambar penuh ' + g.name : undefined" @click="(g.thumbnailUrl || g.imageUrl) && s.open('imagePreview', g)" @keydown.enter="(g.thumbnailUrl || g.imageUrl) && s.open('imagePreview', g)"><div class="art-orbit"></div><img v-if="g.thumbnailUrl || g.imageUrl" :src="g.thumbnailUrl || g.imageUrl" :alt="g.name" class="goal-thumb" loading="lazy" decoding="async"/><component v-else :is="goalIcon(g)" :size="48" :stroke-width="1.4"/></div>
          <div class="goal-body"><div class="panel-heading"><h2>{{g.name}}</h2><button class="icon-button" aria-label="Ubah wishlist" @click="s.open('goalEdit',g)"><Pencil :size="16"/></button></div>
            <strong class="large-number">{{money(g.target)}}</strong>
            <div class="progress"><i :style="{width:Math.min(100,g.saved/g.target*100)+'%'}"></i></div>
            <div class="progress-caption"><span>{{Math.min(100,Math.round(g.saved/g.target*100))}}% tercapai</span><strong>{{money(Math.max(0,g.target-g.saved))}} tersisa</strong></div>
            <small class="muted">Target {{dateLabel(g.date)}} · Terkumpul {{money(g.saved)}}</small>
            <button class="button secondary full" @click="s.open('contribution',g)"><Plus :size="16"/> Tambah Kontribusi</button>
            <details v-if="g.contributions.length"><summary>Riwayat kontribusi</summary><p v-for="(c,j) in g.contributions" :key="j" class="muted">{{dateLabel(c.date)}} · {{money(c.amount)}}</p></details>
          </div>
        </article>
      </div>
    </template>
    <template v-else-if="page==='simulator'">
      <div class="split-grid">
        <section class="panel form-panel"><div class="panel-heading"><h2>Simulasi Pembagian</h2><SlidersHorizontal :size="20"/></div>
          <label>Pendapatan simulasi (Rp)<RupiahInput v-model="simIncome" :min="0" @invalid="setSimInvalid('simIncome', $event)"/></label>
          <label v-for="c in categories" :key="c.key"><span class="label-with-dot"><i :style="{background:c.color}"></i>{{c.label}} (Rp)</span><RupiahInput v-model="sim[c.key]" :min="0" @invalid="setSimInvalid('sim_'+c.key, $event)"/></label>
          <button class="button primary" :disabled="!!firstSimInvalid||simTotal>s.income||simTotal>simIncome||!Number.isSafeInteger(simTotal)||simTotal<0" @click="s.open('apply',{...sim})">Terapkan ke periode <ArrowRight :size="16"/></button>
          <p v-if="simTotal>s.income" class="muted">Alokasi melebihi pendapatan aktual periode ini.</p>
        </section>
        <section class="panel form-panel"><div class="section-kicker">HASIL</div><h2>Ringkasan Simulasi</h2>
          <div class="summary-row"><span>Total alokasi</span><strong>{{money(simTotal)}}</strong></div>
          <div class="summary-row"><span>Sisa belum dialokasikan</span><strong :class="simIncome>=simTotal?'positive':'negative'">{{money(simIncome-simTotal)}}</strong></div>
          <div v-for="c in categories" :key="c.key" class="sim-row"><div class="progress-caption"><span>{{c.label}}</span><strong>{{money(sim[c.key])}}</strong></div><div class="progress"><i :style="{width:Math.min(100,Math.max(0,sim[c.key]/(simIncome||1)*100))+'%',background:c.color}"></i></div></div>
        </section>
      </div>
    </template>
    <template v-else-if="page==='accounts'">
      <div class="summary-banner"><span class="banner-icon"><Landmark :size="24"/></span><div><small>Saldo total semua akun</small><strong>{{money(s.balance)}}</strong></div></div>
      <div class="allocation-grid">
        <article v-for="a in s.accounts" :key="a.id" class="panel allocation-card"><span class="category-icon blue"><component :is="a.type==='Bank'?Landmark:a.type==='Cash'?Banknote:Smartphone" :size="22"/></span>
          <h3>{{a.name}}</h3><small class="muted">{{a.type}} {{a.suffix?'· •••• '+a.suffix:''}}</small><strong class="large-number">{{money(s.accountBalance(a.name))}}</strong>
          <span class="status-pill paid">Aktif · Manual</span>
        </article>
      </div>
    </template>
    <template v-else-if="page==='settings'">
      <div class="split-grid">
        <section class="panel form-panel"><div class="panel-heading"><h2>Profil Pengguna</h2><UserRound :size="20"/></div>
          <div class="summary-row"><span>Nama</span><strong>{{s.profile.name}}</strong></div>
          <div class="summary-row"><span>Email</span><strong>{{s.profile.email}}</strong></div>
          <div class="summary-row"><span>Tanggal gajian</span><strong>{{s.profile.payday}}</strong></div>
          <button class="button secondary" @click="s.open('profile')">Ubah Profil</button>
          <button v-if="s.liveMode" class="button danger" @click="s.logoutUser()">Keluar dari Akun</button>
        </section>
        <section class="panel form-panel"><div class="panel-heading"><h2>Preferensi</h2><Settings :size="20"/></div>
          <div class="summary-row"><span>Mode tampilan</span><button class="button secondary" @click="s.theme=s.theme==='light'?'dark':'light'"><component :is="s.theme==='light'?Moon:Sun" :size="16"/>{{s.theme==='light'?'Mode Gelap':'Mode Terang'}}</button></div>
          <div class="summary-row"><span>Mata uang</span><strong>IDR (Rp)</strong></div>
          <RouterLink v-if="!s.liveMode" class="button secondary" to="/welcome">Lihat alur onboarding</RouterLink>
        </section>
      </div>
      <section class="panel form-panel about-panel"><div class="section-kicker">TENTANG APLIKASI</div><h2>Mr. Management</h2><p class="muted">Platform pengelolaan keuangan pribadi untuk merencanakan anggaran, mencatat transaksi, dan memantau tujuan tabungan.</p><strong>Give Every Rupiah a Purpose.</strong><p class="muted">{{s.liveMode?'Data berasal dari layanan keuangan.':'Mode demo menggunakan data contoh dalam sesi browser ini.'}}</p></section>
    </template>
    <template v-else-if="page==='reports'">
      <div class="split-grid">
        <section class="panel form-panel"><div class="section-kicker">DISTRIBUSI</div><h2>Pengeluaran per Kategori</h2>
          <div class="donut" :style="{background:donut}"><div><small>Total</small><strong>{{money(s.expense)}}</strong></div></div>
        </section>
        <section class="panel form-panel"><h2>Rincian Kategori</h2>
          <div v-for="c in report" :key="c.key" class="summary-row"><span class="label-with-dot"><i :style="{background:c.color}"></i>{{c.label}}</span><strong>{{money(c.amount)}}</strong></div>
        </section>
      </div>
    </template>
  </div>
</template>
