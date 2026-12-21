<script setup>
import { reactive, ref, watch, computed, nextTick } from 'vue';
import { X, Plus, AlertCircle } from 'lucide-vue-next';
import { useFinance } from '../store';
import CsvImport from './CsvImport.vue';
import LiveCsvImport from './LiveCsvImport.vue';
import RupiahInput from './RupiahInput.vue';
import { categories, accountProviders, money, isoToday, createImageThumbnail } from '../services/finance';
const providerGroups = computed(() => [...new Set(accountProviders.map(p => p.group))]);
const s=useFinance(), form=reactive({}), error=ref(''), dialog=ref(null), busy=ref(false), invalidFields=reactive({});
const firstInvalid=computed(()=>Object.values(invalidFields).find(Boolean)||'');
function setFieldInvalid(key, msg) { if (msg) invalidFields[key]=msg; else delete invalidFields[key]; }
let previousFocus=null;
const titles={detail:'Detail transaksi',imagePreview:'Foto wishlist',exportCsv:'Konfirmasi Ekspor CSV',goalEdit:'Ubah wishlist',import:'Impor transaksi CSV',transaction:'Catatan transaksi',bill:'Tambah tagihan',goal:'Tambah wishlist',contribution:'Tambah kontribusi',account:'Tambah akun',budget:'Atur pembagian keuangan',pay:'Konfirmasi pembayaran',delete:'Hapus transaksi',profile:'Ubah profil',apply:'Terapkan simulasi'};
watch(()=>s.modal, async value=>{
  if(!value) { await nextTick(); previousFocus?.focus?.(); return; }
  previousFocus=document.activeElement;
  Object.keys(form).forEach(k=>delete form[k]); Object.keys(invalidFields).forEach(k=>delete invalidFields[k]); error.value='';
  const defaults={
    transaction:{name:'',type:'expense',status:'confirmed',amount:'',category:'needs',date: s.liveMode && (isoToday()<s.activePeriod.start || isoToday()>s.activePeriod.end) ? s.activePeriod.start : isoToday(),accountId:s.accounts[0]?.id||'',account:s.accounts[0]?.name||'',counterAccountId:s.accounts[1]?.id||'',toAccount:s.accounts[1]?.name||'',originalId:''},
    bill:{name:'',amount:'',category:'needs',due:isoToday(),frequency:'monthly',accountId:s.accounts[0]?.id||'',account:s.accounts[0]?.name||''},
    goal:{name:'',target:'',date:isoToday()}, goalEdit:{...(s.selected||{})},
    contribution:{amount:'',accountId:s.accounts[0]?.id||'',account:s.accounts[0]?.name||''}, account:{provider:'',name:'',type:'Bank',suffix:'',opening:0},
    budget:{...s.allocations}, profile:{...s.profile}, apply:{...(s.selected||{})},
  };
  Object.assign(form,defaults[value]||{},value==='transaction' && s.selected ? s.selected : {});
  await nextTick(); dialog.value?.querySelector('input, select, button')?.focus();
});
watch(()=>form.type,type=>{
  if(type==='expense' && !categories.some(c=>c.key===form.category)) form.category='needs';
});
const title=computed(()=>s.modal==='transaction'?(s.selected?'Ubah transaksi':'Tambah transaksi'):titles[s.modal]);
const amount=n=>Number.isSafeInteger(Number(n)) && Number(n)>0;
async function submit() {
  if(busy.value) return;
  if(firstInvalid.value) { error.value=firstInvalid.value; return; }
  busy.value=true;
  try { await submitForm(); }
  catch(e) { error.value=e.message || 'Perubahan gagal disimpan. Coba lagi.'; }
  finally { busy.value=false; }
}
async function submitForm() {
  error.value='';
  const f={...form};
  if(['transaction','bill','goal','goalEdit','account'].includes(s.modal) && !String(f.name||'').trim()) {error.value='Nama wajib diisi.';return;}
  if(s.modal==='transaction') {
    const acc = s.accounts.find(a => a.id === f.accountId || a.name === f.account);
    const toAcc = s.accounts.find(a => a.id === f.counterAccountId || a.name === f.toAccount);
    if (acc) { f.accountId = acc.id; f.account = acc.name; }
    if (toAcc) { f.counterAccountId = toAcc.id; f.toAccount = toAcc.name; }
    if(!amount(f.amount) || !f.date || (!f.accountId && !f.account)) {error.value='Lengkapi nominal, tanggal, dan akun.';return;}
    if(f.type==='transfer' && ((!f.counterAccountId && !f.toAccount) || (f.accountId && f.accountId===f.counterAccountId) || f.account===f.toAccount)) {error.value='Pilih dua akun yang berbeda.';return;}
    if(f.type==='refund' && !f.originalId) {error.value='Pilih transaksi asal untuk pengembalian dana.';return;}
    if(f.type==='refund') {
      const original=s.transactions.find(t=>t.id===f.originalId);
      const refunded=s.transactions.filter(t=>t.type==='refund' && t.originalId===f.originalId && t.id!==f.id).reduce((a,t)=>a+t.amount,0);
      if(!original || Number(f.amount)+refunded>original.amount) {error.value='Pengembalian melebihi nominal transaksi asal.';return;}
      f.category=original.category;
    }
    if(f.type==='expense' && !categories.some(c=>c.key===f.category)) {error.value='Pilih kategori pengeluaran.';return;}
    if(f.type==='income') f.category='income';
    if(f.type==='transfer') f.category='transfer';
    f.amount=Number(f.amount); await s.saveTransaction(f);
  } else if(s.modal==='bill') {
    const acc = s.accounts.find(a => a.id === f.accountId || a.name === f.account);
    if (acc) { f.accountId = acc.id; f.account = acc.name; }
    if(!amount(f.amount)||!f.due) {error.value='Nominal dan tanggal wajib valid.';return;}
    f.amount=Number(f.amount); await s.saveBill(f);
  } else if(s.modal==='goal'||s.modal==='goalEdit') {
    if(!amount(f.target)||!f.date) {error.value='Target dan tanggal wajib valid.';return;}
    f.target=Number(f.target);
    const payload = { name: f.name, target: f.target, date: f.date, imageFile: f.imageFile || null, thumbnailFile: f.thumbnailFile || null, imagePreview: f.imagePreview || null };
    if(s.modal==='goalEdit') await s.updateGoal(s.selected, payload);
    else await s.saveGoal(payload);
  } else if(s.modal==='contribution') {
    if(!amount(f.amount)) {error.value='Masukkan nominal kontribusi yang valid.';return;}
    const acc = s.accounts.find(a => a.id === f.accountId || a.name === f.account);
    await s.contribute(s.selected,{ amount: Number(f.amount), accountId: acc?.id || f.accountId, account: acc?.name || f.account });
  } else if(s.modal==='account') {
    if(s.accounts.some(a=>a.name.toLowerCase()===f.name.trim().toLowerCase())) {error.value='Nama akun sudah digunakan.';return;}
    if(!Number.isSafeInteger(Number(f.opening))||Number(f.opening)<0) {error.value='Saldo awal harus berupa rupiah bulat.';return;}
    f.opening=Number(f.opening); await s.saveAccount(f);
  } else if(s.modal==='budget'||s.modal==='apply') {
    const alloc=Object.fromEntries(categories.map(c=>[c.key,Number(f[c.key])]));
    if(Object.values(alloc).some(v=>!Number.isSafeInteger(v)||v<0)||Object.values(alloc).reduce((a,b)=>a+b,0)>s.income) {error.value='Total alokasi harus valid dan tidak melebihi pendapatan aktual.';return;}
    if(s.liveMode) await s.saveAllocations(alloc);
    else { s.allocations=alloc; s.close(); s.notify('Pembagian keuangan disimpan'); }
  } else if(s.modal==='exportCsv') {
    s.selected?.onConfirm?.();
    s.close();
  } else if(s.modal==='pay') await s.payBill(s.selected);
  else if(s.modal==='delete') await s.deleteTransaction(s.selected.id);
  else if(s.modal==='profile') {
    if(!f.name?.trim()||!f.email||Number(f.payday)<1||Number(f.payday)>31) {error.value='Lengkapi profil dengan benar.';return;}
    if(s.liveMode) { await s.saveProfile(f); return; }
    const changedPayday=s.profile.payday!==Number(f.payday);
    s.profile={...f,payday:Number(f.payday)};
    if(changedPayday) s.setPeriod(0);
    s.close();s.notify('Profil diperbarui');
  }
}
function selectProvider(event) {
  const chosen = accountProviders.find(p => p.name === event.target.value);
  if (!chosen) return;
  form.provider = chosen.name;
  form.type = chosen.type;
  if (!form.name || accountProviders.some(p => p.name === form.name)) {
    form.name = chosen.name;
  }
}
async function onGoalImage(e) {
  error.value='';
  const file = e.target.files?.[0];
  if(!file) { form.imageFile = null; form.thumbnailFile = null; form.imagePreview = ''; return; }
  if(!['image/jpeg','image/png','image/webp'].includes(file.type)) {
    error.value='Format gambar harus JPG, PNG, atau WebP.';
    e.target.value='';
    return;
  }
  if(file.size > 5 * 1024 * 1024) {
    error.value='Ukuran gambar maksimal 5 MB.';
    e.target.value='';
    return;
  }
  form.imageFile = file;
  form.imagePreview = URL.createObjectURL(file);
  form.thumbnailFile = await createImageThumbnail(file, 480);
}
function trap(e) {
  if(e.key!=='Tab') return;
  const els=[...dialog.value.querySelectorAll('button:not([disabled]), input:not([disabled]), select, textarea, [tabindex="0"]')];
  if(!els.length) return;
  if(e.shiftKey && document.activeElement===els[0]) {e.preventDefault();els.at(-1).focus();}
  else if(!e.shiftKey && document.activeElement===els.at(-1)) {e.preventDefault();els[0].focus();}
}
</script>
<template>
  <Teleport to="body">
    <div v-if="s.modal" class="modal-backdrop" @mousedown.self="s.close()">
      <section ref="dialog" class="dialog" role="dialog" aria-modal="true" :aria-label="title" @keydown="trap">
        <div class="dialog-heading"><div><div class="section-kicker">MR. MANAGEMENT</div><h2>{{title}}</h2></div><button class="icon-button" aria-label="Tutup" @click="s.close()"><X :size="20"/></button></div>
        <LiveCsvImport v-if="s.modal==='import' && s.liveMode"/>
        <CsvImport v-else-if="s.modal==='import'"/>
        <form v-else @submit.prevent="submit">
          <template v-if="s.modal==='transaction'">
            <label>Jenis transaksi<select v-model="form.type" :disabled="s.liveMode && !!s.selected"><option value="expense">Pengeluaran</option><option value="income">Pemasukan</option><option value="transfer">Transfer antar akun</option><option value="refund">Pengembalian dana</option></select></label>
            <label>Nama transaksi<input v-model="form.name" required maxlength="80" placeholder="Contoh: Makan siang"/></label>
            <div class="form-row"><label>Nominal (Rp)<RupiahInput v-model="form.amount" :min="1" required @invalid="setFieldInvalid('amount', $event)"/></label><label>Tanggal<input v-model="form.date" type="date" required/></label></div>
            <label>Akun<select v-model="form.accountId"><option v-for="a in s.accounts" :key="a.id" :value="a.id">{{a.name}} · {{a.type}}{{a.suffix?' •••• '+a.suffix:''}}</option></select></label>
            <label>Status<select v-model="form.status"><option value="confirmed">Terkonfirmasi</option><option value="pending">Menunggu</option><option value="cancelled">Dibatalkan</option></select></label>
            <label v-if="form.type==='expense'">Kategori<select v-model="form.category"><option v-for="c in categories" :key="c.key" :value="c.key">{{c.label}}</option></select></label>
            <label v-if="form.type==='transfer'">Akun tujuan
              <select v-model="form.counterAccountId" :disabled="s.liveMode && !!s.selected"><option v-for="a in s.accounts" :key="a.id" :value="a.id">{{a.name}} · {{a.type}}{{a.suffix?' •••• '+a.suffix:''}}</option></select>
              <button v-if="!(s.liveMode && !!s.selected)" type="button" class="button small secondary" @click="s.open('account')">+ Tambah akun tujuan baru (Bank / E-Wallet / PayPal)</button>
            </label>
            <label v-if="form.type==='refund'">Transaksi asal<select v-model="form.originalId" required><option value="">Pilih transaksi</option><option v-for="t in s.transactions.filter(t=>t.type==='expense')" :key="t.id" :value="t.id">{{t.name}} · {{money(t.amount)}}</option></select></label>
          </template>
          <template v-else-if="s.modal==='bill'">
            <label>Nama tagihan<input v-model="form.name" required placeholder="Contoh: Internet"/></label>
            <div class="form-row"><label>Nominal (Rp)<RupiahInput v-model="form.amount" :min="1" required @invalid="setFieldInvalid('amount', $event)"/></label><label>Jatuh tempo<input v-model="form.due" type="date" required/></label></div>
            <label>Kategori<select v-model="form.category"><option v-for="c in categories" :key="c.key" :value="c.key">{{c.label}}</option></select></label>
            <label>Frekuensi<select v-model="form.frequency"><option value="monthly">Bulanan</option><option value="weekly">Mingguan</option></select></label>
            <label>Akun pembayaran<select v-model="form.accountId"><option v-for="a in s.accounts" :key="a.id" :value="a.id">{{a.name}} · {{a.type}}{{a.suffix?' •••• '+a.suffix:''}}</option></select></label>
            <p class="muted">Tagihan terencana akan masuk pengeluaran setelah pembayaran dicatat.</p>
          </template>
          <template v-else-if="s.modal==='goal'||s.modal==='goalEdit'">
            <label>Nama wishlist<input v-model="form.name" required placeholder="Contoh: Laptop baru"/></label>
            <label>Target (Rp)<RupiahInput v-model="form.target" :min="1" required @invalid="setFieldInvalid('target', $event)"/></label>
            <label>Target tanggal<input v-model="form.date" type="date" required/></label>
            <label>Gambar opsional (JPG/PNG/WebP, maks 5 MB)<input type="file" accept="image/jpeg,image/png,image/webp" @change="onGoalImage"/></label>
            <img v-if="form.imagePreview || form.imageUrl" :src="form.imagePreview || form.imageUrl" alt="Preview wishlist" class="goal-preview"/>
          </template>
          <template v-else-if="s.modal==='contribution'">
            <p class="muted">Tambahkan tabungan untuk {{s.selected?.name}}. Otomatis dicatat sebagai pengeluaran kategori Tabungan.</p>
            <label>Nominal kontribusi (Rp)<RupiahInput v-model="form.amount" :min="1" required @invalid="setFieldInvalid('amount', $event)"/></label>
            <label v-if="s.accounts.length">Akun sumber dana<select v-model="form.accountId"><option v-for="a in s.accounts" :key="a.id" :value="a.id">{{a.name}} · {{a.type}}{{a.suffix?' •••• '+a.suffix:''}}</option></select></label>
          </template>
          <template v-else-if="s.modal==='account'">
            <label>Pilih Bank / E-Wallet
              <select :value="form.provider" @change="selectProvider">
                <option value="">-- Pilih Bank Indonesia, E-Wallet, atau PayPal --</option>
                <optgroup v-for="grp in providerGroups" :key="grp" :label="grp">
                  <option v-for="p in accountProviders.filter(x=>x.group===grp)" :key="p.name" :value="p.name">{{p.name}}</option>
                </optgroup>
              </select>
            </label>
            <label>Nama akun<input v-model="form.name" required placeholder="Contoh: Bank BCA / DANA / PayPal"/></label>
            <label>Jenis akun<select v-model="form.type"><option>Bank</option><option>E-wallet</option><option>Cash</option></select></label>
            <div class="form-row"><label>4 digit akhir (opsional)<input v-model="form.suffix" maxlength="4" pattern="[0-9]{4}" inputmode="numeric"/></label><label>Saldo awal (Rp)<RupiahInput v-model="form.opening" :min="0" required @invalid="setFieldInvalid('opening', $event)"/></label></div>
          </template>
          <template v-else-if="s.modal==='budget'||s.modal==='apply'">
            <p class="muted">Pendapatan aktual periode ini {{money(s.income)}}.</p>
            <label v-for="c in categories" :key="c.key">{{c.label}} (Rp)<RupiahInput v-model="form[c.key]" :min="0" required @invalid="setFieldInvalid('budget_'+c.key, $event)"/><small v-if="s.modal==='apply'" class="muted">Sebelum: {{money(s.allocations[c.key])}} → Sesudah: {{money(form[c.key])}}</small></label>
            <div class="form-summary">Total alokasi <strong>{{money(categories.reduce((a,c)=>a+Number(form[c.key]||0),0))}}</strong></div>
          </template>
          <template v-else-if="s.modal==='profile'">
            <label>Nama<input v-model="form.name" :disabled="s.liveMode" required maxlength="40"/></label>
            <label>Email<input v-model="form.email" :disabled="s.liveMode" type="email" :required="!s.liveMode"/></label>
            <label>Tanggal gajian<input v-model.number="form.payday" type="number" min="1" max="31" required/></label>
          </template>
          <template v-else-if="s.modal==='detail'">
            <p><strong>{{s.selected?.name}}</strong> · {{money(s.selected?.amount)}}</p>
            <p class="muted">{{s.selected?.date}} · {{s.selected?.account}}</p>
            <p class="muted">Transaksi ini terhubung dengan catatan lain sehingga ditampilkan sebagai riwayat.</p>
          </template>
          <template v-else-if="s.modal==='imagePreview'">
            <img v-if="s.selected?.imageUrl" :src="s.selected.imageUrl" :alt="s.selected?.name || 'Foto wishlist'" class="goal-full-image"/>
            <p class="muted">{{s.selected?.name}}</p>
          </template>
          <template v-else-if="s.modal==='exportCsv'">
            <div class="summary-row"><span>Periode</span><strong>{{s.selected?.periodLabel}}</strong></div>
            <div class="summary-row"><span>Filter aktif</span><strong>{{s.selected?.filterLabel}}</strong></div>
            <div class="summary-row"><span>Jumlah baris</span><strong>{{s.selected?.count}} transaksi</strong></div>
            <p class="muted">Berkas CSV UTF-8 siap diunduh untuk dibuka di Excel atau Google Sheets.</p>
          </template>
          <p v-else-if="s.modal==='pay'">Catat pembayaran {{s.selected?.name}} sebesar <strong>{{money(s.selected?.amount)}}</strong> sebagai transaksi hari ini?</p>
          <p v-else-if="s.modal==='delete'">Hapus transaksi <strong>{{s.selected?.name}}</strong>? Tindakan ini akan menghapus catatan transaksi.</p>
          <p v-if="error" class="form-error" role="alert"><AlertCircle :size="16"/>{{error}}</p>
          <div class="dialog-actions">
            <button v-if="s.modal==='transaction' && s.selected && !s.selected.billId" type="button" class="button danger" @click="s.open('delete',s.selected)">Hapus</button>
            <button type="button" class="button secondary" @click="s.close()">{{['detail','imagePreview'].includes(s.modal)?'Tutup':'Batal'}}</button>
            <button v-if="!['detail','imagePreview'].includes(s.modal)" type="submit" class="button primary" :disabled="busy || !!firstInvalid">{{s.modal==='exportCsv'?'Unduh CSV':s.modal==='pay'?'Catat pembayaran':s.modal==='delete'?'Hapus transaksi':'Simpan'}}</button>
          </div>
        </form>
      </section>
    </div>
  </Teleport>
</template>
