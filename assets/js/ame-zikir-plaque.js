/* Spread the zikir sentence across the empty strip between the type toggle and Home. */
(function () {
  function fill() {
    var box = document.querySelector("#main-content > .ame-page-nav .ame-zikir-khala");
    if (!box) return;
    box.style.letterSpacing = "0px";
    var extra = box.clientWidth - box.scrollWidth;
    var n = Math.max(((box.textContent || "").trim().length) - 1, 1);
    if (extra > 10) {
      box.style.letterSpacing = (extra / n) + "px";
    }
  }
  function run() {
    fill();
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(fill).catch(function () {});
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", run);
  } else {
    run();
  }
  window.addEventListener("resize", fill);
})();
