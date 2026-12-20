/* Compat shim — real engine is money-fly.js */
(function (g) {
  'use strict';
  if (g.AmeMoneyFly && g.AmeMoneyFly.play) {
    g.APFly = g.APFly || { play: g.AmeMoneyFly.play };
  }
})(window);
