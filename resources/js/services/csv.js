// Read a small CSV locally for preview. The API adapter can later upload the original file.
export function parseCsv(text) {
  const rows=[]; let row=[], field='', quoted=false;
  const input=text.replace(/^\uFEFF/,'');
  for(let i=0;i<input.length;i++) {
    const ch=input[i];
    if(quoted) {
      if(ch==='"' && input[i+1]==='"') {field+='"';i++;}
      else if(ch==='"') quoted=false;
      else field+=ch;
    } else if(ch==='"' && !field) quoted=true;
    else if(ch===',') {row.push(field);field='';}
    else if(ch==='\n'||ch==='\r') {
      if(ch==='\r'&&input[i+1]==='\n') i++;
      row.push(field); if(row.some(v=>v.trim())) rows.push(row); row=[];field='';
    } else field+=ch;
  }
  if(quoted) throw new Error('Tanda kutip CSV belum ditutup.');
  row.push(field); if(row.some(v=>v.trim())) rows.push(row);
  if(!rows.length) return [];
  const header=rows.shift().map(v=>v.trim().toLowerCase());
  const required=['name','amount','type','category','date','account'];
  if(required.some(k=>!header.includes(k))) throw new Error('Kolom wajib: name, amount, type, category, date, account.');
  return rows.map(r=>Object.fromEntries(header.map((k,i)=>[k,(r[i]||'').trim()])));
}
export const fingerprint = t => t.externalReference
  ? 'csv:'+t.externalReference
  : [t.name.toLowerCase(),t.amount,t.type,t.category,t.date,t.account].join('|');

function escapeCsvCell(value) {
  const str = String(value ?? '');
  const safe = /^[=+\-@\t\r]/.test(str) ? "'" + str : str;
  return '"' + safe.replace(/"/g, '""') + '"';
}

export function buildTransactionsCsv(rows) {
  const typeLabel = { income: 'Pemasukan', expense: 'Pengeluaran', transfer: 'Transfer', refund: 'Refund' };
  const statusLabel = { confirmed: 'Terkonfirmasi', pending: 'Menunggu', cancelled: 'Dibatalkan' };
  const header = ['Tanggal', 'Deskripsi', 'Jenis', 'Nominal (IDR)', 'Akun', 'Kategori', 'Status'];
  const lines = [header.map(escapeCsvCell).join(',')];
  for (const t of rows) {
    lines.push([
      t.date || '',
      t.name || '',
      typeLabel[t.type] || t.type || '',
      Math.trunc(Number(t.amount) || 0),
      t.type === 'transfer' && t.toAccount ? `${t.account} -> ${t.toAccount}` : (t.account || ''),
      t.categoryLabel || t.category || (t.type === 'expense' ? 'Tanpa Kategori' : '-'),
      statusLabel[t.status] || t.status || 'Terkonfirmasi',
    ].map(escapeCsvCell).join(','));
  }
  return '\uFEFF' + lines.join('\r\n');
}
