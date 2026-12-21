import test, { afterEach } from 'node:test';
import assert from 'node:assert/strict';
import { createPinia, setActivePinia } from 'pinia';
import { useFinance } from '../../resources/js/store.js';
import { periodFor, money, shiftDate, formatDots, parseDots, parseRupiahStrict, accountProviders } from '../../resources/js/services/finance.js';
import { parseCsv, fingerprint, buildTransactionsCsv } from '../../resources/js/services/csv.js';
let store;
function fresh() { setActivePinia(createPinia()); store=useFinance(); return store; }
afterEach(()=>{if(store) clearTimeout(store._toastTimer);});
test('payday periods use the last day of short months',()=>{
  assert.deepEqual(periodFor('2028-02-29',31),{start:'2028-02-29',end:'2028-03-30'});
  assert.deepEqual(periodFor('2027-02-28',31),{start:'2027-02-28',end:'2027-03-30'});
  assert.deepEqual(periodFor('2026-01-24',25),{start:'2025-12-25',end:'2026-01-24'});
  assert.equal(shiftDate('2028-02-28',1),'2028-02-29');
});
test('rupiah is formatted without decimals',()=>{
  assert.equal(money(1234567),'Rp1.234.567');
  assert.equal(formatDots('150000'),'150.000');
  assert.equal(formatDots('1.500.000'),'1.500.000');
  assert.equal(parseDots('150.000'),150000);
  assert.equal(parseRupiahStrict('-1000').ok, false);
  assert.equal(parseRupiahStrict('150.000').value, 150000);
  assert.equal(parseRupiahStrict('150.00').value, 15000);
  assert.equal(parseRupiahStrict('150,5').ok, false);
  assert.ok(accountProviders.some(p => p.name === 'Bank BCA'));
  assert.ok(accountProviders.some(p => p.name === 'DANA'));
  assert.ok(accountProviders.some(p => p.name === 'ShopeePay'));
  assert.ok(accountProviders.some(p => p.name === 'PayPal'));
});
test('CSV export includes UTF-8 BOM, sanitizes formulas, and preserves rows', () => {
  const csv = buildTransactionsCsv([
    { date: '2026-12-21', name: '=cmd|calc', type: 'expense', amount: 150000, account: 'Bank BCA', category: 'needs', status: 'confirmed' },
  ]);
  assert.ok(csv.startsWith('\uFEFF'));
  assert.ok(csv.includes("'=cmd|calc"));
  assert.ok(csv.includes('150000'));
});
test('transfers change account balances without changing income or expense',()=>{
  const s=fresh(), income=s.income, expense=s.expense, balance=s.balance;
  const from=s.accountBalance('Bank BCA'), to=s.accountBalance('DANA');
  s.saveTransaction({name:'Transfer',type:'transfer',amount:50000,date:s.activePeriod.start,account:'Bank BCA',toAccount:'DANA',category:'transfer'});
  assert.equal(s.income,income); assert.equal(s.expense,expense); assert.equal(s.balance,balance);
  assert.equal(s.accountBalance('Bank BCA'),from-50000);assert.equal(s.accountBalance('DANA'),to+50000);
});
test('refund reduces net expense and restores balance',()=>{
  const s=fresh(), expense=s.expense, balance=s.balance;
  s.saveTransaction({name:'Refund',type:'refund',amount:10000,date:s.activePeriod.start,account:'Bank BCA',category:'needs',originalId:'seed-0'});
  assert.equal(s.expense,expense-10000);assert.equal(s.balance,balance+10000);
});
test('period allocation is retained independently',()=>{
  const s=fresh();s.allocations.needs=4000000;s.setPeriod(-1);
  assert.equal(s.allocated,0);s.setPeriod(0);assert.equal(s.allocations.needs,4000000);
});
test('paying a bill creates one expense and repeat payment is ignored',()=>{
  const s=fresh(), b=s.bills[0], before=s.transactions.length;
  s.payBill(b);s.payBill(b);
  assert.equal(s.transactions.length,before+1);assert.equal(b.status,'paid');
});
test('contributions record a savings expense transaction and update dashboard expense',()=>{
  const s=fresh(), goal=s.goals[0], saved=goal.saved, expense=s.expense, before=s.transactions.length;
  s.contribute(goal,{amount:100000,account:'Bank BCA'});
  assert.equal(goal.saved,saved+100000);
  assert.equal(s.transactions.length,before+1);
  assert.equal(s.transactions.at(-1).category,'savings');
  assert.equal(s.transactions.at(-1).type,'expense');
  assert.equal(s.expense,expense+100000);
});
test('CSV supports quoted fields and detects incomplete headers',()=>{
  const rows=parseCsv('name,amount,type,category,date,account\r\n"Makan, siang",25000,expense,needs,2026-12-01,DANA');
  assert.equal(rows[0].name,'Makan, siang');
  assert.throws(()=>parseCsv('name,amount\nTest,100'));
  assert.equal(fingerprint({name:'A',amount:1,type:'expense',category:'needs',date:'2026-01-01',account:'DANA'}),fingerprint({name:'a',amount:1,type:'expense',category:'needs',date:'2026-01-01',account:'DANA'}));
});
