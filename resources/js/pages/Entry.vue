<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowRight, ArrowLeft, Wallet, CalendarDays, ChartNoAxesCombined, UserRound, Landmark, PieChart } from 'lucide-vue-next';
import BrandMark from '../components/BrandMark.vue';
import { useFinance } from '../store';
import { categories, money, isoToday } from '../services/finance';
const s=useFinance(), router=useRouter(), step=ref(0), mode=ref('welcome'), error=ref('');
const name=ref(s.profile.name), email=ref(s.profile.email), password=ref(''), payday=ref(s.profile.payday);
const account=ref(''), accountType=ref('Bank'), opening=ref(0), income=ref(0), allocation=ref({...s.allocations});
const slides=[
 {icon:Wallet,title:'Beri setiap rupiah tujuan',text:'Rencanakan pemasukan dan bagi anggaran sesuai prioritasmu.'},
 {icon:CalendarDays,title:'Jadwal lebih teratur',text:'Pantau tagihan dan catat transaksi dalam satu kalender.'},
 {icon:ChartNoAxesCombined,title:'Lihat progresmu',text:'Ikuti ringkasan keuangan dan target tabungan dengan mudah.'},
];
function authenticate() {
 password.value='';
 if(mode.value==='register') {mode.value='setup';step.value=0;}
 else {s.profile={...s.profile,name:name.value.trim(),email:email.value};router.push('/');s.notify('Dashboard demo dibuka');}
}
function next() {
 error.value='';
 if(step.value===0 && (!name.value.trim()||!email.value||payday.value<1||payday.value>31)) {error.value='Lengkapi profil keuangan.';return;}
 if(step.value===1 && (!account.value.trim()||s.accounts.some(a=>a.name.toLowerCase()===account.value.trim().toLowerCase())||!Number.isSafeInteger(Number(opening.value))||opening.value<0)) {error.value='Gunakan nama akun baru dan saldo awal yang valid.';return;}
 if(step.value<2) {step.value++;return;}
 const total=Object.values(allocation.value).reduce((a,b)=>a+Number(b),0);
 if(!Number.isSafeInteger(Number(income.value))||income.value<0||Object.values(allocation.value).some(v=>!Number.isSafeInteger(Number(v))||v<0)||total>s.income+Number(income.value)) {error.value='Alokasi tidak boleh melebihi pendapatan aktual.';return;}
 const changed=s.profile.payday!==Number(payday.value);
 s.profile={...s.profile,name:name.value.trim(),email:email.value,payday:Number(payday.value)};
 if(changed) s.setPeriod(0);
 s.saveAccount({name:account.value.trim(),type:accountType.value,suffix:'',opening:Number(opening.value)});
 if(Number(income.value)>0) s.transactions.push({id:globalThis.crypto?.randomUUID?.()||Math.random().toString(36).slice(2),name:'Pendapatan awal',amount:Number(income.value),type:'income',category:'income',date:isoToday(),account:account.value.trim(),status:'confirmed'});
 s.allocations=Object.fromEntries(Object.entries(allocation.value).map(([k,v])=>[k,Number(v)]));
 s.close();s.notify('Profil demo siap digunakan');router.push('/');
}
</script>
<template>
  <div class="entry-screen">
    <div class="entry-card">
      <div class="entry-brand"><BrandMark class="brand-mark"/><strong>Mr. Management</strong></div>
      <template v-if="mode==='welcome'">
        <div class="entry-art"><component :is="slides[step].icon" :size="56" :stroke-width="1.5"/></div>
        <div class="entry-copy"><h1>{{slides[step].title}}</h1><p>{{slides[step].text}}</p></div>
        <div class="slide-dots"><i v-for="(_,i) in slides" :key="i" :class="{selected:i===step}"></i></div>
        <button class="button primary full" @click="step<2?step++:(mode='register',step=0)">Lanjut <ArrowRight :size="17"/></button>
        <button class="button secondary full" @click="mode='login'">Masuk ke demo</button>
      </template>
      <template v-else-if="mode==='login'||mode==='register'">
        <div class="entry-copy"><h1>{{mode==='register'?'Buat profil demo':'Selamat datang kembali'}}</h1><p>{{mode==='register'?'Mulai perjalanan keuanganmu.':'Masuk ke pengalaman demo Mr. Management.'}}</p></div>
        <form class="entry-form" @submit.prevent="authenticate">
          <label v-if="mode==='register'">Nama<input v-model="name" required maxlength="40"/></label>
          <label>Email<input v-model="email" type="email" required/></label>
          <label>Password demo<input v-model="password" type="password" required minlength="4" autocomplete="off"/></label>
          <small class="muted">Gunakan password contoh. Form ini belum terhubung ke layanan akun.</small>
          <button class="button primary full">{{mode==='register'?'Daftar dan lanjut':'Masuk ke demo'}} <ArrowRight :size="17"/></button>
        </form>
        <button class="button secondary full" @click="mode=mode==='login'?'register':'login';password=''">{{mode==='login'?'Buat profil demo':'Sudah punya profil? Masuk'}}</button>
        <button class="button full" @click="mode='welcome';step=0;password=''"><ArrowLeft :size="16"/> Kembali</button>
      </template>
      <template v-else>
        <div class="entry-copy"><small class="section-kicker">LANGKAH {{step+1}} DARI 3</small><h1>{{['Profil keuangan','Akun awal','Pembagian awal'][step]}}</h1></div>
        <div class="entry-art compact"><component :is="[UserRound,Landmark,PieChart][step]" :size="38"/></div>
        <form class="entry-form" @submit.prevent="next">
          <template v-if="step===0">
            <label>Nama<input v-model="name" required maxlength="40"/></label>
            <label>Email<input v-model="email" type="email" required/></label>
            <label>Tanggal gajian<input v-model.number="payday" type="number" min="1" max="31" required/></label>
          </template>
          <template v-else-if="step===1">
            <label>Nama akun baru<input v-model="account" required placeholder="Contoh: Tunai harian"/></label>
            <label>Jenis akun<select v-model="accountType"><option>Bank</option><option>E-wallet</option><option>Cash</option></select></label>
            <label>Saldo awal (Rp)<input v-model.number="opening" type="number" min="0" step="1" required/></label>
          </template>
          <template v-else>
            <p class="muted">Pendapatan demo periode ini {{money(s.income)}}.</p>
            <label>Pendapatan tambahan aktual (Rp)<input v-model.number="income" type="number" min="0" step="1" required/></label>
            <label v-for="c in categories" :key="c.key">{{c.label}} (Rp)<input v-model.number="allocation[c.key]" type="number" min="0" step="1" required/></label>
          </template>
          <p v-if="error" class="form-error" role="alert">{{error}}</p>
          <button class="button primary full">{{step===2?'Buka dashboard':'Selanjutnya'}} <ArrowRight :size="16"/></button>
        </form>
        <button class="button secondary full" @click="step>0?step--:(mode='register')"><ArrowLeft :size="16"/> Kembali</button>
      </template>
      <small class="entry-note">Give Every Rupiah a Purpose.</small>
    </div>
  </div>
</template>
