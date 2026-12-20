<?php
/**
 * সাইডবার আইকন সিস্টেম — প্রফেশনাল ERP / SaaS গ্রেড ক্রিস্প ভেক্টর আইকন ও
 * সুষম সফট-টিন্ট চিপ (কোনো ভারী বর্ডার বা একঘেয়ে ডুপ্লিকেট আইকন ছাড়া)।
 */

/** প্রতিটা মডিউল/আইকনের পরিমিত ও আন্তর্জাতিক মানের কালার প্যালেট। */
function ame_sb_color($name)
{
    $colors = [
        'home'            => '#2563EB',
        'pulse'           => '#0D9488',
        'agents'          => '#7C3AED',
        'smart'           => '#0284C7',
        'sales'           => '#059669',
        'pos'             => '#10B981',
        'sale_return'     => '#E11D48',
        'purchase'        => '#0891B2',
        'purchase_return' => '#DC2626',
        'inventory'       => '#D97706',
        'workshop'        => '#6D28D9',
        'customers'       => '#BE185D',
        'suppliers'       => '#1D4ED8',
        'partnership'     => '#4F46E5',
        'transactions'    => '#0369A1',
        'txn_add'         => '#059669',
        'transfer'        => '#4338CA',
        'audit'           => '#0F766E',
        'clipboard'       => '#6366F1',
        'accounts'        => '#1E40AF',
        'hrm'             => '#16A34A',
        'warranty'        => '#15803D',
        'loans'           => '#4F46E5',
        'rental'          => '#0D9488',
        'shop_rent'       => '#CA8A04',
        'reports'         => '#2563EB',
        'live_dash'       => '#0284C7',
        'daily_summary'   => '#0B8043',
        'family'          => '#DB2777',
        'others'          => '#475569',
        'ticker'          => '#0284C7',
        'countdown'       => '#EA580C',
        'appearance'      => '#7C3AED',
        'settings'        => '#334155',
        'expense'         => '#DC2626',
        'atlas'           => '#0F766E',
        'logout'          => '#DC2626',
        'back'            => '#475569',
        'fullscreen'      => '#1E3A8A',
        'pay'             => '#15803D',
        'bell'            => '#E11D48',
        'calc'            => '#2563EB',
        'lang'            => '#0891B2',
        'net'             => '#059669',
        'stores'          => '#4F46E5',
    ];
    return $colors[$name] ?? '#334155';
}

