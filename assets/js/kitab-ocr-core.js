/**
 * Kitab OCR 8.19 — preprocess, language-aware Tesseract, garbage filter.
 */
(function (g) {
  'use strict';
  var VER = '8.19';
  if (g.AmeKitabOcr && g.AmeKitabOcr.ver === VER) return;

  function normLang(lang) {
    var v = String(lang || '').toLowerCase();
    if (/arab|আরব|quran|কুরআন|হাদিস|urdu|উর্দু/.test(v)) return 'ar';
    if (/english|ইংরেজ/.test(v)) return 'en';
    return 'bn';
  }

  /** Primary OCR pack — avoid mixing ara+ben on Bengali pages (causes garbage). */
  function langPlan(lang) {
    var k = normLang(lang);
    if (k === 'ar') {
      return { key: 'ar', primary: 'ara', try: ['ara', 'ara+eng'] };
    }
    if (k === 'en') {
      return { key: 'en', primary: 'eng', try: ['eng', 'eng+ben'] };
    }
    return { key: 'bn', primary: 'ben', try: ['ben', 'ben+eng'] };
  }

  function langsFromBook(lang) {
    return langPlan(lang).try[0];
  }

  function scriptCounts(text) {
    var t = String(text || '');
    return {
      bn: (t.match(/[\u0980-\u09FF]/g) || []).length,
      ar: (t.match(/[\u0600-\u06FF]/g) || []).length,
      en: (t.match(/[a-zA-Z]/g) || []).length,
      dig: (t.match(/[0-9০-৯]/g) || []).length,
      len: t.replace(/\s/g, '').length,
    };
  }

  function qualityScore(text, lang) {
    var c = scriptCounts(text);
    if (c.len < 6) return 0;
    var k = normLang(lang);
    var good = k === 'ar' ? c.ar : k === 'en' ? c.en : c.bn;
    var junk = c.len - good - c.dig;
    if (junk < 0) junk = 0;
    return good / c.len;
  }

  function isGarbageLine(line, lang) {
    var l = String(line || '').trim();
    if (!l) return true;
    if (/^(পেজ|পৃষ্ঠা|page)\s*[-–:.\d]+/i.test(l)) return false;
    if (/^[\d\s০-৯\-–—.。．·]+$/u.test(l)) return false;
    if (l.length <= 4 && /^[a-zA-Z]{1,4}$/.test(l)) return true;
    if (/^(fe|ae|be|ee|oe|no|ng|rm)\b/i.test(l) && l.length < 12) return true;
    if (l.length < 18 && qualityScore(l, lang) < 0.08) return true;
    var parts = l.split(/\s+/);
    if (parts.length >= 2 && parts.length <= 5) {
      var tinyLatin = parts.filter(function (p) { return /^[a-z]{1,2}$/i.test(p); }).length;
      var c = scriptCounts(l);
      if (tinyLatin >= 2 && c.bn < 2 && c.ar < 2) return true;
    }
    return false;
  }

  function clean(text, lang) {
    var t = String(text || '');
    t = t.replace(/\u00a0/g, ' ').replace(/\r/g, '');
    t = t.replace(/([\u0600-\u06FF])\s+([\u064B-\u065F\u0670])/g, '$1$2');
    // Combining marks must be listed in code-point order (্ U+09CD is after া–ৄ).
    t = t.replace(/([ক-হড়ঢ়য়])\s+([\u09BC\u09BE-\u09C4\u09C7\u09C8\u09CB-\u09CD\u09D7])/g, '$1$2');
    t = t.replace(/([a-zA-Z])\s+(['’])/g, '$1$2');
    var lines = t.split('\n').map(function (ln) { return ln.replace(/[ \t]+/g, ' ').trim(); });
    lines = lines.filter(function (ln) { return !isGarbageLine(ln, lang); });
    t = lines.join('\n');
    t = t.replace(/\n{3,}/g, '\n\n');
    return t.trim();
  }

  function guessPageNo(text) {
    var t = String(text || '');
    var m = t.match(/(?:^|\n)\s*(?:পৃষ্ঠা|পাতা|page|Pg\.?)\s*[:.\-]?\s*(\d{1,4})\s*(?:\n|$)/i);
    if (m) return parseInt(m[1], 10) || 0;
    m = t.match(/(?:^|\n)\s*[-–—]?\s*(\d{1,4})\s*[-–—]?\s*(?:\n|$)/);
    return m ? parseInt(m[1], 10) || 0 : 0;
  }

  function drawToCanvas(src, minW, maxW) {
    minW = minW || 1400;
    maxW = maxW || 2600;
    var c = document.createElement('canvas');
    var w = src.width || src.naturalWidth || 0;
    var h = src.height || src.naturalHeight || 0;
    if (!w || !h) return src;
    var tw = w;
    if (tw < minW) tw = minW;
    if (tw > maxW) tw = maxW;
    var th = Math.round(h * (tw / w));
    c.width = tw;
    c.height = th;
    var ctx = c.getContext('2d', { willReadFrequently: true });
    ctx.filter = 'contrast(1.12) brightness(1.03)';
    ctx.drawImage(src, 0, 0, tw, th);
    ctx.filter = 'none';
    return c;
  }

  function preprocess(source) {
    var base = drawToCanvas(source, 1500, 2600);
    var ctx = base.getContext('2d', { willReadFrequently: true });
    var img = ctx.getImageData(0, 0, base.width, base.height);
    var d = img.data;
    var i;
    var minG = 255;
    var maxG = 0;
    var gray = new Uint8Array(d.length / 4);
    for (i = 0; i < d.length; i += 4) {
      var g = Math.round(0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]);
      gray[i / 4] = g;
      if (g < minG) minG = g;
      if (g > maxG) maxG = g;
    }
    var spread = Math.max(1, maxG - minG);
    for (i = 0; i < d.length; i += 4) {
      var g2 = gray[i / 4];
      g2 = ((g2 - minG) / spread) * 255;
      g2 = g2 < 128 ? Math.max(0, g2 * 0.92) : Math.min(255, 96 + (g2 - 128) * 1.35);
      d[i] = d[i + 1] = d[i + 2] = g2;
    }
    ctx.putImageData(img, 0, 0);
    return base;
  }

  function tessOpts(T) {
    var psm = T && T.PSM ? T.PSM.AUTO : '3';
    return {
      tessedit_pageseg_mode: psm,
      preserve_interword_spaces: '1',
      user_defined_dpi: '300',
    };
  }

  function runOnce(T, image, langPack, onProg) {
    var useWorker = T.createWorker;
    if (!useWorker) {
      var opt = tessOpts(T);
      opt.logger = onProg;
      return T.recognize(image, langPack, opt);
    }
    return T.createWorker(langPack.split('+')[0], 1, { logger: onProg }).then(function (worker) {
      return worker.setParameters(tessOpts(T)).then(function () {
        return worker.recognize(image).then(function (res) {
          return worker.terminate().then(function () { return res; });
        });
      });
    });
  }

  function recognize(source, lang, onProg) {
    var T = g.Tesseract;
    if (!T) return Promise.reject(new Error('স্ক্যানার লোড হয়নি'));
    var plan = langPlan(lang);
    var img = preprocess(source);
    var logger = function (m) {
      if (m && m.status === 'recognizing text' && typeof m.progress === 'number') {
        onProg && onProg(Math.round(m.progress * 100));
      }
    };
    var chain = Promise.resolve();
    var best = '';
    var bestScore = 0;
    plan.try.forEach(function (pack, idx) {
      chain = chain.then(function () {
        if (bestScore >= 0.35) return null;
        return runOnce(T, img, pack, logger).then(function (res) {
          var raw = String((res && res.data && res.data.text) || '');
          var cl = clean(raw, lang);
          var sc = qualityScore(cl, lang);
          if (sc > bestScore) {
            bestScore = sc;
            best = cl;
          }
          return null;
        });
      });
    });
    return chain.then(function () {
      if (!best || bestScore < 0.1) {
        throw new Error('লেখা পরিষ্কার ধরা যায়নি — আলো ভালো করে, পাতা সোজা রেখে আবার স্ক্যান করুন।');
      }
      if (bestScore < 0.22) {
        best = '— স্ক্যান দুর্বল (পেস্ট/এডিট করুন) —\n' + best;
      }
      return best;
    });
  }

  g.AmeKitabOcr = {
    ver: VER,
    langsFromBook: langsFromBook,
    langPlan: langPlan,
    clean: clean,
    qualityScore: qualityScore,
    guessPageNo: guessPageNo,
    preprocess: preprocess,
    recognize: recognize,
    fileToCanvas: function (file) {
      return new Promise(function (resolve, reject) {
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function () {
          URL.revokeObjectURL(url);
          resolve(drawToCanvas(img, 1500, 2600));
        };
        img.onerror = function () {
          URL.revokeObjectURL(url);
          reject(new Error('ছবি খোলা যায়নি'));
        };
        img.src = url;
      });
    },
  };
})(window);