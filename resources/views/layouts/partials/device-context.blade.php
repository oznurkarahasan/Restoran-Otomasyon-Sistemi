<script>
(function(){
  try {
    const tableToken = @json($tableToken ?? ($table->token ?? null));
    if (!tableToken) return;
    const uuidKey = 'customer_uuid_' + tableToken;
    const nameKey = 'customer_name_' + tableToken;

    // UUID v4 generator
    function genUUID(){
      if (crypto && crypto.randomUUID) return crypto.randomUUID();
      const s = [], hex = '0123456789abcdef';
      for (let i=0; i<36; i++) s[i] = hex[Math.floor(Math.random()*16)];
      s[14] = '4';
      s[19] = hex[(parseInt(s[19],16) & 0x3) | 0x8];
      s[8] = s[13] = s[18] = s[23] = '-';
      return s.join('');
    }

    // Ensure UUID exists in localStorage
    let uuid = localStorage.getItem(uuidKey);
    if (!uuid) {
      uuid = genUUID();
      localStorage.setItem(uuidKey, uuid);
    }

    // Provide helper to get headers
    function getNameWithFallback(){
      const ns = (localStorage.getItem(nameKey) || '').trim();
      if (ns) return ns;
      // fallback: eski anahtar
      try { return (localStorage.getItem('customer_name') || '').trim(); } catch(_) { return ''; }
    }

    // Set cookies so that server can read identifiers on initial requests
    try {
      const exp = new Date(Date.now() + 30*24*60*60*1000).toUTCString();
      document.cookie = 'customer_uuid=' + encodeURIComponent(uuid) + '; path=/; expires=' + exp + '; samesite=lax';
      const nm0 = getNameWithFallback();
      if (nm0) document.cookie = 'guest_name=' + encodeURIComponent(nm0) + '; path=/; expires=' + exp + '; samesite=lax';
    } catch(_) {}

    window.DeviceContext = {
      getUUID: () => uuid,
      getName: () => getNameWithFallback(),
      setName: (n) => localStorage.setItem(nameKey, (n||'').trim()),
      tableToken: tableToken,
      headers: () => {
        const h = new Headers();
        h.set('X-Device-Id', uuid);
        const nm = getNameWithFallback();
        if (nm) h.set('X-Guest-Name', nm);
        return h;
      }
    };

    // Patch fetch to inject headers automatically
    const _fetch = window.fetch;
    window.fetch = function(input, init){
      init = init || {};
      init.headers = init.headers instanceof Headers ? init.headers : new Headers(init.headers || {});
      const dc = DeviceContext.headers();
      dc.forEach((v,k)=>init.headers.set(k,v));
      return _fetch(input, init);
    };

    // Add hidden inputs to forms marked with data-device-context
    function ensureHiddenInputs(form){
      if (!form || form.__dcBound) return; form.__dcBound = true;
      const uid = document.createElement('input'); uid.type='hidden'; uid.name='customer_uuid'; uid.value=uuid; form.appendChild(uid);
      const nm = document.createElement('input'); nm.type='hidden'; nm.name='guest_name'; nm.value=getNameWithFallback(); form.appendChild(nm);
    }
    document.querySelectorAll('form[data-device-context]')
      .forEach(ensureHiddenInputs);

    // Observe DOM for dynamically added forms
    const obs = new MutationObserver((muts)=>{
      muts.forEach(m=>{
        m.addedNodes && m.addedNodes.forEach(n=>{
          if (n && n.tagName === 'FORM' && n.hasAttribute('data-device-context')) ensureHiddenInputs(n);
          if (n && n.querySelectorAll) n.querySelectorAll('form[data-device-context]').forEach(ensureHiddenInputs);
        });
      });
    });
    obs.observe(document.documentElement, {childList:true, subtree:true});
  } catch(e) { console.error('DeviceContext init error', e); }
})();
</script>
