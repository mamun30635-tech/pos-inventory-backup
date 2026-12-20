/**
 * 10.98.1365 — পণ্য চার্জ বক্স + পপআপ স্ক্রল সর্বোচ্চ স্পিড
 * এক মালিক; জ্যামিতি ক্যাশ — CHARGE_VIEWPORT_FIX_LOCK
 */
(function () {
  "use strict";

  if (window.__ameChargeViewportFix1365) {
    return;
  }
  window.__ameChargeViewportFix1365 = true;
  window.__ameChargeViewportFix = true;
  var listScrollQuietUntil = 0;

  var ROOT = document.documentElement;
  ROOT.classList.add("ame-charge-viewport-owned");
  ROOT.classList.add("ame-charge-below-box");
  var rafPending = false;
  var floatHost = null;
  var floatHostHidden = false;
  var inited = false;
  var syncing = false;
  var productLayerSuppressed = false;
  var customerLayerSuppressed = false;
  var lastVvKey = "";
  var placeGeomKey = { product: "", customer: "" };
  var inputDebounceTimer = 0;

  var product = { home: null, marker: null };
  var customer = { home: null, marker: null };

  function viewport() {
    var vv = window.visualViewport;
    if (vv) {
      return {
        top: vv.offsetTop,
        left: vv.offsetLeft,
        width: vv.width,
        height: vv.height,
      };
    }
    return {
      top: 0,
      left: 0,
      width: window.innerWidth,
      height: window.innerHeight,
    };
  }

  function setViewportVars() {
    var vp = viewport();
    var key =
      Math.round(vp.top) + "|" + Math.round(vp.left) + "|"
      + Math.round(vp.width) + "|" + Math.round(vp.height);
    if (key === lastVvKey) {
      return vp;
    }
    lastVvKey = key;
    ROOT.style.setProperty("--ame-vv-top", Math.round(vp.top) + "px");
    ROOT.style.setProperty("--ame-vv-left", Math.round(vp.left) + "px");
    ROOT.style.setProperty("--ame-vv-width", Math.round(vp.width) + "px");
    ROOT.style.setProperty("--ame-vv-height", Math.round(vp.height) + "px");
    return vp;
  }

  /** Chrome «ডেস্কটপ সাইট» বন্ধ থাকলেও সাইট ame-phone-desktop দিতে পারে — ভিউপোর্ট দিয়ে ঠিক করি */
  function scaledPosDesktopViewport() {
    if (!window.AME_SALE_DESKTOP_SITE) {
      return false;
    }
    var meta = document.querySelector('meta[name="viewport"]');
    var content = meta ? String(meta.getAttribute("content") || "") : "";
    return /width\s*=\s*1366\b/i.test(content) || content.indexOf("width=1366") !== -1;
  }

  function usePhoneChargeLayout() {
    if (scaledPosDesktopViewport()) {
      return false;
    }
    var vp = viewport();
    if (vp.width > 0 && vp.width <= 900) {
      return true;
    }
    if (document.body && document.body.classList.contains("ame-pos-tier-phone")) {
      return true;
    }
    if (ROOT.getAttribute("data-ame-pos-tier") === "phone") {
      return true;
    }
    if (ROOT.classList.contains("ame-device-phone") || ROOT.classList.contains("ame-force-phone")) {
      return true;
    }
    return false;
  }

  function popEdgePad() {
    return usePhoneChargeLayout() ? 5 : 10;
  }

  /** সব ডিভাইস: ২×২ গ্রিড = ৪ পণ্য স্পষ্ট, অতিরিক্ত সারি ভিতরে স্ক্রল */
  function chargeVisibleRows() {
    return 2;
  }

  function chargeGridColumns() {
    return "repeat(2, minmax(0, 1fr))";
  }

  function chargeVisibleCells() {
    return chargeVisibleRows() * 2;
  }

  function chargeRowHeightPx() {
    /* ২×২ কার্ড পুরো দেখাবে — নাম+দাম সহ বাস্তব উচ্চতা (~128px) */
    return 132;
  }

  /** তালিকার মিনিমাম উচ্চতা — ভিতরে স্ক্রলের জন্য কাটা না */
  function twoRowBodyMinPx() {
    var rowH = chargeRowHeightPx();
    var rows = chargeVisibleRows();
    var gap = 10;
    var pad = 24;
    return rowH * rows + gap * Math.max(0, rows - 1) + pad;
  }

  function modalFloorHeightPx() {
    return 52 + twoRowBodyMinPx();
  }

  /* সব ডিভাইস: ভিউপোর্ট প্রায় পুরো চওড়া (ছোট প্যাড) */
  var PRODUCT_POP_MAX_WIDTH = 2400;
  var CUSTOMER_POP_MAX_WIDTH = 2400;
  var customerLayoutKey = "";
  var productLayoutKey = "";
  var vvVarsPending = false;

  function customerPopWidthPx(vp) {
    var v = vp || viewport();
    var pad = popEdgePad();
    return Math.max(260, Math.min(CUSTOMER_POP_MAX_WIDTH, Math.round(v.width - pad * 2)));
  }

  function customerPopMaxHeightPx(vp) {
    var v = vp || viewport();
    /* পণ্য চার্জ ফ্লোরের সমান বা বড় — এক সারির পাতলা বার নয় */
    var floor = modalFloorHeightPx();
    return Math.max(floor, Math.min(Math.round(v.height * 0.72), 560));
  }

  function layoutCustomerPop() {
    var vp = viewport();
    var width = customerPopWidthPx(vp);
    var maxHeight = customerPopMaxHeightPx(vp);
    var floor = modalFloorHeightPx();
    var listCap = Math.max(floor - 52, maxHeight - 56);
    setCompactVars();
    var layoutKey =
      Math.round(vp.top) + "|" + Math.round(vp.left) + "|" + Math.round(vp.width) + "|"
      + Math.round(vp.height) + "|" + width + "|" + maxHeight;
    if (layoutKey === customerLayoutKey) {
      return;
    }
    customerLayoutKey = layoutKey;

    ROOT.style.setProperty("--ame-customer-pop-left", Math.round(vp.left + vp.width / 2) + "px");
    ROOT.style.setProperty("--ame-customer-pop-top", Math.round(vp.top + vp.height / 2) + "px");
    ROOT.style.setProperty("--ame-customer-pop-width", width + "px");
    ROOT.style.setProperty("--ame-customer-pop-max", maxHeight + "px");
    ROOT.style.setProperty("--ame-customer-list-h", listCap + "px");
  }

  function setCompactVars() {
    var compact = modalFloorHeightPx();
    ROOT.style.setProperty("--ame-charge-compact-h", compact + "px");
    ROOT.style.setProperty("--ame-charge-list-h", compact - 52 + "px");
  }

  /** সব ডিভাইসে একই কমপ্যাক্ট উচ্চতা (৪ পণ্য + ভিতরে স্ক্রল) */
  function popHeightShare() {
    return 0;
  }

  /** সব ডিভাইসে ভিজিবল ভিউপোর্টের ঠিক মাঝখানে */
  function layoutPop(prefix, maxWidth) {
    var vp = viewport();
    var pad = popEdgePad();
    var width = Math.max(280, Math.min(maxWidth, vp.width - pad * 2));
    var maxHeight = modalFloorHeightPx();
    var layoutKey =
      prefix + "|" + Math.round(vp.top) + "|" + Math.round(vp.left) + "|"
      + Math.round(vp.width) + "|" + Math.round(vp.height) + "|" + width + "|" + maxHeight;
    if (prefix === "--ame-product-pop" && layoutKey === productLayoutKey) {
      return;
    }
    if (prefix === "--ame-product-pop") {
      productLayoutKey = layoutKey;
    }
    setCompactVars();
    var centerX = vp.left + vp.width / 2;
    var top = vp.top + Math.max(pad, (vp.height - maxHeight) / 2);

    ROOT.style.setProperty(prefix + "-left", Math.round(centerX) + "px");
    ROOT.style.setProperty(prefix + "-top", Math.round(top) + "px");
    ROOT.style.setProperty(prefix + "-width", Math.round(width) + "px");
    ROOT.style.setProperty(prefix + "-max", Math.round(maxHeight) + "px");
  }

  function closeProductChargePanel() {
    productLayerSuppressed = true;
    if (typeof window.closeProductSearch === "function") {
      window.closeProductSearch();
    } else {
      var box = document.getElementById("search-res");
      if (box) {
        box.replaceChildren();
      }
    }
    var input = document.getElementById("p-search");
    if (input) {
      input.value = "";
      input.setAttribute("aria-expanded", "false");
      input.removeAttribute("aria-activedescendant");
    }
    var modal = document.getElementById("ameProductSearchModal");
    if (modal) {
      modal.setAttribute("hidden", "hidden");
    }
  }

  function closeCustomerChargePanel() {
    customerLayerSuppressed = true;
    if (typeof window.ameHideCustomerSuggest === "function") {
      window.ameHideCustomerSuggest();
    }
    var list = document.getElementById("posCustomerSearchList");
    if (list) {
      list.setAttribute("hidden", "hidden");
      list.replaceChildren();
    }
    var field = document.getElementById("posCustomerInfoField");
    if (field) {
      field.setAttribute("aria-expanded", "false");
      /* নির্বাচিত ক্রেতা না থাকলে টাইপ করা টেক্সট মুছে × পরে আবার না খুলে */
      if (field.getAttribute("data-ame-customer-picked") !== "1") {
        field.value = "";
        field.classList.remove("has-customer");
      }
      try {
        field.blur();
      } catch (err) {}
    }
    if (typeof window.ameClosePosLayer === "function") {
      window.ameClosePosLayer("customer");
    }
    var cModal = document.getElementById("ameCustomerSuggestModal");
    if (cModal) {
      paintClosed(cModal);
      unmount(cModal, customer);
    }
    ROOT.classList.remove("ame-charge-customer-open");
    ROOT.classList.remove("ame-charge-customer-pending");
    ROOT.classList.remove("ame-charge-customer-scroll-active");
    if (document.body) {
      document.body.classList.remove("ame-customer-search-open");
    }
  }

  function bindChargeCloseButtons() {
    if (document.documentElement.dataset.ameChargeCloseBound === "1") {
      return;
    }
    document.documentElement.dataset.ameChargeCloseBound = "1";
    document.addEventListener(
      "pointerdown",
      function (e) {
        var btn = e.target && e.target.closest
          ? e.target.closest(
              "#ameProductSearchModal .ame-pos-modal-x, #ameCustomerSuggestModal .ame-pos-modal-x, [data-ame-close]"
            )
          : null;
        if (!btn) {
          return;
        }
        var inProduct = btn.closest("#ameProductSearchModal");
        var inCustomer = btn.closest("#ameCustomerSuggestModal");
        if (!inProduct && !inCustomer) {
          return;
        }
        var kind = btn.getAttribute("data-ame-close");
        if (!kind) {
          kind = inCustomer ? "customer" : "product";
        }
        if (kind !== "product" && kind !== "customer") {
          return;
        }
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === "function") {
          e.stopImmediatePropagation();
        }
        if (kind === "product") {
          closeProductChargePanel();
        } else {
          closeCustomerChargePanel();
        }
        scheduleImmediate();
      },
      true
    );
    document.addEventListener(
      "click",
      function (e) {
        var btn = e.target && e.target.closest
          ? e.target.closest(
              "#ameProductSearchModal .ame-pos-modal-x, #ameCustomerSuggestModal .ame-pos-modal-x, [data-ame-close]"
            )
          : null;
        if (!btn) {
          return;
        }
        if (!btn.closest("#ameProductSearchModal") && !btn.closest("#ameCustomerSuggestModal")) {
          return;
        }
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === "function") {
          e.stopImmediatePropagation();
        }
      },
      true
    );
  }

  function posDeskReady() {
    return !!(
      document.getElementById("p-search") &&
      document.getElementById("ameProductSearchModal") &&
      document.getElementById("search-res")
    );
  }

  function isPosDeskPage() {
    if (!document.body) {
      return false;
    }
    if (document.body.classList.contains("ame-pos-terminal-page")) {
      return true;
    }
    return posDeskReady();
  }

  function productHasResults() {
    var box = document.getElementById("search-res");
    return !!(box && box.childElementCount > 0);
  }

  function productQuery() {
    var input = document.getElementById("p-search");
    return input ? String(input.value || "").trim() : "";
  }

  function productTyping() {
    return productQuery().length >= 1;
  }

  function productOpen() {
    if (productLayerSuppressed) {
      return false;
    }
    /* খালি ইনপুটে পপআপ/পেন্ডিং শেল দেখাবেন না */
    if (productQuery().length < 1) {
      return false;
    }
    return productHasResults() || productTyping();
  }

  function productListScrollCapPx(modal) {
    var placed = modal ? parseInt(modal.style.maxHeight, 10) : NaN;
    if (!isNaN(placed) && placed > 0) {
      return Math.max(120, placed - 52);
    }
    var fromVar = parseInt(ROOT.style.getPropertyValue("--ame-charge-list-h"), 10);
    if (!isNaN(fromVar) && fromVar > 0) {
      return fromVar;
    }
    return Math.max(120, modalFloorHeightPx() - 52);
  }

  function ensureProductListVisible(modal) {
    var list = modal ? modal.querySelector("#search-res") : document.getElementById("search-res");
    if (!list) {
      return;
    }
    var listCap = productListScrollCapPx(modal);
    var manyOnly = list.dataset.ameChargeListReady === "1" && list.classList.contains("ame-charge-scroll-list");
    if (manyOnly) {
      if (list.dataset.ameListCap !== String(listCap)) {
        list.dataset.ameListCap = String(listCap);
        list.style.setProperty("max-height", listCap + "px", "important");
        list.style.setProperty("overflow-y", "auto", "important");
        list.style.setProperty("min-height", "0", "important");
      }
      var manyQuick = list.childElementCount > chargeVisibleCells();
      var scrollFlag = manyQuick ? "1" : "0";
      if (list.getAttribute("data-ame-scroll") !== scrollFlag) {
        list.setAttribute("data-ame-scroll", scrollFlag);
        ROOT.classList.toggle("ame-charge-scroll-active", manyQuick);
      }
      return;
    }
    var cols = chargeGridColumns();
    list.style.setProperty("display", "grid", "important");
    list.style.setProperty("grid-template-columns", cols, "important");
    list.style.setProperty("flex", "1 1 auto", "important");
    list.style.setProperty("flex-grow", "1", "important");
    list.style.setProperty("flex-shrink", "1", "important");
    list.style.setProperty("flex-basis", "0%", "important");
    list.style.setProperty("align-content", "start", "important");
    list.style.setProperty("gap", "10px", "important");
    list.style.setProperty("width", "100%", "important");
    list.style.setProperty("min-height", "0", "important");
    list.style.setProperty("max-height", listCap + "px", "important");
    list.style.setProperty("margin", "0", "important");
    list.style.setProperty("padding", "12px", "important");
    list.style.setProperty("overflow-x", "hidden", "important");
    list.style.setProperty("overflow-y", "auto", "important");
    list.style.setProperty("visibility", "visible", "important");
    list.style.setProperty("opacity", "1", "important");
    list.style.setProperty("pointer-events", "auto", "important");
    list.style.setProperty("box-sizing", "border-box", "important");
    list.style.setProperty("overscroll-behavior", "contain", "important");
    list.style.setProperty("-webkit-overflow-scrolling", "touch", "important");
    list.style.setProperty("touch-action", "pan-y", "important");
    list.classList.add("ame-charge-scroll-list");
    list.dataset.ameChargeListReady = "1";
    var many = list.childElementCount > chargeVisibleCells();
    ROOT.classList.toggle("ame-charge-scroll-active", many);
    list.setAttribute("data-ame-scroll", many ? "1" : "0");
  }

  function resetCustomerLayoutStyles(modal) {
    if (!modal) {
      return;
    }
    [
      "position",
      "left",
      "right",
      "top",
      "bottom",
      "transform",
      "margin",
      "padding",
      "width",
      "max-width",
      "min-width",
      "height",
      "min-height",
      "max-height",
      "overflow",
      "justify-content",
      "align-items",
      "flex",
      "flex-grow",
      "flex-shrink",
    ].forEach(function (key) {
      modal.style.removeProperty(key);
    });
    var list = modal.querySelector("#posCustomerSearchList");
    if (!list) {
      return;
    }
    [
      "display",
      "position",
      "left",
      "top",
      "right",
      "bottom",
      "width",
      "max-width",
      "min-width",
      "height",
      "min-height",
      "max-height",
      "margin",
      "padding",
      "flex",
      "grid-template-columns",
      "align-content",
      "justify-content",
    ].forEach(function (key) {
      list.style.removeProperty(key);
    });
  }

  function ensureCustomerModalChrome(modal) {
    if (!modal) {
      return;
    }
    var bar = modal.querySelector(":scope > .ame-pos-modal-bar") || modal.querySelector(".ame-pos-modal-bar");
    if (!bar) {
      bar = document.createElement("div");
      bar.className = "ame-pos-modal-bar";
    }
    /* হেডার সবসময় প্রথম চাইল্ড — নিচে নাম ধাক্কা দেবে না */
    if (modal.firstChild !== bar) {
      modal.insertBefore(bar, modal.firstChild);
    }
    var title = bar.querySelector("strong");
    if (!title) {
      title = document.createElement("strong");
      bar.insertBefore(title, bar.firstChild);
    }
    /* পণ্য: «পণ্য খুঁজে বের করুন» — ক্রেতাও একই সিস্টেমের শিরোনাম */
    title.textContent = "ক্রেতা খুঁজে বের করুন";
    var closeBtn = bar.querySelector(".ame-pos-modal-x");
    if (!closeBtn) {
      closeBtn = document.createElement("button");
      closeBtn.type = "button";
      closeBtn.className = "ame-pos-modal-x";
      closeBtn.setAttribute("data-ame-close", "customer");
      closeBtn.setAttribute("aria-label", "বন্ধ করুন");
      closeBtn.textContent = "×";
      bar.appendChild(closeBtn);
    }
    bar.removeAttribute("hidden");
    bar.style.setProperty("display", "flex", "important");
    bar.style.setProperty("visibility", "visible", "important");
    bar.style.setProperty("opacity", "1", "important");
    bar.style.setProperty("flex", "0 0 auto", "important");
    bar.style.setProperty("align-items", "center", "important");
    bar.style.setProperty("justify-content", "space-between", "important");
    bar.style.setProperty("gap", "10px", "important");
    bar.style.setProperty("width", "100%", "important");
    bar.style.setProperty("box-sizing", "border-box", "important");
    bar.style.setProperty("margin", "0", "important");
    bar.style.setProperty("padding", "10px 12px", "important");
    bar.style.setProperty("background", "#003f8f", "important");
    bar.style.setProperty("color", "#ffffff", "important");
    bar.style.setProperty("border-radius", "13px 13px 0 0", "important");
    bar.style.setProperty("order", "-1", "important");
    bar.style.setProperty("z-index", "2", "important");
    title.style.setProperty("color", "#ffffff", "important");
    title.style.setProperty("-webkit-text-fill-color", "#ffffff", "important");
    title.style.setProperty("font-weight", "900", "important");
    closeBtn.style.setProperty("display", "inline-flex", "important");
    closeBtn.style.setProperty("visibility", "visible", "important");
    closeBtn.style.setProperty("width", "40px", "important");
    closeBtn.style.setProperty("height", "40px", "important");
    closeBtn.style.setProperty("min-width", "40px", "important");
    closeBtn.style.setProperty("background", "#ffffff", "important");
    closeBtn.style.setProperty("color", "#003f8f", "important");
    closeBtn.style.setProperty("-webkit-text-fill-color", "#003f8f", "important");
    closeBtn.style.setProperty("pointer-events", "auto", "important");
  }

  function customerListScrollCapPx(modal) {
    var bar = modal ? modal.querySelector(".ame-pos-modal-bar") : null;
    var headerH = bar && bar.offsetHeight ? bar.offsetHeight : 52;
    var modalMax = customerPopMaxHeightPx();
    var fromVar = parseInt(ROOT.style.getPropertyValue("--ame-customer-pop-max"), 10);
    if (!isNaN(fromVar) && fromVar > 0) {
      modalMax = fromVar;
    }
    return Math.max(120, modalMax - Math.ceil(headerH));
  }

  function ensureCustomerListVisible(modal) {
    if (!modal) {
      modal = document.getElementById("ameCustomerSuggestModal");
    }
    var list = modal ? modal.querySelector("#posCustomerSearchList") : document.getElementById("posCustomerSearchList");
    if (!list || !modal) {
      return;
    }
    if (modal.dataset.ameCustChrome !== "1") {
      ensureCustomerModalChrome(modal);
      modal.dataset.ameCustChrome = "1";
    }
    var placedMax = parseInt(modal.style.maxHeight, 10);
    var listCap = !isNaN(placedMax) && placedMax > 0
      ? Math.max(100, placedMax - 52)
      : customerListScrollCapPx(modal);

    if (list.dataset.ameChargeListReady === "1") {
      list.style.setProperty("max-height", listCap + "px", "important");
      list.style.setProperty("overflow-y", "auto", "important");
      var manyCust = list.querySelectorAll("button.res-item").length > chargeVisibleCells();
      ROOT.classList.toggle("ame-charge-customer-scroll-active", manyCust);
      list.setAttribute("data-ame-scroll", manyCust ? "1" : "0");
      return;
    }

    /* পণ্যের মতো ২×২ গ্রিড */
    list.style.setProperty("display", "grid", "important");
    list.style.setProperty("grid-template-columns", chargeGridColumns(), "important");
    list.style.setProperty("flex", "1 1 auto", "important");
    list.style.setProperty("align-content", "start", "important");
    list.style.setProperty("gap", "10px", "important");
    list.style.setProperty("min-height", "0", "important");
    list.style.setProperty("max-height", listCap + "px", "important");
    list.style.setProperty("margin", "0", "important");
    list.style.setProperty("padding", "12px", "important");
    list.style.setProperty("overflow-x", "hidden", "important");
    list.style.setProperty("overflow-y", "auto", "important");
    list.style.setProperty("overscroll-behavior", "contain", "important");
    list.style.setProperty("-webkit-overflow-scrolling", "touch", "important");
    list.style.setProperty("touch-action", "pan-y", "important");
    list.style.setProperty("width", "100%", "important");
    list.style.setProperty("box-sizing", "border-box", "important");
    list.style.setProperty("order", "1", "important");
    list.classList.add("ame-charge-scroll-list");
    list.dataset.ameChargeListReady = "1";

    var scrollable = list.querySelectorAll("button.res-item").length > chargeVisibleCells();
    ROOT.classList.toggle("ame-charge-customer-scroll-active", scrollable);
    list.setAttribute("data-ame-scroll", scrollable ? "1" : "0");
  }

  function customerSuggestVisible() {
    var list = document.getElementById("posCustomerSearchList");
    if (!list || list.hasAttribute("hidden")) {
      return false;
    }
    /* অপেক্ষার খালি shell (aria-hidden) দিয়ে চার্জ লেয়ার খুলবেন না */
    if (list.querySelector("button[data-id]")) {
      return true;
    }
    var empty = list.querySelector(".pos-customer-suggest-empty:not([aria-hidden=\"true\"])");
    return !!(empty && String(empty.textContent || "").trim());
  }

  function customerChargeQuery() {
    var input = document.getElementById("posCustomerInfoField");
    if (!input) {
      return "";
    }
    var raw = String(input.value || "").trim();
    if (!raw) {
      return "";
    }
    /* নির্বাচিত ক্রেতার ফরম্যাটেড লাইন = সার্চ কোয়েরি নয় */
    if (input.getAttribute("data-ame-customer-picked") === "1") {
      return "";
    }
    return raw;
  }

  function customerTyping() {
    return customerChargeQuery().length >= 1;
  }

  function customerOpen() {
    if (customerLayerSuppressed) {
      return false;
    }
    /* শুধু আসল নাম লিস্ট (বা খালি-ফলাফল মেসেজ) — টাইপ মাত্রে কালো শেল নয় */
    return customerSuggestVisible();
  }

  /** Empty/hidden list → never leave a header-only customer modal on screen. */
  function sealCustomerPickerClosed() {
    var list = document.getElementById("posCustomerSearchList");
    var modal = document.getElementById("ameCustomerSuggestModal");
    if (customerSuggestVisible() || customerTyping()) {
      return;
    }
    if (list) {
      list.setAttribute("hidden", "hidden");
    }
    if (modal) {
      paintClosed(modal);
      unmount(modal, customer);
    }
    ROOT.classList.remove("ame-charge-customer-open");
    if (document.body) {
      document.body.classList.remove("ame-customer-search-open");
    }
  }

  function ensureFloatHost() {
    if (floatHost && floatHost.isConnected) {
      return floatHost;
    }
    floatHost = document.getElementById("ameProductChargeHost");
    if (!floatHost) {
      floatHost = document.createElement("div");
      floatHost.id = "ameProductChargeHost";
      floatHost.setAttribute("data-ame-pos-charge", "1");
      document.body.appendChild(floatHost);
    }
    return floatHost;
  }

  function productAnchorEl() {
    return (
      document.querySelector(".ame-pos-term-search")
      || document.querySelector(".ame-pos-search")
      || document.getElementById("p-search")
    );
  }

  function customerAnchorEl() {
    return (
      document.getElementById("posCustomerBox")
      || document.getElementById("posCustomerInfoField")
    );
  }

  /** বক্সের নিচে; বাম–ডান সমান; জ্যামিতি ক্যাশ (স্লো রাইট এড়ায়) */
  function placeBelowAnchor(modal, anchor, kind) {
    if (!modal || !anchor) {
      return null;
    }
    var vp = viewport();
    var rect = anchor.getBoundingClientRect();
    var gap = 6;
    var side = vp.width >= 1200 ? 24 : vp.width >= 900 ? 16 : 12;
    var top = Math.round(rect.bottom + gap);
    var width = Math.round(Math.max(240, vp.width - side * 2));
    var left = Math.round(vp.left + (vp.width - width) / 2);
    var bottomPad = Math.max(side, 10);
    var maxH = Math.max(180, Math.round(vp.top + vp.height - top - bottomPad));
    if (vp.width >= 900) {
      maxH = Math.min(maxH, Math.round(vp.height * 0.58));
    } else {
      maxH = Math.min(maxH, Math.round(vp.height * 0.5));
    }
    var listH = Math.max(120, maxH - 52);
    var cacheKind = kind === "customer" ? "customer" : "product";
    var geomKey = left + "|" + top + "|" + width + "|" + maxH + "|" + listH;
    if (placeGeomKey[cacheKind] === geomKey && modal.classList.contains("ame-charge-modal-live")) {
      return { left: left, top: top, width: width, maxH: maxH, listH: listH, cached: true };
    }
    placeGeomKey[cacheKind] = geomKey;
    ROOT.style.setProperty("--ame-product-pop-max", maxH + "px");
    ROOT.style.setProperty("--ame-customer-pop-max", maxH + "px");
    ROOT.style.setProperty("--ame-charge-list-h", listH + "px");
    ROOT.style.setProperty("--ame-customer-list-h", listH + "px");
    modal.style.setProperty("position", "fixed", "important");
    modal.style.setProperty("left", left + "px", "important");
    modal.style.setProperty("right", "auto", "important");
    modal.style.setProperty("top", top + "px", "important");
    modal.style.setProperty("bottom", "auto", "important");
    modal.style.setProperty("transform", "none", "important");
    modal.style.setProperty("width", width + "px", "important");
    modal.style.setProperty("max-width", width + "px", "important");
    modal.style.setProperty("min-width", "0", "important");
    modal.style.setProperty("max-height", maxH + "px", "important");
    modal.style.setProperty("height", "auto", "important");
    modal.style.setProperty("min-height", "0", "important");
    modal.style.setProperty("margin-left", "0", "important");
    modal.style.setProperty("margin-right", "0", "important");
    modal.style.setProperty("box-sizing", "border-box", "important");
    return { left: left, top: top, width: width, maxH: maxH, listH: listH, cached: false };
  }

  function positionFloatHost() {
    if (floatHostHidden && floatHost) {
      return floatHost;
    }
    var host = ensureFloatHost();
    host.style.setProperty("display", "none", "important");
    host.style.setProperty("pointer-events", "none", "important");
    host.style.setProperty("background", "transparent", "important");
    floatHostHidden = true;
    return host;
  }

  function bindChargeHostBackdrop() {
    var host = ensureFloatHost();
    if (!host || host.dataset.ameBackdropBound === "1") {
      return;
    }
    host.dataset.ameBackdropBound = "1";
    host.addEventListener(
      "click",
      function (e) {
        if (e.target !== host) {
          return;
        }
        if (customerOpen()) {
          closeCustomerChargePanel();
          schedule();
        }
      },
      true
    );
  }

  function rememberHome(modal, selector) {
    if (!modal) {
      return null;
    }
    return document.querySelector(selector) || modal.parentElement;
  }

  function mount(modal, state, host) {
    if (!modal || !host) {
      return;
    }
    if (!state.home) {
      state.home = modal.parentElement;
    }
    if (!state.marker && state.home) {
      state.marker = document.createComment("ame-charge-anchor");
      state.home.insertBefore(state.marker, modal);
    }
    if (modal.parentElement !== host) {
      host.appendChild(modal);
    }
  }

  function unmount(modal, state) {
    if (!modal || !state.marker || !state.home) {
      return;
    }
    if (modal.parentElement !== state.home) {
      state.home.insertBefore(modal, state.marker);
    }
  }

  function paintShellOnce(modal) {
    if (modal.dataset.ameChargeShell === "1") {
      modal.removeAttribute("hidden");
      modal.classList.add("ame-charge-modal-live");
      return;
    }
    modal.classList.add("ame-charge-modal-live");
    modal.removeAttribute("hidden");
    modal.style.setProperty("display", "flex", "important");
    modal.style.setProperty("flex-direction", "column", "important");
    modal.style.setProperty("align-items", "stretch", "important");
    modal.style.setProperty("justify-content", "flex-start", "important");
    modal.style.setProperty("z-index", "5000050", "important");
    modal.style.setProperty("visibility", "visible", "important");
    modal.style.setProperty("opacity", "1", "important");
    modal.style.setProperty("pointer-events", "auto", "important");
    modal.style.setProperty("overflow", "hidden", "important");
    modal.style.setProperty("margin", "0", "important");
    modal.style.setProperty("padding", "0", "important");
    modal.style.setProperty("box-sizing", "border-box", "important");
    modal.dataset.ameChargeShell = "1";
  }

  function paintOpen(modal, prefix) {
    if (!modal) {
      return;
    }
    if (prefix === "--ame-customer-pop" && !customerSuggestVisible() && !customerTyping()) {
      return;
    }
    paintShellOnce(modal);
    if (prefix === "--ame-product-pop") {
      placeBelowAnchor(modal, productAnchorEl(), "product");
      ensureProductListVisible(modal);
      return;
    }
    if (prefix === "--ame-customer-pop") {
      ensureCustomerModalChrome(modal);
      placeBelowAnchor(modal, customerAnchorEl(), "customer");
      ensureCustomerListVisible(modal);
    }
  }

  function paintClosed(modal) {
    if (!modal) {
      return;
    }
    modal.setAttribute("hidden", "hidden");
    modal.classList.remove("ame-charge-modal-live");
    delete modal.dataset.ameChargeShell;
    var list = modal.querySelector("#search-res, #posCustomerSearchList");
    if (list) {
      delete list.dataset.ameChargeListReady;
    }
    [
      "display",
      "flex-direction",
      "position",
      "left",
      "top",
      "transform",
      "width",
      "max-width",
      "max-height",
      "z-index",
      "visibility",
      "opacity",
      "pointer-events",
    ].forEach(function (key) {
      modal.style.removeProperty(key);
    });
  }

  function setOverlay(open) {
    var overlay = document.getElementById("amePosOverlay");
    if (!overlay) {
      return;
    }
    if (open) {
      overlay.setAttribute("hidden", "hidden");
      return;
    }
    if (typeof window.ameSyncPosOverlay === "function") {
      window.ameSyncPosOverlay();
    }
  }

  var listRefreshPending = false;

  function refreshListBodiesOnly() {
    if (!isPosDeskPage()) {
      return;
    }
    var cModal = document.getElementById("ameCustomerSuggestModal");
    if (customerOpen() && cModal) {
      ensureCustomerListVisible(cModal);
    }
    var pModal = document.getElementById("ameProductSearchModal");
    if (productOpen() && pModal) {
      ensureProductListVisible(pModal);
    }
  }

  function scheduleListRefresh() {
    if (listRefreshPending) {
      return;
    }
    listRefreshPending = true;
    if (typeof requestAnimationFrame === "function") {
      requestAnimationFrame(function () {
        listRefreshPending = false;
        refreshListBodiesOnly();
      });
    } else {
      listRefreshPending = false;
      refreshListBodiesOnly();
    }
  }

  function sync() {
    rafPending = false;
    if (!isPosDeskPage()) {
      return;
    }
    syncing = true;

    setViewportVars();
    /* below-box: layoutPop/layoutCustomerPop (সেন্টার) স্কিপ — অপ্রয়োজনীয় রাইট */

    var pOn = productOpen();
    var cOn = customerOpen();
    var pModal = document.getElementById("ameProductSearchModal");
    var cModal = document.getElementById("ameCustomerSuggestModal");

    ROOT.classList.toggle("ame-charge-product-open", pOn);
    ROOT.classList.toggle("ame-charge-customer-open", cOn);
    ROOT.classList.toggle("ame-charge-product-pending", productTyping() && !productHasResults());
    ROOT.classList.toggle("ame-charge-customer-pending", customerTyping() && !customerSuggestVisible());
    ROOT.classList.toggle("ame-charge-native-mobile", usePhoneChargeLayout() && (pOn || cOn));
    ROOT.classList.toggle("ame-charge-scaled-desktop", scaledPosDesktopViewport() && pOn);
    if (document.body) {
      document.body.classList.toggle("ame-product-search-open", pOn);
      document.body.classList.toggle("ame-customer-search-open", cOn);
    }

    positionFloatHost();

    if (pOn) {
      paintOpen(pModal, "--ame-product-pop");
    } else {
      productLayoutKey = "";
      placeGeomKey.product = "";
      var searchRes = document.getElementById("search-res");
      if (searchRes) {
        delete searchRes.dataset.ameChargeListReady;
      }
      paintClosed(pModal);
    }

    if (cOn) {
      paintOpen(cModal, "--ame-customer-pop");
    } else {
      placeGeomKey.customer = "";
      paintClosed(cModal);
      ROOT.classList.remove("ame-charge-customer-scroll-active");
    }

    setOverlay(pOn || cOn);
    sealCustomerPickerClosed();
    syncing = false;
  }

  function scheduleViewportVarsOnly() {
    if (vvVarsPending || Date.now() < listScrollQuietUntil) {
      return;
    }
    vvVarsPending = true;
    if (typeof requestAnimationFrame === "function") {
      requestAnimationFrame(function () {
        vvVarsPending = false;
        if (Date.now() < listScrollQuietUntil) {
          return;
        }
        setViewportVars();
        if (productOpen()) {
          placeBelowAnchor(document.getElementById("ameProductSearchModal"), productAnchorEl(), "product");
        }
        if (customerOpen()) {
          placeBelowAnchor(document.getElementById("ameCustomerSuggestModal"), customerAnchorEl(), "customer");
        }
      });
    } else {
      vvVarsPending = false;
      setViewportVars();
    }
  }

  function onVisualViewportScroll() {
    if (productOpen() || customerOpen()) {
      scheduleViewportVarsOnly();
      return;
    }
    schedule();
  }

  function schedule() {
    if (rafPending) {
      return;
    }
    if (Date.now() < listScrollQuietUntil) {
      return;
    }
    rafPending = true;
    if (typeof requestAnimationFrame === "function") {
      requestAnimationFrame(function () {
        if (Date.now() < listScrollQuietUntil) {
          rafPending = false;
          return;
        }
        sync();
      });
    } else if (Date.now() < listScrollQuietUntil) {
      rafPending = false;
    } else {
      sync();
    }
  }

  function scheduleImmediate() {
    rafPending = false;
    sync();
  }

  window.__ameChargeViewportSync = scheduleImmediate;
  window.__ameChargeViewportListSync = scheduleListRefresh;

  function observe(el) {
    if (!el || typeof MutationObserver !== "function") {
      return;
    }
    new MutationObserver(function (mutations) {
      if (syncing) {
        return;
      }
      var hiddenChange = false;
      var childChange = false;
      mutations.forEach(function (mutation) {
        if (mutation.type === "attributes" && mutation.attributeName === "hidden") {
          hiddenChange = true;
        }
        if (mutation.type === "childList") {
          childChange = true;
        }
      });
      if (hiddenChange) {
        schedule();
        return;
      }
      if (childChange) {
        scheduleListRefresh();
      }
    }).observe(el, {
      childList: true,
      attributes: true,
      attributeFilter: ["hidden"],
    });
  }

  function scheduleInputDebounced() {
    if (inputDebounceTimer) {
      clearTimeout(inputDebounceTimer);
    }
    inputDebounceTimer = setTimeout(function () {
      inputDebounceTimer = 0;
      schedule();
    }, 48);
  }

  function bindInput(id) {
    var el = document.getElementById(id);
    if (!el) {
      return;
    }
    el.addEventListener("input", function () {
      if (id === "p-search") {
        productLayerSuppressed = false;
        /* টাইপের সময় জ্যামিতি/ক্লাস রিফ্রেশ বন্ধ — অক্ষর আগে উঠবে */
        listScrollQuietUntil = Date.now() + 280;
        if (!String(el.value || "").trim()) {
          listScrollQuietUntil = 0;
          scheduleInputDebounced();
        }
        return;
      }
      if (id === "posCustomerInfoField") {
        customerLayerSuppressed = false;
      }
      scheduleInputDebounced();
    });
    el.addEventListener("focus", function () {
      if (id === "p-search") {
        productLayerSuppressed = false;
        if (!String(el.value || "").trim()) {
          return;
        }
      }
      schedule();
    });
    el.addEventListener("blur", function () {
      setTimeout(schedule, 48);
    });
  }

  function bindFastProductListScroll() {
    var list = document.getElementById("search-res");
    if (!list || list.dataset.ameFastScroll === "1") {
      return;
    }
    list.dataset.ameFastScroll = "1";
    list.addEventListener(
      "scroll",
      function () {
        listScrollQuietUntil = Date.now() + 320;
      },
      { passive: true }
    );
    list.addEventListener(
      "touchstart",
      function () {
        listScrollQuietUntil = Date.now() + 360;
      },
      { passive: true }
    );
    list.addEventListener(
      "touchmove",
      function () {
        listScrollQuietUntil = Date.now() + 360;
      },
      { passive: true }
    );
  }

  function chargeFixReady() {
    return posDeskReady() || !!(
      document.getElementById("ameCustomerSuggestModal")
      && document.getElementById("posCustomerSearchList")
      && (document.getElementById("posCustomerInfoField") || document.getElementById("posCustomerBox"))
    );
  }

  function wire() {
    if (inited || !chargeFixReady()) {
      return false;
    }
    inited = true;

    product.home = rememberHome(document.getElementById("ameProductSearchModal"), ".ame-pos-search");
    customer.home = rememberHome(document.getElementById("ameCustomerSuggestModal"), "#posCustomerBox");

    observe(document.getElementById("search-res"));
    observe(document.getElementById("posCustomerSearchList"));
    bindInput("p-search");
    bindInput("posCustomerInfoField");
    bindFastProductListScroll();
    bindChargeCloseButtons();
    document.querySelectorAll('input[name="cus_type_toolbar"]').forEach(function (radio) {
      radio.addEventListener("change", function () {
        if (radio.value === "Registered" || radio.value === "Retail") {
          scheduleImmediate();
        }
      });
    });
    ensureFloatHost();
    bindChargeHostBackdrop();

    window.addEventListener("resize", schedule, { passive: true });
    window.addEventListener("orientationchange", schedule, { passive: true });
    if (window.visualViewport) {
      window.visualViewport.addEventListener("resize", schedule, { passive: true });
      window.visualViewport.addEventListener("scroll", onVisualViewportScroll, { passive: true });
    }

    schedule();
    return true;
  }

  function init() {
    if (!isPosDeskPage()) {
      return;
    }
    wire();
  }

  function bootRetries() {
    init();
    if (!inited) {
      setTimeout(init, 100);
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bootRetries);
  } else {
    bootRetries();
  }
  window.addEventListener("load", function () {
    init();
    schedule();
  });
})();