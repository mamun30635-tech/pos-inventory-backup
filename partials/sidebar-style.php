<style>
:root {
    --sb-bg: #FFFFFF;
    --sb-bg-2: #F8FAFC;
    --sb-text: #0F172A;
    --sb-text-muted: #64748B;
    --sb-accent: #1D4ED8;
    --sb-active-bg: #EFF6FF;
    --sb-hover-bg: #F1F5F9;
    --sb-border: #E2E8F0;
    --sb-icon-bg: #EFF6FF;
    --sb-icon-color: #1D4ED8;
    --sb-width: 284px;
    --sb-transition: cubic-bezier(0.22, 1, 0.36, 1);
}

.hidden { display: none !important; }

.sidebar-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.38);
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
    z-index: 9998;
}
.sidebar-backdrop.active { display: block; }

.custom-sidebar {
    height: 100vh;
    height: 100dvh;
    width: var(--sb-width);
    position: fixed;
    top: 0;
    left: calc(-1 * var(--sb-width));
    background: var(--sb-bg) !important;
    background-image: none !important;
    transition: left 0.32s var(--sb-transition);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    z-index: 9999;
    box-shadow: 0 20px 48px rgba(15, 23, 42, 0.14), 0 0 0 1px rgba(15, 23, 42, 0.06) !important;
    border: 0 !important;
    font-family: 'Noto Sans Bengali', 'Hind Siliguri', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    -webkit-font-smoothing: antialiased;
}

.custom-sidebar.active { left: 0 !important; }

.sidebar-close-btn {
    position: absolute;
    top: 14px;
    right: 12px;
    background: #FFFFFF !important;
    border: 1px solid var(--sb-border) !important;
    color: #475569 !important;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    cursor: pointer;
    transition: background-color 0.15s, color 0.15s, border-color 0.15s;
}
.sidebar-close-btn svg { width: 16px; height: 16px; display: block; }
.sidebar-close-btn:hover { background: #F1F5F9 !important; color: #0F172A !important; border-color: #CBD5E1 !important; }

.sidebar-brand-header {
    padding: 16px 46px 15px 16px;
    background: var(--sb-bg-2) !important;
    border: 0 !important;
    border-bottom: 1px solid var(--sb-border) !important;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}

.brand-logo {
    width: 40px;
    height: 40px;
    min-width: 40px;
    background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 100%) !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF !important;
    font-weight: 800;
    font-size: 16px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.18);
}

.brand-info { min-width: 0; flex: 1; margin-left: 0; }
.brand-info h4 {
    color: #0F172A;
    font-size: 14.5px;
    font-weight: 700;
    line-height: 1.25;
    margin: 0 0 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.brand-tagline {
    display: block;
    color: #64748B;
    font-size: 11px;
    font-weight: 500;
    margin: 0 0 4px;
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.status-indicator {
    font-size: 10.5px;
    font-weight: 600;
    color: #059669;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.ping-dot {
    height: 6px;
    width: 6px;
    background: #10B981;
    border-radius: 50%;
    display: inline-block;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.22);
}

.sidebar-menu-body {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 10px 10px 18px;
    background: var(--sb-bg) !important;
}
.sidebar-menu-body::-webkit-scrollbar { width: 4px; }
.sidebar-menu-body::-webkit-scrollbar-thumb { background: rgba(15, 23, 42, 0.16); border-radius: 99px; }

.sidebar-footer {
    padding: 12px 14px;
    border-top: 1px solid var(--sb-border) !important;
    background: var(--sb-bg-2) !important;
    flex-shrink: 0;
}
.user-pill {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.user-pill-meta {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
}
.user-pill-avatar {
    width: 30px;
    height: 30px;
    min-width: 30px;
    border-radius: 8px;
    background: #E2E8F0;
    color: #0F172A;
    font-size: 12px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.user-pill-name {
    color: #0F172A;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.user-pill-logout {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    color: #DC2626;
    background: rgba(220, 38, 38, 0.08);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: background-color 0.15s;
}
.user-pill-logout svg { width: 16px; height: 16px; display: block; }
.user-pill-logout:hover { background: rgba(220, 38, 38, 0.16); }
</style>