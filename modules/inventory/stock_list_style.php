<style>
.stock-page {
    --stock-green: #15803d;
    --stock-black: #0f172a;
    --stock-red: #b91c1c;
    --stock-white: #ffffff;
    --stock-bg: #f8fafc;
    --stock-border: #e2e8f0;
    min-height: 100vh;
    padding: 14px;
    box-sizing: border-box;
    background: var(--stock-bg);
    color: var(--stock-black);
}

.stock-shell {
    width: 100%;
    max-width: none;
    margin: 0 auto;
    overflow: hidden;
    background: var(--stock-white);
    border: 1px solid var(--stock-border);
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.05);
}

.stock-heading {
    padding: 16px 18px;
    background: var(--stock-green);
    color: #ffffff;
}

.stock-heading h2 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 4px;
    font-size: 26px;
    letter-spacing: 0;
    color: #ffffff;
}

.stock-heading p {
    margin: 0;
    color: #ffffff;
    font-size: 16px;
    font-weight: 700;
}

.stock-toolbar {
    display: grid;
    grid-template-columns: 1fr;
    gap: 11px;
    padding: 16px;
    border-bottom: 1px solid var(--stock-border);
}

.stock-search {
    width: 100%;
    min-width: 0;
    height: 44px;
    padding: 0 14px;
    box-sizing: border-box;
    border: 1px solid var(--stock-border);
    border-radius: 8px;
    font-size: 18px;
    font-weight: 800;
    color: var(--stock-black);
    background: #ffffff;
    outline: none;
}

.stock-search:focus {
    border-color: var(--stock-green);
    box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.15);
}

.stock-actions {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}

.stock-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 44px;
    padding: 8px 12px;
    box-sizing: border-box;
    border: 1px solid transparent;
    border-radius: 8px;
    color: #ffffff;
    text-decoration: none;
    font-size: 16px;
    font-weight: 800;
    text-align: center;
}

.stock-action.green { background: var(--stock-green); }
.stock-action.outline {
    background: var(--stock-white);
    border-color: var(--stock-green);
    color: var(--stock-black);
}
.stock-action.outline .stock-icon { color: var(--stock-green); }
.stock-action.red { background: var(--stock-red); }

.stock-icon {
    width: 18px;
    height: 18px;
    flex: 0 0 18px;
}

.stock-heading .stock-icon {
    width: 26px;
    height: 26px;
    flex-basis: 26px;
}

.stock-action.green:hover,
.stock-edit:hover { background: #166534; color: #ffffff; }
.stock-action.outline:hover { background: #f0fdf4; color: var(--stock-black); }
.stock-action.red:hover { background: #991b1b; color: #ffffff; }
.stock-action:focus-visible,
.stock-edit:focus-visible {
    outline: 3px solid var(--stock-green);
    outline-offset: 2px;
}

.stock-table-wrap {
    padding: 16px;
    overflow-x: auto;
}

.stock-table {
    width: 100%;
    border-collapse: collapse;
}

.stock-table th {
    padding: 12px;
    background: var(--stock-green);
    color: #ffffff;
    text-align: left;
    vertical-align: middle;
    font-size: 16px;
    font-weight: 800;
}

.stock-table td {
    padding: 12px;
    border-bottom: 1px solid var(--stock-border);
    vertical-align: middle;
    font-size: 17px;
    font-weight: 800;
    background: #ffffff;
}

.stock-product {
    display: flex;
    align-items: center;
    gap: 11px;
}

.stock-qr {
    width: 48px;
    height: 48px;
    padding: 3px;
    border: 1px solid var(--stock-border);
    border-radius: 7px;
    background: #ffffff;
    flex: 0 0 48px;
    box-sizing: content-box;
    object-fit: contain;
}

.stock-name {
    color: var(--stock-black);
    font-size: 18px;
    font-weight: 800;
    line-height: 1.35;
}

.stock-code {
    display: inline-block;
    margin-top: 4px;
    color: var(--stock-black);
    font-size: 16px;
    font-weight: 800;
}

.stock-meta {
    display: block;
    margin-top: 4px;
    color: var(--stock-black);
    font-size: 14px;
}

.stock-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    background: #ECFDF5;
    color: var(--stock-green);
    font-size: 18px;
    font-weight: 800;
}

.stock-badge.low {
    background: #FEF2F2;
    color: var(--stock-red);
}

.stock-price {
    color: var(--stock-black);
    font-weight: 900;
}

.stock-kpd {
    display: flex;
    flex-direction: column;
    gap: 3px;
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
}
.stock-status {
    display: inline-block;
    margin-left: 6px;
    padding: 1px 7px;
    border-radius: 999px;
    border: 1px solid var(--stock-red);
    background: #fef2f2;
    color: var(--stock-red);
    font-size: 14px;
    font-style: normal;
    font-weight: 800;
    text-transform: uppercase;
}
.stock-status.old {
    border-color: var(--stock-black);
    background: #f8fafc;
    color: var(--stock-black);
}
.stock-status.db {
    border-color: var(--stock-green);
    background: #f0fdf4;
    color: var(--stock-green);
    text-transform: none;
}
.stock-table tbody tr.is-db-row > td {
    background: #ffffff;
}
.stock-match-info {
    margin: 0 16px 8px;
    font-size: 14px;
    font-weight: 700;
    color: var(--stock-black);
}
.stock-match-info.is-error {
    color: var(--stock-red);
}

.stock-edit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 8px;
    background: var(--stock-green);
    color: #ffffff;
    text-decoration: none;
    font-size: 16px;
    font-weight: 800;
}

.stock-message {
    margin: 16px;
    padding: 22px;
    border-radius: 12px;
    text-align: center;
}

.stock-message.empty {
    background: var(--stock-bg);
    color: var(--stock-black);
    font-size: 18px;
    font-weight: 800;
}

.stock-message.error {
    background: #fef2f2;
    color: var(--stock-red);
    border: 1px solid var(--stock-red);
}

html body #main-content .stock-page .stock-heading,
html body #main-content .stock-page .stock-table thead th,
html body #main-content .stock-page a.stock-action.green,
html body #main-content .stock-page a.stock-edit,
html body #main-content .stock-page #stockPager button {
    background: #15803d !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
}

