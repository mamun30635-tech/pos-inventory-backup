/* Pin every POS overlay to the visible screen, including Chrome Desktop site.
 * 10.98.1348 — charge-viewport-fix owns product/customer pop layout; no body MO on hot path. */
(function () {
  "use strict";
  var root = document.documentElement;
  var ticking = false;

  function chargeFixActive() {
    return !!window.__ameChargeViewportFix;
  }

  function viewBox() {
    var v = window.visualViewport;
    if (v) {
      return { top: v.offsetTop, left: v.offsetLeft, w: v.width, h: v.height };
    }
    return { top: 0, left: 0, w: window.innerWidth, h: window.innerHeight };
  }

  function setVar(name, value) {
    root.style.setProperty(name, value);
  }

  function setViewVars() {
    var vp = viewBox();
    setVar("--ame-vv-top", Math.round(vp.top) + "px");
    setVar("--ame-vv-left", Math.round(vp.left) + "px");
    setVar("--ame-vv-width", Math.round(vp.w) + "px");
    setVar("--ame-vv-height", Math.round(vp.h) + "px");
  }

  function centerBox(widthCap, heightRatio, topVar, leftVar, widthVar, maxVar) {
    var vp = viewBox();
    var pad = 12;
    var width = Math.max(220, Math.min(widthCap, vp.w - pad * 2));
    var maxH = Math.max(160, Math.min(vp.h - pad * 2, Math.round(vp.h * heightRatio)));
    var left = vp.left + (vp.w - width) / 2;
    var top = vp.top + Math.max(pad, (vp.h - maxH) / 2);
    setVar(topVar, Math.round(top) + "px");
    setVar(leftVar, Math.round(left) + "px");
    setVar(widthVar, Math.round(width) + "px");
    setVar(maxVar, Math.round(maxH) + "px");
  }

  function pinSearchBox(widthCap, heightRatio, topVar, leftVar, widthVar, maxVar, anchorId) {
    var vp = viewBox();
    var pad = 8;
    var width = Math.max(220, Math.min(widthCap, vp.w - pad * 2));
    var keyboardOpen = vp.h < Math.max(320, window.innerHeight * 0.72);
    var ratio = keyboardOpen ? Math.min(heightRatio, 0.9) : heightRatio;
    var maxH = Math.max(140, Math.min(vp.h - pad * 2 - 12, Math.round(vp.h * ratio)));
    var left = vp.left + Math.max(pad, (vp.w - width) / 2);
    var top = vp.top + pad;
    var anchor = anchorId ? document.getElementById(anchorId) : null;
    if (anchor && typeof anchor.getBoundingClientRect === "function") {
      var rect = anchor.getBoundingClientRect();
      if (rect.bottom > 0 && rect.bottom < vp.h - 72) {
        top = vp.top + rect.bottom + 6;
        maxH = Math.max(120, Math.min(maxH, vp.top + vp.h - top - pad));
      }
    }
    if (top + maxH > vp.top + vp.h - pad) {
      maxH = Math.max(120, vp.top + vp.h - top - pad);
    }
    if (maxH < 120) {
      top = vp.top + pad;
      maxH = Math.max(120, vp.h - pad * 2 - 12);
    }
    setVar(topVar, Math.round(top) + "px");
    setVar(leftVar, Math.round(left) + "px");
    setVar(widthVar, Math.round(width) + "px");
    setVar(maxVar, Math.round(maxH) + "px");
  }

  function isChargeHotTarget(node) {
    if (!node || node.nodeType !== 1 || !node.closest) {
      return false;
    }
    return !!node.closest(
      "#ameProductChargeHost, #search-res, #posCustomerSearchList, #cart-body, .ame-charge-scroll-list, #ameProductSearchModal, #ameCustomerSuggestModal"
    );
  }

  function fit() {
    ticking = false;
    var charge = chargeFixActive();
    if (!charge) {
      setViewVars();
      pinSearchBox(720, 0.78, "--ame-product-pop-top", "--ame-product-pop-left", "--ame-product-pop-width", "--ame-product-pop-max", "p-search");
      pinSearchBox(720, 0.78, "--ame-customer-pop-top", "--ame-customer-pop-left", "--ame-customer-pop-width", "--ame-customer-pop-max", "posCustomerInfoField");
    }
    centerBox(280, 0.5, "--ame-recent-top", "--ame-recent-left", "--ame-recent-w", "--ame-recent-max");
    centerBox(320, 0.45, "--ame-eng-top", "--ame-eng-left", "--ame-eng-w", "--ame-eng-max");
    centerBox(640, 0.86, "--ame-fold-top", "--ame-fold-left", "--ame-fold-width", "--ame-fold-max");
  }

  function schedule() {
    if (ticking) {
      return;
    }
    ticking = true;
    if (typeof requestAnimationFrame === "function") {
      requestAnimationFrame(fit);
    } else {
      fit();
    }
  }

  function watch(el, opts) {
    if (!el || typeof MutationObserver !== "function") {
      return;
    }
    if (chargeFixActive() && (el.id === "search-res" || el.id === "posCustomerSearchList")) {
      return;
    }
    new MutationObserver(function (mutations) {
      if (chargeFixActive()) {
        for (var i = 0; i < mutations.length; i++) {
          if (isChargeHotTarget(mutations[i].target)) {
            return;
          }
        }
      }
      schedule();
    }).observe(el, opts || {
      attributes: true,
      childList: true,
      subtree: true,
      attributeFilter: ["hidden", "class", "style"]
    });
  }

  function onViewportEvent(event) {
    if (chargeFixActive() && event && event.target && event.target !== document && event.target !== document.documentElement) {
      if (isChargeHotTarget(event.target)) {
        return;
      }
    }
    schedule();
  }

  function showNotice(message, withCancel) {
    return new Promise(function (resolve) {
      var old = document.getElementById("amePosAsk");
      if (old) {
        old.remove();
      }
      var rootEl = document.createElement("div");
      rootEl.id = "amePosAsk";
      rootEl.className = "ame-cash-ask";
      var card = document.createElement("div");
      card.className = "ame-cash-ask-card";
      card.setAttribute("role", "dialog");
      var body = document.createElement("p");
      body.className = "ame-cash-ask-bubble";
      body.textContent = String(message || "");
      var actions = document.createElement("div");
      actions.className = "ame-cash-ask-actions";
      var ok = document.createElement("button");
      ok.type = "button";
      ok.className = "ame-cash-ask-yes";
      ok.textContent = "ঠিক আছে";
      function close(value) {
        rootEl.remove();
        resolve(value);
      }
      ok.addEventListener("click", function () {
        close(true);
      });
      actions.appendChild(ok);
      if (withCancel) {
        var no = document.createElement("button");
        no.type = "button";
        no.className = "ame-cash-ask-no";
        no.textContent = "না";
        no.addEventListener("click", function () {
          close(false);
        });
        actions.appendChild(no);
      }
      card.appendChild(body);
      card.appendChild(actions);
      rootEl.appendChild(card);
      rootEl.addEventListener("click", function (e) {
        if (e.target === rootEl) {
          close(!withCancel);
        }
      });
      document.body.appendChild(rootEl);
      ok.focus();
    });
  }

  function patchNative() {
    if (window.__amePosAskPatched) {
      return;
    }
    window.__amePosAskPatched = true;
    window.alert = function (message) {
      showNotice(message, false);
    };
  }

  function boot() {
    if (!document.body || !document.body.classList.contains("ame-pos-terminal-page")) {
      return;
    }
    patchNative();
    fit();
    [
      "search-res",
      "posCustomerSearchList",
      "amePosRecentFlyout",
      "ameCustomItemBox",
      "amePosServiceBox"
    ].forEach(function (id) {
      watch(document.getElementById(id));
    });
    document.querySelectorAll(".ame-eng-search-res").forEach(watch);
    if (typeof MutationObserver === "function" && !chargeFixActive()) {
      new MutationObserver(function (mutations) {
        for (var i = 0; i < mutations.length; i++) {
          if (isChargeHotTarget(mutations[i].target)) {
            return;
          }
        }
        schedule();
      }).observe(document.body, { childList: true, subtree: true });
    }
    window.addEventListener("resize", schedule, { passive: true });
    window.addEventListener("orientationchange", schedule, { passive: true });
    window.addEventListener("scroll", onViewportEvent, { passive: true, capture: true });
    if (window.visualViewport) {
      window.visualViewport.addEventListener("resize", schedule, { passive: true });
      window.visualViewport.addEventListener("scroll", onViewportEvent, { passive: true });
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
  window.addEventListener("load", boot);
})();