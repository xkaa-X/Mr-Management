<script setup>
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowRight, ArrowLeft, Wallet, CalendarDays, ChartNoAxesCombined, Landmark, PieChart } from 'lucide-vue-next';
import BrandMark from '../components/BrandMark.vue';
import RupiahInput from '../components/RupiahInput.vue';
import { useFinance } from '../store';
import { categories, accountProviders, money, isoToday } from '../services/finance';
const providerGroups = computed(() => [...new Set(accountProviders.map(p => p.group))]);

const s = useFinance();
const router = useRouter();

const step = ref(0);
const mode = ref('welcome');
const error = ref('');
const busy = ref(false);
const invalidFields = reactive({});
const firstInvalid = computed(() => Object.values(invalidFields).find(Boolean) || '');
function setFieldInvalid(key, msg) { if (msg) invalidFields[key] = msg; else delete invalidFields[key]; }

const name = ref('');
const email = ref('');
const password = ref('');
const passwordConfirmation = ref('');
const payday = ref(25);

const account = ref('Bank BCA');
const provider = ref('Bank BCA');
const accountType = ref('Bank');
function selectOnboardingProvider(event) {
  const chosen = accountProviders.find(p => p.name === event.target.value);
  if (!chosen) return;
  provider.value = chosen.name;
  accountType.value = chosen.type;
  account.value = chosen.name;
}
const opening = ref(0);
const income = ref(0);
const allocation = ref(Object.fromEntries(categories.map(c => [c.key, 0])));

const slides = [
  { icon: Wallet, title: 'Beri setiap rupiah tujuan', text: 'Rencanakan pemasukan dan bagi anggaran sesuai prioritasmu.' },
  { icon: CalendarDays, title: 'Jadwal lebih teratur', text: 'Pantau tagihan dan catat transaksi dalam satu kalender.' },
  { icon: ChartNoAxesCombined, title: 'Lihat progresmu', text: 'Ikuti ringkasan keuangan dan target tabungan dengan mudah.' },
];

async function authenticate() {
  if (busy.value) return;
  error.value = '';

  if (s.liveMode) {
    if (mode.value === 'register' && password.value !== passwordConfirmation.value) {
      error.value = 'Konfirmasi password tidak cocok.';
      return;
    }

    busy.value = true;
    try {
      if (mode.value === 'login') {
        await s.loginUser({ email: email.value.trim(), password: password.value });
        password.value = '';
        router.push('/');
      } else {
        await s.registerUser({
          name: name.value.trim(),
          email: email.value.trim(),
          password: password.value,
          password_confirmation: passwordConfirmation.value,
          payday_day: Number(payday.value) || 25,
        });
        password.value = '';
        passwordConfirmation.value = '';
        mode.value = 'setup';
        step.value = 0;
      }
    } catch (e) {
      error.value = e.message || 'Autentikasi gagal. Periksa kembali data Anda.';
    } finally {
      busy.value = false;
    }
    return;
  }

  password.value = '';
  if (mode.value === 'register') {
    mode.value = 'setup';
    step.value = 0;
  } else {
    s.profile = { ...s.profile, name: name.value.trim() || s.profile.name, email: email.value };
    router.push('/');
    s.notify('Dashboard dibuka');
  }
}

