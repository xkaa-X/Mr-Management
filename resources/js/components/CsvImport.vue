<script setup>
import { ref, computed } from 'vue';
import { parseCsv, fingerprint } from '../services/csv';
import { useFinance } from '../store';
import { categories, money } from '../services/finance';
const s=useFinance(), rows=ref([]), error=ref(''), filename=ref('');
const preview=computed(()=>{
 const seen=new Set(s.transactions.map(fingerprint));
 return rows.value.map((r,i)=>{
   const t={name:r.name,amount:Number(r.amount),type:r.type,category:r.type==='income'?'income':r.category,date:r.date,account:r.account,externalReference:r.external_reference||''};
   let issue='';
   if(!t.name||!Number.isSafeInteger(t.amount)||t.amount<=0) issue='Nama atau nominal tidak valid';
   else if(!['income','expense'].includes(t.type)) issue='Jenis harus income atau expense';
   else if(t.type==='expense'&&!categories.some(c=>c.key===t.category)) issue='Kategori tidak dikenal';
   else if(!/^\d{4}-\d{2}-\d{2}$/.test(t.date)||Number.isNaN(Date.parse(t.date))||new Date(t.date).toISOString().slice(0,10)!==t.date) issue='Tanggal tidak valid';
   else if(!s.accounts.some(a=>a.name===t.account)) issue='Akun tidak ditemukan';
   const key=fingerprint(t);
   if(!issue && seen.has(key)) issue='Kemungkinan duplikat';
   if(!issue) seen.add(key);
   return {t,issue,line:i+2};
 });
});
const valid=computed(()=>preview.value.filter(r=>!r.issue));
async function read(e) {
 error.value='';rows.value=[];const f=e.target.files?.[0];if(!f) return;
 filename.value=f.name;
 if(f.size>1024*1024) {error.value='Ukuran CSV maksimal 1 MB.';return;}
 try {rows.value=parseCsv(await f.text());} catch(e) {error.value=e.message;}
}
function importRows() {
 s.importTransactions(valid.value.map(r=>r.t));s.close();s.notify('Transaksi CSV berhasil diimpor');
}
</script>
<template>
  <div class="csv-import">
    <p class="muted">Pilih CSV untuk melihat pratinjau. Baris yang tidak valid atau kemungkinan duplikat akan dilewati.</p>
    <label>File CSV<input type="file" accept=".csv,text/csv" @change="read"/></label>
    <details><summary>Format kolom</summary><p class="muted">name,amount,type,category,date,account,external_reference (opsional). Gunakan income atau expense, kategori needs, wants, savings, reserve, dan tanggal YYYY-MM-DD.</p></details>
    <p v-if="error" class="form-error" role="alert">{{error}}</p>
    <div v-if="rows.length" class="csv-preview"><strong>{{filename}} · {{valid.length}} siap diimpor</strong>
      <p v-for="r in preview.slice(0,10)" :key="r.line" class="muted">Baris {{r.line}} · {{r.t.name}} · {{r.issue||money(r.t.amount)}}</p>
      <small v-if="preview.length>10">Dan {{preview.length-10}} baris lainnya.</small>
    </div>
    <button type="button" class="button primary full" :disabled="!valid.length" @click="importRows">Impor {{valid.length}} transaksi</button>
  </div>
</template>
