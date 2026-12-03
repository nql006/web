(() => {
  // ================= Quản lý ảnh: chọn nhiều, kéo thả, ảnh đầu = ảnh bìa =================
  const form = document.getElementById('pform');
  const list = document.getElementById('imgs');
  const pick = document.getElementById('pick');
  const drop = document.getElementById('drop');
  const fileout = document.getElementById('fileout');

  if (form && list) {
    let existing = [];
    try { existing = JSON.parse(list.dataset.existing || '[]'); } catch (_) {}
    // item: {t:'e', name, url} (ảnh đã lưu) | {t:'n', file, url} (ảnh mới chọn)
    const items = existing.map(n => ({ t: 'e', name: n, url: 'uploads/' + n }));
    let dragFrom = null;

    const move = (from, to) => {
      if (from === to || to < 0 || to >= items.length) return;
      items.splice(to, 0, items.splice(from, 1)[0]);
      render();
    };
    const btn = (txt, label, fn, cls = '') => {
      const b = document.createElement('button');
      b.type = 'button'; b.textContent = txt; b.title = label; b.setAttribute('aria-label', label);
      if (cls) b.className = cls;
      b.onclick = (e) => { e.preventDefault(); fn(); };
      return b;
    };

    function render() {
      list.innerHTML = '';
      items.forEach((it, i) => {
        const li = document.createElement('li');
        li.draggable = true;
        if (i === 0) li.classList.add('cover');
        const img = document.createElement('img'); img.src = it.url; img.alt = '';
        li.appendChild(img);
        if (i === 0) { const c = document.createElement('b'); c.textContent = 'Ảnh bìa'; li.appendChild(c); }
        const bar = document.createElement('div'); bar.className = 'ibar';
        bar.append(
          btn('‹', 'Chuyển trước', () => move(i, i - 1)),
          btn('›', 'Chuyển sau', () => move(i, i + 1)),
          ...(i > 0 ? [btn('Bìa', 'Đặt làm ảnh bìa', () => move(i, 0), 'mk')] : []),
          btn('✕', 'Xóa ảnh', () => { items.splice(i, 1); render(); }, 'rm')
        );
        li.appendChild(bar);
        li.addEventListener('dragstart', (e) => { dragFrom = i; li.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(i)); });
        li.addEventListener('dragend', () => { dragFrom = null; li.classList.remove('drag'); list.querySelectorAll('.over').forEach(x => x.classList.remove('over')); });
        li.addEventListener('dragover', (e) => { if (dragFrom === null) return; e.preventDefault(); li.classList.add('over'); });
        li.addEventListener('dragleave', () => li.classList.remove('over'));
        li.addEventListener('drop', (e) => { if (dragFrom === null) return; e.preventDefault(); move(dragFrom, i); dragFrom = null; });
        list.appendChild(li);
      });
    }

    function addFiles(files) {
      let skipped = 0;
      [...files].forEach(f => {
        if (!/^image\/(jpeg|png|webp|gif)$/.test(f.type) || f.size > 5 * 1024 * 1024) { skipped++; return; }
        items.push({ t: 'n', file: f, url: URL.createObjectURL(f) });
      });
      render();
      if (skipped) alert(skipped + ' file bị bỏ qua (chỉ nhận JPG, PNG, WEBP, GIF và tối đa 5MB/ảnh).');
    }

    pick.addEventListener('change', () => { addFiles(pick.files); pick.value = ''; });
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, (e) => { if (e.dataTransfer && [...e.dataTransfer.types].includes('Files')) { e.preventDefault(); drop.classList.add('over'); } }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, () => drop.classList.remove('over')));
    drop.addEventListener('drop', (e) => { if (e.dataTransfer && e.dataTransfer.files.length) { e.preventDefault(); addFiles(e.dataTransfer.files); } });

    form.addEventListener('submit', () => {
      // Gửi file mới theo đúng thứ tự trên màn hình + thứ tự toàn bộ ảnh
      const dt = new DataTransfer();
      items.forEach(it => { if (it.t === 'n') dt.items.add(it.file); });
      fileout.files = dt.files;
      form.querySelectorAll('input[data-gen]').forEach(x => x.remove());
      const add = (name, value) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = name; i.value = value; i.dataset.gen = '1'; form.appendChild(i); };
      add('order_sent', '1');
      items.forEach(it => add('order[]', it.t === 'e' ? 'e:' + it.name : 'n'));
    });

    render();
  }

  // ================= Kéo thả đổi thứ tự sản phẩm =================
  const table = document.getElementById('plist');
  if (table) {
    let row = null;
    const rows = () => [...table.querySelectorAll('tr[data-id]')];
    table.addEventListener('mousedown', (e) => {
      const r = e.target.closest('tr[data-id]');
      if (r) r.draggable = !!e.target.closest('.grip');
    });
    table.addEventListener('dragstart', (e) => {
      row = e.target.closest('tr[data-id]');
      if (!row || !row.draggable) { e.preventDefault(); return; }
      row.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', row.dataset.id);
    });
    table.addEventListener('dragover', (e) => {
      if (!row) return;
      const over = e.target.closest('tr[data-id]');
      if (!over || over === row || over.dataset.pin !== row.dataset.pin) return;
      e.preventDefault();
      const rect = over.getBoundingClientRect();
      over.parentNode.insertBefore(row, e.clientY < rect.top + rect.height / 2 ? over : over.nextSibling);
    });
    table.addEventListener('dragend', () => {
      if (!row) return;
      row.classList.remove('dragging'); row.draggable = false; row = null;
      const body = new URLSearchParams({ reorder: '1', csrf: table.dataset.csrf, ids: rows().map(r => r.dataset.id).join(',') });
      fetch('admin.php', { method: 'POST', body, headers: { 'X-Requested-With': 'fetch' } })
        .then(r => r.json()).then(() => toast('Đã lưu thứ tự mới'))
        .catch(() => toast('Không lưu được thứ tự, hãy tải lại trang', true));
    });
  }

  function toast(text, bad) {
    const t = document.createElement('div');
    t.className = 'toast' + (bad ? ' bad' : ''); t.textContent = text; t.setAttribute('role', 'status');
    document.body.appendChild(t);
    setTimeout(() => t.classList.add('out'), 1800);
    setTimeout(() => t.remove(), 2300);
  }
})();