async function nextSetup() {
  if (busy.value) return;
  if (firstInvalid.value) {
    error.value = firstInvalid.value;
    return;
  }
  error.value = '';

  if (step.value === 0) {
    if (!account.value.trim() || !Number.isSafeInteger(Number(opening.value)) || Number(opening.value) < 0) {
      error.value = 'Masukkan nama akun dan saldo awal yang valid (rupiah bulat).';
      return;
    }
    step.value = 1;
    return;
  }

  const total = Object.values(allocation.value).reduce((a, b) => a + Number(b), 0);
  if (
    !Number.isSafeInteger(Number(income.value)) ||
    Number(income.value) < 0 ||
    Object.values(allocation.value).some(v => !Number.isSafeInteger(Number(v)) || Number(v) < 0) ||
    total > Number(income.value)
  ) {
    error.value = 'Total alokasi tidak boleh melebihi pendapatan awal aktual.';
    return;
  }

  if (s.liveMode) {
    busy.value = true;
    try {
      await s.completeOnboarding({
        accountName: account.value.trim(),
        accountType: accountType.value,
        openingBalance: Number(opening.value),
        initialIncome: Number(income.value),
        allocations: Object.fromEntries(Object.entries(allocation.value).map(([k, v]) => [k, Number(v)])),
      });
      router.push('/');
    } catch (e) {
      error.value = e.message || 'Gagal menyimpan pengaturan awal.';
    } finally {
      busy.value = false;
    }
    return;
  }

  s.saveAccount({ name: account.value.trim(), type: accountType.value, suffix: '', opening: Number(opening.value) });
  if (Number(income.value) > 0) {
    s.transactions.push({
      id: globalThis.crypto?.randomUUID?.() || Math.random().toString(36).slice(2),
      name: 'Pendapatan awal',
      amount: Number(income.value),
      type: 'income',
      category: 'income',
      date: isoToday(),
      account: account.value.trim(),
      status: 'confirmed',
    });
  }
  s.allocations = Object.fromEntries(Object.entries(allocation.value).map(([k, v]) => [k, Number(v)]));
  router.push('/');
}

