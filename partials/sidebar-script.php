<script>
/**
 * Sidebar Accordion + Navigation (class-based; AI Studio sidebar CSS compatible)
 */

function toggleAccordion(id) {
    const target = document.getElementById(id);
    if (!target) { return; }
    const parent = target.parentElement;

    document.querySelectorAll('.menu-list').forEach(list => {
        if (list.id !== id) {
            list.classList.add('hidden');
            list.parentElement.classList.remove('active-menu');
        }
    });

    target.classList.toggle('hidden');
    parent.classList.toggle('active-menu');
}

(function ameSidebarNavController() {
    'use strict';

    function syncLegacyLayout(isOpen) {
        var main = document.getElementById('main-content');
        if (!main) {
            return;
        }
        if (
            isOpen
            && window.innerWidth > 768
            && !(document.body && document.body.classList.contains('ame-pos-terminal-page'))
        ) {
            main.style.marginLeft = 'var(--sb-width, 284px)';
        } else {
            main.style.marginLeft = '';
        }
    }

    function openNav() {
        var sidebar = document.getElementById('mySidebar');
        var backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar) {
            if (typeof console !== 'undefined') {
                console.warn('Aponshop: #mySidebar not found');
            }
            return false;
        }

        var isActive = sidebar.classList.toggle('active');
        if (backdrop) {
            backdrop.classList.toggle('active', isActive);
        }
        document.body.style.overflow = isActive ? 'hidden' : '';

        /* পুরনো core-shield.js শুধু width বদলাত — নতুন CSS left + .active ব্যবহার করে */
        sidebar.style.width = '';
        sidebar.style.maxWidth = '';
        if (!isActive) {
            sidebar.style.left = '';
        }

        syncLegacyLayout(isActive);
        return isActive;
    }

    function closeNav() {
        var sidebar = document.getElementById('mySidebar');
        if (sidebar && sidebar.classList.contains('active')) {
            openNav();
        }
    }

    openNav._ameSidebarNavV3 = true;
    window.openNav = openNav;
    window.closeNav = closeNav;

    window.addEventListener('load', function () {
        if (!window.openNav || !window.openNav._ameSidebarNavV3) {
            window.openNav = openNav;
            window.closeNav = closeNav;
        }
    });
})();
</script>