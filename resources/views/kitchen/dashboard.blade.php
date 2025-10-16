<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mutfak Paneli</title>
<style>
:root{--nav-bg:#0f1a2b;--nav-fg:#e9eef7;--chip-bg:#1a2740;--chip-fg:#dbe5ff;--card-bg:#fff;--card-bd:#e9ecef;--muted:#6c757d}
*{box-sizing:border-box}
body{margin:0;background:#f6f8fb;font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif}
.container{max-width:1200px;margin:0 auto;padding:16px}
.topbar{background:var(--nav-bg);color:var(--nav-fg);padding:12px 0}
.topbar .row{display:flex;align-items:center;justify-content:space-between;gap:12px;width:100%}
.brand{display:flex;align-items:center;gap:10px;font-weight:700;font-size:18px}
.brand .logo{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#1e2b44}
.actions{display:flex;align-items:center;gap:10px;margin-left:auto}
.btn{display:inline-flex;align-items:center;gap:8px;border:1px solid #2b3b5c;background:#15233b;color:#d7e2ff;border-radius:10px;padding:8px 12px;font-weight:600;cursor:pointer}
.btn:hover{background:#1a2c4a}
.user{display:inline-flex;align-items:center;gap:8px;background:var(--chip-bg);color:var(--chip-fg);border-radius:999px;padding:6px 10px}
.user .avatar{width:26px;height:26px;border-radius:999px;background:#2a3b60;display:inline-flex;align-items:center;justify-content:center;font-weight:700}
/* stats */
.stats{display:grid;grid-template-columns:repeat(3,minmax(220px,1fr));gap:14px;max-width:960px;margin:16px auto;justify-content:center}
@media (max-width:1024px){.stats{grid-template-columns:repeat(2,minmax(220px,1fr));max-width:660px}}
@media (max-width:560px){.stats{grid-template-columns:1fr;max-width:460px}}
.stat-card{background:var(--card-bg);border:1px solid var(--card-bd);border-radius:16px;padding:16px;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:96px}
.stat-value{font-size:32px;font-weight:800;line-height:1}
.stat-label{color:var(--muted);margin-top:6px;font-weight:600}
.s-blue .stat-value{color:#2f76ff}.s-green .stat-value{color:#2ba24c}.s-red .stat-value{color:#d33a2c}.s-yellow .stat-value{color:#bf8700}
/* tables */
.section{background:#fff;border:1px solid var(--card-bd);border-radius:16px;margin-top:12px}
.section h5{margin:0;padding:12px 16px;border-bottom:1px solid var(--card-bd)}
.section .body{padding:12px 16px}
.muted{color:var(--muted)}
.tbl{width:100%;border-collapse:separate;border-spacing:0 8px}
.tbl thead th{font-weight:700;color:#2b2f36;padding:8px 10px}
.tbl tbody td{background:#fff;border:1px solid var(--card-bd);border-left:none;border-right:none;padding:10px}
.tbl tbody tr td:first-child{border-left:1px solid var(--card-bd);border-top-left-radius:12px;border-bottom-left-radius:12px}
.tbl tbody tr td:last-child{border-right:1px solid var(--card-bd);border-top-right-radius:12px;border-bottom-right-radius:12px}
.pill{display:inline-flex;align-items:center;gap:6px;border-radius:10px;padding:6px 10px;border:1px solid #e9ecef;background:#fff;font-weight:600;cursor:pointer}
.pill:hover{background:#f6f8fb}
.k-badge{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:5px 10px;font-size:.85rem;font-weight:600;border:1px solid transparent}
.b-pending{background:#f1f3f5;border-color:#e9ecef}
.b-preparing{background:#fff3cd;border-color:#ffe69c}
.b-delivered{background:#d1e7dd;border-color:#a3cfbb}
.b-ready{background:#ffeeba;border-color:#ffc107;}
.k-btn{display:inline-flex;align-items:center;gap:6px;border-radius:8px;padding:8px 10px;font-weight:600;border:1px solid #dee2e6;background:#fff;cursor:pointer}
.k-btn.sm{padding:6px 8px;font-size:.9rem}
.detail-row td{background:#f9fbff}
.detail-wrap{display:grid;gap:6px}
.detail-item{display:flex;justify-content:space-between;gap:10px;padding:8px 10px;border:1px dashed #e0e6f5;border-radius:10px;background:#fff}
.detail-right{display:flex;gap:8px;align-items:center}
  .qty-pill{display:inline-flex;align-items:center;padding:4px 8px;border-radius:999px;background:#e7f1ff;border:1px solid #cfe2ff;color:#0a58ca;font-weight:700;font-size:.9rem}
  .b-cancelled{background:#f8d7da;border-color:#f5c2c7;color:#842029}
#recentSection .body{max-height:520px;overflow-y:auto}
/* --- user dropdown (sağ üst) --- */
.user-menu{ position:relative; }
.user-btn{
  display:inline-flex; align-items:center; gap:8px;
  background:var(--chip-bg); color:var(--chip-fg);
  border-radius:999px; padding:6px 10px; border:none; cursor:pointer; line-height:1;
}
.user-btn .avatar{
  width:26px; height:26px; border-radius:999px;
  background:#2a3b60; display:inline-flex; align-items:center; justify-content:center; font-weight:700;
}
.user-caret{ font-size:12px; opacity:.8; }
.menu{
  position:absolute; right:0; top:calc(100% + 8px);
  background:#fff; border:1px solid #e9ecef; border-radius:12px;
  min-width:160px; box-shadow:0 12px 30px rgba(0,0,0,.12);
  padding:6px; display:none; z-index:1000;
}
.menu.show{ display:block; }
.menu-item{
  width:100%; text-align:left; padding:10px 12px; border-radius:10px;
  border:none; background:transparent; cursor:pointer; font-weight:600;
}
.menu-item:hover{ background:#f6f8fb; }
</style>
</head>
<body>

<!-- TOP BAR -->
<div class="topbar">
  <div class="container">
    <div class="row">
      <div class="brand">
        <span class="logo">🍳</span>
        <span>Mutfak Paneli</span>
      </div>
      <div class="actions">
        <button id="btnRefresh" class="btn" type="button">⟳ Yenile</button>
        <div class="user-menu" id="userMenu">
          <button type="button" class="user-btn" id="userBtn">
            <span class="avatar">{{ strtoupper(mb_substr(auth('kitchen')->user()->name ?? 'U',0,1,'UTF-8')) }}</span>
            <span>{{ auth('kitchen')->user()->name ?? 'Kullanıcı' }}</span>
            <span class="user-caret">▾</span>
          </button>
          <div class="menu" id="userMenuList">
            <button type="button" class="menu-item" id="btnLogout">Çıkış</button>
          </div>
        </div>
        <form id="logoutForm" action="{{ route('kitchen.logout') }}" method="POST" class="d-none">@csrf</form>
      </div>
    </div>
  </div>
</div>

<!-- CONTENT -->
<div class="container">
  <!-- STATS -->
  <div class="stats">
    <div class="stat-card s-blue">
      <div id="statTotalTables" class="stat-value">0</div>
      <div class="stat-label">Toplam Sipariş Bekleyen Masa</div>
    </div>
    <div class="stat-card s-red">
      <div id="statPending" class="stat-value">0</div>
      <div class="stat-label">Bekleyen Sipariş</div>
    </div>
    <div class="stat-card s-yellow">
      <div id="statPreparing" class="stat-value">0</div>
      <div class="stat-label">Hazırlanan Sipariş</div>
    </div>
  </div>

  <!-- AKTİF SİPARİŞLER -->
  <div class="section" id="recentSection">
    <h5>Son Siparişler</h5>
    <div class="body">
      <table class="tbl" id="recentTable">
        <thead>
          <tr>
            <th style="width:100px">Masa</th>
            <th>Ürün(ler)</th>
            <th style="width:90px">Adet</th>
            <th style="width:140px">Durum</th>
            <th style="width:220px;text-align:right">İşlem</th>
          </tr>
        </thead>
        <tbody id="recentTbody">
          <tr><td colspan="5" class="muted">Kayıt yok.</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- TESLİM EDİLENLER -->
  <div class="section" id="doneSection" style="margin-top:12px">
    <h5>Teslim Edilen Siparişler</h5>
    <div class="body">
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:100px">Masa</th>
            <th>Ürün(ler)</th>
            <th style="width:90px">Adet</th>
            <th style="width:140px">Durum</th>
            <th style="width:220px;text-align:right">İşlem</th>
          </tr>
        </thead>
        <tbody id="doneTbody">
          <tr><td colspan="5" class="muted">Kayıt yok.</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(() => {
  const API_INDEX = "{{ route('kitchen.api.orders.index') }}";
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  // Kısa seçiciler
  const $ = (s)=>document.querySelector(s);
  const cPending   = $('#statPending');
  const cPreparing = $('#statPreparing');
  const cTotalTbl  = $('#statTotalTables');
  const recentTbody= $('#recentTbody');
  const doneTbody  = $('#doneTbody');
  const btnRefresh = $('#btnRefresh');
  const userBtn    = $('#userBtn');
  const userMenu   = $('#userMenu');
  const userMenuList = $('#userMenuList');
  const btnLogout  = $('#btnLogout');

  // Açık detayları hatırla
  const openDetails = new Set();

  // Detay satırını kapat
  const closeDetail = (id) => {
    id = Number(id);
    openDetails.delete(id);
    recentTbody.querySelector(`tr.detail-row[data-detail-for="${id}"]`)?.remove();
    doneTbody.querySelector(`tr.detail-row[data-detail-for="${id}"]`)?.remove();
  };

  // Yardımcılar
  const getJSON = async (url) => {
    const r = await fetch(url, {
      headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
      credentials:'same-origin'
    });
    if (!r.ok) throw new Error('HTTP '+r.status);
    if (!(r.headers.get('content-type')||'').includes('application/json')) throw new Error('NOT_JSON');
    return r.json();
  };

  const postJSON = async (url, body) => {
    const r = await fetch(url, {
      method:'POST',
      headers:{
        'Content-Type':'application/json',
        'X-CSRF-TOKEN': csrf,
        'Accept':'application/json',
        'X-Requested-With':'XMLHttpRequest'
      },
      credentials:'same-origin',
      body: JSON.stringify(body||{})
    });
    if (!r.ok) {
      const t = await r.text().catch(()=> '');
      console.error('POST FAIL', r.status, t);
      throw new Error('HTTP '+r.status);
    }
    return r.json().catch(()=> ({}));
  };

  // Rozet
  const badge = (s) => {
  const label = {
    pending: 'Bekliyor',
    preparing: 'Hazırlanıyor',
    ready: 'Hazırlandı',       // 👈 yeni eklendi
    delivered: 'Teslim Edildi'
  }[s] ?? s;

  const cls =
    s === 'pending' ? 'b-pending' :
    s === 'preparing' ? 'b-preparing' :
    s === 'ready' ? 'b-ready' :       // 👈 yeni renk
    s === 'delivered' ? 'b-delivered' : '';

  return `<span class="k-badge ${cls}">${label}</span>`;
};

  // Override detail renderer to show cancelled items visibly
  window.detailHtmlOverride = (o) => {
    const items = (o.items||[]).map(it => {
      const name = it.product?.name || ('Ürün #'+(it.product?.id||'-'));
      const qty  = Number(it.quantity||0);
      const cancelBadge = it.status==='cancelled' ? '<span class="k-badge b-cancelled"><i class="bi bi-x-circle"></i> İptal Edildi</span>' : '';
      const btnPrep  = it.status==='pending'   ? `<button type="button" class="k-btn sm js-iact" data-oid="${o.id}" data-iid="${it.id}" data-to="preparing">Hazırlanıyor</button>` : '';
      const btnReady = it.status==='preparing' ? `<button type="button" class="k-btn sm js-iact" data-oid="${o.id}" data-iid="${it.id}" data-to="ready">Hazırlandı</button>` : '';
      return `
        <div class="detail-item">
          <div><strong>${name}</strong></div>
          <div class="detail-right">
            <span class="qty-pill">${qty} adet</span>
            ${cancelBadge}
            ${btnPrep}
            ${btnReady}
          </div>
        </div>`;
    }).join('');
    return `
      <tr class="detail-row" data-detail-for="${o.id}">
        <td colspan="5"><div class="detail-wrap">${items || '<span class="muted">Ürün yok.</span>'}</div></td>
      </tr>`;
  };

  // Detay HTML
  const detailHtml = (o) => {
    const items = (o.items||[]).map(it=>`
      <div class="detail-item">
        <div><strong>${it.product?.name || ('Ürün #'+(it.product?.id||'-'))}</strong></div>
        <div class="detail-right">
          <span class="qty-pill">${it.quantity} adet</span>
          ${it.status==='pending'   ? `<button type="button" class="k-btn sm js-iact" data-oid="${o.id}" data-iid="${it.id}" data-to="preparing">Hazırlanıyor</button>` : ''}
          ${it.status==='preparing' ? `<button type="button" class="k-btn sm js-iact" data-oid="${o.id}" data-iid="${it.id}" data-to="ready">Hazırlandı</button>` : ''}
        </div>
      </div>
    `).join('');
    return `
      <tr class="detail-row" data-detail-for="${o.id}">
        <td colspan="5"><div class="detail-wrap">${items || '<span class="muted">Ürün yok.</span>'}</div></td>
      </tr>`;
  };

  let LAST_LIST = [];

  // Render
  const render = (data) => {
  const orders = data?.orders || [];

  // Sayaçlar
  cPending.textContent   = data?.counters?.pending   ?? 0;
  cPreparing.textContent = data?.counters?.preparing ?? 0;

  // Bekleyen masalar (pending)
  const pendingTableIds = new Set(
    orders.filter(o => o.status === 'pending').map(o => o.table?.id).filter(Boolean)
  );
  cTotalTbl.textContent = pendingTableIds.size;

  // 🔹 Aktif ve teslim edilen siparişleri ayır
  // (artık "ready" olanlar da alt tabloya geçsin)
  const active = orders.filter(o => !['ready', 'delivered'].includes(o.status));
  const done   = orders.filter(o => ['ready', 'delivered'].includes(o.status));

  // FIFO sıralama (önce oluşturulan üstte)
  const sortByDate = (a, b) => {
    const ax = (a.created_at ? Date.parse(a.created_at) : 0);
    const bx = (b.created_at ? Date.parse(b.created_at) : 0);
    if (ax !== bx) return ax - bx;
    return (Number(a.id) || 0) - (Number(b.id) || 0);
  };
  const aSorted = active.slice().sort(sortByDate);
  const dSorted = done.slice().sort(sortByDate);

  const qtySum = (o) => (o.items || []).reduce((n, it) => n + Number(it.quantity || 0), 0);

  const orderActionBtn = (o) => {
    if (o.status === 'pending')   return `<button type="button" class="k-btn sm js-oact" data-id="${o.id}" data-to="preparing">Hazırlanıyor</button>`;
    if (o.status === 'preparing') return `<button type="button" class="k-btn sm js-oact" data-id="${o.id}" data-to="ready">Hazırlandı</button>`;
    // Artık mutfakta “ready → delivered” geçişi YOK, o garsona özel
    return '';
  };

  const rowHtml = (o, withActions = true) => `
    <tr data-row="${o.id}">
      <td>${o.table?.name || ('#' + (o.table?.id || '-'))}</td>
      <td><button type="button" class="pill js-detail" data-id="${o.id}">Detay</button></td>
      <td>${qtySum(o)}</td>
      <td>${badge(o.status)}</td>
      <td style="text-align:right">
        ${withActions ? orderActionBtn(o) : ''}
        ${!withActions && o.status === 'ready' ? '<span class="muted">Hazırlandı</span>' : ''}
        ${!withActions && o.status === 'delivered' ? '<span class="muted">Teslim Edildi</span>' : ''}
      </td>
    </tr>`;

  // 🔹 Ekrana yaz
  recentTbody.innerHTML = aSorted.length
    ? aSorted.map(o => rowHtml(o, true)).join('')
    : `<tr><td colspan="5" class="muted">Kayıt yok.</td></tr>`;

  doneTbody.innerHTML = dSorted.length
    ? dSorted.map(o => rowHtml(o, false)).join('')
    : `<tr><td colspan="5" class="muted">Kayıt yok.</td></tr>`;

  LAST_LIST = orders;

  // 🔹 Detayları geri getir
  openDetails.forEach((id) => {
    const o = LAST_LIST.find(x => Number(x.id) === Number(id));
    if (!o || ['ready', 'delivered'].includes(o.status)) {
      openDetails.delete(Number(id));
      return;
    }
    const tr = recentTbody.querySelector(`tr[data-row="${id}"]`)
            || doneTbody.querySelector(`tr[data-row="${id}"]`);
    if (tr) tr.insertAdjacentHTML('afterend', (window.detailHtmlOverride||detailHtml)(o));
  });

  console.log("✅ render() updated — aktif:", aSorted.length, "hazır:", dSorted.length);
};

  // Delegasyon
  const handleTableClick = async (e)=>{
    const btn = e.target.closest('button');
    if (!btn) return;

    // Detay aç/kapa
    if (btn.classList.contains('js-detail')) {
      e.preventDefault();
      e.stopPropagation();
      const id = Number(btn.dataset.id);
      const tr = btn.closest('tr');
      const opened = tr.parentElement.querySelector(`tr.detail-row[data-detail-for="${id}"]`);
      if (opened) { opened.remove(); openDetails.delete(id); return; }
      const o = LAST_LIST.find(x=> Number(x.id) === id);
      if (o && tr) { tr.insertAdjacentHTML('afterend', (window.detailHtmlOverride||detailHtml)(o)); openDetails.add(id); }
      return;
    }

    // Sipariş üstü (tümünü değiştir)
    if (btn.classList.contains('js-oact')) {
  const oid = Number(btn.dataset.id);
  btn.disabled = true;

  // Detayı zorla kapat ki refresh sonrası kendiliğinden açılmasın
  closeDetail(oid);
  openDetails.delete(oid);

  await postJSON(`/kitchen/api/orders/${oid}/status`, { status: btn.dataset.to });
  await refresh();
  return;
}

    // Ürün (tekil) aksiyonu
    if (btn.classList.contains('js-iact')) {
      e.preventDefault();
      e.stopPropagation();
      btn.disabled = true;

      const id  = Number(btn.dataset.oid);
      const res = await postJSON(`/kitchen/api/orders/${id}/items/status`, {
        item_ids: [Number(btn.dataset.iid)],
        status: btn.dataset.to
      });

      if (res?.status === 'delivered') closeDetail(id);
      else openDetails.add(id);

      await refresh();
      return;
    }
  };

  recentTbody.addEventListener('click', handleTableClick);
  doneTbody  .addEventListener('click', handleTableClick);

  // Refresh
  const refresh = async ()=>{
    try { render(await getJSON(API_INDEX)); }
    catch(err){
      console.error('Kitchen fetch error:', err);
      recentTbody.innerHTML = `<tr><td colspan="5" class="muted">
        Veri alınamadı. Oturum süresi dolmuş olabilir; sayfayı yenileyip tekrar deneyin.
      </td></tr>`;
    }
  };

  // Menü & otomatik yenile
  btnRefresh?.addEventListener('click', refresh);
  userBtn?.addEventListener('click', (e)=>{ e.stopPropagation(); userMenuList?.classList.toggle('show'); });
  document.addEventListener('click', (e)=>{ if(!userMenu?.contains(e.target)) userMenuList?.classList.remove('show'); });
  document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') userMenuList?.classList.remove('show'); });
  btnLogout?.addEventListener('click', ()=> document.getElementById('logoutForm')?.submit() );

  let pauseUntil = 0;
  const pause = (ms)=> pauseUntil = Date.now()+ms;
  document.addEventListener('click', ()=> pause(3000), true);
  setInterval(()=>{ if(Date.now() > pauseUntil) refresh(); }, 5000);

  console.log('Kitchen panel script started. API:', API_INDEX);
  refresh();
})();
</script>
</body>
</html>
