(() => {
  // ---------- Menu "Sản phẩm" ----------
  const dd = document.getElementById('dd'), btn = document.getElementById('ddBtn'), menu = document.getElementById('ddMenu');
  if (dd && btn && menu) {
    const set = (open) => { menu.hidden = !open; btn.setAttribute('aria-expanded', open); dd.classList.toggle('open', open); };
    btn.addEventListener('click', (e) => { e.stopPropagation(); set(menu.hidden); });
    document.addEventListener('click', (e) => { if (!dd.contains(e.target)) set(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) { set(false); btn.focus(); } });
  }

  // ---------- Thư viện ảnh + popup ----------
  const stage = document.getElementById('stage');
  if (!stage) return;
  const main = document.getElementById('main'), bg = document.getElementById('stageBg');
  const thumbs = [...document.querySelectorAll('#strip .st')];
  const srcs = thumbs.length ? thumbs.map(t => t.dataset.src) : [main.getAttribute('src')];
  let cur = 0;

  const show = (i) => {
    cur = (i + srcs.length) % srcs.length;
    main.src = srcs[cur];
    bg.style.backgroundImage = `url('${srcs[cur]}')`;
    thumbs.forEach((t, k) => t.classList.toggle('on', k === cur));
  };
  thumbs.forEach((t, k) => t.addEventListener('click', () => show(k)));

  // Popup
  let lb, lbImg, lbCount, lastFocus;
  const build = () => {
    lb = document.createElement('div');
    lb.className = 'lb'; lb.hidden = true; lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Xem ảnh');
    lb.innerHTML = `
      <button class="lb-x" aria-label="Đóng">&times;</button>
      <button class="lb-nav prev" aria-label="Ảnh trước">&#8249;</button>
      <figure><img alt=""></figure>
      <button class="lb-nav next" aria-label="Ảnh sau">&#8250;</button>
      <div class="lb-count"></div>`;
    document.body.appendChild(lb);
    lbImg = lb.querySelector('img'); lbCount = lb.querySelector('.lb-count');
    lb.querySelector('.lb-x').onclick = close;
    lb.querySelector('.prev').onclick = (e) => { e.stopPropagation(); step(-1); };
    lb.querySelector('.next').onclick = (e) => { e.stopPropagation(); step(1); };
    lb.addEventListener('click', (e) => { if (e.target === lb || e.target.tagName === 'FIGURE') close(); });
    let x0 = null;
    lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', (e) => {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
    });
    if (srcs.length < 2) lb.classList.add('single');
  };
  const paint = () => { lbImg.src = srcs[cur]; lbCount.textContent = srcs.length > 1 ? `${cur + 1} / ${srcs.length}` : ''; };
  const step = (d) => { show(cur + d); paint(); };
  function open() {
    if (!lb) build();
    lastFocus = document.activeElement;
    paint(); lb.hidden = false; document.body.classList.add('noscroll');
    requestAnimationFrame(() => lb.classList.add('in'));
    lb.querySelector('.lb-x').focus();
  }
  function close() {
    lb.classList.remove('in'); lb.hidden = true; document.body.classList.remove('noscroll');
    if (lastFocus) lastFocus.focus();
  }
  document.addEventListener('keydown', (e) => {
    if (!lb || lb.hidden) return;
    if (e.key === 'Escape') close();
    else if (e.key === 'ArrowLeft') step(-1);
    else if (e.key === 'ArrowRight') step(1);
  });
  stage.addEventListener('click', open);
})();

// ---------- Popup mô tả ----------
(() => {
  const trigger = document.getElementById('descToggle');
  if (!trigger) return;

  let dm = null;
  let lastFocus = null;

  function build() {
    dm = document.createElement('div');
    dm.className = 'dm';
    dm.hidden = true;
    dm.setAttribute('role', 'dialog');
    dm.setAttribute('aria-modal', 'true');
    dm.setAttribute('aria-label', 'Mô tả sản phẩm');
    dm.innerHTML = `
      <div class="dm-box" id="dmBox">
        <div class="dm-head">
          <h2 id="dmTitle"></h2>
          <button class="dm-close" aria-label="Đóng">&times;</button>
        </div>
        <div class="dm-body"><p id="dmText"></p></div>
      </div>`;
    document.body.appendChild(dm);

    dm.querySelector('.dm-close').addEventListener('click', close);
    dm.addEventListener('click', (e) => { if (e.target === dm) close(); });

    // Swipe xuống để đóng trên mobile
    const box = dm.querySelector('.dm-box');
    let y0 = null;
    box.addEventListener('touchstart', (e) => { y0 = e.touches[0].clientY; }, { passive: true });
    box.addEventListener('touchend', (e) => {
      if (y0 === null) return;
      const dy = e.changedTouches[0].clientY - y0; y0 = null;
      if (dy > 60) close();
    });
  }

  function open() {
    if (!dm) build();
    dm.querySelector('#dmTitle').textContent = trigger.dataset.title;
    dm.querySelector('#dmText').textContent  = trigger.dataset.full;
    lastFocus = document.activeElement;
    dm.hidden = false;
    document.body.classList.add('noscroll');
    requestAnimationFrame(() => dm.classList.add('in'));
    dm.querySelector('.dm-close').focus();
  }

  function close() {
    dm.classList.remove('in');
    dm.hidden = true;
    document.body.classList.remove('noscroll');
    if (lastFocus) lastFocus.focus();
  }

  document.addEventListener('keydown', (e) => {
    if (!dm || dm.hidden) return;
    if (e.key === 'Escape') close();
  });

  trigger.addEventListener('click', open);
})();
