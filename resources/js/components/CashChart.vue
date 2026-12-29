<script setup>
import { computed, ref } from 'vue';
import { useFinance } from '../store';
import { dateLabel, shiftDate, money } from '../services/finance';
const store=useFinance(), hover=ref(null);
const days=computed(()=>Math.round((new Date(store.activePeriod.end)-new Date(store.activePeriod.start))/86400000)+1);
const points=computed(()=>Array.from({length:5},(_,i)=>{
  const date=shiftDate(store.activePeriod.start,Math.round((days.value-1)*i/4));
  const tx=store.periodTransactions.filter(t=>t.date<=date);
  return {date, income:tx.reduce((a,t)=>a+(t.type==='income'?t.amount:0),0), expense:tx.reduce((a,t)=>a+(t.type==='expense'?t.amount:t.type==='refund'?-t.amount:0),0)};
}));
const max=computed(()=>Math.max(1000000,Math.ceil(Math.max(...points.value.flatMap(p=>[p.income,p.expense]))/2000000)*2000000));
const x=i=>48+i*126, y=v=>190-Math.max(0,v)/max.value*166;
function line(key) {
  const p=points.value.map((v,i)=>[x(i),y(v[key])]);
  return p.reduce((s,[a,b],i)=>i ? s+' C '+(p[i-1][0]+42)+' '+p[i-1][1]+', '+(a-42)+' '+b+', '+a+' '+b : 'M '+a+' '+b,'');
}
const area=key=>line(key)+' L 552 190 L 48 190 Z';
const tick=v=>v===0?'0':(v/1000000).toLocaleString('id-ID',{maximumFractionDigits:1})+' jt';
</script>
<template>
  <div class="cash-chart">
    <div class="chart-canvas">
      <svg viewBox="0 0 570 222" role="img" aria-label="Grafik akumulasi pemasukan dan pengeluaran dalam periode">
        <defs>
          <linearGradient id="incomeFill" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#637bf2" stop-opacity=".24"/><stop offset="1" stop-color="#637bf2" stop-opacity=".02"/></linearGradient>
          <linearGradient id="expenseFill" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#a273e7" stop-opacity=".25"/><stop offset="1" stop-color="#a273e7" stop-opacity=".03"/></linearGradient>
        </defs>
        <g v-for="i in 6" :key="i">
          <line x1="48" x2="552" :y1="24+(i-1)*33.2" :y2="24+(i-1)*33.2" class="chart-grid"/>
          <text x="37" :y="28+(i-1)*33.2" text-anchor="end" class="chart-label">{{tick(max*(6-i)/5)}}</text>
        </g>
        <path :d="area('income')" fill="url(#incomeFill)"/>
        <path :d="area('expense')" fill="url(#expenseFill)"/>
        <path :d="line('income')" fill="none" stroke="#627cf0" stroke-width="2.7" stroke-linecap="round"/>
        <path :d="line('expense')" fill="none" stroke="#a173e4" stroke-width="2.7" stroke-linecap="round"/>
        <g v-for="(p,i) in points" :key="p.date+i" tabindex="0" :aria-label="dateLabel(p.date)+' pemasukan '+money(p.income)+' pengeluaran '+money(p.expense)" @mouseenter="hover=i" @mouseleave="hover=null" @focus="hover=i" @blur="hover=null" @click="hover=hover===i?null:i">
          <text :x="x(i)" y="215" text-anchor="middle" class="chart-label">{{dateLabel(p.date,{day:'numeric',month:'short'})}}</text>
          <line v-if="hover===i" :x1="x(i)" :x2="x(i)" y1="24" y2="190" stroke="#8993b4" stroke-dasharray="4 4"/>
          <circle v-if="hover===i" :cx="x(i)" :cy="y(p.income)" r="4" fill="#627cf0"/>
          <circle v-if="hover===i" :cx="x(i)" :cy="y(p.expense)" r="4" fill="#a173e4"/>
          <rect :x="x(i)-27" y="15" width="54" height="180" fill="transparent"/>
        </g>
      </svg>
      <div v-if="hover!==null" class="chart-tooltip">{{dateLabel(points[hover].date)}} · {{money(points[hover].income)}} masuk · {{money(points[hover].expense)}} keluar</div>
    </div>
  </div>
</template>
