(() => {
  const modal = document.createElement('dialog');
  modal.id = 'gr-confirm';
  modal.setAttribute('aria-labelledby','gr-question');
  modal.setAttribute('aria-describedby','gr-detail');
  modal.innerHTML = '<form method="dialog"><span>GameRent</span><h2 id="gr-question"></h2><p id="gr-detail"></p><footer><button autofocus value="no">Kembali</button><button value="yes"></button></footer></form>';
  document.body.append(modal);
  function ask(title, description, label, proceed) {
    if (!modal.showModal) {
      if (window.confirm(title)) proceed();
      return;
    }
    modal.querySelector('h2').textContent = title;
    modal.querySelector('p').textContent = description;
    modal.querySelector('[value=yes]').textContent = label;
    modal.returnValue = 'no';
    modal.onclose = () => { if (modal.returnValue === 'yes') proceed(); };
    modal.showModal();
  }
  document.addEventListener('click', e => {
    const link = e.target.closest('a[href$="/logout.php"]');
    if (!link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    ask('Keluar dari GameRent?', 'Kamu perlu masuk lagi untuk membuka akun ini.', 'Keluar', () => location.assign(link.href));
  });
  const allowed = new WeakSet();
  const busy = document.createElement('div');
  busy.id='gr-progress';
  busy.setAttribute('role','status');
  document.body.append(busy);
  let pending, timer;
  function reset() {
    if (pending) pending.removeAttribute('aria-busy');
    pending=null;
    clearTimeout(timer);
    busy.textContent='';
  }
  window.addEventListener('pageshow',reset);
  document.addEventListener('submit', e => {
    const f=e.target, path=f.action.split('/').pop();
    if (e.defaultPrevented || f.method !== 'post') return;
    if ((path==='batalkan_penyewaan.php' || f.dataset.grConfirm) && !allowed.has(f)) {
      e.preventDefault();
      ask(f.dataset.grConfirm || 'Batalkan penyewaan?', f.dataset.grConfirm ? 'Perubahan ini akan tercatat di riwayat admin. Akun nonaktif tidak dapat login.' : 'Jadwal akan dilepas. Jika kamu sudah membayar, hubungi admin terlebih dahulu.', f.dataset.grConfirm ? 'Konfirmasi' : 'Ya, batalkan', () => {
        allowed.add(f);
        try { f.requestSubmit(); } finally { allowed.delete(f); }
      });
      return;
    }
    if (!['proses_booking.php','proses_pembayaran.php','bayar_ipaymu.php','proses_verifikasi.php','proses_penyerahan.php','proses_pengembalian.php','batalkan_penyewaan.php'].includes(path)) return;
    if (pending) { e.preventDefault(); return; }
    pending=f;
    f.setAttribute('aria-busy','true');
    busy.textContent=path==='bayar_ipaymu.php'?'Menyiapkan pembayaran…':'Memproses permintaan…';
    timer=setTimeout(()=>{busy.textContent='Masih menunggu respons. Jangan kirim ulang.';},15000);
  });
})();
