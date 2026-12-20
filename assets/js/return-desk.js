(function () {
  "use strict";
  if (window.__ameReturnDeskReady) return;
  window.__ameReturnDeskReady = true;

  var sales = /\/modules\/returns\//.test(location.pathname);
  var purchase = /\/modules\/purchase\/returns\//.test(location.pathname);
  if (!sales && !purchase) return;

  var nativeFetch = window.fetch.bind(window);
  function requestUrl(input) {
    if (typeof input === "string") return input;
    if (input && typeof input.url === "string") return input.url;
    return "";
  }
  function catalogQuery(url) {
    var parsed;
    try { parsed = new URL(url, location.href); } catch (err) { return null; }
    var path = parsed.pathname;
    if (path.indexOf("/modules/sales/search_product.php") !== -1) return null;
    if (/search_lookup\.php$/.test(path) && parsed.searchParams.get("kind") === "product") {
      return parsed.searchParams.get("q") || "";
    }
    return null;
  }
  function mapProduct(row) {
    var sale = Number(row.sale_price) || 0;
    var stock = Number(row.stock) || 0;
    return {
      id: row.id,
      product_id: row.id,
      sku: row.sku || "",
      code: row.sku || "",
      name: row.name || "",
      product_name: row.name || "",
      sale_price: sale,
      retail_price: sale,
      unit_price: sale,
      ask_price: sale,
      wholesale_price: Number(row.wholesale_price) || 0,
      dealer_price: Number(row.dealer_price) || 0,
      purchase_price: Number(row.purchase_price) || 0,
      stock: stock,
      remaining: stock,
      invoice_number: row.sku || String(row.id || ""),
      sale_id: "",
      search_ref: "",
      unit: row.unit || ""
    };
  }
  window.fetch = function (input, init) {
    var query = catalogQuery(requestUrl(input));
    if (query === null) return nativeFetch(input, init);
    return nativeFetch("/modules/sales/search_product.php?q=" + encodeURIComponent(query), {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
      signal: init && init.signal
    }).then(function (res) { return res.json(); }).then(function (data) {
      var rows = Array.isArray(data) ? data.map(mapProduct) : [];
      return new Response(JSON.stringify({ status: "success", rows: rows, lines: rows }), {
        status: 200,
        headers: { "Content-Type": "application/json" }
      });
    }).catch(function () {
      return new Response(JSON.stringify({ status: "success", rows: [], lines: [] }), {
        status: 200,
        headers: { "Content-Type": "application/json" }
      });
    });
  };

  function catalogRows(query) {
    return nativeFetch("/modules/sales/search_product.php?q=" + encodeURIComponent(query), {
      credentials: "same-origin",
      headers: { Accept: "application/json" }
    }).then(function (res) { return res.json(); }).then(function (data) {
      return Array.isArray(data) ? data : [];
    }).catch(function () { return []; });
  }
  function takeInput(id) {
    var el = document.getElementById(id);
    if (!el || el.dataset.ameCatalog === "1") return el && el.dataset.ameCatalog === "1" ? el : null;
    var next = el.cloneNode(true);
    next.dataset.ameCatalog = "1";
    el.parentNode.replaceChild(next, el);
    return next;
  }
  function paintRows(box, rows, itemClass, label) {
    if (!rows.length) {
      box.innerHTML = '<div class="' + itemClass + '">কোনো পণ্য পাওয়া যায়নি</div>';
    } else {
      box.innerHTML = rows.map(function (row, index) {
        return '<button type="button" class="' + itemClass + '" data-ame-i="' + index + '">' + label(row) + "</button>";
      }).join("");
    }
    box._ameRows = rows;
    box.classList.add("open");
  }
  function guardQuickQty() {
    var qty = document.getElementById("qrQty");
    if (!qty || qty.dataset.ameQtyGuard === "1") return;
    qty.dataset.ameQtyGuard = "1";
    var note = document.createElement("p");
    note.id = "ameQrNone";
    note.setAttribute("role", "alert");
    note.style.cssText = "margin:8px 0 0;color:#9a3412;font:800 14px/1.4 sans-serif;";
    (qty.parentNode || qty.form).appendChild(note);
    function emptyReturn() {
      return note.textContent !== "";
    }
    function apply() {
      if (!qty.hasAttribute("max")) return;
      var max = Number(qty.max);
      var button = document.getElementById("qrSubmitBtn");
      if (!(max > 0)) {
        qty.removeAttribute("max");
        qty.removeAttribute("min");
        qty.setCustomValidity("এই মেমো বা এই পণ্যে আর ফেরত দেওয়ার মতো কিছু নেই।");
        note.textContent = "এই মেমো বা এই পণ্যে আর ফেরত দেওয়ার মতো কিছু নেই।";
        window.setTimeout(function () {
          if (button) button.disabled = true;
        }, 0);
        return;
      }
      if (qty.min !== "0.01") qty.min = "0.01";
      if (qty.step !== "0.01") qty.step = "0.01";
      if (String(qty.max) !== String(max)) qty.max = String(max);
      qty.setCustomValidity("");
      note.textContent = "";
    }
    new MutationObserver(apply).observe(qty, { attributes: true, attributeFilter: ["max"] });
    qty.addEventListener("input", function () {
      if (emptyReturn()) {
        qty.setCustomValidity("এই মেমো বা এই পণ্যে আর ফেরত দেওয়ার মতো কিছু নেই।");
      }
    });
    var form = qty.form;
    if (form) {
      form.addEventListener("submit", function (event) {
        if (!emptyReturn()) return;
        event.preventDefault();
        event.stopPropagation();
        qty.reportValidity();
      }, true);
    }
  }
  function bindCatalog() {
    guardQuickQty();
    var prod = takeInput("prodSearch");
    var prodBox = document.getElementById("prodResults");
    if (prod && prodBox && document.getElementById("productIdInput") && prod.dataset.ameBound !== "1") {
      prod.dataset.ameBound = "1";
      var prodTimer = 0;
      prod.addEventListener("input", function () {
        window.clearTimeout(prodTimer);
        var q = prod.value.trim();
        if (!q) { prodBox.classList.remove("open"); prodBox.innerHTML = ""; return; }
        prodTimer = window.setTimeout(function () {
          catalogRows(q).then(function (rows) {
            paintRows(prodBox, rows, "mr-result-item", function (row) {
              return row.name + "<small>ID: " + row.id + " • মূল্য: ৳" + row.sale_price + " • স্টক: " + row.stock + "</small>";
            });
          });
        }, 70);
      });
      prodBox.addEventListener("click", function (event) {
        var hit = event.target.closest("[data-ame-i]");
        if (!hit || !prodBox._ameRows) return;
        var row = prodBox._ameRows[Number(hit.getAttribute("data-ame-i"))];
        if (!row) return;
        var id = document.getElementById("productIdInput");
        var name = document.getElementById("productNameInput");
        var chip = document.getElementById("prodChipText");
        var chipBox = document.getElementById("prodChip");
        var price = document.getElementById("priceInput");
        if (id) id.value = row.id;
        if (name) name.value = row.name;
        prod.value = "";
        if (chip) chip.textContent = row.name + " (স্টক: " + row.stock + ")";
        if (chipBox) chipBox.classList.add("show");
        if (price) price.value = row.sale_price;
        if (typeof window.calcTotal === "function") window.calcTotal();
        prodBox.classList.remove("open");
      });
    }

    var memo = takeInput("manualProductSearch");
    var memoBox = document.getElementById("manualResults");
    if (memo && memoBox && memo.dataset.ameBound !== "1") {
      memo.dataset.ameBound = "1";
      var memoTimer = 0;
      memo.addEventListener("input", function () {
        window.clearTimeout(memoTimer);
        var q = memo.value.trim();
        if (!q) { memoBox.classList.remove("open"); memoBox.innerHTML = ""; return; }
        memoTimer = window.setTimeout(function () {
          catalogRows(q).then(function (rows) {
            paintRows(memoBox, rows, "pc-result-item", function (row) {
              return row.name + "<small>আইডি " + row.id + " · স্টক " + row.stock + " · ৳" + row.sale_price + "</small>";
            });
          });
        }, 70);
      });
      memoBox.addEventListener("click", function (event) {
        var hit = event.target.closest("[data-ame-i]");
        if (!hit || !memoBox._ameRows) return;
        var row = memoBox._ameRows[Number(hit.getAttribute("data-ame-i"))];
        if (!row) return;
        var loaded = window.currentItems || [];
        var invoiceLine = null;
        var i;
        for (i = 0; i < loaded.length; i++) {
          if (String(loaded[i].product_id) === String(row.id)) { invoiceLine = loaded[i]; break; }
        }
        if (invoiceLine && typeof window.addItemToCart === "function") window.addItemToCart(invoiceLine);
        else if (typeof window.addManualItemToCart === "function") window.addManualItemToCart(row);
        memo.value = "";
        memoBox.classList.remove("open");
      });
    }
  }
  document.addEventListener("click", function (event) {
    var hit = event.target && event.target.closest ? event.target.closest("#registryProdResults [data-reg-prod]") : null;
    if (!hit) return;
    var box = document.getElementById("registryProdResults");
    if (!box || !box._lines) return;
    var line = box._lines[Number(hit.getAttribute("data-reg-prod"))];
    if (!line || line.search_ref) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    if (typeof window.addManualItemToCart === "function") {
      window.addManualItemToCart({
        id: line.product_id || line.id,
        name: line.product_name || line.name,
        sale_price: line.sale_price || line.retail_price || line.unit_price || 0,
        wholesale_price: line.wholesale_price || 0,
        dealer_price: line.dealer_price || 0
      });
    }
    box.classList.remove("open");
  }, true);

  var salesTabs = [
    ["ড্যাশবোর্ড", "/modules/returns/v2/dashboard.php"],
    ["দ্রুত ফেরত", "/modules/returns/v2/quick_return.php"],
    ["রেজিস্টার", "/modules/returns/v2/register.php"],
    ["ইনভয়েস", "/modules/returns/v2/create_invoice_return.php"],
    ["হাতে লেখা", "/modules/returns/v2/create_manual_return.php"],
    ["পণ্য বদল", "/modules/returns/v2/create_exchange.php"],
    ["রিপোর্ট", "/modules/returns/return_report.php"],
    ["পুরনো ইতিহাস", "/modules/returns/history.php"]
  ];
  var purchaseTabs = [
    ["ড্যাশবোর্ড", "/modules/purchase/returns/dashboard.php"],
    ["দ্রুত ফেরত", "/modules/purchase/returns/create.php?desk=quick"],
    ["রেজিস্টার", "/modules/purchase/returns/register.php"],
    ["ইনভয়েস", "/modules/purchase/returns/create.php?desk=invoice"],
    ["হাতে লেখা", "/modules/purchase/returns/create.php?desk=manual"],
    ["পণ্য বদল", "/modules/purchase/returns/create.php?desk=exchange"],
    ["রিপোর্ট", "/modules/purchase/returns/analytics.php"],
    ["ইতিহাস", "/modules/purchase/returns/register.php?desk=history"]
  ];
  var tabs = sales ? salesTabs : purchaseTabs;
  var dropSelector = ".mr-results, .pc-results, .qr-results, .sr-results, .ex-drop";

  var style = document.createElement("style");
  style.id = "ame-return-desk-style";
  style.textContent = [
    ".ame-ret-bar{display:flex;gap:8px;overflow-x:auto;overflow-y:hidden;padding:10px 2px 12px;margin:0 0 12px;position:sticky;top:0;z-index:40;background:#f4f7fb;-webkit-overflow-scrolling:touch;}",
    ".ame-ret-bar a{flex:0 0 auto;min-height:44px;display:inline-flex;align-items:center;padding:0 14px;border:2px solid #111;border-radius:8px;background:#fff;color:#111;-webkit-text-fill-color:#111;font:800 15px/1.2 sans-serif;text-decoration:none;white-space:nowrap;opacity:1;filter:none;}",
    ".ame-ret-bar a.is-on{background:#0c6b34;border-color:#064e26;color:#fff;-webkit-text-fill-color:#fff;}",
    "#ameReturnPane.is-loading{opacity:.72;}",
    "#main-content,#ameReturnPane,#ameReturnPane .mr-wrap,#ameReturnPane .mr-card,#ameReturnPane .mr-body,#ameReturnPane .mr-group,#ameReturnPane .pc-wrap,#ameReturnPane .pc-card,#ameReturnPane .ex-page,#ameReturnPane .ex-panel,#ameReturnPane .ex-field,#ameReturnPane .qr-card{overflow:visible;}",
    ".ame-ret-note{max-width:720px;margin:0 0 12px;padding:14px 16px;border:2px solid #1e3a5f;border-radius:12px;background:#fff;color:#111;-webkit-text-fill-color:#111;font:700 16px/1.5 sans-serif;}",
    "html body #ameTickerBar,html body #ameTickerBar *{background:#0b3a8f !important;color:#fff !important;-webkit-text-fill-color:#fff !important;}",
    "html body #main-content#main-content .mr-header,html body #main-content#main-content .mr-header h2,html body #main-content#main-content .pc-topbar,html body #main-content#main-content .pc-topbar h2,html body #main-content#main-content .pc-topbar p,html body #main-content#main-content .ex-panel-head,html body #main-content#main-content .ex-panel-head h1,html body #main-content#main-content .ex-panel-head p{background:#0b3a8f !important;color:#fff !important;-webkit-text-fill-color:#fff !important;}",
    "html body #ameReturnPane .mr-card,html body #ameReturnPane .pc-card,html body #ameReturnPane .ex-panel,html body #ameReturnPane .qr-card,html body #ameReturnPane .rd-kpi-box,html body #ameReturnPane .pd-kpi-box{background:#fff !important;color:#111 !important;-webkit-text-fill-color:#111 !important;border:2px solid #1e3a5f !important;}",
    "html body #ameReturnPane .mr-total-box{background:#0b1e4d !important;color:#fff !important;-webkit-text-fill-color:#fff !important;border:2px solid #0b1e4d !important;}",
    "html body #ameReturnPane .mr-total-box .amt{color:#7dd3fc !important;-webkit-text-fill-color:#7dd3fc !important;}",
    "html body #ameReturnPane input,html body #ameReturnPane select,html body #ameReturnPane textarea{background:#fff !important;color:#111 !important;-webkit-text-fill-color:#111 !important;border:2px solid #1e3a5f !important;border-radius:10px;}",
    "html body #ameReturnPane .mr-result-item,html body #ameReturnPane .pc-result-item,html body #ameReturnPane .qr-result-item,html body #ameReturnPane .sr-result-item,html body #ameReturnPane .ex-drop button{background:#fff !important;color:#111 !important;-webkit-text-fill-color:#111 !important;}",
    "html body.ame-return-desk #main-content#main-content button.mr-submit-btn,html body #main-content#main-content button.pc-btn-submit,html body #main-content#main-content #ameReturnPane button[type='submit']{background:#0c6b34 !important;color:#fff !important;-webkit-text-fill-color:#fff !important;border:2px solid #064e26 !important;}",
    ".ex-drop{display:none;background:#fff;color:#111;border:2px solid #111;border-radius:12px;max-height:240px;overflow:auto;}",
    ".ex-drop.open{display:block;}",
    ".ex-drop button{display:block;width:100%;text-align:left;padding:9px 12px;border:0;border-bottom:1px solid #e5e7eb;background:#fff;color:#111;font:700 14px/1.35 sans-serif;cursor:pointer;}",
    "@media (max-width:720px){.ame-ret-bar a{font-size:14px;padding:0 12px;}#ameReturnPane input,#ameReturnPane select,#ameReturnPane textarea{font-size:16px;}}"
  ].join("");
  document.head.appendChild(style);

  function sameDesk(path) {
    if (sales) return path.indexOf("/modules/returns/") === 0;
    return path.indexOf("/modules/purchase/returns/") === 0;
  }

  function tabFor(path) {
    var clean = String(path || "").split("#")[0];
    var i;
    for (i = 0; i < tabs.length; i++) {
      if (tabs[i][1] === clean) return tabs[i][1];
    }
    if (purchase && clean === "/modules/purchase/returns/create.php") {
      return "/modules/purchase/returns/create.php?desk=quick";
    }
    return "";
  }

  function markTabs(path) {
    var hit = tabFor(path);
    Array.prototype.forEach.call(document.querySelectorAll("#ame-ret-bar a"), function (a) {
      var on = a.getAttribute("data-href") === hit && hit !== "";
      a.classList.toggle("is-on", on);
      if (on) a.setAttribute("aria-current", "page");
      else a.removeAttribute("aria-current");
      a.style.setProperty("background", on ? "#0c6b34" : "#ffffff", "important");
      a.style.setProperty("color", on ? "#ffffff" : "#111111", "important");
      a.style.setProperty("-webkit-text-fill-color", on ? "#ffffff" : "#111111", "important");
      a.style.setProperty("opacity", "1", "important");
      a.style.setProperty("border", "2px solid " + (on ? "#064e26" : "#111111"), "important");
    });
  }

  function collectScripts(root) {
    var list = [];
    Array.prototype.forEach.call(root.querySelectorAll("script"), function (node) {
      var src = node.getAttribute("src") || "";
      if (/return-desk\.js|ame-desktop-site\.js/.test(src)) return;
      list.push({ src: src, text: node.textContent || "" });
    });
    return list;
  }

  function stripChrome(root) {
    root.querySelectorAll("script").forEach(function (node) { node.remove(); });
    root.querySelectorAll(".ame-page-nav, .ds-crumb, #ame-ret-bar").forEach(function (node) { node.remove(); });
    root.querySelectorAll(".sr-mod-tab").forEach(function (link) {
      var box = link.closest("ul, ol, nav");
      if (box) box.remove();
    });
    root.querySelectorAll(".rd-nav-card, .pd-nav-card").forEach(function (card) {
      var grid = card.parentElement;
      if (!grid) return;
      var only = Array.prototype.every.call(grid.children, function (child) {
        return child.classList && (child.classList.contains("rd-nav-card") || child.classList.contains("pd-nav-card"));
      });
      if (only) grid.remove();
      else card.remove();
    });
  }

  function runScripts(list, pageUrl, done) {
    document.querySelectorAll("script[data-ame-pane]").forEach(function (node) { node.remove(); });
    var i = 0;
    function next() {
      if (i >= list.length) {
        done();
        return;
      }
      var item = list[i++];
      var script = document.createElement("script");
      script.setAttribute("data-ame-pane", "1");
      if (item.src) {
        try { script.src = new URL(item.src, pageUrl).href; } catch (err) { next(); return; }
        script.onload = next;
        script.onerror = next;
        document.body.appendChild(script);
        return;
      }
      if (!item.text.trim()) { next(); return; }
      script.text = item.text;
      document.body.appendChild(script);
      next();
    }
    next();
  }

  function paintContrast() {
    var bar = document.getElementById("ameTickerBar");
    if (bar) {
      bar.style.setProperty("background", "#0b3a8f", "important");
      bar.style.setProperty("color", "#ffffff", "important");
      bar.style.setProperty("-webkit-text-fill-color", "#ffffff", "important");
      Array.prototype.forEach.call(bar.querySelectorAll("*"), function (node) {
        node.style.setProperty("color", "#ffffff", "important");
        node.style.setProperty("-webkit-text-fill-color", "#ffffff", "important");
      });
    }
    Array.prototype.forEach.call(document.querySelectorAll("#ameReturnPane input, #ameReturnPane select, #ameReturnPane textarea"), function (el) {
      el.style.setProperty("background", "#ffffff", "important");
      el.style.setProperty("color", "#111111", "important");
      el.style.setProperty("-webkit-text-fill-color", "#111111", "important");
      el.style.setProperty("border", "2px solid #1e3a5f", "important");
    });
    Array.prototype.forEach.call(document.querySelectorAll("#ameReturnPane .mr-card, #ameReturnPane .pc-card, #ameReturnPane .sr-card, #ameReturnPane .ex-panel, #ameReturnPane .sr-summary-card, #ameReturnPane .rd-kpi-box, #ameReturnPane .pd-kpi-box"), function (el) {
      el.style.setProperty("background", "#ffffff", "important");
      el.style.setProperty("color", "#111111", "important");
      el.style.setProperty("-webkit-text-fill-color", "#111111", "important");
      el.style.setProperty("border", "2px solid #1e3a5f", "important");
    });
    Array.prototype.forEach.call(document.querySelectorAll("#ameReturnPane .mr-header, #ameReturnPane .mr-header h2, #ameReturnPane .pc-topbar, #ameReturnPane .pc-topbar h2, #ameReturnPane .pc-topbar p, #ameReturnPane .ex-panel-head, #ameReturnPane .ex-panel-head h1, #ameReturnPane .ex-panel-head p"), function (el) {
      el.style.setProperty("background", "#0b3a8f", "important");
      el.style.setProperty("color", "#ffffff", "important");
      el.style.setProperty("-webkit-text-fill-color", "#ffffff", "important");
    });
  }

  function applyDeskMode() {
    var old = document.getElementById("ame-exchange-note");
    if (old) old.remove();
    if (!purchase) return;
    var desk = "";
    try { desk = new URL(location.href).searchParams.get("desk") || ""; } catch (err) { desk = ""; }
    if ((desk === "manual" || desk === "exchange") && typeof window.switchMode === "function") {
      try { window.switchMode("manual"); } catch (err) {}
    }
    if (desk !== "exchange") return;
    var pane = document.getElementById("ameReturnPane");
    if (!pane) return;
    var note = document.createElement("div");
    note.id = "ame-exchange-note";
    note.className = "ame-ret-note";
    note.textContent = "পণ্য বদল এই ফেরত ফর্মে একবার সেভ হয়। স্টক ও টাকা একবারই নামে — আলাদা খাতা নেই। সাপ্লায়ার ও পণ্য খুঁজে লাইন যোগ করুন।";
    pane.insertBefore(note, pane.firstChild);
  }

  function placeDrop(box) {
    if (!box.classList.contains("open")) {
      box.style.position = "";
      box.style.top = "";
      box.style.left = "";
      box.style.width = "";
      box.style.zIndex = "";
      box.style.maxHeight = "";
      return;
    }
    var field = box.parentElement;
    var input = field ? field.querySelector("input, textarea") : null;
    var rect = (input || box).getBoundingClientRect();
    var top = input ? rect.bottom + 4 : rect.top;
    var height = 240;
    if (window.innerHeight - top < 160) top = Math.max(8, rect.top - height - 4);
    box.style.position = "fixed";
    box.style.top = Math.max(8, top) + "px";
    box.style.left = Math.max(8, rect.left) + "px";
    box.style.width = Math.max(180, rect.width) + "px";
    box.style.zIndex = "4000";
    box.style.maxHeight = height + "px";
    box.style.background = "#fff";
    box.style.color = "#111";
    box.style.border = "2px solid #111";
    box.style.overflow = "auto";
    box.style.display = "block";
  }

  function watchDrops(root) {
    var obs = new MutationObserver(function () {
      root.querySelectorAll(dropSelector).forEach(placeDrop);
    });
    obs.observe(root, { subtree: true, attributes: true, attributeFilter: ["class"], childList: true });
    window.addEventListener("scroll", function () {
      root.querySelectorAll(dropSelector + ".open").forEach(placeDrop);
    }, true);
    window.addEventListener("resize", function () {
      root.querySelectorAll(dropSelector + ".open").forEach(placeDrop);
    });
  }

  function shell() {
    var main = document.getElementById("main-content");
    if (!main || document.getElementById("ame-ret-bar")) return;
    var bar = document.createElement("nav");
    bar.id = "ame-ret-bar";
    bar.className = "ame-ret-bar";
    bar.setAttribute("aria-label", sales ? "বিক্রয় ফেরত" : "ক্রয় ফেরত");
    tabs.forEach(function (tab) {
      var a = document.createElement("a");
      a.href = tab[1];
      a.setAttribute("data-href", tab[1]);
      a.textContent = tab[0];
      bar.appendChild(a);
    });
    var crumb = main.querySelector(".ds-crumb");
    if (crumb) crumb.insertAdjacentElement("afterend", bar);
    else main.insertBefore(bar, main.firstChild);
    var pane = document.createElement("div");
    pane.id = "ameReturnPane";
    bar.insertAdjacentElement("afterend", pane);
    var node = pane.nextSibling;
    while (node) {
      var next = node.nextSibling;
      pane.appendChild(node);
      node = next;
    }
    stripChrome(pane);
    pane.dataset.ready = "1";
    markTabs(location.pathname + location.search);
    watchDrops(pane);
    applyDeskMode();
    paintContrast();
    bindCatalog();
    [200, 800, 1600].forEach(function (wait) { setTimeout(function () { paintContrast(); bindCatalog(); }, wait); });
  }

  var cache = {};
  var openToken = 0;
  function open(url, push) {
    var pane = document.getElementById("ameReturnPane");
    if (!pane) return;
    var mine = ++openToken;
    markTabs(url);
    if (push) history.pushState({ ameReturn: 1 }, "", url);
    function finish(pack) {
      if (mine !== openToken) return;
      pane.innerHTML = pack.html;
      pane.classList.remove("is-loading");
      runScripts(pack.scripts, url, function () {
        if (mine !== openToken) return;
        applyDeskMode();
        paintContrast();
        bindCatalog();
        [200, 800].forEach(function (wait) { setTimeout(function () { paintContrast(); bindCatalog(); }, wait); });
      });
    }
    if (cache[url]) {
      finish(cache[url]);
      return;
    }
    pane.classList.add("is-loading");
    fetch(url, { credentials: "same-origin", headers: { Accept: "text/html" } })
      .then(function (res) {
        if (!res.ok) throw new Error("bad");
        return res.text();
      })
      .then(function (html) {
        if (mine !== openToken) return;
        var doc = new DOMParser().parseFromString(html, "text/html");
        var main = doc.querySelector("#main-content");
        if (!main) throw new Error("empty");
        var scripts = collectScripts(main);
        stripChrome(main);
        cache[url] = { html: main.innerHTML, scripts: scripts };
        finish(cache[url]);
      })
      .catch(function () {
        if (mine !== openToken) return;
        location.href = url;
      });
  }

  document.addEventListener("click", function (event) {
    var link = event.target && event.target.closest ? event.target.closest("a") : null;
    if (!link || !link.href) return;
    if (link.target === "_blank" || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.closest(dropSelector)) return;
    var url;
    try { url = new URL(link.href, location.href); } catch (err) { return; }
    if (url.origin !== location.origin || !sameDesk(url.pathname)) return;
    event.preventDefault();
    open(url.pathname + url.search, true);
  }, true);

  window.addEventListener("popstate", function () {
    open(location.pathname + location.search, false);
  });

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", shell);
  else shell();
})();