async function skipSetup() {
  if (busy.value || !s.liveMode) return;
  busy.value = true;
  try {
    await s.loadLive();
    router.push('/');
  } catch (e) {
    error.value = e.message || 'Gagal memuat dashboard.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div class="entry-screen">
    <div class="entry-card">
      <div class="entry-brand"><BrandMark class="brand-mark"/><strong>Mr. Management</strong></div>

      <template v-if="mode === 'welcome'">
        <div class="entry-art"><component :is="slides[step].icon" :size="56" :stroke-width="1.5"/></div>
        <div class="entry-copy"><h1>{{ slides[step].title }}</h1><p>{{ slides[step].text }}</p></div>
        <div class="slide-dots"><i v-for="(_, i) in slides" :key="i" :class="{ selected: i === step }"></i></div>
        <button class="button primary full" @click="step < 2 ? step++ : (mode = 'register', step = 0, error = '')">
          {{ step < 2 ? 'Lanjut' : 'Buat Akun Baru' }} <ArrowRight :size="17"/>
        </button>
        <button class="button secondary full" @click="mode = 'login'; error = ''">Masuk ke Akun</button>
      </template>

      <template v-else-if="mode === 'login' || mode === 'register'">
        <div class="entry-copy">
          <h1>{{ mode === 'register' ? 'Buat Akun Baru' : 'Selamat Datang Kembali' }}</h1>
          <p>{{ mode === 'register' ? 'Mulai kelola keuangan pribadimu secara terstruktur.' : 'Masuk untuk mengakses data keuanganmu.' }}</p>
        </div>
        <form class="entry-form" @submit.prevent="authenticate">
          <template v-if="mode === 'register'">
            <label>Nama Lengkap<input v-model="name" required minlength="2" maxlength="100" placeholder="Nama Anda" :disabled="busy"/></label>
          </template>
          <label>Email<input v-model="email" type="email" required placeholder="nama@email.com" autocomplete="email" :disabled="busy"/></label>
          <label>Password<input v-model="password" type="password" required minlength="8" :autocomplete="mode === 'login' ? 'current-password' : 'new-password'" placeholder="Min. 8 karakter (huruf besar, kecil, angka)" :disabled="busy"/></label>
          <template v-if="mode === 'register'">
            <label>Konfirmasi Password<input v-model="passwordConfirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ulangi password" :disabled="busy"/></label>
            <label>Tanggal Gajian (1–31)<input v-model.number="payday" type="number" min="1" max="31" required :disabled="busy"/></label>
          </template>
          <p v-if="error" class="form-error" role="alert">{{ error }}</p>
          <button class="button primary full" :disabled="busy || !!firstInvalid">
            {{ busy ? 'Memproses…' : (mode === 'register' ? 'Daftar & Lanjutkan' : 'Masuk') }} <ArrowRight :size="17"/>
          </button>
        </form>
        <button class="button secondary full" :disabled="busy" @click="mode = mode === 'login' ? 'register' : 'login'; password = ''; passwordConfirmation = ''; error = ''">
          {{ mode === 'login' ? 'Belum punya akun? Daftar' : 'Sudah punya akun? Masuk' }}
        </button>
        <button class="button full" :disabled="busy" @click="mode = 'welcome'; step = 0; password = ''; passwordConfirmation = ''; error = ''">
          <ArrowLeft :size="16"/> Kembali
        </button>
      </template>

      <template v-else>
        <div class="entry-copy">
          <small class="section-kicker">LANGKAH {{ step + 1 }} DARI 2</small>
          <h1>{{ ['Akun Sumber Dana Awal', 'Pendapatan & Pembagian Awal'][step] }}</h1>
        </div>
        <div class="entry-art compact"><component :is="[Landmark, PieChart][step]" :size="38"/></div>
        <form class="entry-form" @submit.prevent="nextSetup">
          <template v-if="step === 0">
            <label>Pilih Bank / E-Wallet
              <select :value="provider" :disabled="busy" @change="selectOnboardingProvider">
                <option value="">-- Pilih Bank Indonesia, E-Wallet, atau PayPal --</option>
                <optgroup v-for="grp in providerGroups" :key="grp" :label="grp">
                  <option v-for="p in accountProviders.filter(x => x.group === grp)" :key="p.name" :value="p.name">{{ p.name }}</option>
                </optgroup>
              </select>
            </label>
            <label>Nama Akun<input v-model="account" required placeholder="Contoh: Bank BCA / DANA / PayPal" :disabled="busy"/></label>
            <label>Jenis Akun<select v-model="accountType" :disabled="busy"><option>Bank</option><option>E-wallet</option><option>Cash</option></select></label>
            <label>Saldo Awal (Rp)<RupiahInput v-model="opening" :min="0" required :disabled="busy" @invalid="setFieldInvalid('opening', $event)"/></label>
          </template>
          <template v-else>
            <label>Pendapatan Awal Periode Ini (Rp)<RupiahInput v-model="income" :min="0" required :disabled="busy" @invalid="setFieldInvalid('income', $event)"/></label>
            <label v-for="c in categories" :key="c.key">{{ c.label }} (Rp)<RupiahInput v-model="allocation[c.key]" :min="0" required :disabled="busy" @invalid="setFieldInvalid('alloc_'+c.key, $event)"/></label>
            <small class="muted">Total alokasi saat ini: {{ money(Object.values(allocation).reduce((a, b) => a + Number(b || 0), 0)) }}</small>
          </template>
          <p v-if="error" class="form-error" role="alert">{{ error }}</p>
          <button class="button primary full" :disabled="busy || !!firstInvalid">
            {{ busy ? 'Menyimpan…' : (step === 1 ? 'Simpan & Buka Dashboard' : 'Selanjutnya') }} <ArrowRight :size="16"/>
          </button>
        </form>
        <button v-if="step > 0" class="button secondary full" :disabled="busy" @click="step--; error = ''">
          <ArrowLeft :size="16"/> Kembali
        </button>
        <button v-if="s.liveMode" class="button full" :disabled="busy" @click="skipSetup">
          Lewati & Masuk ke Dashboard
        </button>
      </template>

      <small class="entry-note">Give Every Rupiah a Purpose.</small>
    </div>
  </div>
</template>