html body #main-content .stock-page .stock-heading :is(h2, p, span, svg),
html body #main-content .stock-page .stock-table thead th *,
html body #main-content .stock-page a.stock-edit .stock-icon {
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
}

html body #main-content .stock-page a.stock-action.outline,
html body #main-content .stock-page a.stock-action.outline span {
    color: #0f172a !important;
    -webkit-text-fill-color: #0f172a !important;
}

html body #main-content .stock-page a.stock-action.outline .stock-icon {
    color: #15803d !important;
    -webkit-text-fill-color: #15803d !important;
}

html body #main-content .stock-page a.stock-action.red {
    background: #b91c1c !important;
}

html body #main-content .stock-page .stock-name,
html body #main-content .stock-page .stock-status.old {
    color: #0f172a !important;
    -webkit-text-fill-color: #0f172a !important;
}

html body #main-content .stock-page .stock-status {
    color: #b91c1c !important;
    -webkit-text-fill-color: #b91c1c !important;
}

html body #main-content .stock-page .stock-status.db,
html body #main-content .stock-page .stock-message a {
    color: #15803d !important;
    -webkit-text-fill-color: #15803d !important;
}

html body #main-content .stock-page .stock-search:focus {
    border-color: #15803d !important;
    outline-color: #15803d;
}

html body #main-content .stock-page #stockPager button {
    border-color: #15803d !important;
}

html body #main-content .stock-page :is(a.stock-action.green, a.stock-edit):hover,
html body #main-content .stock-page #stockPager button:hover {
    background: #166534 !important;
}

html body #main-content .stock-page a.stock-action.red:hover {
    background: #991b1b !important;
}

@media (min-width: 1000px) {
    .stock-toolbar {
        grid-template-columns: minmax(240px, 1fr) minmax(520px, auto);
        align-items: center;
    }
}

@media (max-width: 650px) {
    .stock-page {
        padding: 8px;
    }

    .stock-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .stock-table-wrap {
        padding: 10px;
        overflow: visible;
    }

    .stock-table,
    .stock-table tbody,
    .stock-table tr,
    .stock-table td {
        display: block;
        width: 100%;
        box-sizing: border-box;
    }

    .stock-table thead {
        display: none;
    }

    .stock-table tr {
        margin-bottom: 12px;
        padding: 12px;
        border: 1px solid var(--stock-border);
        border-left: 5px solid var(--stock-green);
        border-radius: 13px;
        background: #ffffff;
    }

    .stock-table td {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px dashed #e2e8f0;
        text-align: right;
    }

    .stock-table td:first-child {
        display: block;
        text-align: left;
    }

    .stock-table td:last-child {
        border-bottom: 0;
    }

    .stock-table td::before {
        content: attr(data-label);
        color: var(--stock-black);
        font-weight: 800;
        text-align: left;
    }

    .stock-table td:first-child::before {
        display: none;
    }
}
</style>