/** hex রঙ থেকে সফট RGBA টিন্ট তৈরি করে। */
function ame_sb_tint($hex, $alpha = 0.11)
{
    $hex = ltrim((string)$hex, '#');
    if (strlen($hex) !== 6) {
        return 'rgba(51, 65, 85, ' . $alpha . ')';
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return 'rgba(' . $r . ', ' . $g . ', ' . $b . ', ' . $alpha . ')';
}

/** অ্যাকর্ডিয়ন মেনুর জন্য ক্রিস্প SVG শেভরন অ্যারো। */
function ame_sb_chevron(): string
{
    return '<span class="arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></span>';
}

/**
 * সাবমেনু আইটেমের জন্য নিজস্ব ছোট আইকন।
 */
function ame_sb_feature_icon($hint = '')
{
    $h = mb_strtolower((string) $hint, 'UTF-8');
    $map = [
        ['dash(board)?|overview|home|main', '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>'],
        ['assistant|smart|pulse|ai\b|magic', '<path d="M12 3.5l1.7 4.7L18.5 10l-4.8 1.8L12 16.5l-1.7-4.7L5.5 10l4.8-1.8L12 3.5Z"/>'],
        ['add|new|create|তৈরি|যোগ|নতুন', '<circle cx="12" cy="12" r="8.5"/><path d="M12 8.5v7M8.5 12h7"/>'],
        ['return|refund|reverse|ফেরত', '<path d="M4 9h10.5a4.5 4.5 0 0 1 0 9H10"/><path d="M7.5 5.5 4 9l3.5 3.5"/>'],
        ['print', '<rect x="6" y="9" width="12" height="7" rx="1.2"/><path d="M8 9V5h8v4M8 16v3h8v-3"/>'],
        ['search|find|খোঁজ', '<circle cx="10.5" cy="10.5" r="5.5"/><path d="M18.5 18.5 15 15"/>'],
        ['due|remind|alert|notif|pending|বকেয়া|রিমাইন্ড', '<path d="M6.6 9.2a5.4 5.4 0 0 1 10.8 0c0 3.2 1.2 4.4 1.2 4.4H5.4s1.2-1.2 1.2-4.4Z"/><path d="M10 18.4a2 2 0 0 0 4 0"/>'],
        ['pay|payment|receive|due_in|মাধ্যম', '<rect x="3.4" y="6.2" width="17.2" height="11.6" rx="1.8"/><path d="M3.4 10h17.2"/>'],
        ['transfer|exchange|swap|মিল', '<path d="M5 8h11l-2.5-2.5M19 16H8l2.5 2.5"/>'],
        ['setting|rule|config|guard|money_guard|সেটিং|রুল', '<circle cx="12" cy="12" r="2.8"/><path d="M12 4.4v2M12 17.6v2M4.4 12h2M17.6 12h2M6.6 6.6l1.4 1.4M16 16l1.4 1.4M17.4 6.6 16 8M8 16l-1.4 1.4"/>'],
        ['ledger|statement|account|book|খাতা', '<path d="M4.5 5.6c2.4-1 5-1 7.5.4 2.5-1.4 5.1-1.4 7.5-.4v13c-2.4-1-5-1-7.5.4-2.5-1.4-5.1-1.4-7.5-.4V5.6Z"/><path d="M12 6v13"/>'],
        ['report|summary|analysis|analytics|profit|finance|রিপোর্ট|সারাংশ', '<path d="M5 19V11M10 19V5M15 19v-8M20 19v-5"/>'],
        ['calendar|date|daily|schedule|attendance|দৈনিক|তারিখ', '<rect x="4" y="5.5" width="16" height="14" rx="1.8"/><path d="M4 9.8h16M8 4v3M16 4v3"/>'],
        ['category|tag|brand|ট্যাগ', '<path d="M4.6 12.4 12 5h6.4v6.4L11 18.8a1.4 1.4 0 0 1-2 0l-4.4-4.4a1.4 1.4 0 0 1 0-2Z"/><circle cx="15.5" cy="8.5" r="1.1" fill="currentColor" stroke="none"/>'],
        ['delete|remove|damage|loss|মুছ', '<path d="M5.5 7.4h13M9.5 7.4V5.6h5v1.8M7.2 7.4l.7 11a1.6 1.6 0 0 0 1.6 1.5h5c.85 0 1.55-.65 1.6-1.5l.7-11"/>'],
        ['edit|update|সম্পাদনা', '<path d="M6 18.4 6.4 15.6 15.6 6.4a1.4 1.4 0 0 1 2 0l0 0a1.4 1.4 0 0 1 0 2L8.4 18l-2.8.8Z"/>'],
        ['family|partner|team|পার্টনার|পরিবার', '<circle cx="8.4" cy="9" r="2.4"/><circle cx="15.6" cy="9" r="2.4"/><path d="M3.6 19c.6-2.4 2.4-3.6 4.8-3.6s4.2 1.2 4.8 3.6M11 19c.5-2.1 2.1-3.3 4.4-3.3s3.9 1.2 4.4 3.3"/>'],
        ['customer|employee|staff|user|worker|কর্মী|কাস্টমার', '<circle cx="12" cy="9" r="3"/><path d="M6 19c.9-3 3-4.6 6-4.6s5.1 1.6 6 4.6"/>'],
        ['earning|income|salary|budget|money|cash|expense|আয়|বেতন', '<circle cx="12" cy="12" r="7.8"/><path d="M9.6 15.4c0 1.1.9 1.7 2.1 1.7s2.3-.5 2.3-1.6c0-1.2-1.1-1.5-2.3-1.8-1.2-.3-2.2-.7-2.2-1.8 0-1 1-1.6 2.2-1.6s2 .5 2.1 1.5"/><path d="M12 7.4v1.2M12 15.4v1.2"/>'],
        ['stock|inventory|item|product|warehouse|valuation', '<path d="M4.8 8.2 12 4.8l7.2 3.4v8.4L12 19.8 4.8 16.6V8.2Z"/><path d="M12 9.2v10.4M4.8 8.2 12 11.4 19.2 8.2"/>'],
        ['purchase|buy|vendor|supplier|ক্রয়', '<path d="M3.5 7h11.5l1.4 7H7.2L5.6 7.8H3.5"/><circle cx="8.5" cy="17.8" r="1.1"/><circle cx="16.2" cy="17.8" r="1.1"/>'],
        ['sale|pos|invoice|bill|receipt|বিক্রয়', '<path d="M6.5 4v16l2-1.3 2 1.3 2-1.3 2 1.3 2-1.3V4Z"/><path d="M9 8h6M9 11.4h6M9 14.8h4"/>'],
        ['care|protect|backup|security|শিল্ড|রক্ষা', '<path d="M12 4 5 6.6v5.2c0 4 3 6.7 7 8.2 4-1.5 7-4.2 7-8.2V6.6L12 4Z"/><path d="M9.3 12l2 2 3.4-3.6"/>'],
        ['warranty|quote|machine|serial|need|wrench|repair', '<path d="M14.8 6.4a3.6 3.6 0 0 0-5.2 4.9L5 16v3h3l4.6-4.6a3.6 3.6 0 0 0 5-5.1L15.2 12l-3-3 2.6-2.6Z"/>'],
        ['bank|net|import|export|db|database|ডাটাবেজ|ইনপুট', '<ellipse cx="12" cy="6.4" rx="7.2" ry="2.4"/><path d="M4.8 6.4V17.6c0 1.3 3.2 2.4 7.2 2.4s7.2-1.1 7.2-2.4V6.4"/><path d="M4.8 12c0 1.3 3.2 2.4 7.2 2.4s7.2-1.1 7.2-2.4"/>'],
        ['lang|ticker|translate|globe', '<circle cx="12" cy="12" r="8"/><path d="M4.4 12h15.2M12 4.2v15.6M8.2 8.2c1.2 1.6 2.5 2.4 3.8 2.4s2.6-.8 3.8-2.4M8.2 15.8c1.2-1.6 2.5-2.4 3.8-2.4s2.6.8 3.8 2.4"/>'],
        ['clos(e|ing)|lock|password', '<rect x="5.6" y="10.4" width="12.8" height="9" rx="1.8"/><path d="M8.4 10.4V7.6a3.6 3.6 0 0 1 7.2 0v2.8"/>'],
        ['ageing|aging|hourglass', '<path d="M6.4 4.6h11.2M6.4 19.4h11.2M7.4 4.6c0 3.6 3 5 4.6 6.4 1.6-1.4 4.6-2.8 4.6-6.4M7.4 19.4c0-3.6 3-5 4.6-6.4 1.6 1.4 4.6 2.8 4.6 6.4"/>'],
        ['vat|tax|capital', '<circle cx="8.4" cy="8.4" r="2.2"/><circle cx="15.6" cy="15.6" r="2.2"/><path d="M6.4 17.6 17.6 6.4"/>'],
        ['dept|department|building', '<rect x="5.6" y="4.2" width="12.8" height="15.6" rx="1.4"/><path d="M8.6 7.6h1.4M14 7.6h1.4M8.6 11h1.4M14 11h1.4M8.6 14.4h1.4M14 14.4h1.4"/>'],
        ['att|leave', '<rect x="4.2" y="5.8" width="15.6" height="13.4" rx="1.6"/><path d="M4.2 9.8h15.6M8 4.2v3M16 4.2v3"/><path d="M9.2 14.6l1.9 1.9 3.7-3.9"/>'],
        ['hrm_my|_my$', '<circle cx="12" cy="8.4" r="3.4"/><path d="M5.4 19.4c.9-3.4 3.4-5.2 6.6-5.2s5.7 1.8 6.6 5.2"/>'],
        ['share', '<circle cx="17" cy="6" r="2"/><circle cx="7" cy="12" r="2"/><circle cx="17" cy="18" r="2"/><path d="M8.7 10.9 15.3 7.1M8.7 13.1l6.6 3.8"/>'],
        ['loan|approve|apps', '<circle cx="12" cy="12" r="7.6"/><path d="M9.6 15.4c0 1.1.9 1.7 2.1 1.7s2.3-.5 2.3-1.6c0-1.2-1.1-1.5-2.3-1.8-1.2-.3-2.2-.7-2.2-1.8 0-1 1-1.6 2.2-1.6s2 .5 2.1 1.5"/><path d="M12 7.4v1.2M12 15.4v1.2"/>'],
        ['contact|phone', '<path d="M6 4.4h3.2l1.2 3.6-2 1.6a11 11 0 0 0 5 5l1.6-2 3.6 1.2v3.2c0 1-.9 1.8-1.9 1.6-6.4-1.1-11.2-5.9-12.3-12.3-.2-1 .6-1.9 1.6-1.9Z"/>'],
        ['icon_pack|icon\b|pack|palette', '<circle cx="12" cy="12" r="8"/><circle cx="9" cy="10" r="1.1" fill="currentColor" stroke="none"/><circle cx="14.5" cy="9.2" r="1.1" fill="currentColor" stroke="none"/><circle cx="15.5" cy="14" r="1.1" fill="currentColor" stroke="none"/><circle cx="9.5" cy="15" r="1.1" fill="currentColor" stroke="none"/>'],
        ['area|location|map|owner', '<path d="M12 20.4s6.4-5.8 6.4-11a6.4 6.4 0 1 0-12.8 0c0 5.2 6.4 11 6.4 11Z"/><circle cx="12" cy="9.4" r="2.2"/>'],
        ['group|status|state', '<circle cx="9" cy="8.6" r="2.6"/><circle cx="16.2" cy="10" r="2"/><path d="M4.6 18.4c.6-2.6 2.4-4 4.4-4s3.8 1.4 4.4 4M14.4 18.4c.4-2 1.7-3.2 3.4-3.2s3 1.2 3.4 3.2"/>'],
        ['battery', '<rect x="3.6" y="8.4" width="15.6" height="7.2" rx="1.6"/><path d="M19.2 10.4h1.6v3.2h-1.6"/><path d="M6 10.4h3v3.2H6z" fill="currentColor" stroke="none"/>'],
        ['barcode', '<path d="M4.4 5.4v13.2M7.6 5.4v13.2M9.6 5.4v13.2M12.4 5.4v13.2M14 5.4v13.2M16.8 5.4v13.2M19.6 5.4v13.2"/>'],
        ['withdraw', '<path d="M4 8h9.5a5 5 0 0 1 0 10H10"/><path d="M7 4.5 4 8l3 3.5"/><circle cx="17" cy="6" r="2.4"/>'],
        ['info|about|shop_info', '<circle cx="12" cy="12" r="8"/><path d="M12 11v5.2"/><circle cx="12" cy="8" r="1" fill="currentColor" stroke="none"/>'],
        ['store|stores', '<path d="M4.6 9.2 12 4.8l7.4 4.4V19H4.6V9.2Z"/><path d="M9.2 19v-6.2h5.6V19"/><path d="M4.6 9.2h14.8"/>'],
        ['countdown|timer', '<circle cx="12" cy="13" r="7.4"/><path d="M12 13V9.4M9.4 3.6h5.2"/>'],
        ['trust|provenance|verify', '<path d="M12 4 5 6.6v5.2c0 4 3 6.7 7 8.2 4-1.5 7-4.2 7-8.2V6.6L12 4Z"/><path d="M9.3 12l2 2 3.4-3.6"/>'],
        ['sms|message', '<path d="M4.6 6h14.8v10H9.4l-3.4 3v-3H4.6Z"/><path d="M8 9.6h8M8 12.8h5"/>'],
        ['activity|audit', '<path d="M4.4 12h4l1.6-4.4 3 8.8 1.6-4.4h4.6"/>'],
        ['health', '<path d="M12 19.4S4.6 15 4.6 9.6A3.8 3.8 0 0 1 12 8a3.8 3.8 0 0 1 7.4 1.6c0 5.4-7.4 9.8-7.4 9.8Z"/><path d="M9.2 10.8h2l1-2 1.6 4 1-2h1.6"/>'],
        ['tool', '<path d="M14.8 6.4a3.6 3.6 0 0 0-5.2 4.9L5 16v3h3l4.6-4.6a3.6 3.6 0 0 0 5-5.1L15.2 12l-3-3 2.6-2.6Z"/>'],
        ['profile|personal', '<circle cx="12" cy="8.4" r="3.4"/><path d="M5.4 19.4c.9-3.4 3.4-5.2 6.6-5.2s5.7 1.8 6.6 5.2"/>'],
        ['unit', '<path d="M4 15h16M4 15v-4M8 15v-2.5M12 15v-4M16 15v-2.5M20 15v-4"/>'],
        ['all|list|history|log|type|general|register', '<path d="M8 6h11M8 12h11M8 18h11"/><circle cx="4.2" cy="6" r="1" fill="currentColor" stroke="none"/><circle cx="4.2" cy="12" r="1" fill="currentColor" stroke="none"/><circle cx="4.2" cy="18" r="1" fill="currentColor" stroke="none"/>'],
    ];
    foreach ($map as [$pattern, $svg]) {
        if (preg_match('/' . $pattern . '/u', $h)) {
            return $svg;
        }
    }
    return '<path d="M8 6h11M8 12h11M8 18h9"/>';
}

/**
 * সিস্টেম সেটিংসের প্রতিটা আইটেম — আলাদা আইকন + সুষম রঙ।
 * @return array<string, array{color:string,svg:string}>
 */
function ame_sb_settings_pack(): array
{
    $navy   = '#1E40AF';
    $green  = '#059669';
    $red    = '#E11D48';
    $amber  = '#D97706';
    $teal   = '#0F766E';
    $indigo = '#4F46E5';

    return [
        'atlas'        => ['color' => $teal,    'svg' => '<rect x="4" y="5" width="6.5" height="14" rx="1.4"/><rect x="13" y="5" width="7" height="8.5" rx="1.4"/><path d="M6.2 8.4h2.2M6.2 11h2.2M15 8.2h3"/>'],
        'theme'        => ['color' => $indigo,  'svg' => '<circle cx="12" cy="12" r="8.2"/><circle cx="9" cy="10" r="1.2" fill="currentColor" stroke="none"/><circle cx="14.6" cy="9.4" r="1.2" fill="currentColor" stroke="none"/><circle cx="15.2" cy="14.2" r="1.2" fill="currentColor" stroke="none"/><circle cx="9.6" cy="15" r="1.2" fill="currentColor" stroke="none"/>'],
        'shop_info'    => ['color' => $navy,    'svg' => '<path d="M4.6 9.2 12 4.8l7.4 4.4V19H4.6V9.2Z"/><path d="M9.2 19v-6.2h5.6V19"/><path d="M4.6 9.2h14.8"/>'],
        'standards'    => ['color' => $navy,    'svg' => '<circle cx="12" cy="12" r="8"/><path d="m8.8 12.2 2.2 2.2 4.2-4.4"/>'],
        'pos_title'    => ['color' => $navy,    'svg' => '<path d="M7 4v16l2-1.2 2 1.2 2-1.2 2 1.2 2-1.2V4Z"/><path d="M9.2 8.2h5.6M9.2 11.4h5.6M9.2 14.6h3.6"/>'],
        'layout'       => ['color' => $amber,   'svg' => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 9.5h16M9.5 9.5V20"/>'],
        'typography'   => ['color' => $teal,    'svg' => '<path d="M4 7V5h16v2"/><path d="M12 5v14"/><path d="M9 19h6"/>'],
        'stores'       => ['color' => $indigo,  'svg' => '<path d="M3.6 19V10.2L8 7.4l4 2.4 4-2.4 4.4 2.8V19"/><path d="M8 19v-5.2h3.6V19M14.8 19v-4h3.2"/>'],
        'ticker'       => ['color' => '#0284C7','svg' => '<path d="M4.6 9.4v5.2l5.2-1.4 2.2.8H19c.8 0 1.4-.6 1.4-1.4v-2c0-.8-.6-1.4-1.4-1.4h-7l-2.2.8Z"/>'],
        'countdown'    => ['color' => '#EA580C','svg' => '<circle cx="12" cy="13.2" r="6.8"/><path d="M12 13.2V9.6M9.2 3.8h5.6"/>'],
        'banners'      => ['color' => $navy,    'svg' => '<rect x="3.6" y="6.2" width="16.8" height="11.6" rx="1.8"/><path d="M7 14.6 10.2 11l3 3 2-1.8 3.2 3.4"/><circle cx="8.4" cy="9.4" r="1.2"/>'],
        'trust'        => ['color' => $green,   'svg' => '<path d="M12 4 5 6.6v5.2c0 4 3 6.7 7 8.2 4-1.5 7-4.2 7-8.2V6.6L12 4Z"/><path d="M9.2 12.2 11.2 14.2 15.2 10"/>'],
        'provenance'   => ['color' => $navy,    'svg' => '<circle cx="12" cy="12" r="7.6"/><circle cx="12" cy="12" r="2.2"/><path d="M12 4.4v2.4M12 17.2v2.4M4.4 12h2.4M17.2 12h2.4"/>'],
        'invoice'      => ['color' => $navy,    'svg' => '<path d="M7 4.4h7.2L18.4 8.6V19.6H7Z"/><path d="M14.2 4.4v4.2h4.2M9.2 12h5.8M9.2 15h4"/>'],
        'super_admin'  => ['color' => $amber,   'svg' => '<path d="m3 8 4 5 5-7 5 7 4-5-2 11H5L3 8Z"/>'],
        'role_control' => ['color' => $green,   'svg' => '<circle cx="9.5" cy="8.5" r="3"/><path d="M4 19c.7-2.8 2.8-4.3 5.5-4.3"/><path d="m17.5 14.5 2 2m-4.5 2.5 5-5"/><circle cx="15" cy="19" r="2"/>'],
        'user_list'    => ['color' => $navy,    'svg' => '<circle cx="8.2" cy="9" r="2.4"/><circle cx="15.6" cy="9" r="2.4"/><path d="M3.8 19c.6-2.4 2.4-3.6 4.4-3.6s3.8 1.2 4.4 3.6M12.6 19c.5-2 2-3.2 4-3.2s3.5 1.2 4 3.2"/>'],
        'user_new'     => ['color' => $green,   'svg' => '<circle cx="10" cy="8.6" r="3"/><path d="M4.6 19c.8-3 3-4.6 5.4-4.6s4.6 1.6 5.4 4.6M16.4 8.2v5.2M13.8 10.8h5.2"/>'],
        'user_perm'    => ['color' => $navy,    'svg' => '<circle cx="8.4" cy="10" r="2.8"/><path d="M4.2 18.6c.7-2.4 2.4-3.6 4.2-3.6s3.5 1.2 4.2 3.6"/><rect x="13.2" y="11.2" width="6.6" height="7.2" rx="1.4"/><path d="M15 11.2V9.6a1.6 1.6 0 0 1 3.2 0v1.6"/>'],
        'sms_setup'    => ['color' => $navy,    'svg' => '<path d="M4.4 6.2h15.2v10.2H9.2L6 19.2v-2.8H4.4Z"/><path d="M8 9.6h8M8 12.8h5.2"/>'],
        'sms_log'      => ['color' => $navy,    'svg' => '<path d="M5 5.4h12.4v7.4H9.2L7 14.8v-2H5Z"/><path d="M8.4 15.6h10.2v4.6H16l-1.6 1.6v-1.6H8.4Z"/>'],
        'activity'     => ['color' => $navy,    'svg' => '<path d="M3.8 12.2h3.6l1.8-5.2 3.2 10.4 2-5.2H20"/>'],
        'audit'        => ['color' => $teal,    'svg' => '<rect x="6.2" y="3.8" width="11.6" height="16.4" rx="1.6"/><path d="M9 8.4h6M9 11.6h6M9 14.8h3.6"/>'],
        'project_care' => ['color' => $navy,    'svg' => '<path d="M12 20.2c4.6-2 7.2-4.8 7.2-9.2V6.4L12 4 4.8 6.4v4.6c0 4.4 2.6 7.2 7.2 9.2Z"/>'],
        'money_guard'  => ['color' => $green,   'svg' => '<circle cx="12" cy="12" r="7.6"/><path d="M12 7.4v1.4M12 15.2v1.4M9.4 15c0 1.1 1 1.8 2.6 1.8s2.6-.6 2.6-1.7c0-1.2-1.2-1.5-2.6-1.8s-2.6-.7-2.6-1.8 1-1.6 2.6-1.6 2.4.5 2.6 1.5"/>'],
        'health'       => ['color' => $red,     'svg' => '<path d="M12 19.2S4.8 14.8 4.8 9.8A3.6 3.6 0 0 1 12 8.4a3.6 3.6 0 0 1 7.2 1.4c0 5-7.2 9.4-7.2 9.4Z"/><path d="M8.6 11h2l1.2-2.4 1.8 4.4 1-2h1.8"/>'],
        'backup'       => ['color' => $green,   'svg' => '<path d="M8.2 16.4A5.2 5.2 0 0 1 12 7.2a5 5 0 0 1 4.8 3.4A3.8 3.8 0 0 1 20 14.2c0 2.2-1.8 3.8-4 3.8H8.4"/><path d="M12 11.2v6.2M9.6 14.8 12 17.4 14.4 14.8"/>'],
        'lang'         => ['color' => '#0891B2','svg' => '<circle cx="12" cy="12" r="8"/><path d="M4.4 12h15.2M12 4.2v15.6M8.2 8.2c1.2 1.6 2.5 2.4 3.8 2.4s2.6-.8 3.8-2.4M8.2 15.8c1.2-1.6 2.5-2.4 3.8-2.4s2.6.8 3.8 2.4"/>'],
        'db_import'    => ['color' => $navy,    'svg' => '<ellipse cx="12" cy="6.6" rx="7" ry="2.4"/><path d="M5 6.6v10.6c0 1.3 3.1 2.4 7 2.4s7-1.1 7-2.4V6.6"/><path d="M5 12c0 1.3 3.1 2.4 7 2.4s7-1.1 7-2.4"/>'],
        'tools'        => ['color' => $navy,    'svg' => '<path d="M14.8 6.2a3.6 3.6 0 0 0-5.2 5L5 16.8V20h3.2l4.6-4.6a3.6 3.6 0 0 0 5-5.2L15.2 12l-3-3 2.6-2.8Z"/>'],
        'password'     => ['color' => $navy,    'svg' => '<rect x="5.4" y="10.6" width="13.2" height="8.8" rx="1.8"/><path d="M8.4 10.6V7.8a3.6 3.6 0 0 1 7.2 0v2.8"/>'],
        'profile'      => ['color' => $navy,    'svg' => '<circle cx="12" cy="8.2" r="3.4"/><path d="M5.4 19.4c.9-3.4 3.4-5.2 6.6-5.2s5.7 1.8 6.6 5.2"/>'],
        'about'        => ['color' => $navy,    'svg' => '<circle cx="12" cy="12" r="8"/><path d="M12 11v5.2"/><circle cx="12" cy="8" r="1" fill="currentColor" stroke="none"/>'],
    ];
}

function ame_sb_family_pack(): array
{
    return [
        'dash'     => ['color' => '#1E40AF', 'svg' => '<rect x="4" y="4" width="7" height="7" rx="1.6"/><rect x="13" y="4" width="7" height="7" rx="1.6"/><rect x="4" y="13" width="7" height="7" rx="1.6"/><rect x="13" y="13" width="7" height="7" rx="1.6"/>'],
        'members'  => ['color' => '#1E40AF', 'svg' => '<circle cx="8.2" cy="9" r="2.4"/><circle cx="15.6" cy="9" r="2.4"/><path d="M3.8 19c.6-2.4 2.4-3.6 4.4-3.6s3.8 1.2 4.4 3.6M12.6 19c.5-2 2-3.2 4-3.2s3.5 1.2 4 3.2"/>'],
        'contacts' => ['color' => '#1E40AF', 'svg' => '<path d="M6 4.4h3.2l1.2 3.6-2 1.6a11 11 0 0 0 5 5l1.6-2 3.6 1.2v3.2c0 1-.9 1.8-1.9 1.6-6.4-1.1-11.2-5.9-12.3-12.3-.2-1 .6-1.9 1.6-1.9Z"/>'],
        'health'   => ['color' => '#059669', 'svg' => '<circle cx="12" cy="12" r="8"/><path d="M12 7.4v9.2M7.4 12h9.2"/>'],
        'shop'     => ['color' => '#1E40AF', 'svg' => '<path d="M5 7.2h14.2l-1.2 8.2H7.4L5.8 7.8H3.8"/><circle cx="8.4" cy="18.6" r="1"/><circle cx="16.2" cy="18.6" r="1"/>'],
        'cal'      => ['color' => '#1E40AF', 'svg' => '<rect x="4.2" y="5.8" width="15.6" height="13.4" rx="1.6"/><path d="M4.2 9.8h15.6M8 4.2v3M16 4.2v3"/>'],
    ];
}

function ame_sb_family_icon(string $key): string
{
    $pack = ame_sb_family_pack();
    $item = $pack[$key] ?? ['color' => '#1E40AF', 'svg' => '<circle cx="12" cy="12" r="3"/>'];
    $color = $item['color'];
    if (str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/modules/returns/')) {
        $color = '#111827';
    }
    $hex = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
    $tint = htmlspecialchars(ame_sb_tint($color, 0.11), ENT_QUOTES, 'UTF-8');
    $border = htmlspecialchars(ame_sb_tint($color, 0.18), ENT_QUOTES, 'UTF-8');
    return '<span class="sb-sub-icon sb-sub-icon-chip" aria-hidden="true" style="--chip-color:' . $hex . ';--chip-bg:' . $tint . ';--chip-border:' . $border . ';"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">'
        . $item['svg']
        . '</svg></span>';
}

function ame_sb_settings_icon(string $key, bool $large = false): string
{
    $pack = ame_sb_settings_pack();
    $item = $pack[$key] ?? ['color' => '#475569', 'svg' => '<circle cx="12" cy="12" r="3"/>'];
    $color = $item['color'];
    if (str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/modules/returns/')) {
        $color = '#111827';
    }
    $hex = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
    $tint = htmlspecialchars(ame_sb_tint($color, $large ? 0.14 : 0.10), ENT_QUOTES, 'UTF-8');
    $border = htmlspecialchars(ame_sb_tint($color, $large ? 0.22 : 0.16), ENT_QUOTES, 'UTF-8');
    $cls = 'sb-sub-icon sb-sub-icon-chip' . ($large ? ' sb-sub-icon-chip-lg' : '');
    return '<span class="' . $cls . '" aria-hidden="true" style="--chip-color:' . $hex . ';--chip-bg:' . $tint . ';--chip-border:' . $border . ';"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">'
        . $item['svg']
        . '</svg></span>';
}

/** সাবমেনুর লাইনের সামনের ক্রিস্প ভেক্টর আইকন। */
function ame_sb_dot($name, $hint = '')
{
    $color = ame_sb_color($name);
    if (str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/modules/returns/')) {
        $color = '#111827';
    }
    $hex = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
    if ($hint !== '') {
        $body = ame_sb_feature_icon($hint);
        return '<span class="sb-sub-icon" aria-hidden="true" style="color:' . $hex . ';"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
            . $body
            . '</svg></span>';
    }
    return '<span class="sb-sub-dot" aria-hidden="true" style="background:' . $hex . ';"></span>';
}

/** মেইন সাইডবার আইকন — আধুনিক সফট-টিন্ট চিপ + ক্রিস্প 24x24 SVG। */
function ame_sb_icon($name)
{
    $icons = [
        'home'            => '<path d="M3.5 10.8 12 4l8.5 6.8"/><path d="M6 9.8V19.5a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V9.8"/><path d="M9.8 20.5v-5.8a1 1 0 0 1 1-1h2.4a1 1 0 0 1 1 1v5.8"/>',
        'pulse'           => '<path d="M3 12h3.5l2-5.5 3.5 11 2.2-5.5H21"/>',
        'agents'          => '<circle cx="12" cy="8.2" r="3.2"/><path d="M5.2 19.5c.8-3.1 3.3-4.8 6.8-4.8s6 1.7 6.8 4.8"/>',
        'smart'           => '<path d="m12 3.5 1.8 4.8L18.5 10l-4.7 1.7L12 16.5l-1.8-4.8L5.5 10l4.7-1.7L12 3.5Z"/><path d="M18.5 16v3M17 17.5h3"/>',
        'sales'           => '<path d="M6 7h15l-1.5 8.5a2 2 0 0 1-2 1.6H8.8a2 2 0 0 1-2-1.7L5.2 4.5H3"/><circle cx="9.5" cy="20.2" r="1.2" fill="currentColor" stroke="none"/><circle cx="17.2" cy="20.2" r="1.2" fill="currentColor" stroke="none"/>',
        'pos'             => '<path d="M6 7.5 4.8 19a1.5 1.5 0 0 0 1.5 1.6h11.4a1.5 1.5 0 0 0 1.5-1.6L18 7.5H6Z"/><path d="M9 7.5V6a3 3 0 0 1 6 0v1.5"/><path d="M9.5 12.2h5"/>',
        'sale_return'     => '<path d="M4 9h10.5a4.5 4.5 0 0 1 0 9H10"/><path d="M7.5 5.5 4 9l3.5 3.5"/>',
        'purchase'        => '<path d="M3.5 7h12l1.5 7.5H7.2L5.5 7.8H3.5"/><circle cx="8.6" cy="18.2" r="1.2" fill="currentColor" stroke="none"/><circle cx="16.2" cy="18.2" r="1.2" fill="currentColor" stroke="none"/><path d="M18.2 4.5v4.5M16 6.75h4.5"/>',
        'purchase_return' => '<path d="M20 9H9.5a4.5 4.5 0 0 0 0 9H14"/><path d="M16.5 5.5 20 9l-3.5 3.5"/>',
        'inventory'       => '<path d="M4.5 8 12 4.2 19.5 8v8L12 19.8 4.5 16V8Z"/><path d="M12 11.8v8M4.5 8 12 11.8 19.5 8"/>',
        'workshop'        => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4l-5.3 5.3a1.5 1.5 0 0 0 2.1 2.1l5.3-5.3a4 4 0 0 0 5.4-5.4l-2.4 2.4-2.2-.5-.5-2.2 2.4-2.4Z"/>',
        'customers'       => '<circle cx="12" cy="8.2" r="3.2"/><path d="M5.2 19.5c.8-3.1 3.3-4.8 6.8-4.8s6 1.7 6.8 4.8"/>',
        'suppliers'       => '<path d="M3.5 16.5V7.5a1.5 1.5 0 0 1 1.5-1.5h9a1.5 1.5 0 0 1 1.5 1.5v9"/><path d="M15.5 10h3.3l2.2 2.5v4h-5.5"/><circle cx="7.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/>',
        'partnership'     => '<circle cx="8.5" cy="8.5" r="2.6"/><circle cx="16" cy="9.5" r="2.2"/><path d="M3.8 19c.6-2.6 2.4-4 4.7-4s4.1 1.4 4.7 4"/><path d="M14.2 19c.4-2 1.7-3.2 3.5-3.2s3.1 1.2 3.5 3.2"/>',
        'transactions'    => '<rect x="3.5" y="6" width="17" height="12" rx="2"/><circle cx="12" cy="12" r="2.2"/><path d="M7 12h.01M17 12h.01"/>',
        'txn_add'         => '<rect x="4" y="4.5" width="16" height="15" rx="2"/><path d="M12 9v6M9 12h6"/>',
        'transfer'        => '<path d="m17 4 3 3-3 3"/><path d="M20 7H6"/><path d="m7 20-3-3 3-3"/><path d="M4 17h14"/>',
        'audit'           => '<rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 9.5h6M9 13h6"/><path d="m9.5 16.5 1.4 1.3 3.1-3"/>',
        'clipboard'       => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
        'accounts'        => '<path d="M3.5 9.5h17"/><path d="M5 9.5 12 4.5l7 5"/><path d="M6.5 9.5V18M10.2 9.5V18M13.8 9.5V18M17.5 9.5V18"/><path d="M3.5 19.5h17"/>',
        'hrm'             => '<circle cx="9" cy="8.5" r="2.6"/><circle cx="16.2" cy="9.5" r="2"/><path d="M4.2 19c.6-2.6 2.3-4 4.8-4s4.2 1.4 4.8 4"/><path d="M14.5 19c.4-1.9 1.6-3 3.3-3 1.6 0 2.8 1.1 3.2 3"/>',
        'warranty'        => '<path d="M12 3.8 19 6.5v5.5c0 4.4-2.8 7-7 8.4-4.2-1.4-7-4-7-8.4V6.5L12 3.8Z"/><path d="m9 12.2 2.1 2.1 4-4.2"/>',
        'loans'           => '<circle cx="12" cy="12" r="8"/><path d="M9.6 15.2c0 1.1.9 1.7 2.2 1.7s2.3-.5 2.3-1.6c0-1.2-1.1-1.5-2.3-1.8-1.2-.3-2.2-.7-2.2-1.8 0-1 1-1.6 2.2-1.6s2 .5 2.1 1.5"/><path d="M12 7.2v1.2M12 15.6v1.2"/>',
        'rental'          => '<rect x="5" y="4.5" width="14" height="15" rx="1.8"/><path d="M9 8.5h6M9 12h6M9 15.5h4"/>',
        'shop_rent'       => '<path d="M4 10 12 4.5 20 10"/><path d="M6 9.8V19.5h12V9.8"/><path d="M10 19.5v-4.5h4v4.5"/>',
        'reports'         => '<path d="M4.5 19.5h15"/><path d="M7.5 19.5v-6M12 19.5V8M16.5 19.5v-9"/>',
        'live_dash'       => '<rect x="3.5" y="4.5" width="17" height="12" rx="2"/><path d="M8 20.5h8M12 16.5v4"/><path d="M7 11h2.5l1.5-3 2 5 1.5-2H17"/>',
        'daily_summary'   => '<rect x="4" y="5.2" width="16" height="14.2" rx="2"/><path d="M4 9.4h16M8 3.8v3.2M16 3.8v3.2"/><path d="M8.2 13h3.2M8.2 16.2h7.6"/>',
        'family'          => '<path d="M4 10.5 12 4.5l8 6"/><path d="M6.5 10V19.5h11V10"/><path d="M12 15.8s-2.5-1.5-2.5-3.2a1.4 1.4 0 0 1 2.5-.9 1.4 1.4 0 0 1 2.5.9c0 1.7-2.5 3.2-2.5 3.2Z"/>',
        'others'          => '<rect x="4.5" y="4.5" width="6.2" height="6.2" rx="1.4"/><rect x="13.3" y="4.5" width="6.2" height="6.2" rx="1.4"/><rect x="4.5" y="13.3" width="6.2" height="6.2" rx="1.4"/><rect x="13.3" y="13.3" width="6.2" height="6.2" rx="1.4"/>',
        'ticker'          => '<path d="M4.8 10.2v3.6l4.2-1.2 2 .8h8.2c.8 0 1.4-.6 1.4-1.4v-1.2c0-.8-.6-1.4-1.4-1.4H11l-2 .8-4.2-1.2Z"/>',
        'countdown'       => '<circle cx="12" cy="13" r="7.2"/><path d="M12 13V9.5M9.5 3.5h5"/>',
        'appearance'      => '<rect x="3.8" y="4.5" width="16.4" height="15" rx="2"/><path d="M3.8 9.5h16.4M9.5 9.5v10"/>',
        'settings'        => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>',
        'expense'         => '<rect x="5" y="4" width="14" height="16" rx="2"/><path d="M8.5 9.2h7M8.5 12.6h5M8.5 16h3"/>',
        'atlas'           => '<rect x="4.4" y="5.2" width="6.4" height="13.6" rx="1.2"/><rect x="12.2" y="5.2" width="7.4" height="8.2" rx="1.2"/><path d="M6.2 8.4h2.6M6.2 11h2.6M14 8.4h3.2"/>',
        'logout'          => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'back'            => '<circle cx="12" cy="12" r="8.5"/><path d="M13.5 8.5 9.5 12l4 3.5"/>',
        'fullscreen'      => '<path d="M8 4.5H4.5V8M16 4.5h3.5V8M8 19.5H4.5V16M16 19.5h3.5V16"/>',
        'pay'             => '<rect x="3.5" y="6" width="17" height="12" rx="2"/><path d="M3.5 10h17"/>',
        'bell'            => '<path d="M6.6 9.2a5.4 5.4 0 0 1 10.8 0c0 3.2 1.2 4.4 1.2 4.4H5.4s1.2-1.2 1.2-4.4Z"/><path d="M10 18.4a2 2 0 0 0 4 0"/>',
        'calc'            => '<rect x="5" y="3.5" width="14" height="17" rx="2"/><rect x="7.5" y="6" width="9" height="3.2" rx="0.8"/><path d="M8.5 12.5h2M13.5 12.5h2M8.5 16.2h2M13.5 16.2h2"/>',
        'lang'            => '<circle cx="12" cy="12" r="8.2"/><path d="M4.2 12h15.6M12 3.8v16.4M8.2 8.2c1.2 1.6 2.5 2.4 3.8 2.4s2.6-.8 3.8-2.4M8.2 15.8c1.2-1.6 2.5-2.4 3.8-2.4s2.6.8 3.8 2.4"/>',
        'net'             => '<path d="M4 9.5c4.8-4 11.2-4 16 0M6.8 12.6c3.2-2.5 7.2-2.5 10.4 0M9.6 15.7c1.5-1.1 3.3-1.1 4.8 0"/><circle cx="12" cy="18.8" r="1.1" fill="currentColor" stroke="none"/>',
        'stores'          => '<path d="M4.5 9.2 12 4.6l7.5 4.6V19.5H4.5V9.2Z"/><path d="M9.2 19.5v-6h5.6v6"/><path d="M4.5 9.2h15"/>',
    ];
    $body = $icons[$name] ?? $icons['home'];
    $color = ame_sb_color($name);
    if (str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/modules/returns/')) {
        $color = '#111827';
    }
    $hex = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
    $tint = htmlspecialchars(ame_sb_tint($color, 0.10), ENT_QUOTES, 'UTF-8');
    $border = htmlspecialchars(ame_sb_tint($color, 0.16), ENT_QUOTES, 'UTF-8');

    return '<span class="menu-icon-chip" aria-hidden="true" style="--chip-color:' . $hex . ';--chip-bg:' . $tint . ';--chip-border:' . $border . ';"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">'
        . $body
        . '</svg></span>';
}