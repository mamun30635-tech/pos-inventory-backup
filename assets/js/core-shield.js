/**
 * সিরিয়াল ৫৯: এআই ডোম শিল্ড (AME PRO)
 * কাজ: ডুপ্লিকেট ডিক্লারেশন এরর ফিক্স + সাইডবার openNav (class-based, v3 sidebar CSS).
 */

if (typeof aponDOM === 'undefined') {
    window.aponDOM = function (id) {
        const el = document.getElementById(id);
        if (!el) {
            return {
                style: {},
                innerHTML: '',
                value: '',
                classList: { add: function () {}, remove: function () {}, toggle: function () {}, contains: function () { return false; } },
                focus: function () {},
                innerText: ''
            };
        }
        return el;
    };
}

(function () {
    'use strict';

    function openNav() {
        var sidebar = document.getElementById('mySidebar');
        var backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar) {
            return false;
        }
        var isActive = sidebar.classList.toggle('active');
        if (backdrop) {
            backdrop.classList.toggle('active', isActive);
        }
        document.body.style.overflow = isActive ? 'hidden' : '';
        sidebar.style.width = '';
        return isActive;
    }

    function closeNav() {
        var sidebar = document.getElementById('mySidebar');
        if (sidebar && sidebar.classList.contains('active')) {
            openNav();
        } else {
            sidebar = document.getElementById('mySidebar');
            if (sidebar) {
                sidebar.classList.remove('active');
                sidebar.style.width = '';
            }
            var backdrop = document.getElementById('sidebarBackdrop');
            if (backdrop) {
                backdrop.classList.remove('active');
            }
            document.body.style.overflow = '';
            var main = document.getElementById('main-content');
            if (main) {
                main.style.marginLeft = '';
            }
        }
    }

    if (!window.openNav || !window.openNav._ameSidebarNavV3) {
        window.openNav = openNav;
        window.closeNav = closeNav;
    }
})();
