<?php
/**
 * Aponshop - সাইডবার (Core Frame)
 */
$sidebar_brand = shop_name();
$sidebar_initial = mb_strtoupper(mb_substr($sidebar_brand, 0, 1, 'UTF-8'), 'UTF-8');
$sidebar_user = (string)($_SESSION['username'] ?? t('role_admin'));
$sidebar_user_initial = mb_strtoupper(mb_substr($sidebar_user, 0, 1, 'UTF-8'), 'UTF-8');
?>

<!-- সাইডবার ওভারলে (মোবাইলের জন্য বাইরের অংশ ঝাপসা করা) -->
<div id="sidebarBackdrop" class="sidebar-backdrop" onclick="openNav()"></div>

<!-- মূল সাইডবার এলিমেন্ট -->
<aside id="mySidebar" class="custom-sidebar" data-vd="sidebar" aria-label="Sidebar Navigation">

    <!-- ক্লোজ বাটন -->
    <button type="button" onclick="openNav()" class="sidebar-close-btn" title="<?php echo te('close_menu'); ?>" aria-label="<?php echo te('close_menu'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
        </svg>
    </button>

    <!-- ব্র্যান্ডিং এরিয়া -->
    <div class="sidebar-brand-header">
        <div class="brand-logo" aria-hidden="true"><?php echo htmlspecialchars($sidebar_initial, ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="brand-info">
            <h4 title="<?php echo htmlspecialchars($sidebar_brand, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($sidebar_brand, ENT_QUOTES, 'UTF-8'); ?></h4>
            <small class="brand-tagline"><?php echo htmlspecialchars(shop_tagline(), ENT_QUOTES, 'UTF-8'); ?></small>
            <small class="status-indicator"><span class="ping-dot" aria-hidden="true"></span><span><?php echo te('sidebar_status'); ?></span></small>
        </div>
    </div>

    <!-- মেনু লোডিং এরিয়া (sidebar-menu.php এখানে আসবে) -->
    <nav class="sidebar-menu-body">
        <?php
        $menu_file = __DIR__ . '/sidebar-menu.php';
        if (file_exists($menu_file)) {
            include $menu_file;
        } else {
            echo "<p style='color:#e11d48; padding:15px; font-size:12px;'>" . te('menu_missing') . "</p>";
        }
        ?>
    </nav>

    <!-- সাইডবার ফুটার (ইউজার প্রোফাইল) -->
    <div class="sidebar-footer">
        <div class="user-pill">
            <div class="user-pill-meta">
                <span class="user-pill-avatar" aria-hidden="true"><?php echo htmlspecialchars($sidebar_user_initial, ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="user-pill-name"><?php echo htmlspecialchars($sidebar_user, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <a href="/logout.php" title="<?php echo te('logout'); ?>" aria-label="<?php echo te('logout'); ?>" class="user-pill-logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                </svg>
            </a>
        </div>
    </div>
</aside>