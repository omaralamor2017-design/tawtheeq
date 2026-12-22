/*
 * Certificate template editor. Works on a <form data-editor> that holds a
 * [data-mount] element, hidden inputs named "image" and "layout", and a JSON
 * data-config with: strings, sample (field values), qr (SVG) and dir.
 *
 * Layout: { orient: "l" | "p", items: [{ type, x, y, w, ... }] }
 * x, y and w are percentages of the page, size is in points.
 */
const Tawtheeq = (() => {
  const TEXT_TYPES = ['name', 'title', 'hours', 'date', 'trainer', 'org', 'code', 'text'];
  const esc = (v) => String(v).replace(/[&<>"']/g, (c) => '&#' + c.charCodeAt(0) + ';');
  const fill = (text, data) => text.replace(/\{(name|title|hours|date|trainer|org|code)\}/g, (m, k) => data[k] ?? '');

  function itemHtml(it, data, attrs = '') {
    const box = `left:${it.x}%;top:${it.y}%;width:${it.w}%;`;
    if (it.type === 'qr') return `<div class="el" style="${box}" ${attrs}>${data.qr}</div>`;
    if (it.type === 'sign') return `<div class="el" style="${box}" ${attrs}><img src="${esc(it.img)}" alt=""></div>`;
    const text = it.type === 'text' ? fill(it.text, data) : data[it.type] ?? '';
    const style = `${box}font-size:${it.size}pt;color:${it.color};text-align:${it.align};font-weight:${it.bold ? 600 : 400};`
      + `font-family:${it.font === 'kufi' ? 'Kufi,' : ''}Plex,sans-serif`;
    return `<div class="el${it.type === 'name' ? ' fit' : ''}" style="${esc(style)}" ${attrs}><span${it.type === 'code' ? ' dir="ltr"' : ''}>${esc(text)}</span></div>`;
  }

  // Shrinks a long name until it fits its box on one line.
  function fit(root = document) {
    root.querySelectorAll('.el.fit').forEach((el) => {
      const span = el.firstElementChild;
      const full = parseFloat(el.dataset.size || el.style.fontSize);
      el.dataset.size = full;
      el.style.fontSize = full + 'pt';
      const ratio = el.getBoundingClientRect().width / span.getBoundingClientRect().width;
      if (ratio < 1) el.style.fontSize = Math.max(8, full * ratio * 0.99) + 'pt';
    });
  }

  const loadImage = (src) => new Promise((ok, no) => {
    const img = new Image();
    img.onload = () => ok(img);
    img.onerror = no;
    img.src = src;
  });
  const readFile = (file) => new Promise((ok, no) => {
    if (!/^image\/(png|jpeg|webp)$/.test(file.type)) return no(new Error('type'));
    const r = new FileReader();
    r.onload = () => ok(r.result);
    r.onerror = no;
    r.readAsDataURL(file);
  });
  function canvasOf(w, h) {
    const c = document.createElement('canvas');
    c.width = Math.max(1, Math.round(w));
    c.height = Math.max(1, Math.round(h));
    return c;
  }

  // Re-encodes in the browser, so a large design never hits PHP upload limits.
  async function loadTemplate(file) {
    const img = await loadImage(await readFile(file));
    let max = 3508; // A4 at 300 dpi
    let url;
    do {
      const k = Math.min(1, max / Math.max(img.naturalWidth, img.naturalHeight));
      const wide = img.naturalWidth >= img.naturalHeight;
      const sheet = wide ? 297 / 209.5 : 210 / 296.5;
      // Almost A4: stretch the last few pixels so no white line shows at the edge.
      const near = Math.abs(img.naturalWidth / img.naturalHeight / sheet - 1) < 0.02;
      const c = canvasOf(img.naturalWidth * k, near ? img.naturalWidth * k / sheet : img.naturalHeight * k);
      const g = c.getContext('2d');
      g.fillStyle = '#fff';
      g.fillRect(0, 0, c.width, c.height);
      g.drawImage(img, 0, 0, c.width, c.height);
      url = c.toDataURL('image/jpeg', 0.9);
      max *= 0.8;
    } while (url.length > 3e6 && max > 800);
    return { url, orient: img.naturalWidth >= img.naturalHeight ? 'l' : 'p' };
  }

  // Crops empty edges. Returns null when there is no ink.
  function trimmed(canvas) {
    const { width: w, height: h } = canvas;
    const px = canvas.getContext('2d').getImageData(0, 0, w, h).data;
    let [x0, y0, x1, y1] = [w, h, -1, -1];
    for (let y = 0; y < h; y++) {
      for (let x = 0; x < w; x++) {
        if (px[(y * w + x) * 4 + 3] > 20) {
          x0 = Math.min(x0, x); x1 = Math.max(x1, x); y0 = Math.min(y0, y); y1 = Math.max(y1, y);
        }
      }
    }
    if (x1 < 0) return null;
    const c = canvasOf(x1 - x0 + 1, y1 - y0 + 1);
    c.getContext('2d').drawImage(canvas, -x0, -y0);
    return c.toDataURL('image/png');
  }

  async function loadSignature(file, clearPaper) {
    const img = await loadImage(await readFile(file));
    const k = Math.min(1, 700 / Math.max(img.naturalWidth, img.naturalHeight));
    const c = canvasOf(img.naturalWidth * k, img.naturalHeight * k);
    const g = c.getContext('2d', { willReadFrequently: true });
    g.drawImage(img, 0, 0, c.width, c.height);
    if (clearPaper) {
      const d = g.getImageData(0, 0, c.width, c.height);
      for (let i = 0; i < d.data.length; i += 4) {
        // Light paper fades out, ink stays. Works for photos of a signed page.
        const light = Math.min(d.data[i], d.data[i + 1], d.data[i + 2]);
        d.data[i + 3] *= Math.min(1, Math.max(0, (185 - light) / 60));
      }
      g.putImageData(d, 0, 0);
    }
    return trimmed(c);
  }

  function edit(form) {
    const cfg = JSON.parse(form.dataset.config);
    const t = cfg.strings;
    const mount = form.querySelector('[data-mount]');
    const imageInput = form.elements.image;
    const layoutInput = form.elements.layout;
    let layout = layoutInput.value ? JSON.parse(layoutInput.value) : { orient: 'l', items: [] };
    let image = imageInput.value;
    let selected = -1;
    const history = [];

    const types = ['name', 'title', 'hours', 'date', 'trainer', 'org', 'code', 'qr', 'text'];
    mount.innerHTML = `
      <div class="ed-top"><label class="button file">${esc(t.ed_upload)}<input type="file" data-file="template" accept="image/png,image/jpeg,image/webp"></label>
        <small>${esc(t.ed_upload_hint)}</small></div>
      <p class="notice bad" role="alert" hidden data-error></p>
      <div class="ed-stage"><article class="certificate custom" dir="${cfg.dir}"></article></div>
      <div class="ed-panel" data-panel></div>
      <fieldset class="ed-add"><legend>${esc(t.ed_add)}</legend>
        ${types.map((k) => `<button type="button" class="plain" data-add="${k}">${esc(t['ed_' + k])}</button>`).join('')}
        <button type="button" class="plain" data-undo>${esc(t.ed_undo)}</button></fieldset>
      <fieldset class="ed-sign"><legend>${esc(t.ed_sign)}</legend>
        <div class="ed-pad"><canvas width="900" height="300" aria-label="${esc(t.ed_draw)}"></canvas>
          <div><button type="button" class="plain" data-pad="use">${esc(t.ed_pad_use)}</button><button type="button" class="link" data-pad="clear">${esc(t.ed_pad_clear)}</button></div>
          <small>${esc(t.ed_draw)}</small></div>
        <div><label class="button file plain">${esc(t.ed_sign_upload)}<input type="file" data-file="sign" accept="image/png,image/jpeg,image/webp"></label>
          <label class="tick"><input type="checkbox" checked data-clear> ${esc(t.ed_sign_clear)}</label><small>${esc(t.ed_sign_hint)}</small></div></fieldset>
      <p class="notice warn" data-noqr hidden>${esc(t.ed_no_code)}</p>`;

    const $ = (s) => mount.querySelector(s);
    const page = $('.certificate');
    const panel = $('[data-panel]');
    const error = (msg) => { $('[data-error]').hidden = !msg; $('[data-error]').textContent = msg || ''; };
    const remember = () => { history.push(JSON.stringify({ layout, image })); if (history.length > 40) history.shift(); };
    const round = (n) => Math.round(n * 100) / 100;

    function scale() {
      page.style.zoom = Math.min(1, $('.ed-stage').clientWidth / (layout.orient === 'l' ? 1122.6 : 793.8));
      fit(page);
    }
    function draw() {
      page.className = 'certificate custom ' + (layout.orient === 'p' ? 'portrait' : '');
      page.style.backgroundImage = image ? `url("${image}")` : 'none';
      page.innerHTML = layout.items.map((it, i) => itemHtml(it, { ...cfg.sample, qr: cfg.qr },
        `data-i="${i}" tabindex="0" role="button" aria-label="${esc(t['ed_' + it.type])}"`)).join('');
      page.querySelectorAll('.el').forEach((el) => el.insertAdjacentHTML('beforeend', '<i class="grip"></i>'));
      $('[data-noqr]').hidden = layout.items.some((it) => it.type === 'qr' || it.type === 'code');
      $('[data-undo]').disabled = history.length === 0;
      mark();
      scale();
    }
    function mark() {
      page.querySelectorAll('.el').forEach((el) => el.classList.toggle('on', +el.dataset.i === selected));
    }
    function drawPanel() {
      const it = layout.items[selected];
      if (!it) { panel.innerHTML = `<p>${esc(t.ed_pick)}</p>`; return; }
      const isText = TEXT_TYPES.includes(it.type);
      const opt = (v, label, now) => `<option value="${v}"${v === now ? ' selected' : ''}>${esc(label)}</option>`;
      panel.innerHTML = `<strong>${esc(t['ed_' + it.type])}</strong>`
        + (it.type === 'text' ? `<label class="wide">${esc(t.ed_content)}<input data-p="text" maxlength="300" value="${esc(it.text)}"><small dir="auto">${esc(t.ed_tokens)}</small></label>` : '')
        + (isText ? `<label>${esc(t.ed_size)}<input type="number" min="6" max="90" data-p="size" value="${it.size}"></label>
            <label>${esc(t.ed_color)}<input type="color" data-p="color" value="${it.color}"></label>
            <label>${esc(t.ed_font)}<select data-p="font">${opt('plex', 'IBM Plex Arabic', it.font)}${opt('kufi', 'Reem Kufi', it.font)}</select></label>
            <label>${esc(t.ed_align)}<select data-p="align">${opt('right', t.ed_right, it.align)}${opt('center', t.ed_center, it.align)}${opt('left', t.ed_left, it.align)}</select></label>
            <label class="tick"><input type="checkbox" data-p="bold"${it.bold ? ' checked' : ''}> ${esc(t.ed_bold)}</label>` : '')
        + `<label>${esc(t.ed_width)}<input type="number" min="3" max="100" data-p="w" value="${Math.round(it.w)}"></label>
          <button type="button" class="plain" data-middle>${esc(t.ed_middle)}</button><button type="button" class="link" data-delete>${esc(t.ed_delete)}</button>`;
    }
    function select(i) { selected = i; mark(); drawPanel(); }
    function add(it) {
      if (layout.items.length >= 40) return;
      remember();
      layout.items.push(it);
      selected = layout.items.length - 1;
      draw();
      drawPanel();
    }
    const text = (type, x, y, w, size, more = {}) => ({ type, x, y, w, size, color: '#1d2433', font: 'plex', align: 'center', bold: false, ...more });
    const make = (type) => type === 'qr' ? { type, x: 44, y: 44, w: layout.orient === 'l' ? 10 : 14 }
      : type === 'name' ? text(type, 15, 42, 70, 32, { font: 'kufi', bold: true })
        : type === 'text' ? text(type, 15, 46, 70, 14, { text: t.ed_text_default }) : text(type, 25, 46, 50, type === 'title' ? 20 : 13, { bold: type === 'title' });
    const starter = () => [make('name'), text('title', 15, 55, 70, 20, { bold: true }), text('hours', 20, 63, 60, 13), text('date', 20, 68, 60, 13),
      { type: 'qr', x: 5, y: layout.orient === 'l' ? 78 : 84, w: layout.orient === 'l' ? 10 : 14 }, text('code', 3, layout.orient === 'l' ? 93 : 95, layout.orient === 'l' ? 14 : 18, 8)];

    page.addEventListener('pointerdown', (ev) => {
      const el = ev.target.closest('.el');
      if (!el) return select(-1);
      ev.preventDefault();
      const i = +el.dataset.i;
      select(i);
      el.focus({ preventScroll: true });
      const it = layout.items[i];
      const grip = ev.target.classList.contains('grip');
      const box = page.getBoundingClientRect();
      const from = { px: ev.clientX, py: ev.clientY, ...it };
      let moved = false;
      el.setPointerCapture(ev.pointerId);
      const move = (e2) => {
        if (!moved) { remember(); moved = true; $('[data-undo]').disabled = false; }
        const dx = (e2.clientX - from.px) / box.width * 100;
        const dy = (e2.clientY - from.py) / box.height * 100;
        if (grip) {
          it.w = round(Math.min(100 - it.x, Math.max(3, from.w + dx)));
        } else {
          it.x = round(Math.min(98 - Math.min(it.w, 95), Math.max(0, from.x + dx)));
          it.x = Math.max(0, it.x);
          it.y = round(Math.min(97, Math.max(0, from.y + dy)));
          if (Math.abs(it.x + it.w / 2 - 50) < 0.8) it.x = round(50 - it.w / 2);
        }
        page.classList.toggle('centered', Math.abs(it.x + it.w / 2 - 50) < 0.05);
        Object.assign(el.style, { left: it.x + '%', top: it.y + '%', width: it.w + '%' });
        fit(page);
      };
      const up = () => { el.removeEventListener('pointermove', move); page.classList.remove('centered'); drawPanel(); };
      el.addEventListener('pointermove', move);
      el.addEventListener('pointerup', up, { once: true });
      el.addEventListener('pointercancel', up, { once: true });
    });
    page.addEventListener('focusin', (ev) => {
      const el = ev.target.closest('.el');
      if (el && +el.dataset.i !== selected) select(+el.dataset.i);
    });
    page.addEventListener('keydown', (ev) => {
      const it = layout.items[selected];
      const step = ev.shiftKey ? 2 : 0.25;
      const d = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] }[ev.key];
      if (!it || (!d && ev.key !== 'Delete')) return;
      ev.preventDefault();
      if (!d) return remove();
      if (!ev.repeat) remember();
      it.x = round(Math.min(100 - it.w, Math.max(0, it.x + d[0])));
      it.y = round(Math.min(97, Math.max(0, it.y + d[1])));
      const at = selected;
      draw();
      page.querySelector(`[data-i="${at}"]`).focus({ preventScroll: true });
    });
    function remove() { remember(); layout.items.splice(selected, 1); selected = -1; draw(); drawPanel(); }

    panel.addEventListener('focusin', (ev) => { if (ev.target.dataset.p) remember(); });
    panel.addEventListener('input', (ev) => {
      const k = ev.target.dataset.p;
      const it = layout.items[selected];
      if (!k || !it) return;
      if (k === 'bold') it.bold = ev.target.checked;
      else if (k === 'size' || k === 'w') {
        const n = +ev.target.value;
        if (!(n >= +ev.target.min && n <= +ev.target.max)) return;
        it[k] = n;
        if (k === 'w') it.x = round(Math.min(it.x, 100 - n));
      } else it[k] = ev.target.value;
      draw();
    });

    mount.addEventListener('click', (ev) => {
      const b = ev.target.closest('button');
      if (!b) return;
      if (b.dataset.add) add(make(b.dataset.add));
      else if ('delete' in b.dataset) remove();
      else if ('middle' in b.dataset) { remember(); const it = layout.items[selected]; it.x = round(50 - it.w / 2); draw(); }
      else if ('undo' in b.dataset && history.length) {
        ({ layout, image } = JSON.parse(history.pop()));
        selected = -1;
        draw();
        drawPanel();
      } else if (b.dataset.pad === 'clear') clearPad();
      else if (b.dataset.pad === 'use') {
        const url = trimmed(pad);
        if (!url) return error(t.ed_pad_empty);
        error('');
        addSignature(url);
        clearPad();
      }
    });
    function addSignature(img) { add({ type: 'sign', x: 65, y: 76, w: 18, img }); page.scrollIntoView({ block: 'nearest' }); }

    mount.addEventListener('change', async (ev) => {
      const kind = ev.target.dataset.file;
      const file = ev.target.files?.[0];
      if (!kind || !file) return;
      ev.target.value = '';
      try {
        if (kind === 'template') {
          const r = await loadTemplate(file);
          remember();
          image = r.url;
          layout.orient = r.orient;
          if (!layout.items.length) layout.items = starter();
          selected = -1;
          draw();
          drawPanel();
        } else {
          const url = await loadSignature(file, $('[data-clear]').checked);
          if (!url) throw new Error('empty');
          addSignature(url);
        }
        error('');
      } catch {
        error(t.ed_bad_image);
      }
    });

    // Signature pad
    const pad = $('.ed-pad canvas');
    const ink = pad.getContext('2d', { willReadFrequently: true });
    const clearPad = () => ink.clearRect(0, 0, pad.width, pad.height);
    let last = null;
    const at = (ev) => { const r = pad.getBoundingClientRect(); return [(ev.clientX - r.left) * pad.width / r.width, (ev.clientY - r.top) * pad.height / r.height]; };
    pad.addEventListener('pointerdown', (ev) => { ev.preventDefault(); pad.setPointerCapture(ev.pointerId); last = at(ev); });
    pad.addEventListener('pointermove', (ev) => {
      if (!last) return;
      for (const e2 of ev.getCoalescedEvents?.().length ? ev.getCoalescedEvents() : [ev]) {
        const p = at(e2);
        ink.strokeStyle = '#14234f';
        ink.lineWidth = 6;
        ink.lineCap = 'round';
        ink.beginPath();
        ink.moveTo(...last);
        ink.lineTo(...p);
        ink.stroke();
        last = p;
      }
    });
    for (const x of ['pointerup', 'pointercancel']) pad.addEventListener(x, () => { last = null; });

    form.addEventListener('submit', () => {
      imageInput.value = image;
      layoutInput.value = JSON.stringify(layout);
    });
    new ResizeObserver(scale).observe($('.ed-stage'));
    if (!layout.items.length) layout.items = starter();
    draw();
    drawPanel();
    document.fonts?.ready.then(() => fit(page));
  }

  return { edit, fit, itemHtml };
})();
