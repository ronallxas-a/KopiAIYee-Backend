// Uses the same authenticated endpoints and permissions as the Android client.
let operations = {};
const actionButton = (action, id, label) => '<button type="button" data-op="'+action+'" data-id="'+escape(id)+'">'+escape(label)+'</button>';
const field = (label, name, value='', type='text', attrs='') => '<label>'+escape(label)+'<input name="'+name+'" type="'+type+'" value="'+escape(value)+'" '+attrs+'></label>';
const selectField = (label, name, values, value='') => '<label>'+escape(label)+'<select name="'+name+'">'+values.map(([id,text])=>'<option value="'+escape(id)+'" '+(String(value)===String(id)?'selected':'')+'>'+escape(text)+'</option>').join('')+'</select></label>';
const send = (path, data={}, method='POST') => api(path,{method,body:JSON.stringify(data)});
const formValues = data => Object.fromEntries(data);
const sectionTools = (title, description, buttons='') => '<section class="panel"><h2>'+escape(title)+'</h2><p class="muted">'+escape(description)+'</p><div class="table-tools">'+buttons+'</div></section>';
const quantityField = (label,name='quantity',value='') => field(label,name,value,'number','required min="0.001" step="0.001" max="999999"');
async function operationsPanel(tab) {
 const state={tab}; let html='';
 if (tab==='Menu & Harga'||tab==='Resep') {
  const [menus,recipes,ingredients,categories,catalog]=await Promise.all([api('/admin/menu-items'),api('/admin/menu-recipes'),api('/admin/ingredients'),api('/categories'),api('/menu-items')]);
  state.rows=(menus.data||[]).map(m=>({...m,stock:(catalog.data||[]).find(c=>Number(c.id)===Number(m.id))?.stock??0}));state.recipes=recipes.data||[];state.ingredients=ingredients.data||[];state.categories=categories.data||[];
  html=sectionTools(tab,tab==='Resep'?'Takaran per porsi mengikuti satuan bahan. Perubahan resep perlu divalidasi sebelum menu diproses.':'Harga dan ketersediaan tersimpan bersama dengan aplikasi Android.',tab==='Menu & Harga'?actionButton('menu-new','','Tambah menu'):'');
  html+=table(['Menu','Kategori','Harga','Porsi tersedia','Resep','Tindakan'],state.rows.map(r=>[escape(r.name),escape(r.category_name),money(r.price),escape(r.stock),'<span class="tag '+(r.recipe_status==='validated'?'':'warn')+'">'+(r.recipe_status==='validated'?'Tervalidasi':'Perlu validasi')+'</span>','<div class="actions">'+(tab==='Menu & Harga'?actionButton('menu-edit',r.id,'Ubah')+actionButton('menu-archive',r.id,'Arsipkan'):(role==='admin'?actionButton('recipe-edit',r.id,'Atur resep'):actionButton('recipe-view',r.id,'Lihat resep'))+(r.recipe_status!=='validated'?actionButton('recipe-validate',r.id,'Validasi'):''))+'</div>']));
 }
 if(tab==='Gudang') {
  const [items,ingredients]=await Promise.all([api('/admin/warehouse-items'),api('/admin/ingredients')]);state.rows=items.data||[];state.ingredients=ingredients.data||[];
  html=sectionTools('Persediaan gudang','Klik nama barang untuk menambahkan stok. Nama dan satuan terisi otomatis.',role==='admin'?actionButton('warehouse-new','','Tambah barang'):'');
  html+=table(['Barang','Stok / satuan dasar','Minimum','Harga / satuan dasar','Tindakan'],state.rows.map(r=>[actionButton('stock-in',r.id,r.name),escape(r.current_stock)+' '+escape(r.base_unit),escape(r.minimum_stock),money(r.unit_cost),'<div class="actions">'+actionButton('stock-in',r.id,'Tambah stok')+actionButton('movements',r.id,'Riwayat')+(role==='admin'&&!state.ingredients.some(i=>Number(i.warehouse_item_id)===Number(r.id))?actionButton('link-ingredient',r.id,'Jadikan bahan'):'')+'</div>']));
 }
 if(tab==='Bahan') {
  state.rows=(await api('/admin/ingredients')).data||[];
  html=sectionTools('Bahan siap pakai','Ambil persediaan dari gudang untuk digunakan dalam resep. Stok berkurang mengikuti pesanan yang diproses.');
  html+=table(['Bahan','Siap pakai','Di gudang','Harga / satuan','Status','Tindakan'],state.rows.map(r=>[escape(r.name)+'<br><small>'+escape(r.category_name)+'</small>',escape(r.current_stock)+' '+escape(r.unit),r.warehouse_item_id?escape(r.warehouse_stock)+' '+escape(r.warehouse_unit||''):'—',money(r.unit_cost),!Number(r.is_active)?'<span class="tag danger">Nonaktif</span>':Number(r.current_stock)<=Number(r.minimum_stock)?'<span class="tag warn">Perlu restok</span>':'<span class="tag">Cukup</span>',Number(r.is_active)&&r.warehouse_item_id?actionButton('withdraw',r.id,'Ambil dari gudang'):'—']));
 }
 if(tab==='Pesanan') {
  state.rows=(await api('/cashier/orders')).data||[];
  html=sectionTools('Pesanan pelanggan','Konfirmasi pembayaran hanya setelah uang diterima. Proses pesanan tetap berjalan saat opname berlangsung.');
  html+=table(['Nomor / pelanggan','Total','Pembayaran','Proses','Tindakan'],state.rows.map(r=>[escape(r.order_number)+'<br><small>'+escape(r.customer_name)+'</small>',money(r.total_amount),payLabel(r.payment_status),orderLabel(r.order_status),'<div class="actions">'+actionButton('order-view',r.id,'Rincian')+(r.order_status==='cancelled'||r.order_status==='completed'?'':r.payment_status==='paid'?actionButton('order-complete',r.id,'Selesaikan'):actionButton('order-paid',r.id,'Sudah dibayar')+actionButton('order-cancel',r.id,'Batalkan'))+'</div>']));
 }
 if(tab==='Pengeluaran') {
  state.rows=(await api('/admin/expenses')).data||[];
  html=sectionTools('Pengeluaran usaha','Catat biaya operasional untuk laporan hasil usaha.',actionButton('expense-new','','Tambah pengeluaran'))+table(['Tanggal','Keperluan','Kategori','Jumlah','Dicatat oleh'],state.rows.map(r=>[escape(r.expense_date),escape(r.title),escape(r.category),money(r.amount),escape(r.recorded_by_name)]));
 }
 if(tab==='Restok') {
  state.rows=(await api('/admin/restock-requests')).data||[];
  html=sectionTools('Permintaan restok','Tinjau permintaan kasir. Untuk menu dengan resep, porsi tersedia tetap dihitung dari bahan siap pakai.')+table(['Menu','Jumlah','Pemohon','Status','Tindakan'],state.rows.map(r=>[escape(r.menu_name),escape(r.quantity_requested),escape(r.requested_by_name),escape(r.status),r.status==='pending'?actionButton('restock-approve',r.id,'Setujui')+actionButton('restock-reject',r.id,'Tolak'):r.status==='approved'?actionButton('restock-receive',r.id,'Barang diterima'):'—']));
 }
 if(tab==='Opname') {
  const [session,history]=await Promise.all([api('/stock-opname/active'),api('/admin/stock-opnames')]);state.session=session.data;state.history=history.data||[];const s=state.session;
  if(!s) html=sectionTools('Stock opname','Hitung persediaan fisik dan bandingkan dengan stok sistem.',actionButton('opname-start','','Mulai opname'));
  else {
   const participant=[s.performed_by,s.submitted_by,...(s.details||[]).map(d=>d.counted_by)].some(id=>Number(id)===Number(currentUser.id));
   let buttons='';
   if(s.status==='counting')buttons=actionButton('opname-submit',s.id,'Kirim untuk validasi')+((s.details||[]).every(d=>d.physical_stock===null)?actionButton('opname-cancel',s.id,'Batalkan sesi kosong'):'');
   if(s.status==='pending_approval')buttons=(role==='admin'||!participant?actionButton('opname-approve',s.id,'Validasi opname'):'<span class="muted">Validasi membutuhkan Admin atau Supervisor lain.</span>')+actionButton('opname-reject',s.id,'Tolak');
   html='<section class="panel"><h2>'+escape(s.opname_number)+'</h2><p class="muted">Status: '+opnameLabel(s.status)+' · Petugas: '+escape(s.performed_by_name)+'</p><div class="table-tools">'+buttons+'</div></section><p class="notice">Pesanan tetap berjalan menggunakan stok yang tersedia. Admin dapat memvalidasi opname sendiri; supervisor yang terlibat tidak dapat menyetujuinya sendiri.</p>';
   html+=table(['Bahan','Stok sistem','Fisik','Selisih','Tindakan'],(s.details||[]).map(d=>[escape(d.ingredient_name)+'<br><small>'+escape(d.unit)+'</small>',escape(d.system_stock),escape(d.physical_stock),escape(d.difference),s.status==='counting'?actionButton('opname-count',d.id,'Isi hitungan'):'—']));
  }
  html+='<section class="panel"><h2>Riwayat opname</h2><div class="compact-list">'+(state.history.filter(h=>h.id!==s?.id).map(h=>'<p><span>'+escape(h.opname_number)+'<br><small>'+escape(h.performed_by_name)+'</small></span><span>'+opnameLabel(h.status)+'</span></p>').join('')||'<p class="muted">Belum ada sesi sebelumnya.</p>')+'</div></section>';
 }
 return {html,state};
}
function showDetails(title,body){const d=document.createElement('dialog');d.innerHTML='<h2>'+escape(title)+'</h2>'+body+'<button type="button">Tutup</button>';d.querySelector('button').onclick=()=>d.close();d.onclose=()=>d.remove();document.body.append(d);d.showModal();}
function bindOperations(){document.querySelectorAll('[data-op]').forEach(b=>b.onclick=async()=>{b.disabled=true;try{await openOperation(b.dataset.op,b.dataset.id);}catch(e){$('message').textContent=e.message;}finally{b.disabled=false;}});}
async function openOperation(action,id){
 const state=operations,r=(state.rows||[]).find(r=>String(r.id)===String(id)),s=state.session;
 const confirm=(title,text,path,data={},method='POST')=>formDialog(title,'<p>'+escape(text)+'</p>',()=>send(path,data,method));
 if(action==='menu-new'||action==='menu-edit') {
  const m=r||{};
  formDialog(r?'Ubah '+r.name:'Tambah menu',field('Nama menu','name',m.name||'','text','required maxlength="150"')+selectField('Kategori','category_id',state.categories.map(c=>[c.id,c.name]),m.category_id)+field('Deskripsi','description',m.description||'')+'<div class="field-grid">'+field('Harga jual (Rp)','price',m.price??'','number','required min="0" step="100"')+field('Diskon aplikasi (%)','discount_percent',m.discount_percent??0,'number','required min="0" max="100" step="1"')+'</div>'+selectField('Ketersediaan','is_available',[[1,'Aktif'],[0,'Nonaktif']],m.is_available??1)+'<p class="muted">Jumlah porsi mengikuti stok bahan dan resep tervalidasi. Atur resep melalui menu Resep.</p>',data=>{const payload=formValues(data);payload.is_available=payload.is_available==='1';if(!r)payload.stock=0;return send('/admin/menu-items'+(r?'/'+r.id:''),payload,r?'PATCH':'POST');});
 }
 if(action==='menu-archive')confirm('Arsipkan menu',r.name+' akan dihapus dari daftar penjualan. Riwayat transaksi tetap tersimpan.','/admin/menu-items/'+r.id,{},'DELETE');
 if(action==='recipe-view')showDetails('Resep '+r.name,'<div class="compact-list">'+state.recipes.filter(l=>Number(l.menu_item_id)===Number(r.id)).map(l=>'<p>'+escape(l.ingredient_name)+' <strong>'+escape(l.quantity_per_serving)+' '+escape(l.unit)+'</strong></p>').join('')+'</div>');
 if(action==='recipe-edit') {
  const lines=state.recipes.filter(l=>Number(l.menu_item_id)===Number(r.id));
  const dialog=formDialog('Resep '+r.name,'<p class="muted">Jumlah bahan untuk satu porsi. Satuan tercantum pada pilihan bahan.</p><div data-lines></div><button type="button" data-add>Tambah bahan</button>',data=>{const ids=data.getAll('ingredient_id'),quantities=data.getAll('quantity_per_serving');if(!ids.length)throw Error('Tambahkan minimal satu bahan.');if(new Set(ids).size!==ids.length)throw Error('Bahan yang sama tidak boleh berulang.');return send('/admin/menu-items/'+r.id+'/recipe',{items:ids.map((v,i)=>({ingredient_id:Number(v),quantity_per_serving:Number(quantities[i])}))},'PUT');});
  const add=(line={})=>{const el=document.createElement('div');el.className='recipe-row';el.innerHTML=selectField('Bahan','ingredient_id',state.ingredients.filter(i=>Number(i.is_active)||Number(i.id)===Number(line.ingredient_id)).map(i=>[i.id,i.name+' ('+i.unit+')']),line.ingredient_id)+quantityField('Takaran','quantity_per_serving',line.quantity_per_serving??'')+'<button type="button" aria-label="Hapus bahan">×</button>';el.querySelector('button').onclick=()=>el.remove();dialog.querySelector('[data-lines]').append(el);};
  (lines.length?lines:[{}]).forEach(add);dialog.querySelector('[data-add]').onclick=()=>add();
 }
 if(action==='recipe-validate')confirm('Validasi resep '+r.name,'Pastikan takaran dan bahan sesuai sebelum mengaktifkan resep.','/admin/menu-items/'+r.id+'/recipe/validate');
 if(action==='stock-in') {
  const dialog=formDialog('Tambah stok · '+r.name,'<p>Stok saat ini: <strong>'+escape(r.current_stock)+' '+escape(r.base_unit)+'</strong></p>'+quantityField('Jumlah tambahan ('+r.purchase_unit+')')+field('Harga per '+r.purchase_unit+' (Rp)','unit_price','','number','required min="0" step="0.01" max="999999999"')+'<p data-preview class="notice">Isi jumlah tambahan untuk melihat stok akhir.</p>',data=>send('/admin/warehouse-items/'+r.id+'/stock-in',formValues(data)));
  dialog.querySelector('form').oninput=()=>{const f=new FormData(dialog.querySelector('form')),q=Number(f.get('quantity')),cost=Number(f.get('unit_price'));dialog.querySelector('[data-preview]').textContent=Number.isFinite(q)&&Number.isFinite(cost)?'Stok akhir: '+(Number(r.current_stock)+q*Number(r.conversion_to_base)).toLocaleString('id-ID')+' '+r.base_unit+' · Total pembelian: '+money(q*cost):'Isi angka valid untuk melihat stok akhir.';};
 }
 if(action==='warehouse-new')formDialog('Tambah barang gudang',field('Nama barang','name','','text','required maxlength="160"')+selectField('Satuan pembelian','purchase_unit',['kg','gram','liter','ml','pcs','dus'].map(v=>[v,v]))+quantityField('Jumlah awal')+field('Harga per satuan pembelian (Rp)','unit_price','','number','required min="0" step="0.01"')+field('Isi per dus (pcs, wajib jika memilih dus)','package_size','','number','min="0.001" step="0.001"')+field('Stok minimum (satuan pembelian)','minimum_stock',0,'number','min="0" step="0.001"'),data=>{const p=formValues(data);if(!p.package_size)delete p.package_size;return send('/admin/warehouse-items',p);});
 if(action==='link-ingredient')confirm('Jadikan bahan siap pakai',r.name+' akan terhubung ke barang gudang ini. Setelah dibuat, ambil stok melalui menu Bahan.','/admin/ingredients/from-warehouse',{warehouse_item_id:r.id});
 if(action==='movements'){const rows=(await api('/admin/warehouse-items/'+r.id+'/movements')).data||[];showDetails('Riwayat '+r.name,'<div style="overflow:auto"><table><thead><tr><th>Waktu</th><th>Jenis</th><th>Jumlah</th><th>Petugas</th></tr></thead><tbody>'+rows.map(m=>'<tr><td>'+escape(m.occurred_at)+'</td><td>'+escape(m.movement_type)+'</td><td>'+escape(m.entered_quantity)+' '+escape(m.entered_unit)+'</td><td>'+escape(m.user_name)+'</td></tr>').join('')+'</tbody></table></div>');}
 if(action==='withdraw')formDialog('Ambil bahan · '+r.name,'<p>Tersedia di gudang: '+escape(r.warehouse_stock)+' '+escape(r.warehouse_unit)+'</p>'+quantityField('Jumlah yang diambil ('+r.warehouse_unit+')'),data=>send('/admin/warehouse-items/'+r.warehouse_item_id+'/withdraw',{ingredient_id:r.id,quantity:Number(data.get('quantity')),unit:r.warehouse_unit}));
 if(action==='order-view')showDetails(r.order_number,'<p>'+escape(r.customer_name)+' · '+money(r.total_amount)+'</p><div class="compact-list">'+(r.items||[]).map(i=>'<p>'+escape(i.item_name_snapshot||i.name||i.menu_name)+' <strong>× '+escape(i.quantity)+'</strong></p>').join('')+'</div>');
 if(action==='order-paid')confirm('Konfirmasi pembayaran',r.order_number+' · '+money(r.total_amount)+'. Pastikan pembayaran sudah diterima. Stok bahan akan dicatat oleh sistem.','/cashier/orders/'+encodeURIComponent(r.order_number)+'/paid');
 if(action==='order-complete')confirm('Selesaikan pesanan',r.order_number+' sudah selesai disiapkan dan diserahkan.','/staff/orders/'+encodeURIComponent(r.order_number)+'/complete');
 if(action==='order-cancel')formDialog('Batalkan '+r.order_number,field('Alasan pembatalan','note','','text','required minlength="3" maxlength="500"'),data=>send('/cashier/orders/'+encodeURIComponent(r.order_number)+'/cancel',formValues(data)));
 if(action==='expense-new')formDialog('Catat pengeluaran',field('Keperluan','title','','text','required maxlength="160"')+field('Jumlah (Rp)','amount','','number','required min="1" step="1"')+selectField('Kategori','category',[['raw_material','Bahan baku'],['utilities','Listrik / air'],['rent','Sewa'],['payroll','Gaji'],['maintenance','Perawatan'],['marketing','Pemasaran'],['other','Lainnya']])+field('Tanggal','expense_date',new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Jakarta'}).format(new Date()),'date','required')+field('Catatan','note'),data=>send('/admin/expenses',formValues(data)));
 if(action.startsWith('restock-'))formDialog('Tinjau restok · '+r.menu_name,'<p>Jumlah: '+escape(r.quantity_requested)+'</p>'+field('Catatan','note'),data=>send('/admin/restock-requests/'+r.id+'/review',{decision:action.replace('restock-',''),note:data.get('note')}));
 if(action==='opname-start')confirm('Mulai stock opname','Hitung bahan siap pakai. Penjualan tetap berjalan; perubahan stok manual bahan dikunci selama sesi.','/admin/stock-opnames');
 if(action==='opname-count') {
  const d=s.details.find(d=>String(d.id)===String(id));
  formDialog('Hitung '+d.ingredient_name,'<p>Stok sistem: '+escape(d.system_stock)+' '+escape(d.unit)+'</p>'+field('Stok fisik ('+d.unit+')','physical_stock',d.physical_stock??'','number','required min="0" step="0.001"')+selectField('Alasan selisih','reason_code',[['','Tidak ada selisih'],['waste','Terbuang'],['expired','Kedaluwarsa'],['overportion','Porsi berlebih'],['unrecorded','Belum tercatat'],['other','Lainnya']],d.reason_code)+field('Catatan (wajib untuk alasan lainnya)','note',d.note||''),data=>{const p=formValues(data);if(!p.reason_code)p.reason_code=null;return send('/stock-opnames/'+s.id+'/details/'+d.id,p,'PATCH');});
 }
 if(action==='opname-submit')confirm('Kirim hasil hitungan','Pastikan semua bahan sudah dihitung. Hasil dikirim untuk persetujuan.','/stock-opnames/'+s.id+'/submit');
 if(action==='opname-approve')confirm('Validasi stock opname','Selisih yang telah dihitung akan diterapkan dengan memperhitungkan transaksi selama opname.','/admin/stock-opnames/'+s.id+'/approve');
 if(action==='opname-cancel')confirm('Batalkan sesi kosong','Sesi ini belum memiliki hitungan fisik.','/admin/stock-opnames/'+s.id+'/cancel');
 if(action==='opname-reject')formDialog('Tolak stock opname',field('Alasan penolakan','note','','text','required minlength="3" maxlength="1000"'),data=>send('/admin/stock-opnames/'+s.id+'/reject',formValues(data)));
}
