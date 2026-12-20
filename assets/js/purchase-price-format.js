/**
 * 10.98.1089 — ক্রয় মডিউলে একই ৳ প্রদর্শন (কমা + দুই দশমিক)।
 */
(function (win) {
    'use strict';

    function round2(n) {
        return Math.round((Number(n) || 0) * 100) / 100;
    }

    function formatTaka(n) {
        var x = round2(n);
        var neg = x < -0.009;
        var abs = Math.abs(x);
        var parts = abs.toFixed(2).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return (neg ? '−' : '') + '৳' + parts.join('.');
    }

    function formatSigned(n) {
        var v = Number(n) || 0;
        if (v < -0.009) {
            return '−' + formatTaka(Math.abs(v)).replace(/^−/, '');
        }
        return formatTaka(v);
    }

    win.amePurchaseFormatTaka = formatTaka;
    win.amePurchaseMoneySigned = formatSigned;
    win.amePcMoney = function (n) {
        return formatTaka(n);
    };
})(window);