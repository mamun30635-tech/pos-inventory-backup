(function () {
  'use strict';
  var el = document.getElementById('kr-data');
  if (!el) return;
  var D;
  try { D = JSON.parse(el.textContent || '{}'); } catch (e) { return; }
  var page = Math.max(1, D.page || 1);
  var total = Math.max(1, D.total || 1);
  var scale = 1.2;
  var mode = 'single';
  var pdfDoc = null;
  var lite = false;
  try { lite = localStorage.getItem('krLite') === '1'; } catch (e) {}
  var textMode = false;
  var ocrCache = {};
  try { ocrCache[page] = D.ocr || ''; } catch (e) {}
  var fontPx = 18;
  var lineHt = 1.75;
  try {
    fontPx = parseFloat(localStorage.getItem('krFont') || '18') || 18;
    lineHt = parseFloat(localStorage.getItem('krLine') || '1.75') || 1.75;
  } catch (e) {}
  function applyType() {
    if (!leaf) return;
    leaf.style.fontSize = fontPx + 'px';
    leaf.style.lineHeight = String(lineHt);
    try { localStorage.setItem('krFont', String(fontPx)); localStorage.setItem('krLine', String(lineHt)); } catch (e) {}
  }
  var status = document.getElementById('krStatus');
  var sheet = document.getElementById('krSheet');
  var canvas = document.getElementById('krPdf');
  var canvas2 = document.getElementById('krPdf2');
  var img = document.getElementById('krScan');
  var leaf = document.getElementById('krLeaf');
  var empty = document.getElementById('krEmpty');
  var prog = document.getElementById('krProg');
  var desk = document.getElementById('krDesk');

  function say(msg) { if (status) status.textContent = msg || ''; }
  function post(fields) {
    var fd = new FormData();
    fd.append('csrf_token', D.csrf || '');
    fd.append('book_id', String(D.id));
    fd.append('ajax', '1');
    Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
    return fetch('/modules/family/library_process.php', {
      method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' }
    }).then(function (r) {
      return r.json().then(function (j) {
        if (!r.ok || !j.ok) throw new Error((j && j.error) || D.err);
        return j;
      });
    });
  }
  function pct() { return total > 0 ? Math.min(100, Math.round(page / total * 100)) : 0; }
  function paintProg() {
    if (prog) prog.textContent = page + ' / ' + total + ' — ' + pct() + '%';
    var jump = document.getElementById('krJump');
    if (jump) jump.value = String(page);
  }
  function imageFor(n) {
    var list = D.map || [];
    for (var i = 0; i < list.length; i++) if (list[i].no === n && list[i].image) return list[i].image;
    return n === D.page ? (D.image || '') : '';
  }
  function showEmpty() {
    if (canvas) canvas.hidden = true;
    if (canvas2) canvas2.hidden = true;
    if (img) img.hidden = true;
    if (leaf) leaf.hidden = true;
    if (empty) { empty.hidden = false; empty.textContent = D.err || ''; }
  }
  function renderCanvas(node, pdfPage) {
    var vp = pdfPage.getViewport({ scale: scale });
    var maxW = sheet ? sheet.clientWidth - 24 : 800;
    if (mode === 'double') maxW = Math.max(280, maxW / 2);
    if (vp.width > maxW && maxW > 0) {
      vp = pdfPage.getViewport({ scale: scale * (maxW / vp.width) });
    }
    node.width = vp.width;
    node.height = vp.height;
    node.hidden = false;
    return pdfPage.render({ canvasContext: node.getContext('2d'), viewport: vp }).promise;
  }
  function flip() {
    if (!desk || lite || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    desk.classList.remove('is-flip');
    void desk.offsetWidth;
    desk.classList.add('is-flip');
  }
  function loadOcr(n) {
    if (ocrCache[n] !== undefined) return Promise.resolve(ocrCache[n]);
    if (n === D.page && D.ocr) {
      ocrCache[n] = D.ocr;
      return Promise.resolve(D.ocr);
    }
    return post({ do: 'kitab_page_fetch', page_no: String(n) }).then(function (j) {
      ocrCache[n] = j.ocr || '';
      if (j.image) {
        var found = false;
        (D.map || []).forEach(function (m) {
          if (m.no === n) {
            m.image = j.image;
            found = true;
          }
        });
        if (!found) D.map.push({ no: n, image: j.image });
      }
      if (j.total && j.total > total) {
        total = j.total;
        paintProg();
      }
      return ocrCache[n];
    }).catch(function () { return ''; });
  }
  function showText(txt) {
    if (!txt || !leaf) return false;
    if (canvas) canvas.hidden = true;
    if (canvas2) canvas2.hidden = true;
    if (img) img.hidden = true;
    if (empty) empty.hidden = true;
    leaf.hidden = false;
    leaf.textContent = txt;
    applyType();
    var box = document.getElementById('krOcr');
    if (box) box.textContent = txt;
    return true;
  }
  function draw() {
    paintProg();
    if (empty) empty.hidden = true;
    var src = imageFor(page);
    if (textMode) {
      return loadOcr(page).then(function (txt) {
        if (showText(txt)) return;
        showEmpty();
      });
    }
    if (src && img) {
      if (canvas) canvas.hidden = true;
      if (canvas2) canvas2.hidden = true;
      if (leaf) leaf.hidden = true;
      img.hidden = false;
      img.src = src;
      return Promise.resolve();
    }
    if (D.pdf && window.pdfjsLib) {
      if (img) img.hidden = true;
      if (leaf) leaf.hidden = true;
      var open = pdfDoc ? Promise.resolve(pdfDoc) : window.pdfjsLib.getDocument({ url: D.pdf, withCredentials: true, disableAutoFetch: true }).promise.then(function (pdf) {
        pdfDoc = pdf;
        if (pdf.numPages > total) {
          total = pdf.numPages;
          post({ do: 'kitab_pages_count', page_count: String(total) }).catch(function () {});
        }
        return pdf;
      });
      return open.then(function (pdf) {
        var n = Math.min(Math.max(1, page), pdf.numPages);
        page = n;
        total = Math.max(total, pdf.numPages);
        return pdf.getPage(n).then(function (pg) { return renderCanvas(canvas, pg); }).then(function () {
          if (mode === 'double' && n < pdf.numPages) {
            return pdf.getPage(n + 1).then(function (pg2) { return renderCanvas(canvas2, pg2); });
          }
          if (canvas2) canvas2.hidden = true;
        });
      }).catch(function () { showEmpty(); });
    }
    return loadOcr(page).then(function (txt) {
      if (txt && showText(txt)) return;
      showEmpty();
    });
  }
  function go(n, push) {
    n = Math.max(1, Math.min(total, n));
    if (n === page && push) return;
    page = n;
    flip();
    history.replaceState(null, '', 'read.php?id=' + D.id + '&p=' + page);
    post({ do: 'kitab_mark', page_no: String(page), total: String(total) }).catch(function () {});
    draw();
  }
  document.getElementById('krPrev').addEventListener('click', function () { go(page - 1, true); });
  document.getElementById('krNext').addEventListener('click', function () { go(page + 1, true); });
  document.getElementById('krGo').addEventListener('click', function () {
    go(parseInt(document.getElementById('krJump').value, 10) || 1, true);
  });
  document.getElementById('krZoomIn').addEventListener('click', function () { scale = Math.min(3, scale + 0.2); draw(); });
  document.getElementById('krZoomOut').addEventListener('click', function () { scale = Math.max(0.6, scale - 0.2); draw(); });
  document.getElementById('krFit').addEventListener('click', function () { scale = 1.2; draw(); });
  document.getElementById('krFull').addEventListener('click', function () {
    var node = desk;
    if (!document.fullscreenElement && node.requestFullscreen) node.requestFullscreen();
    else if (document.exitFullscreen) document.exitFullscreen();
  });
  document.getElementById('krSingle').addEventListener('click', function () { mode = 'single'; draw(); });
  document.getElementById('krDouble').addEventListener('click', function () { mode = 'double'; draw(); });
  document.getElementById('krNight').addEventListener('click', function () { desk.classList.toggle('is-night'); });
  document.getElementById('krLite').addEventListener('click', function () {
    lite = !lite;
    try { localStorage.setItem('krLite', lite ? '1' : '0'); } catch (e) {}
    say(lite ? (D.lite || '') : '');
  });
  var tBtn = document.getElementById('krTextMode');
  if (tBtn) tBtn.addEventListener('click', function () {
    textMode = !textMode;
    tBtn.classList.toggle('on', textMode);
    say(textMode ? 'পাঠ্য মোড — স্ক্রল করে পড়ুন' : 'ছবি/PDF মোড');
    draw();
  });
  var fUp = document.getElementById('krFontUp');
  var fDn = document.getElementById('krFontDn');
  var lUp = document.getElementById('krLineUp');
  var lDn = document.getElementById('krLineDn');
  if (fUp) fUp.addEventListener('click', function () { fontPx = Math.min(28, fontPx + 1); applyType(); });
  if (fDn) fDn.addEventListener('click', function () { fontPx = Math.max(14, fontPx - 1); applyType(); });
  if (lUp) lUp.addEventListener('click', function () { lineHt = Math.min(2.4, Math.round((lineHt + 0.1) * 10) / 10); applyType(); });
  if (lDn) lDn.addEventListener('click', function () { lineHt = Math.max(1.3, Math.round((lineHt - 0.1) * 10) / 10); applyType(); });
  document.getElementById('krSideBtn').addEventListener('click', function () {
    document.getElementById('krSide').classList.toggle('is-open');
  });
  document.getElementById('krState').addEventListener('change', function (ev) {
    post({ do: 'kitab_status', status: ev.target.value, page_no: String(page), total: String(total) }).catch(function (err) { say(err.message); });
  });
  desk.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-go]');
    if (!btn) return;
    go(parseInt(btn.getAttribute('data-go'), 10) || 1, true);
  });
  var find = document.getElementById('krFind');
  find.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var q = document.getElementById('krQ').value.trim();
    var box = document.getElementById('krHits');
    box.textContent = '';
    if (!q) return;
    post({ do: 'kitab_search', q: q }).then(function (j) {
      var hits = j.hits || [];
      if (!hits.length) { say(D.err); return; }
      say('');
      hits.forEach(function (hit) {
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = hit.page + ' · ' + (hit.snippet || '');
        b.addEventListener('click', function () { go(hit.page, true); });
        box.appendChild(b);
      });
    }).catch(function (err) { say(err.message || D.err); });
  });
  document.getElementById('krNoteForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var kind = (ev.submitter && ev.submitter.value) || 'note';
    var text = document.getElementById('krNoteText').value.trim();
    var title = document.getElementById('krMarkTitle').value.trim();
    var job = kind === 'mark'
      ? post({ do: 'kitab_fold', page_no: String(page), note: text, title: title })
      : post({ do: 'kitab_note', page_no: String(page), note_text: text });
    job.then(function () { location.replace('read.php?id=' + D.id + '&p=' + page); }).catch(function (err) { say(err.message); });
  });
  document.getElementById('krHiBtn').addEventListener('click', function () {
    var quote = '';
    try { quote = String(window.getSelection ? window.getSelection() : '').trim(); } catch (e) {}
    if (!quote) quote = document.getElementById('krNoteText').value.trim();
    post({ do: 'kitab_highlight', page_no: String(page), quote: quote }).then(function () {
      location.replace('read.php?id=' + D.id + '&p=' + page);
    }).catch(function (err) { say(err.message); });
  });
  document.getElementById('krTocForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var title = ev.target.querySelector('input').value.trim();
    post({ do: 'kitab_toc', title: title, page_no: String(page) }).then(function () {
      location.replace('read.php?id=' + D.id + '&p=' + page);
    }).catch(function (err) { say(err.message); });
  });
  var sx = 0;
  if (sheet) {
    sheet.addEventListener('touchstart', function (ev) { sx = ev.changedTouches[0].clientX; }, { passive: true });
    sheet.addEventListener('touchend', function (ev) {
      var dx = ev.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 50) {
        go(dx < 0 ? page + 1 : page - 1, true);
        return;
      }
      var box = sheet.getBoundingClientRect();
      var x = ev.changedTouches[0].clientX;
      go(x > box.left + box.width / 2 ? page + 1 : page - 1, true);
    }, { passive: true });
  }
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'ArrowRight') go(page + 1, true);
    if (ev.key === 'ArrowLeft') go(page - 1, true);
  });
  if (window.pdfjsLib) {
    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  }
  function boot() { post({ do: 'kitab_mark', page_no: String(page), total: String(total) }).catch(function () {}); draw(); }
  if (document.readyState === 'complete') boot();
  else window.addEventListener('load', boot);
})();
