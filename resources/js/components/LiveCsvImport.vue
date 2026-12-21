<script setup>
import { onUnmounted, ref } from 'vue';
import { useFinance } from '../store';
import { createFinanceApi } from '../services/finance-api.js';
import { financeRequest } from '../services/finance-transport.js';
import { money } from '../services/finance.js';
const s=useFinance(), api=createFinanceApi(financeRequest);
const file=ref(null), account=ref(''), preview=ref(null), batch=ref(null), busy=ref(false), error=ref('');
let pollTimer=null;
onUnmounted(()=>clearTimeout(pollTimer));
function schedulePoll() {
    clearTimeout(pollTimer);
    if(batch.value && ['pending','processing'].includes(batch.value.status)) {
        pollTimer=setTimeout(()=>check(), 2000);
    }
}
async function choose(event) {
    file.value=event.target.files?.[0] || null; preview.value=null; batch.value=null; error.value='';
    if(!file.value) return;
    if(file.value.size>2*1024*1024) { error.value='Ukuran maksimal 2 MB.'; file.value=null; return; }
    busy.value=true;
    try {
        const form=new FormData(); form.append('file',file.value);
        const result=await api.previewCsv(form); preview.value=result.data;
    } catch(e) { error.value=e.message; }
    finally { busy.value=false; }
}
async function upload() {
    if(!file.value || !account.value || busy.value) return;
    busy.value=true; error.value='';
    try {
        const form=new FormData(); form.append('file',file.value); form.append('financial_account_id',account.value);
        const result=await api.importCsv(form); batch.value=result.data;
        s.notify('Impor dijadwalkan');
        schedulePoll();
    } catch(e) { error.value=e.message; }
    finally { busy.value=false; }
}
async function check() {
    busy.value=true; error.value='';
    try {
        const result=await api.importStatus(batch.value.id); batch.value=result.data;
        if(batch.value.status==='completed') {
            const count=batch.value.imported_rows;
            try { await s.loadLive(); } finally { s.close(); s.notify(count+' transaksi diimpor'); }
        } else if(batch.value.status==='failed') {
            error.value='Impor gagal. Periksa berkas lalu coba kembali.';
        } else {
            schedulePoll();
        }
    } catch(e) { error.value=e.message; }
    finally { busy.value=false; }
}
</script>
<template>
  <div class="csv-import">
    <template v-if="!batch">
      <label>File CSV<input type="file" accept=".csv,.txt,text/csv" :disabled="busy" @change="choose"/></label>
      <label>Akun tujuan<select v-model="account" :disabled="busy"><option value="">Pilih akun</option><option v-for="a in s.accounts" :key="a.id" :value="a.id">{{a.name}}</option></select></label>
      <div v-if="preview" class="csv-preview">
        <strong>{{preview.valid_count}} valid · {{preview.error_count}} perlu diperiksa</strong>
        <p v-for="(r,i) in preview.preview" :key="i" class="muted">{{r.description}} · {{money(r.amount)}} {{r.is_duplicate?'· Duplikat':''}}</p>
        <p v-for="(r,i) in preview.errors" :key="'e'+i" class="muted">Baris {{r.row}} · {{r.reason}}</p>
      </div>
      <button class="button primary full" :disabled="busy || !preview?.valid_count || !account" @click="upload">{{busy?'Memproses…':'Jadwalkan impor'}}</button>
    </template>
    <template v-else>
      <p class="muted">Status impor {{batch.status}} · {{batch.imported_rows}} tercatat</p>
      <button class="button secondary full" :disabled="busy" @click="check">Perbarui status</button>
    </template>
    <p v-if="error" class="form-error" role="alert">{{error}}</p>
  </div>
</template>
