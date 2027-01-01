/**
 * 10.98.1364 — মোবাইল Chrome «ডেস্কটপ সাইট» বন্ধ থাকলেও
 * বিক্রয় মডিউলের বর্তমান প্রভাব (ame-phone-desktop) রাখে।
 * viewport meta বদলায় না — শুধু এই কাজ।
 */
(function () {
  "use strict";
  if (window.__ameDesktopSite1364) {
    return;
  }
  window.__ameDesktopSite1364 = true;

  function isSalesPath() {
    var path = String(location.pathname || "").toLowerCase();
    return path.indexOf("/modules/sales/") !== -1;
  }

  function isSalesDesk() {
    return !!(document.body && document.body.classList.contains("ame-pos-terminal-page"));
  }

  function keepSalesEffects() {
    if (!isSalesPath() && !isSalesDesk()) {
      return;
    }
    document.documentElement.classList.add("ame-phone-desktop");
  }

  window.ameApplySaleDesktopViewport = function () {
    keepSalesEffects();
  };

  window.ameApplyDeviceClass = function () {
    keepSalesEffects();
  };

  if (isSalesPath()) {
    document.documentElement.classList.add("ame-phone-desktop");
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", keepSalesEffects);
  } else {
    keepSalesEffects();
  }
})();

(function () {
  "use strict";
  if (window.__ameMemoInk1398) return;
  window.__ameMemoInk1398 = true;
  var style = document.createElement("style");
  style.id = "ameMemoInk";
  function paint() {
    if (!document.head) return;
    if (document.head.lastElementChild !== style) {
      document.head.appendChild(style);
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", paint);
  } else {
    paint();
  }
  window.addEventListener("load", paint);
  var watch = new MutationObserver(paint);
  function watchHead() {
    if (!document.head) return;
    watch.observe(document.head, { childList: true });
    paint();
  }
  if (document.head) watchHead();
  else document.addEventListener("DOMContentLoaded", watchHead);
  style.textContent = [
    "html body #memo-container, html body .memo-wrapper, html body .invoice-box, html body #spayMemo, html body .spay-memo, html body .tm-card, html body #ame-memo-capture-clone { color:#000 !important; background:#fff !important; }",
    "html body #memo-container *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .memo-wrapper *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .invoice-box *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body #spayMemo *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .spay-memo *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .tm-card *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body #ame-memo-capture-clone *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas) { color:#000 !important; -webkit-text-fill-color:#000 !important; }",
    "html body #memo-container td:last-child:not(#ameInkA):not(#ameInkB), html body .memo-wrapper td:last-child:not(#ameInkA):not(#ameInkB), html body .invoice-box td:last-child:not(#ameInkA):not(#ameInkB), html body #spayMemo td:last-child:not(#ameInkA):not(#ameInkB), html body .spay-memo td:last-child:not(#ameInkA):not(#ameInkB), html body .tm-card td:last-child:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone td:last-child:not(#ameInkA):not(#ameInkB), html body #memo-container [class*='due']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [class*='due']:not(#ameInkA):not(#ameInkB), html body #memo-container [class*='amount']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [class*='amount']:not(#ameInkA):not(#ameInkB), html body #memo-container [class*='total']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [class*='total']:not(#ameInkA):not(#ameInkB), html body #memo-container [class*='paid']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [class*='paid']:not(#ameInkA):not(#ameInkB) { color:#b00000 !important; -webkit-text-fill-color:#b00000 !important; }",
    "@media print { html body #memo-container *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .memo-wrapper *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .invoice-box *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body #spayMemo *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .spay-memo *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body .tm-card *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas), html body #ame-memo-capture-clone *:not(#ameInkA):not(#ameInkB):not(img):not(svg):not(path):not(canvas) { color:#000 !important; -webkit-text-fill-color:#000 !important; } html body #memo-container td:last-child:not(#ameInkA):not(#ameInkB), html body .memo-wrapper td:last-child:not(#ameInkA):not(#ameInkB), html body .invoice-box td:last-child:not(#ameInkA):not(#ameInkB), html body #memo-container [class*='due']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [class*='due']:not(#ameInkA):not(#ameInkB), html body #memo-container [class*='total']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [class*='total']:not(#ameInkA):not(#ameInkB) { color:#b00000 !important; -webkit-text-fill-color:#b00000 !important; } }",
    "html body #memo-container .memo-shop-name:not(#ameInkA):not(#ameInkB), html body .memo-wrapper .memo-shop-name:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone .memo-shop-name:not(#ameInkA):not(#ameInkB), html body #memo-container .memo-shop-desc:not(#ameInkA):not(#ameInkB), html body .memo-wrapper .memo-shop-desc:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone .memo-shop-desc:not(#ameInkA):not(#ameInkB), html body #memo-container .memo-shop-phone:not(#ameInkA):not(#ameInkB), html body .memo-wrapper .memo-shop-phone:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone .memo-shop-phone:not(#ameInkA):not(#ameInkB), html body #memo-container .ame-logo-eid:not(#ameInkA):not(#ameInkB), html body .memo-wrapper .ame-logo-eid:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone .ame-logo-eid:not(#ameInkA):not(#ameInkB), html body #memo-container .ame-memo-side:not(#ameInkA):not(#ameInkB), html body .memo-wrapper .ame-memo-side:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone .ame-memo-side:not(#ameInkA):not(#ameInkB) { color:#046307 !important; -webkit-text-fill-color:#046307 !important; font-weight:900 !important; text-shadow:none !important; }",
    "html body #memo-container .memo-badge:not(#ameInkA):not(#ameInkB), html body .memo-wrapper .memo-badge:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone .memo-badge:not(#ameInkA):not(#ameInkB) { color:#fff !important; -webkit-text-fill-color:#fff !important; background:#046307 !important; font-weight:800 !important; text-shadow:none !important; }",
    "html body.ame-payment-receipt #memo-container .memo-head, html body.ame-customer-pay-receipt #memo-container .memo-head { position:relative !important; padding-bottom:4px !important; margin-bottom:6px !important; } html body.ame-payment-receipt #memo-container .memo-head::before, html body.ame-customer-pay-receipt #memo-container .memo-head::before { content:\"\" !important; position:absolute !important; left:50% !important; top:42px !important; width:150px !important; height:190px !important; transform:translateX(-50%) !important; background:url(\"/assets/img/memo-mark.png?v=10.98.1382\") center / contain no-repeat !important; opacity:0.22 !important; z-index:0 !important; pointer-events:none !important; } html body.ame-payment-receipt #memo-container .memo-head > *, html body.ame-customer-pay-receipt #memo-container .memo-head > * { position:relative !important; z-index:1 !important; } html body.ame-payment-receipt img.ame-print-logo, html body.ame-customer-pay-receipt img.ame-print-logo, html body.ame-payment-receipt .memo-logo, html body.ame-customer-pay-receipt .memo-logo { display:none !important; } html body.ame-payment-receipt #memo-container .ame-logo-eid, html body.ame-customer-pay-receipt #memo-container .ame-logo-eid { font-size:10px !important; line-height:1.15 !important; padding:1px 0 !important; margin:0 0 2px !important; } html body.ame-payment-receipt #memo-container .ame-memo-side, html body.ame-customer-pay-receipt #memo-container .ame-memo-side { font-size:9px !important; line-height:1.15 !important; padding:0 !important; margin:0 0 2px !important; } html body.ame-payment-receipt #memo-container .memo-shop-name, html body.ame-customer-pay-receipt #memo-container .memo-shop-name { font-size:12px !important; line-height:1.15 !important; margin:0 0 2px !important; } html body.ame-payment-receipt #memo-container .memo-shop-desc, html body.ame-payment-receipt #memo-container .memo-shop-phone, html body.ame-customer-pay-receipt #memo-container .memo-shop-desc, html body.ame-customer-pay-receipt #memo-container .memo-shop-phone { font-size:10px !important; line-height:1.2 !important; margin:0 !important; } html body.ame-payment-receipt #memo-container .memo-badge, html body.ame-customer-pay-receipt #memo-container .memo-badge { font-size:8px !important; line-height:1.45 !important; padding:1px 8px !important; margin-top:2px !important; } html body.ame-payment-receipt #memo-container th, html body.ame-customer-pay-receipt #memo-container th { color:#000 !important; -webkit-text-fill-color:#000 !important; } html body.ame-customer-pay-receipt #memo-container .memo-table td:nth-child(n)::before, html body.ame-payment-receipt #memo-container .memo-table td:nth-child(n)::before, html body.ame-customer-pay-receipt #memo-container .memo-table th:nth-child(n), html body.ame-payment-receipt #memo-container .memo-table th:nth-child(n) { color:#000 !important; -webkit-text-fill-color:#000 !important; } html body.ame-customer-pay-receipt #memo-container .memo-table td[data-k='টাকা'] .cpay-val, html body.ame-payment-receipt #memo-container .memo-table td[data-k='টাকা'] .cpay-val, html body #ame-memo-capture-clone .memo-table td[data-k='টাকা'] .cpay-val { color:#008C30 !important; -webkit-text-fill-color:#008C30 !important; font-weight:800 !important; }",
    "html body .memo-table[data-ame-paygrid='1']{display:table !important;width:100% !important;max-width:100% !important;table-layout:fixed !important;border-collapse:collapse !important;} html body .memo-table[data-ame-paygrid='1'] thead{display:table-header-group !important;} html body .memo-table[data-ame-paygrid='1'] tbody{display:table-row-group !important;} html body .memo-table[data-ame-paygrid='1'] tr{display:table-row !important;} html body .memo-table[data-ame-paygrid='1'] th, html body .memo-table[data-ame-paygrid='1'] td{display:table-cell !important;width:auto !important;max-width:none !important;min-width:0 !important;white-space:nowrap !important;word-break:keep-all !important;overflow-wrap:normal !important;writing-mode:horizontal-tb !important;vertical-align:middle !important;padding-left:0 !important;padding-right:0 !important;} html body .memo-table[data-ame-paygrid='1'] th:nth-child(1), html body .memo-table[data-ame-paygrid='1'] td:nth-child(1){width:14% !important;text-align:center !important;} html body .memo-table[data-ame-paygrid='1'] th:nth-child(2), html body .memo-table[data-ame-paygrid='1'] td:nth-child(2){width:58% !important;text-align:left !important;white-space:normal !important;} html body .memo-table[data-ame-paygrid='1'] th:nth-child(3), html body .memo-table[data-ame-paygrid='1'] td:nth-child(3){width:28% !important;text-align:right !important;} html body .memo-table[data-ame-paygrid='1'] .cpay-val{display:block !important;width:100% !important;text-align:inherit !important;} html body .memo-table[data-ame-paygrid='1'] td::before, html body .memo-table[data-ame-paygrid='1'] th::before{content:none !important;display:none !important;} html body.ame-customer-pay-receipt .memo-summary, html body.ame-customer-pay-receipt .memo-sum-row, html body.ame-customer-pay-receipt .sabek-line, html body.ame-customer-pay-receipt .total-due-line, html body #ame-memo-capture-clone .memo-summary, html body #ame-memo-capture-clone .memo-sum-row, html body #ame-memo-capture-clone .sabek-line, html body #ame-memo-capture-clone .total-due-line{width:100% !important;box-sizing:border-box !important;} html body.ame-customer-pay-receipt .memo-sum-row.sabek-box, html body #ame-memo-capture-clone .memo-sum-row.sabek-box{padding-left:0 !important;padding-right:0 !important;border-left-width:0 !important;border-right-width:0 !important;} html body.ame-customer-pay-receipt .memo-sum-row > span:last-child, html body.ame-customer-pay-receipt .sabek-line > span:last-child, html body.ame-customer-pay-receipt .total-due-line > span:last-child, html body #ame-memo-capture-clone .memo-sum-row > span:last-child, html body #ame-memo-capture-clone .sabek-line > span:last-child, html body #ame-memo-capture-clone .total-due-line > span:last-child{text-align:right !important;margin-left:auto !important;} html body.ame-customer-pay-receipt .ame-sale-account, html body #ame-memo-capture-clone .ame-sale-account{width:100% !important;padding-left:0 !important;padding-right:0 !important;box-sizing:border-box !important;} html body.ame-customer-pay-receipt .ame-sale-line, html body #ame-memo-capture-clone .ame-sale-line{width:100% !important;padding-left:0 !important;padding-right:0 !important;box-sizing:border-box !important;} html body.ame-customer-pay-receipt .ame-sale-line > span:last-child, html body #ame-memo-capture-clone .ame-sale-line > span:last-child{text-align:right !important;margin-left:auto !important;} html body #memo-container.memo-wrapper .memo-head::before, html body #ame-memo-capture-clone .memo-head::before, html body #spayMemo .memo-head::before, html body .invoice-box .memo-head::before, html body .tm-card .memo-head::before{content:none !important;display:none !important;background:none !important;width:0 !important;height:0 !important;} html body .ame-memo-mark{position:absolute !important;left:50% !important;top:0 !important;width:min(168px,52%) !important;max-width:168px !important;height:92px !important;max-height:92px !important;transform:translateX(-50%) !important;opacity:0.22 !important;z-index:0 !important;pointer-events:none !important;object-fit:contain !important;object-position:center top !important;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;} html body #memo-container img.ame-print-logo, html body .memo-wrapper img.ame-print-logo, html body #spayMemo img.ame-print-logo, html body .spay-memo img.ame-print-logo, html body .invoice-box img.ame-print-logo, html body .tm-card img.ame-print-logo, html body #ame-memo-capture-clone img.ame-print-logo, html body #memo-container .memo-logo, html body .memo-wrapper .memo-logo, html body #spayMemo .memo-logo, html body .spay-memo .memo-logo, html body .invoice-box .memo-logo, html body .tm-card .memo-logo, html body #ame-memo-capture-clone .memo-logo{display:none !important;visibility:hidden !important;width:0 !important;height:0 !important;max-height:0 !important;margin:0 !important;padding:0 !important;} html body #memo-container, html body #spayMemo, html body #invoiceBox, html body #receiptCard, html body .invoice-box, html body .tm-card, html body .spay-memo, html body #ame-slip, html body #wsSlip, html body #wsShareSlip, html body #ame-memo-capture-clone{position:relative !important;} html body #memo-container > *:not(.ame-memo-mark), html body #spayMemo > *:not(.ame-memo-mark), html body .invoice-box > *:not(.ame-memo-mark), html body .tm-card > *:not(.ame-memo-mark), html body #ame-memo-capture-clone > *:not(.ame-memo-mark){position:relative !important;z-index:1 !important;}",
    "html body.ame-sales-invoice-page, html body.ame-memo-sheet-page { overflow-x:hidden; } html body #memo-container, html body .memo-wrapper, html body .invoice-box, html body #spayMemo { max-width:min(794px,100%); width:100%; box-sizing:border-box; }",
    "html body #memo-container .memo-table-items, html body #ame-memo-capture-clone .memo-table-items { table-layout:auto !important; width:100% !important; } html body #memo-container .memo-table-items th:nth-child(3), html body #memo-container .memo-table-items td:nth-child(3), html body #ame-memo-capture-clone .memo-table-items th:nth-child(3), html body #ame-memo-capture-clone .memo-table-items td:nth-child(3) { width:96px !important; min-width:96px !important; white-space:nowrap !important; word-break:keep-all !important; overflow-wrap:normal !important; text-align:center !important; vertical-align:middle !important; } html body #memo-container .memo-table-items th:nth-child(4), html body #memo-container .memo-table-items td:nth-child(4), html body #memo-container .memo-table-items th:nth-child(5), html body #memo-container .memo-table-items td:nth-child(5), html body #ame-memo-capture-clone .memo-table-items th:nth-child(4), html body #ame-memo-capture-clone .memo-table-items td:nth-child(4), html body #ame-memo-capture-clone .memo-table-items th:nth-child(5), html body #ame-memo-capture-clone .memo-table-items td:nth-child(5) { width:88px !important; min-width:72px !important; white-space:nowrap !important; word-break:keep-all !important; overflow-wrap:normal !important; text-align:right !important; vertical-align:middle !important; }",
    "html body #memo-container [data-ame-money='paid']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [data-ame-money='paid']:not(#ameInkA):not(#ameInkB), html body .invoice-box [data-ame-money='paid']:not(#ameInkA):not(#ameInkB), html body #spayMemo [data-ame-money='paid']:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone [data-ame-money='paid']:not(#ameInkA):not(#ameInkB) { color:#008C30 !important; -webkit-text-fill-color:#008C30 !important; } html body #memo-container [data-ame-money='due']:not(#ameInkA):not(#ameInkB), html body .memo-wrapper [data-ame-money='due']:not(#ameInkA):not(#ameInkB), html body .invoice-box [data-ame-money='due']:not(#ameInkA):not(#ameInkB), html body #spayMemo [data-ame-money='due']:not(#ameInkA):not(#ameInkB), html body #ame-memo-capture-clone [data-ame-money='due']:not(#ameInkA):not(#ameInkB) { color:#b00000 !important; -webkit-text-fill-color:#b00000 !important; }",
    "@media print { html body #memo-container .memo-shop-name:not(#ameInkA):not(#ameInkB), html body #memo-container .memo-shop-desc:not(#ameInkA):not(#ameInkB), html body #memo-container .memo-shop-phone:not(#ameInkA):not(#ameInkB), html body #memo-container .ame-logo-eid:not(#ameInkA):not(#ameInkB), html body #memo-container .ame-memo-side:not(#ameInkA):not(#ameInkB) { color:#046307 !important; -webkit-text-fill-color:#046307 !important; font-weight:900 !important; text-shadow:none !important; } html body #memo-container .memo-badge:not(#ameInkA):not(#ameInkB) { color:#fff !important; -webkit-text-fill-color:#fff !important; background:#046307 !important; } }",
    "html body #memo-container .pv-header, html body #memo-container .pv-section, html body #memo-container .pv-info-grid, html body #memo-container .pv-body, html body #memo-container .pv-table, html body #ame-memo-capture-clone .pv-header, html body #ame-memo-capture-clone .pv-section, html body #ame-memo-capture-clone .pv-info-grid, html body #ame-memo-capture-clone .pv-body, html body #ame-memo-capture-clone .pv-table, html body.ame-purchase-memo-page #amePurchaseOptionBox { display:none !important; }",
    "html body #memo-container .ame-pret-sheet .memo-meta-grid, html body #ame-memo-capture-clone .ame-pret-sheet .memo-meta-grid { display:block !important; border:1px solid #E2E8F0 !important; border-radius:6px !important; padding:4px 8px !important; margin:8px 0 !important; background:#F8FAFC !important; }",
    "html body #memo-container .ame-pret-sheet .memo-meta-item, html body #ame-memo-capture-clone .ame-pret-sheet .memo-meta-item { display:flex !important; flex-direction:row !important; flex-wrap:nowrap !important; justify-content:space-between !important; align-items:center !important; width:100% !important; gap:12px !important; padding:6px 0 !important; border-bottom:1px solid #E2E8F0 !important; background:transparent !important; }",
    "html body #memo-container .ame-pret-sheet .memo-meta-item .lbl { color:#000 !important; -webkit-text-fill-color:#000 !important; font-weight:700 !important; text-align:left !important; }",
    "html body #memo-container .ame-pret-sheet .memo-meta-item .val { color:#111 !important; -webkit-text-fill-color:#111 !important; font-weight:800 !important; text-align:right !important; }",
    "html body #memo-container .ame-pret-sheet .memo-sum-row, html body #ame-memo-capture-clone .ame-pret-sheet .memo-sum-row { display:flex !important; flex-direction:row !important; flex-wrap:nowrap !important; justify-content:space-between !important; align-items:center !important; width:100% !important; gap:12px !important; padding:6px 2px !important; color:#000 !important; -webkit-text-fill-color:#000 !important; font-weight:800 !important; }",
    "html body #memo-container .ame-pret-sheet .ame-adjust { background:#ecfdf5 !important; border:1px solid #6ee7b7 !important; border-radius:8px !important; padding:7px 9px !important; color:#047857 !important; -webkit-text-fill-color:#047857 !important; }",
    "html body #memo-container .ame-pret-sheet .ame-adjust span { color:#047857 !important; -webkit-text-fill-color:#047857 !important; }",
    "html body #memo-container .ame-pret-sheet .memo-table { width:100% !important; border-collapse:collapse !important; }",
    "html body #memo-container .ame-pret-sheet .memo-table th { background:#f0fdf4 !important; color:#000 !important; -webkit-text-fill-color:#000 !important; font-weight:800 !important; padding:8px !important; border-bottom:1px solid #d1fae5 !important; }",
    "html body #memo-container .ame-pret-sheet .memo-table td { color:#000 !important; -webkit-text-fill-color:#000 !important; padding:8px !important; border-bottom:1px solid #f1f5f9 !important; background:#fff !important; }",
    "html body #memo-container .ame-pret-sheet .memo-table td:last-child, html body #memo-container .ame-pret-sheet .total-val, html body #memo-container .ame-pret-sheet .sabek-line b { color:#b00000 !important; -webkit-text-fill-color:#b00000 !important; font-weight:800 !important; }",
    "html body #memo-container .ame-pret-sheet .rv-settle { background:#fffbeb !important; border:1px solid #fde68a !important; border-radius:10px !important; padding:8px 10px !important; margin-top:8px !important; }",
    "html body #memo-container .ame-pret-sheet .sabek-line, html body #ame-memo-capture-clone .ame-pret-sheet .sabek-line { display:flex !important; flex-direction:row !important; flex-wrap:nowrap !important; justify-content:space-between !important; align-items:center !important; width:100% !important; gap:12px !important; padding:4px 0 !important; color:#000 !important; -webkit-text-fill-color:#000 !important; font-weight:800 !important; }",
    "html body.ame-purchase-memo-page #memo-container .memo-head, html body.ame-purchase-memo-page #ame-memo-capture-clone .memo-head { text-align:center !important; border-bottom:2px dashed #046307 !important; padding:4px 0 10px !important; margin-bottom:8px !important; }",
    "html body.ame-purchase-memo-page #memo-container .memo-head .ame-logo-eid, html body.ame-purchase-memo-page #ame-memo-capture-clone .memo-head .ame-logo-eid { font-size:13px !important; line-height:1.3 !important; }",
    "html body.ame-purchase-memo-page #memo-container .memo-head .ame-memo-side, html body.ame-purchase-memo-page #ame-memo-capture-clone .memo-head .ame-memo-side { font-size:12px !important; line-height:1.35 !important; }",
    "html body.ame-purchase-memo-page #memo-container .memo-head .memo-shop-name, html body.ame-purchase-memo-page #ame-memo-capture-clone .memo-head .memo-shop-name { font-size:18px !important; line-height:1.25 !important; margin:2px 0 !important; }",
    "html body.ame-purchase-memo-page #memo-container .memo-head .memo-shop-desc, html body.ame-purchase-memo-page #ame-memo-capture-clone .memo-head .memo-shop-desc, html body.ame-purchase-memo-page #memo-container .memo-head .memo-shop-phone, html body.ame-purchase-memo-page #ame-memo-capture-clone .memo-head .memo-shop-phone { font-size:13px !important; line-height:1.35 !important; margin:0 !important; }",
    "html body #memo-container table[data-ame-pair-table='1'], html body #ame-memo-capture-clone table[data-ame-pair-table='1'], html body .memo-wrapper table[data-ame-pair-table='1'], html body #spayMemo table[data-ame-pair-table='1'], html body .invoice-box table[data-ame-pair-table='1'] { display:table !important; width:100% !important; table-layout:fixed !important; border-collapse:collapse !important; }",
    "html body #memo-container table[data-ame-pair-table='1'] td, html body #ame-memo-capture-clone table[data-ame-pair-table='1'] td, html body .memo-wrapper table[data-ame-pair-table='1'] td, html body #spayMemo table[data-ame-pair-table='1'] td, html body .invoice-box table[data-ame-pair-table='1'] td { display:table-cell !important; vertical-align:middle !important; white-space:nowrap !important; }",
    "html body #memo-container .ame-pret-sheet .tc { text-align:center !important; } html body #memo-container .ame-pret-sheet .tr { text-align:right !important; white-space:nowrap !important; }",
    "@media print { html body #memo-container .pv-header, html body #memo-container .pv-section, html body #memo-container .pv-info-grid, html body #memo-container .pv-body, html body #prOkActs, html body .pur-ok-home { display:none !important; } }",
    "html body #memo-container { position:relative !important; background:#fff !important; }",
    "html body #memo-container .memo-head, html body #ame-memo-capture-clone .memo-head { position:relative !important; } html body #memo-container .memo-head > *:not(.ame-memo-mark), html body #ame-memo-capture-clone .memo-head > *:not(.ame-memo-mark) { position:relative !important; z-index:1 !important; }",
    "html body #main-content #memo-container .pv-table th, html body #main-content #memo-container .pv-table thead, html body #main-content #memo-container .pv-table thead tr { background:#fff !important; color:#000 !important; -webkit-text-fill-color:#000 !important; border-bottom:1px solid #111 !important; }",
    "html body #memo-container .pv-total-row { background:#fff !important; }",
    "html body #memo-container .pv-info-grid { display:block !important; }",
    "html body #memo-container .pv-info-grid > div { display:flex !important; justify-content:space-between !important; gap:16px !important; padding:7px 0 !important; border-bottom:1px solid #e5e7eb !important; color:#000 !important; -webkit-text-fill-color:#000 !important; }",
    "html body #memo-container .pv-info-grid strong { color:#000 !important; -webkit-text-fill-color:#000 !important; font-weight:700 !important; }",
    "html body #memo-container .ame-op-stamp, html body #memo-container .ame-op-stamp * { font-size:8px !important; font-weight:500 !important; color:#64748b !important; -webkit-text-fill-color:#64748b !important; }",
    "html body #memo-container .ame-thanks { color:#046307 !important; -webkit-text-fill-color:#046307 !important; font-weight:800 !important; text-align:center !important; }",
    ".sup-profile-wrap { max-width: 980px; margin: 0 auto; color: #111; }",
    ".sup-profile-wrap .sup-grid-2 { display: grid; grid-template-columns: 1fr; gap: 12px; }",
    ".sup-profile-wrap .sup-field input, .sup-profile-wrap .sup-field select, .sup-profile-wrap .sup-field textarea { width: 100%; min-height: 46px; box-sizing: border-box; border: 1.5px solid #111; border-radius: 10px; padding: 8px 10px; font: 700 16px/1.35 sans-serif; color: #111; background: #fff; }",
    ".sup-profile-wrap .sup-field label { display: block; margin-bottom: 6px; font-weight: 800; color: #111; }",
    ".sup-tabbar { display: flex; flex-wrap: wrap; gap: 8px; }",
    "@media (min-width: 900px) { .sup-profile-wrap .sup-grid-2 { grid-template-columns: 1fr 1fr; } }"
  ].join("\n");
  document.head.appendChild(style);

  var HEAD_GREEN = "#046307";
  function headerColor(el) {
    if (!el.matches) return "";
    if (el.matches("style,script,img,svg,path,canvas")) return "";
    var inHead = el.closest && el.closest(".memo-head, .tm-head, .memo-header, .ame-print-brand, .memo-shop-block");
    var named = el.matches(".memo-shop-name, .memo-shop-desc, .memo-shop-phone, .ame-logo-eid, .ame-memo-side, .memo-badge");
    if (!inHead && !named) return "";
    if (el.matches(".memo-badge")) return "#ffffff";
    return HEAD_GREEN;
  }
  function moneyKind(name) {
    var text = String(name || "").replace(/\s+/g, " ");
    if (/দোকানের কাছে/.test(text)) return "paid";
    if (/বাকি|বকেয়া|বকেয়া/.test(text)) return "due";
    if (/দোকান পাবে/.test(text)) return "due";
    if (/জমা|পরিশোধ|প্রাপ্ত|পেমেন্ট/.test(text)) return "paid";
    return "";
  }
  function paintInk(el, color, kind) {
    if (!el || el.nodeType !== 1) return;
    if (kind) el.setAttribute("data-ame-money", kind);
    else el.removeAttribute("data-ame-money");
    var have = el.style.getPropertyValue("color").replace(/\s/g, "").toLowerCase();
    if (have === color.toLowerCase() && el.style.getPropertyPriority("color") === "important") return;
    el.style.setProperty("color", color, "important");
    el.style.setProperty("-webkit-text-fill-color", color, "important");
  }
  function paintAccounts() {
    document.querySelectorAll(".ame-sale-line, .memo-sum-row, .sabek-line, .total-due-line").forEach(function (row) {
      var label = null;
      var value = null;
      Array.prototype.forEach.call(row.children, function (child) {
        if (child.tagName === "SPAN" || child.tagName === "TD") {
          if (!label) label = child;
          value = child;
        }
      });
      var kind = moneyKind(row.textContent);
      var color = kind === "paid" ? "#008C30" : kind === "due" ? "#b00000" : "#000000";
      if (label) {
        paintInk(label, "#000000", "");
        label.querySelectorAll("*").forEach(function (node) { paintInk(node, "#000000", ""); });
      }
      if (value && value !== label) paintInk(value, color, kind);
    });
  }
  function inkOne(el) {
    if (!el || el.nodeType !== 1 || el.matches("img,svg,path,canvas,style,script")) return;
    var head = headerColor(el);
    if (head) {
      var have = el.style.getPropertyValue("color").replace(/\s/g, "").toLowerCase();
      var shadow = el.style.getPropertyValue("text-shadow");
      if (have === head && el.style.getPropertyPriority("color") === "important" && shadow === "none") return;
      el.style.setProperty("color", head, "important");
      el.style.setProperty("-webkit-text-fill-color", head, "important");
      el.style.setProperty("text-shadow", "none", "important");
      el.style.setProperty("font-weight", "900", "important");
      if (el.matches(".memo-badge")) {
        el.style.setProperty("background", HEAD_GREEN, "important");
        el.style.setProperty("background-color", HEAD_GREEN, "important");
        el.style.setProperty("font-weight", "800", "important");
      }
      return;
    }
    if (el.closest && (el.closest(".ame-op-stamp") || el.classList.contains("ame-op-stamp"))) return;
    if (el.closest && el.closest(".memo-head, .tm-head, .memo-header, .ame-print-brand, .memo-shop-block")) return;
    if (el.closest && el.closest(".ame-sale-line, .memo-sum-row, .sabek-line, .total-due-line, .memo-foot, .tm-foot")) return;
    var plain = (el.textContent || "").replace(/\s+/g, " ").trim();
    if (plain === "মাধ্যম" || plain === "টাকা" || plain === "নগদ") return;
    var raw = el.getAttribute("style") || "";
    if (!/color\s*:/i.test(raw) && !el.style.webkitTextFillColor) return;
    var red = el.matches("td:last-child, [class*='due'], [class*='amount'], [class*='total'], [class*='paid']");
    var ink = red ? "#b00000" : "#000000";
    var now = el.style.getPropertyValue("color").replace(/\s/g, "");
    var want = red ? "rgb(176,0,0)" : "rgb(0,0,0)";
    if ((now === ink || now === want) && el.style.getPropertyPriority("color") === "important") return;
    el.style.setProperty("color", ink, "important");
    el.style.setProperty("-webkit-text-fill-color", ink, "important");
  }
  function customerPaySurface() {
    var path = String(location.pathname || "");
    if (/\/modules\/customers\/(payment-receive|payment-edit|receipt)\.php$/.test(path)) return true;
    if (/\/modules\/customers\/actions\/payments-list\.php$/.test(path)) return true;
    return !!(document.body && (document.body.classList.contains("ame-customer-pay-receipt") || document.body.classList.contains("ame-pay-list-page")));
  }
  function dropPaymentMedium() {
    if (!customerPaySurface()) return;
    var dropdown = document.getElementById("methodDropdown");
    if (dropdown) {
      var field = dropdown.closest(".cpd-field") || dropdown;
      field.querySelectorAll("[name='method']").forEach(function (input) { input.remove(); });
      field.remove();
    }
    document.querySelectorAll("select[name='method'], input[name='method']").forEach(function (input) {
      var label = input.closest("label");
      if (label && (label.textContent || "").indexOf("মাধ্যম") !== -1) label.remove();
      else input.remove();
    });
    document.querySelectorAll("[data-k='মাধ্যম']").forEach(function (cell) { cell.remove(); });
    document.querySelectorAll("#memo-container .sku-text, #ame-memo-capture-clone .sku-text, .memo-wrapper .sku-text").forEach(function (node) {
      var text = (node.textContent || "").replace(/\s+/g, " ").trim();
      if (text.indexOf("অ্যাকাউন্ট:") === 0) node.remove();
    });
    document.querySelectorAll("th").forEach(function (cell) {
      if ((cell.textContent || "").replace(/\s+/g, " ").trim() === "মাধ্যম") cell.remove();
    });
    document.querySelectorAll(".cpl-h span").forEach(function (cell) {
      if ((cell.textContent || "").replace(/\s+/g, " ").trim() !== "মাধ্যম") return;
      var sheet = document.getElementById("cplSheet");
      if (!sheet || sheet.getAttribute("data-ame-medium-off") === "1") return;
      sheet.setAttribute("data-ame-medium-off", "1");
      var css = document.createElement("style");
      css.textContent = ".cpl-h,.cpl-row{grid-template-columns:108px minmax(0,1.5fr) 120px minmax(90px,.8fr) auto !important;} .cpl-h span:nth-child(4),.cpl-row>[data-label='মাধ্যম']{display:none !important;}";
      document.head.appendChild(css);
    });
    document.querySelectorAll("#memo-container p, .memo-wrapper p").forEach(function (node) {
      var text = (node.textContent || "").replace(/\s+/g, " ").trim();
      if (text.indexOf("পেমেন্ট মাধ্যম") !== 0 && text.indexOf("Payment method") !== 0) return;
      var account = text.replace(/^পেমেন্ট মাধ্যম:\s*/, "").replace(/^Payment method:\s*/, "").trim();
      node.textContent = account ? "জমা অ্যাকাউন্ট: " + account : "";
      if (!account) node.remove();
    });
  }
  function dropMemoExtraTotals(root) {
    var scope = root && root.querySelectorAll ? root : document;
    var rows = scope.querySelectorAll(".memo-sum-row, .sabek-line, .ame-sale-line, .total-due-line");
    Array.prototype.forEach.call(rows, function (row) {
      if (!row.closest || !row.closest("#memo-container, .memo-wrapper, .invoice-box, #spayMemo, .spay-memo, .tm-card, #ame-memo-capture-clone")) return;
      var first = row.querySelector(":scope > span, :scope > td");
      var label = ((first ? first.textContent : "") || "").replace(/[:：]/g, "").replace(/\s+/g, " ").trim();
      if (label === "মোট পেমেন্ট" || label === "নিট জমা" || label === "প্রাপ্ত টাকা") row.remove();
    });
  }
  function inkAll() {
    ["#memo-container", ".memo-wrapper", ".invoice-box", "#spayMemo", ".spay-memo", ".tm-card", "#ame-memo-capture-clone"].forEach(function (sel) {
      document.querySelectorAll(sel).forEach(function (root) {
        inkOne(root);
        root.querySelectorAll(".memo-head, .memo-head *, .memo-shop-name, .memo-shop-desc, .memo-shop-phone, .ame-logo-eid, .ame-memo-side, .memo-badge, [style]").forEach(inkOne);
      });
    });
    dropPaymentMedium();
    dropMemoExtraTotals(document);
    paintAccounts();
    paintMemoFoot();
    paintReceiptHead();
    paintReceiptMoney();
    paintWatermarks(document);
    repairPayTable(document);
    paintCartDiscount();
    paintPurchaseReturnMemo();
    hardenSharePairs(document);
  }
  function paintPurchaseReturnMemo() {
    var option = document.getElementById("amePurchaseOptionBox");
    if (option && document.body && document.body.classList.contains("ame-purchase-memo-page")) {
      option.style.setProperty("display", "none", "important");
    }
    ["#memo-container", "#ame-memo-capture-clone"].forEach(function (sel) {
      var box = document.querySelector(sel);
      if (!box) return;
      if (box.getAttribute("data-ame-pret") === "1") sweepOldPurchase(box);
      else rebuildPurchaseMemo(box);
    });
  }
  function sweepOldPurchase(box) {
    Array.prototype.forEach.call(box.querySelectorAll(".pv-header, .pv-section, .pv-info-grid, .pv-table, .pv-body"), function (node) {
      if (node.parentNode) node.remove();
    });
    Array.prototype.forEach.call(box.querySelectorAll("div, p"), function (node) {
      if (!node.parentNode || node.closest(".ame-pret-sheet, .memo-head, .ame-op-stamp")) return;
      var text = (node.textContent || "").replace(/\s+/g, " ").trim();
      if (text.indexOf("Quality Inspection") !== -1 || text.indexOf("Return History") !== -1 || text.indexOf("সাপ্লায়ারের প্রতিক্রিয়া") !== -1 || text.indexOf("ক্রয় ফেরত সম্পন্ন") !== -1) {
        node.remove();
      }
    });
  }
  function pretWords(value) {
    return String(value || "").replace(/[^\u0980-\u09FFa-zA-Z0-9\s]/g, " ").replace(/\s+/g, " ").trim();
  }
  function pretField(box, name) {
    var found = "";
    Array.prototype.forEach.call(box.querySelectorAll(".pv-info-grid > div"), function (row) {
      var strong = row.querySelector("strong");
      if (!strong) return;
      var label = pretWords(strong.textContent);
      if (label !== name) return;
      found = row.textContent.replace(strong.textContent, "").replace(/\s+/g, " ").trim();
    });
    return found;
  }
  function rebuildPurchaseMemo(box) {
    if (!box.querySelector(".pv-header, .pv-table, .pv-section")) return;
    if (box.getAttribute("data-ame-pret") === "1") return;
    var header = box.querySelector(".pv-header");
    var number = header && header.querySelector("h2") ? header.querySelector("h2").textContent.replace(/\s+/g, " ").trim() : "";
    var memoRef = "—";
    if (header) {
      Array.prototype.forEach.call(header.querySelectorAll("span"), function (span) {
        var raw = (span.textContent || "").replace(/\s+/g, " ").trim();
        if (raw.indexOf("মেমো") === 0) memoRef = raw.replace(/^মেমো:\s*/, "").trim() || "—";
      });
    }
    var status = header && header.querySelector(".pv-badge") ? pretWords(header.querySelector(".pv-badge").textContent) : "";
    var supplier = pretField(box, "সাপ্লায়ার");
    var refund = pretField(box, "রিফান্ড ধরন");
    var when = pretField(box, "তারিখ");
    var reason = "";
    Array.prototype.forEach.call(box.querySelectorAll("strong"), function (strong) {
      if (pretWords(strong.textContent) !== "কারণ") return;
      reason = strong.parentElement.textContent.replace(strong.textContent, "").replace(/\s+/g, " ").trim();
    });
    var lines = [];
    var grand = "";
    Array.prototype.forEach.call(box.querySelectorAll(".pv-table tbody tr"), function (row) {
      var cells = Array.prototype.map.call(row.children, function (cell) {
        return cell.textContent.replace(/\s+/g, " ").trim();
      });
      if (!cells.length) return;
      if (cells[0] === "সর্বমোট" || cells.length < 4) {
        grand = cells[cells.length - 1];
        return;
      }
      lines.push({ name: cells[0], qty: cells[1], rate: cells[3], total: cells[4] || cells[cells.length - 1] });
    });
    if (!grand && lines.length) grand = lines[0].total;
    var live = box.id === "memo-container";
    Array.prototype.forEach.call(box.querySelectorAll(".no-print"), function (node) {
      if (live && box.parentNode) box.parentNode.insertBefore(node, box.nextSibling);
      else node.remove();
    });
    Array.prototype.forEach.call(box.querySelectorAll(".pv-header, .pv-body, .pv-section, .pv-info-grid, .memo-foot"), function (node) {
      node.remove();
    });
    Array.prototype.forEach.call(Array.prototype.slice.call(box.children), function (node) {
      if (node.classList && node.classList.contains("ame-memo-side")) node.remove();
    });
    if (!box.querySelector(".memo-head")) {
      var hdr = window.AME_MEMO_HEADER || {};
      var head = document.createElement("div");
      head.className = "memo-head";
      head.innerHTML = '<div class="ame-print-brand"><p class="ame-logo-eid"></p><p class="ame-memo-side"></p><h1 class="memo-shop-name"></h1><p class="memo-shop-desc"></p><p class="memo-shop-phone"></p><div class="memo-badge"></div></div>';
      head.querySelector(".ame-logo-eid").textContent = hdr.eid_text || "";
      head.querySelector(".ame-memo-side").textContent = hdr.offer_text_bn || hdr.offer_text || "";
      head.querySelector(".memo-shop-name").textContent = "মা ইঞ্জিনিয়ারিং ওয়ার্কশপ এন্ড মামুন ট্রেডার্স";
      head.querySelector(".memo-shop-desc").textContent = "২ নং ব্রিজ রোড পাসপোর্ট অফিস সংলগ্ন";
      head.querySelector(".memo-shop-phone").textContent = "📞 ০১৭৬০৮৬৬০৯০";
      head.querySelector(".memo-badge").textContent = "ক্রয় ফেরত মেমো";
      var mark = box.querySelector(".ame-memo-mark");
      if (mark && mark.nextSibling) box.insertBefore(head, mark.nextSibling);
      else box.insertBefore(head, box.firstChild);
    }
    var sheet = document.createElement("div");
    sheet.className = "ame-pret-sheet";
    var meta = document.createElement("div");
    meta.className = "memo-meta-grid";
    function addMeta(label, value) {
      if (!value) return;
      var item = document.createElement("div");
      item.className = "memo-meta-item";
      var left = document.createElement("span");
      left.className = "lbl";
      left.textContent = label;
      var right = document.createElement("span");
      right.className = "val";
      right.textContent = value;
      item.appendChild(left);
      item.appendChild(right);
      meta.appendChild(item);
    }
    addMeta("ফেরত নম্বর", number);
    addMeta("মেমো", memoRef);
    addMeta("তারিখ", when);
    addMeta("সাপ্লায়ার", supplier);
    addMeta("রিফান্ড ধরন", pretWords(refund));
    addMeta("অবস্থা", status);
    sheet.appendChild(meta);
    var cause = document.createElement("div");
    cause.className = "memo-sum-row";
    var causeLabel = document.createElement("span");
    causeLabel.textContent = "কারণ";
    var causeValue = document.createElement("span");
    causeValue.textContent = reason;
    cause.appendChild(causeLabel);
    cause.appendChild(causeValue);
    sheet.appendChild(cause);
    var table = document.createElement("table");
    table.className = "memo-table";
    var thead = document.createElement("thead");
    var headRow = document.createElement("tr");
    ["নং", "বিবরণ", "পরিমাণ", "দর", "মোট"].forEach(function (label, index) {
      var cell = document.createElement("th");
      cell.textContent = label;
      if (index === 0 || index === 2) cell.className = "tc";
      if (index > 2) cell.className = "tr";
      headRow.appendChild(cell);
    });
    thead.appendChild(headRow);
    table.appendChild(thead);
    var body = document.createElement("tbody");
    lines.forEach(function (line, index) {
      var row = document.createElement("tr");
      [String(index + 1), line.name, line.qty, line.rate, line.total].forEach(function (value, col) {
        var cell = document.createElement("td");
        if (col === 1) {
          var name = document.createElement("span");
          name.textContent = value;
          cell.appendChild(name);
          if (reason) {
            var note = document.createElement("div");
            note.textContent = "ফেরত · " + reason;
            cell.appendChild(note);
          }
        } else {
          cell.textContent = value;
        }
        if (col === 0 || col === 2) cell.className = "tc";
        if (col > 2) cell.className = "tr";
        row.appendChild(cell);
      });
      body.appendChild(row);
    });
    table.appendChild(body);
    var wrap = document.createElement("div");
    wrap.className = "memo-table-wrap";
    wrap.appendChild(table);
    sheet.appendChild(wrap);
    var summary = document.createElement("div");
    summary.className = "memo-summary";
    function sumRow(label, value, extra) {
      var row = document.createElement("div");
      row.className = "memo-sum-row" + (extra ? " " + extra : "");
      var left = document.createElement("span");
      left.textContent = label;
      var right = document.createElement("span");
      right.className = "total-val";
      right.textContent = value;
      row.appendChild(left);
      row.appendChild(right);
      summary.appendChild(row);
    }
    sumRow("ফেরতের বিল", grand);
    sumRow("সমন্বয় পদ্ধতি", pretWords(refund) + (grand ? " (" + grand + ")" : ""), "ame-adjust");
    var adjustValue = summary.querySelector(".ame-adjust .total-val");
    if (adjustValue) adjustValue.className = "";
    var settle = document.createElement("div");
    settle.className = "rv-settle";
    function settleLine(label, value) {
      var row = document.createElement("div");
      row.className = "sabek-line";
      var left = document.createElement("span");
      left.textContent = label;
      var right = document.createElement("b");
      right.textContent = value;
      row.appendChild(left);
      row.appendChild(right);
      settle.appendChild(row);
    }
    settleLine("ফেরত (−)", grand);
    settleLine("সর্বমোট", grand);
    summary.appendChild(settle);
    sheet.appendChild(summary);
    var foot = document.createElement("div");
    foot.className = "memo-foot";
    var method = document.createElement("p");
    method.textContent = "ফেরত পদ্ধতি: " + (pretWords(refund) || "ক্রেডিট নোট");
    var thanks = document.createElement("p");
    thanks.className = "ame-thanks";
    thanks.textContent = "ধন্যবাদ, আবার আসবেন!";
    foot.appendChild(method);
    foot.appendChild(thanks);
    sheet.appendChild(foot);
    var stamp = box.querySelector(".ame-op-stamp");
    if (stamp) box.insertBefore(sheet, stamp);
    else box.appendChild(sheet);
    box.setAttribute("data-ame-pret", "1");
    sweepOldPurchase(box);
  }
  function paintWatermarks(scope) {
    var sel = "#memo-container, #spayMemo, #invoiceBox, #receiptCard, .invoice-box, .tm-card, .spay-memo, #ame-slip, #wsSlip, #wsShareSlip, #ame-memo-capture-clone";
    var base = scope && scope.querySelectorAll ? scope : document;
    var roots = Array.prototype.slice.call(base.querySelectorAll(sel));
    if (base.nodeType === 1 && base.matches && base.matches(sel) && roots.indexOf(base) === -1) roots.unshift(base);
    roots.forEach(function (root) {
      hideSolidLogo(root);
      var head = root.querySelector(".memo-head");
      var existing = root.querySelector(".ame-memo-mark");
      if (existing) {
        if (head && existing.parentNode !== head) head.insertBefore(existing, head.firstChild);
        styleMark(existing);
        return;
      }
      var img = document.createElement("img");
      img.className = "ame-memo-mark";
      img.alt = "";
      img.src = "/assets/img/memo-mark.png?v=10.98.1382";
      styleMark(img);
      if (head) head.insertBefore(img, head.firstChild);
      else root.insertBefore(img, root.firstChild);
    });
  }
  function hideSolidLogo(root) {
    if (!root || !root.querySelectorAll) return;
    root.querySelectorAll("img.ame-print-logo, img.memo-logo, .memo-logo").forEach(function (logo) {
      logo.style.setProperty("display", "none", "important");
      logo.style.setProperty("visibility", "hidden", "important");
      logo.style.setProperty("width", "0", "important");
      logo.style.setProperty("height", "0", "important");
      logo.style.setProperty("max-height", "0", "important");
      logo.style.setProperty("margin", "0", "important");
    });
  }
  function styleMark(img) {
    if (!img) return;
    img.style.setProperty("position", "absolute", "important");
    img.style.setProperty("left", "50%", "important");
    img.style.setProperty("top", "0", "important");
    img.style.setProperty("width", "148px", "important");
    img.style.setProperty("max-width", "46%", "important");
    img.style.setProperty("height", "78px", "important");
    img.style.setProperty("max-height", "78px", "important");
    img.style.setProperty("transform", "translateX(-50%)", "important");
    img.style.setProperty("opacity", "0.22", "important");
    img.style.setProperty("z-index", "0", "important");
    img.style.setProperty("pointer-events", "none", "important");
    img.style.setProperty("object-fit", "contain", "important");
    img.style.setProperty("object-position", "center top", "important");
  }
  function setImportant(el, prop, value) {
    if (!el || !prop) return;
    if (el.style.getPropertyValue(prop) === value && el.style.getPropertyPriority(prop) === "important") return;
    el.style.setProperty(prop, value, "important");
  }
  function payCellSpace(cell) {
    return cell && cell.cellIndex === 1 ? "normal" : "nowrap";
  }
  function repairPayTable(scope) {
    var root = scope || document;
    root.querySelectorAll(".memo-table").forEach(function (table) {
      if (!table.querySelector("[data-k]")) return;
      table.setAttribute("data-ame-paygrid", "1");
      var headRow = table.querySelector("tr");
      var aligned = !!(headRow && headRow.children.length === 3);
      setImportant(table, "display", "table");
      setImportant(table, "width", "100%");
      setImportant(table, "max-width", "100%");
      setImportant(table, "table-layout", aligned ? "fixed" : "auto");
      setImportant(table, "border-collapse", "collapse");
      table.querySelectorAll("thead").forEach(function (el) { setImportant(el, "display", "table-header-group"); });
      table.querySelectorAll("tbody").forEach(function (el) { setImportant(el, "display", "table-row-group"); });
      table.querySelectorAll("tr").forEach(function (el) { setImportant(el, "display", "table-row"); });
      table.querySelectorAll("th, td").forEach(function (cell) {
        var wide = cell.cellIndex === 1;
        var width = "auto";
        var align = "";
        if (aligned && cell.cellIndex === 0) { width = "14%"; align = "center"; }
        else if (aligned && cell.cellIndex === 2) { width = "28%"; align = "right"; }
        else if (aligned) { width = "58%"; align = "left"; }
        setImportant(cell, "display", "table-cell");
        setImportant(cell, "writing-mode", "horizontal-tb");
        setImportant(cell, "word-break", "keep-all");
        setImportant(cell, "overflow-wrap", "normal");
        setImportant(cell, "white-space", payCellSpace(cell));
        setImportant(cell, "width", width);
        setImportant(cell, "max-width", aligned ? width : "none");
        setImportant(cell, "min-width", aligned ? "0" : (wide ? "140px" : "52px"));
        setImportant(cell, "vertical-align", "middle");
        setImportant(cell, "padding-left", "0");
        setImportant(cell, "padding-right", "0");
        if (align) setImportant(cell, "text-align", align);
        if (cell.tagName === "TH" || cell.getAttribute("data-k") !== "টাকা") {
          cell.style.setProperty("color", "#000000", "important");
          cell.style.setProperty("-webkit-text-fill-color", "#000000", "important");
        }
        cell.querySelectorAll("*").forEach(function (node) {
          setImportant(node, "word-break", "keep-all");
          setImportant(node, "overflow-wrap", "normal");
          setImportant(node, "writing-mode", "horizontal-tb");
          setImportant(node, "max-width", "none");
        });
        if (align) {
          cell.querySelectorAll(".cpay-val").forEach(function (node) {
            setImportant(node, "display", "block");
            setImportant(node, "width", "100%");
            setImportant(node, "text-align", align);
          });
        }
      });
    });
  }
  function paintReceiptHead() {
    if (!document.body) return;
    if (!document.body.classList.contains("ame-payment-receipt") && !document.body.classList.contains("ame-customer-pay-receipt")) return;
    var sizes = { ".ame-logo-eid": "10px", ".ame-memo-side": "9px", ".memo-shop-name": "12px", ".memo-shop-desc": "10px", ".memo-shop-phone": "10px", ".memo-badge": "8px" };
    Object.keys(sizes).forEach(function (sel) {
      document.querySelectorAll("#memo-container " + sel + ", .memo-wrapper " + sel).forEach(function (el) {
        if (el.style.fontSize === sizes[sel]) return;
        el.style.setProperty("font-size", sizes[sel], "important");
        el.style.setProperty("line-height", "1.15", "important");
        el.style.setProperty("margin-bottom", sel === ".memo-shop-desc" || sel === ".memo-shop-phone" ? "0" : "2px", "important");
      });
    });
  }
  function paintReceiptMoney() {
    if (!document.body) return;
    if (!document.body.classList.contains("ame-payment-receipt") && !document.body.classList.contains("ame-customer-pay-receipt")) return;
    document.querySelectorAll("#memo-container .memo-table td[data-k='টাকা'] .cpay-val, .memo-wrapper .memo-table td[data-k='টাকা'] .cpay-val").forEach(function (el) {
      var have = el.style.getPropertyValue("color").replace(/\s/g, "").toLowerCase();
      if (have === "#008c30" && el.style.getPropertyPriority("color") === "important") return;
      el.style.setProperty("color", "#008C30", "important");
      el.style.setProperty("-webkit-text-fill-color", "#008C30", "important");
    });
  }
  function paintMemoFoot() {
    document.querySelectorAll("#memo-container p, .memo-wrapper p, .invoice-box p, #spayMemo p, .tm-card p").forEach(function (node) {
      var text = (node.textContent || "").replace(/\s+/g, " ").trim();
      if (text.indexOf("পেমেন্ট মাধ্যম") !== -1 || text.indexOf("Payment method") !== -1) {
        if (node.style.display !== "none") node.style.setProperty("display", "none", "important");
        return;
      }
      if (text.indexOf("ধন্যবাদ") !== -1 || text.indexOf("Thank you") !== -1) {
        var thanks = node.style.getPropertyValue("color").replace(/\s/g, "").toLowerCase();
        if (thanks !== "#046307") {
          node.style.setProperty("color", "#046307", "important");
          node.style.setProperty("-webkit-text-fill-color", "#046307", "important");
          node.style.setProperty("font-weight", "800", "important");
        }
      }
    });
    document.querySelectorAll("#memo-container td, #memo-container span, .memo-wrapper td, .memo-wrapper span, .invoice-box td, .invoice-box span, #spayMemo td, #spayMemo span").forEach(function (node) {
      var word = (node.textContent || "").replace(/\s+/g, " ").trim();
      if (word !== "মাধ্যম" && word !== "টাকা" && word !== "নগদ") return;
      var have = node.style.getPropertyValue("color").replace(/\s/g, "").toLowerCase();
      if (have === "#000000" || have === "#000") return;
      node.style.setProperty("color", "#000000", "important");
      node.style.setProperty("-webkit-text-fill-color", "#000000", "important");
    });
    document.querySelectorAll("#memo-container .ame-op-stamp, .memo-wrapper .ame-op-stamp, .invoice-box .ame-op-stamp, #spayMemo .ame-op-stamp, .tm-card .ame-op-stamp").forEach(function (stamp) {
      var stampColor = stamp.style.getPropertyValue("color").replace(/\s/g, "").toLowerCase();
      if (stamp.style.fontSize === "8px" && (stampColor === "#94a3b8" || stampColor === "rgb(148,163,184)")) return;
      stamp.style.setProperty("font-size", "8px", "important");
      stamp.style.setProperty("font-weight", "500", "important");
      stamp.style.setProperty("line-height", "1.3", "important");
      stamp.style.setProperty("letter-spacing", "0.1px", "important");
      stamp.style.setProperty("color", "#94a3b8", "important");
      stamp.style.setProperty("-webkit-text-fill-color", "#94a3b8", "important");
      stamp.style.setProperty("margin", "4px 0 0", "important");
    });
  }
  function moneyNum(value) {
    var n = parseFloat(String(value == null ? "" : value).replace(/[^\d.-]/g, ""));
    return isFinite(n) ? n : 0;
  }
  function twelveDiscountOn() {
    var box = document.getElementById("deskDiscBox");
    if (!box || box.getAttribute("data-pct-off") === "1" || box.getAttribute("data-on") === "0") return false;
    return !!document.getElementById("deskDiscountPct");
  }
  function paintCartDiscount() {
    var foot = document.getElementById("cart-lines-foot");
    var totalCell = document.getElementById("cartLinesTotal");
    if (!foot || !totalCell) return;
    var gross = moneyNum(totalCell.textContent);
    var extra = twelveDiscountOn() ? moneyNum((document.getElementById("deskDiscountTaka") || {}).value) : 0;
    if (extra < 0.009 && twelveDiscountOn()) {
      extra = Math.round(gross * 12) / 100;
      extra = Math.round(extra * 100) / 100;
    }
    var show = twelveDiscountOn() && extra > 0.009 && gross > 0.009;
    var discRow = document.getElementById("ameDiscRow");
    var netRow = document.getElementById("ameNetRow");
    if (!show) {
      if (discRow) discRow.remove();
      if (netRow) netRow.remove();
      return;
    }
    var net = Math.max(0, Math.round((gross - extra) * 100) / 100);
    function ensure(id, label) {
      var row = document.getElementById(id);
      if (row) return row;
      row = document.createElement("tr");
      row.id = id;
      row.className = "ame-pos-cart-total-row";
      row.innerHTML = '<td colspan="7" class="ame-pos-cart-total-label"></td><td class="ame-pos-cart-total-val"></td><td></td>';
      row.children[0].textContent = label;
      foot.appendChild(row);
      return row;
    }
    discRow = ensure("ameDiscRow", "ডিসকাউন্ট");
    netRow = ensure("ameNetRow", "সর্বশেষ ব্যালেন্স");
    if (discRow.children[1].textContent !== extra.toFixed(2)) discRow.children[1].textContent = extra.toFixed(2);
    if (discRow.children[1].style.color !== "rgb(176, 0, 0)" && discRow.children[1].style.color !== "#b00000") {
      discRow.children[1].style.color = "#b00000";
    }
    if (netRow.children[1].textContent !== net.toFixed(2)) netRow.children[1].textContent = net.toFixed(2);
    netRow.children[1].style.fontWeight = "800";
  }
  function armCartDiscount() {
    if (typeof window.calculateAll === "function" && !window.calculateAll.__ameDiscRow) {
      var prev = window.calculateAll;
      var wrapped = function () {
        var result = prev.apply(this, arguments);
        paintCartDiscount();
        return result;
      };
      wrapped.__ameDiscRow = true;
      window.calculateAll = wrapped;
    }
    paintCartDiscount();
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", armCartDiscount);
  else armCartDiscount();
  window.addEventListener("load", armCartDiscount);
  window.setTimeout(armCartDiscount, 400);
  document.addEventListener("click", function (event) {
    var cash = event.target && event.target.closest ? event.target.closest("#amePosCashPaid") : null;
    if (!cash || typeof window.calculateAll !== "function") return;
    window.calculateAll();
  }, true);
  function shutProductPanel() {
    var input = document.getElementById("p-search");
    if (input) input.value = "";
    if (typeof window.closeProductSearch === "function") {
      try { window.closeProductSearch(); } catch (err) {}
    }
    var modal = document.getElementById("ameProductSearchModal");
    if (modal) {
      modal.setAttribute("hidden", "hidden");
      modal.classList.remove("ame-charge-modal-live");
      modal.style.setProperty("display", "none", "important");
    }
    if (document.body) document.body.classList.remove("ame-product-search-open");
    document.documentElement.classList.remove("ame-charge-product-open");
    document.documentElement.classList.remove("ame-charge-product-pending");
  }
  document.addEventListener("input", function (event) {
    if (!event.target || event.target.id !== "p-search") return;
    var modal = document.getElementById("ameProductSearchModal");
    if (!modal) return;
    modal.style.removeProperty("display");
    modal.removeAttribute("hidden");
  }, true);
  document.addEventListener("pointerdown", function (event) {
    var hit = event.target && event.target.closest ? event.target.closest("#search-res .res-item") : null;
    if (!hit || !hit._ameProduct) return;
    var product = hit._ameProduct;
    if (!product.is_old_battery && window.AME_SELL_WITHOUT_STOCK !== true && Number(product.stock) <= 0) return;
    hit.dataset.amePicked = "1";
    event.preventDefault();
    event.stopPropagation();
    shutProductPanel();
    window.setTimeout(function () {
      if (typeof window.addToCart === "function") window.addToCart(product);
    }, 16);
  }, true);
  document.addEventListener("click", function (event) {
    var hit = event.target && event.target.closest ? event.target.closest("#search-res .res-item") : null;
    if (!hit || hit.dataset.amePicked !== "1") return;
    event.preventDefault();
    event.stopPropagation();
    delete hit.dataset.amePicked;
    shutProductPanel();
  }, true);
  function cleanLine(value) {
    return String(value || "").replace(/\s+/g, " ").trim();
  }
  function orderedMemoText(root) {
    if (!root) return "";
    var lines = [];
    function add(value) {
      var text = cleanLine(value);
      if (text && lines[lines.length - 1] !== text) lines.push(text);
    }
    var head = root.querySelector(".memo-head, .tm-head, .memo-header");
    if (head) head.querySelectorAll("h1, p, .memo-badge, .ame-logo-eid, .ame-memo-side").forEach(function (el) { add(el.innerText); });
    root.querySelectorAll(".memo-meta-item").forEach(function (item) {
      var label = item.querySelector(".lbl");
      var value = item.querySelector(".val");
      add((label ? cleanLine(label.innerText) : "") + (value ? "    " + cleanLine(value.innerText) : ""));
    });
    root.querySelectorAll(".memo-sum-row, .sabek-line, .ame-sale-line, .total-due-line").forEach(function (row) {
      var cells = row.querySelectorAll("td");
      if (cells.length >= 2) {
        add(cleanLine(cells[0].innerText) + "    " + cleanLine(cells[cells.length - 1].innerText));
        return;
      }
      var parts = [];
      Array.prototype.forEach.call(row.children, function (el) {
        if (el.nodeType === 1) {
          var bit = cleanLine(el.innerText);
          if (bit) parts.push(bit);
        }
      });
      if (parts.length >= 2) add(parts[0] + "    " + parts.slice(1).join(" "));
    });
    root.querySelectorAll("table").forEach(function (table) {
      var serial = 0;
      table.querySelectorAll("tbody tr").forEach(function (row) {
        var cells = Array.prototype.map.call(row.cells || [], function (cell) { return cleanLine(cell.innerText); }).filter(Boolean);
        if (!cells.length) return;
        serial += 1;
        var hasSerial = /^\d+$/.test(cells[0]);
        var number = hasSerial ? cells[0] : String(serial);
        var rest = hasSerial ? cells.slice(1) : cells;
        add(number + ". " + rest.join(" · "));
      });
    });
    root.querySelectorAll(".memo-foot p, .rv-settle-proof").forEach(function (node) {
      add(node.innerText);
    });
    return lines.join("\n");
  }
  window.ameMemoOrderedText = orderedMemoText;
  function rememberShareText(root) {
    var text = orderedMemoText(root);
    if (!text) return "";
    window.AME_MEMO = window.AME_MEMO || {};
    window.AME_MEMO.text = text;
    return text;
  }
  function dropOldPurchase(root) {
    if (!root || !root.querySelectorAll) return;
    Array.prototype.forEach.call(root.querySelectorAll(".pv-header, .pv-section, .pv-info-grid, .pv-body, .pv-table"), function (node) {
      if (node.parentNode) node.remove();
    });
    Array.prototype.forEach.call(root.querySelectorAll("div, section, p"), function (node) {
      if (!node.parentNode || node.closest(".ame-pret-sheet, .memo-head, .ame-op-stamp")) return;
      var text = (node.textContent || "");
      if (text.indexOf("Quality Inspection") !== -1 || text.indexOf("Return History") !== -1 || text.indexOf("সাপ্লায়ারের প্রতিক্রিয়া") !== -1 || text.indexOf("ক্রয় ফেরত সম্পন্ন") !== -1) {
        node.remove();
      }
    });
  }
  function pairChildren(row) {
    var table = row.querySelector("table[data-ame-pair-table]");
    if (table) {
      var kids = [];
      Array.prototype.forEach.call(table.querySelectorAll("td"), function (cell) {
        Array.prototype.forEach.call(cell.childNodes, function (node) {
          if (node.nodeType === 1) kids.push(node);
        });
      });
      var holder = table.parentNode && table.parentNode.classList.contains("ds-table-scroll") ? table.parentNode : table;
      kids.forEach(function (kid) { row.insertBefore(kid, holder); });
      if (holder.parentNode) holder.remove();
      row.removeAttribute("data-ame-pair");
      return kids;
    }
    var kids = [];
    Array.prototype.forEach.call(row.children, function (el) {
      if (el.nodeType === 1 && !el.classList.contains("ds-table-scroll")) kids.push(el);
    });
    return kids;
  }
  function hardenSharePairs(root) {
    if (!root || !root.querySelectorAll) return;
    dropOldPurchase(root);
    Array.prototype.forEach.call(root.querySelectorAll(".memo-sum-row, .sabek-line, .ame-sale-line, .total-due-line, .memo-meta-item"), function (row) {
      if (row.querySelector(".sabek-line, .memo-sum-row, .total-due-line")) return;
      var kids = pairChildren(row);
      if (kids.length < 2) return;
      var saleWhenRow = !!(row.classList && row.classList.contains("memo-sale-when-row"));
      row.style.setProperty("display", "flex", "important");
      row.style.setProperty("flex-direction", "row", "important");
      row.style.setProperty("flex-wrap", "nowrap", "important");
      row.style.setProperty("justify-content", "space-between", "important");
      row.style.setProperty("align-items", saleWhenRow ? "flex-start" : "center", "important");
      row.style.setProperty("width", "100%", "important");
      row.style.setProperty("max-width", "none", "important");
      row.style.setProperty("gap", "12px", "important");
      if (saleWhenRow) {
        row.style.setProperty("overflow", "visible", "important");
      }
      kids.forEach(function (kid, index) {
        var last = index === kids.length - 1;
        var stackedWhen = !!(kid.classList && (kid.classList.contains("memo-sale-when") || kid.querySelector(".memo-sale-time")));
        kid.style.setProperty("display", stackedWhen ? "flex" : "block", "important");
        if (stackedWhen) {
          kid.style.setProperty("flex-direction", "column", "important");
          kid.style.setProperty("align-items", "flex-end", "important");
          kid.style.setProperty("flex", "1 1 auto", "important");
          kid.style.setProperty("min-width", "0", "important");
          kid.style.setProperty("max-width", "100%", "important");
          kid.style.setProperty("white-space", "normal", "important");
          kid.style.setProperty("overflow", "visible", "important");
        } else {
          kid.style.setProperty("flex", last ? "0 0 auto" : "1 1 auto", "important");
          kid.style.setProperty("max-width", "none", "important");
          kid.style.setProperty("white-space", "nowrap", "important");
          kid.style.setProperty("word-break", "keep-all", "important");
          kid.style.setProperty("overflow-wrap", "normal", "important");
        }
        kid.style.setProperty("width", "auto", "important");
        kid.style.setProperty("text-align", last ? "right" : "left", "important");
        if (last) kid.style.setProperty("margin-left", "auto", "important");
      });
    });
  }
  function fixShareLayout(root) {
    var host = document.getElementById("ame-memo-capture-host");
    if (host) {
      host.style.setProperty("white-space", "normal", "important");
      host.style.setProperty("width", "auto", "important");
      host.style.setProperty("height", "auto", "important");
      host.style.setProperty("overflow", "visible", "important");
      host.style.setProperty("clip", "auto", "important");
      host.style.setProperty("left", "-12000px", "important");
      host.style.setProperty("top", "0", "important");
    }
    if (!root) return;
    dropMemoExtraTotals(root);
    hardenSharePairs(root);
    root.querySelectorAll("table").forEach(function (table) {
      table.style.setProperty("display", "table", "important");
      table.style.setProperty("width", "100%", "important");
      table.style.setProperty("border-collapse", "collapse", "important");
    });
    root.querySelectorAll("thead").forEach(function (el) { el.style.setProperty("display", "table-header-group", "important"); });
    root.querySelectorAll("tbody").forEach(function (el) { el.style.setProperty("display", "table-row-group", "important"); });
    root.querySelectorAll("tr").forEach(function (el) { el.style.setProperty("display", "table-row", "important"); });
    root.querySelectorAll("th,td").forEach(function (el) {
      el.style.setProperty("display", "table-cell", "important");
      el.style.setProperty("writing-mode", "horizontal-tb", "important");
      el.style.setProperty("word-break", "keep-all", "important");
      el.style.setProperty("overflow-wrap", "normal", "important");
      setImportant(el, "white-space", el.closest(".memo-table") && el.closest(".memo-table").querySelector("[data-k]") ? payCellSpace(el) : "nowrap");
      el.style.setProperty("vertical-align", "middle", "important");
    });
    paintWatermarks(root);
    repairPayTable(root);
  }
  function armShareOrder() {
    if (typeof window.ameMemoCapture === "function" && !window.ameMemoCapture.__ordered) {
      var original = window.ameMemoCapture;
      var wrapped = function (action, fileBase, elementId) {
        if (document.body && document.body.getAttribute("data-ame-share-run") === "1") {
          return Promise.resolve();
        }
        if (document.body) document.body.setAttribute("data-ame-share-run", "1");
        var node = document.getElementById(elementId || "memo-container") || document.querySelector(".memo-wrapper, .invoice-box, #spayMemo");
        if (document.body && (document.body.classList.contains("ame-purchase-memo-page") || document.body.classList.contains("ame-sale-return-memo") || document.body.classList.contains("ame-customer-pay-receipt") || document.body.classList.contains("ame-payment-receipt"))) {
          document.body.classList.add("ame-sales-invoice-page");
        }
        if (node) {
          dropOldPurchase(node);
          dropMemoExtraTotals(node);
          hardenSharePairs(node);
          paintWatermarks(node);
        }
        rememberShareText(node);
        var result;
        try {
          result = original.apply(this, arguments);
        } catch (err) {
          if (document.body) document.body.removeAttribute("data-ame-share-run");
          throw err;
        }
        var clone = document.getElementById("ame-memo-capture-clone");
        if (clone) fixShareLayout(clone);
        var finish = function () {
          if (document.body) document.body.removeAttribute("data-ame-share-run");
        };
        if (result && typeof result.finally === "function") result.finally(finish);
        else finish();
        return result;
      };
      wrapped.__ordered = true;
      window.ameMemoCapture = wrapped;
    }
    if (typeof window.html2canvas === "function" && !window.html2canvas.__ameOrder) {
      var canvas = window.html2canvas;
      var hooked = function (node) {
        if (node && node.id === "ame-memo-capture-clone") fixShareLayout(node);
        return canvas.apply(this, arguments);
      };
      hooked.__ameOrder = true;
      window.html2canvas = hooked;
    }
  }
  document.addEventListener("click", function (event) {
    var button = event.target && event.target.closest
      ? event.target.closest("a.inv-btn-wa, button.inv-btn-wa, .inv-btn-tg, [data-inv-act], a[href*='wa.me'], a[href*='t.me/share']")
      : null;
    if (!button) return;
    var root = document.getElementById("memo-container") || document.querySelector(".memo-wrapper, .invoice-box, #spayMemo");
    var text = rememberShareText(root);
    if (!text || !button.href) return;
    try {
      var url = new URL(button.href);
      if (url.hostname === "wa.me" || url.hostname === "api.whatsapp.com" || url.hostname === "t.me") {
        url.searchParams.set("text", text);
        button.href = url.toString();
      }
    } catch (e) {}
  }, true);
  var shareWatch = 0;
  function watchShareHooks(ms) {
    if (shareWatch) return;
    var left = ms;
    shareWatch = window.setInterval(function () {
      armShareOrder();
      left -= 200;
      var canvasReady = typeof window.html2canvas !== "function" || window.html2canvas.__ameOrder;
      if (left <= 0 || (window.ameMemoCapture && window.ameMemoCapture.__ordered && canvasReady && typeof window.html2canvas === "function")) {
        window.clearInterval(shareWatch);
        shareWatch = 0;
      }
    }, 200);
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", function () { armShareOrder(); watchShareHooks(4000); });
  else { armShareOrder(); watchShareHooks(4000); }
  window.addEventListener("load", armShareOrder);
  document.addEventListener("click", function () { watchShareHooks(8000); }, true);
  var inkQueued = false;
  function queueInk() {
    if (inkQueued) return;
    inkQueued = true;
    requestAnimationFrame(function () {
      inkQueued = false;
      inkAll();
    });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", inkAll);
  else inkAll();
  window.addEventListener("load", inkAll);
  var shareLayoutPass = false;
  new MutationObserver(function () {
    if (shareLayoutPass) return;
    shareLayoutPass = true;
    try {
      var clone = document.getElementById("ame-memo-capture-clone");
      if (clone) fixShareLayout(clone);
      queueInk();
    } finally {
      shareLayoutPass = false;
    }
  }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ["style", "class"] });

  function guardSupplier() {
    var form = document.getElementById("supProfileForm");
    if (!form || form.dataset.guarded === "1") return;
    form.dataset.guarded = "1";
    form.addEventListener("submit", function (event) {
      if (form.dataset.sending === "1") {
        event.preventDefault();
        return;
      }
      var name = form.querySelector('[name="name"]');
      if (!name || !String(name.value || "").trim()) {
        event.preventDefault();
        window.alert("সাপ্লায়ারের নাম আবশ্যক।");
        return;
      }
      var phone = form.querySelector('[name="phone"]');
      var digits = phone ? String(phone.value || "").replace(/\D/g, "") : "";
      if (digits && (digits.length < 10 || digits.length > 15)) {
        event.preventDefault();
        window.alert("মোবাইল নম্বর ১০ থেকে ১৫ অঙ্কের মধ্যে দিন।");
        return;
      }
      form.dataset.sending = "1";
    });
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", guardSupplier);
  } else {
    guardSupplier();
  }
})();

(function () {
  if (window.__ameReturnDesk) return;
  if (!/\/modules\/(returns|purchase\/returns)\//.test(location.pathname)) return;
  window.__ameReturnDesk = true;
  var current = document.querySelector("script[src*='ame-desktop-site.js']");
  var version = "10.98.1422";
  if (current && current.src.indexOf("v=") !== -1) version = current.src.split("v=")[1].split("&")[0];
  var script = document.createElement("script");
  script.src = "/assets/js/return-desk.js?v=" + encodeURIComponent(version);
  document.head.appendChild(script);
})();
