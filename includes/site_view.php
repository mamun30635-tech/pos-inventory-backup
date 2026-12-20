<?php
/**
 * Public marketing pages for crawlers and visitors. Shop data from settings only.
 */

function ame_site_origin(): string
{
    if (function_exists('ame_live_url')) {
        $url = rtrim((string) ame_live_url(), '/');
        if ($url !== '' && !str_contains($url, 'your-domain')) {
            return $url;
        }
    }
    $host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) ?? '');
    if ($host !== '' && $host !== 'localhost' && $host !== '127.0.0.1') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
        return ($https ? 'https://' : 'http://') . $host;
    }
    return 'https://localhost';
}

function ame_site_bn_digits(string $s): string
{
    return strtr($s, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
}

function ame_site_tel(string $raw): string
{
    $d = preg_replace('/\D+/', '', ame_site_bn_digits($raw)) ?? '';
    if ($d === '') {
        return '';
    }
    if (str_starts_with($d, '880')) {
        return '+' . $d;
    }
    if (str_starts_with($d, '0') && strlen($d) === 11) {
        return '+88' . $d;
    }
    return '+' . $d;
}

function ame_site_identity(): array
{
    $name = function_exists('shop_name') ? trim((string) shop_name()) : '';
    if ($name === '') {
        $name = 'মা ইঞ্জিনিয়ারিং ওয়ার্কশপ এন্ড মামুন ট্রেডার্স';
    }
    $tag = function_exists('shop_tagline') ? trim((string) shop_tagline()) : '';
    if ($tag === '') {
        $tag = 'স্পেয়ার পার্টস ব্যবসা ও ইঞ্জিনিয়ারিং ওয়ার্কশপ';
    }
    $phone = function_exists('shop_phone') ? trim((string) shop_phone()) : '';
    if ($phone === '') {
        $phone = '০১৭৬০৮৬৬০৯০';
    }
    $addr = function_exists('shop_address') ? trim((string) shop_address()) : '';
    if ($addr === '') {
        $addr = '২ নং ব্রিজ রোড, পাসপোর্ট অফিস সংলগ্ন';
    }
    $logo = function_exists('shop_logo_url') ? shop_logo_url('/assets/img/ma-logo.png') : '/assets/img/ma-logo.png';
    $tel = ame_site_tel($phone);
    $email = function_exists('shop_setting') ? trim((string) shop_setting('shop_email', '')) : '';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = '';
    }
    $sameAs = [];
    if (function_exists('shop_setting')) {
        foreach (['shop_facebook', 'shop_instagram', 'shop_youtube', 'shop_linkedin'] as $sk) {
            $u = trim((string) shop_setting($sk, ''));
            if ($u !== '' && preg_match('#^https://#i', $u)) {
                $sameAs[] = $u;
            }
        }
    }
    return [
        'name' => $name,
        'tag' => $tag,
        'phone' => $phone,
        'tel' => $tel,
        'email' => $email,
        'sameAs' => array_values(array_unique($sameAs)),
        'address' => $addr,
        'logo' => $logo,
        'origin' => ame_site_origin(),
        'desc' => $name . ' — ' . $tag . '। বিক্রয়, স্টক, কাস্টমার হিসাব ও ওয়ার্কশপ কাজ এক জায়গায়।',
    ];
}

function ame_site_pages(): array
{
    $o = ame_site_origin();
    return [
        'home' => ['path' => '/', 'title' => 'হোম', 'file' => '/'],
        'about' => ['path' => '/about.php', 'title' => 'আমাদের সম্পর্কে', 'file' => '/about.php'],
        'services' => ['path' => '/services.php', 'title' => 'সেবা ও পণ্য', 'file' => '/services.php'],
        'contact' => ['path' => '/contact.php', 'title' => 'যোগাযোগ', 'file' => '/contact.php'],
        'privacy' => ['path' => '/privacy.php', 'title' => 'গোপনীয়তা নীতি', 'file' => '/privacy.php'],
        'terms' => ['path' => '/terms.php', 'title' => 'শর্তাবলি', 'file' => '/terms.php'],
        'faq' => ['path' => '/faq.php', 'title' => 'প্রশ্নোত্তর', 'file' => '/faq.php'],
    ];
}

function ame_site_meta(string $page): array
{
    $id = ame_site_identity();
    $pages = ame_site_pages();
    $p = $pages[$page] ?? $pages['home'];
    $canon = $id['origin'] . ($p['path'] === '/' ? '/' : $p['path']);
    $titles = [
        'home' => $id['name'] . ' | স্পেয়ার পার্টস ও ইঞ্জিনিয়ারিং ওয়ার্কশপ',
        'about' => 'আমাদের সম্পর্কে | ' . $id['name'],
        'services' => 'সেবা ও পণ্য | ' . $id['name'],
        'contact' => 'যোগাযোগ | ' . $id['name'],
        'privacy' => 'গোপনীয়তা নীতি | ' . $id['name'],
        'terms' => 'ব্যবহারের শর্তাবলি | ' . $id['name'],
        'faq' => 'সচরাচর জিজ্ঞাসা | ' . $id['name'],
    ];
    $descs = [
        'home' => $id['desc'],
        'about' => $id['name'] . ' স্পেয়ার পার্টস সরবরাহ ও ইঞ্জিনিয়ারিং ওয়ার্কশপ পরিচালনা করে। ঠিকানা: ' . $id['address'] . '।',
        'services' => 'যন্ত্রাংশ বিক্রয়, মেরামত, স্টক হিসাব, কাস্টমার বকেয়া ও নগদ/ব্যাংক হিসাব — ' . $id['name'] . '।',
        'contact' => 'ফোন ' . $id['phone'] . '। ঠিকানা: ' . $id['address'] . '।',
        'privacy' => $id['name'] . ' কীভাবে দোকানের তথ্য ও পরিদর্শকের তথ্য রাখে — সংক্ষিপ্ত গোপনীয়তা নীতি।',
        'terms' => $id['name'] . ' ওয়েবসাইট ও দোকান অ্যাপ ব্যবহারের শর্তাবলি।',
        'faq' => 'দোকান অ্যাপ, বিক্রয়, পেমেন্ট ও যোগাযোগ নিয়ে সাধারণ প্রশ্ন।',
    ];
    return [
        'title' => $titles[$page] ?? $id['name'],
        'description' => $descs[$page] ?? $id['desc'],
        'canonical' => $canon,
        'og_type' => $page === 'home' ? 'website' : 'article',
    ];
}

function ame_site_jsonld(string $page): array
{
    $id = ame_site_identity();
    $meta = ame_site_meta($page);
    $pages = ame_site_pages();
    $tel = $id['tel'] !== '' ? $id['tel'] : $id['phone'];
    $logoUrl = $id['origin'] . $id['logo'];
    $org = [
        '@type' => ['Organization', 'LocalBusiness', 'AutoPartsStore'],
        '@id' => $id['origin'] . '/#business',
        'name' => $id['name'],
        'legalName' => $id['name'],
        'description' => $id['desc'],
        'url' => $id['origin'] . '/',
        'logo' => [
            '@type' => 'ImageObject',
            'url' => $logoUrl,
        ],
        'image' => $logoUrl,
        'telephone' => $tel,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $id['address'],
            'addressCountry' => 'BD',
        ],
        'areaServed' => 'BD',
        'currenciesAccepted' => 'BDT',
        'priceRange' => '৳',
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'telephone' => $tel,
            'contactType' => 'customer service',
            'availableLanguage' => ['bn', 'en'],
            'url' => $id['origin'] . '/contact.php',
        ],
    ];
    if ($id['email'] !== '') {
        $org['email'] = $id['email'];
        $org['contactPoint']['email'] = $id['email'];
    }
    if ($id['sameAs'] !== []) {
        $org['sameAs'] = $id['sameAs'];
    }
    $crumbs = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'হোম', 'item' => $id['origin'] . '/'],
    ];
    if ($page !== 'home') {
        $crumbs[] = [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => $pages[$page]['title'] ?? $page,
            'item' => $meta['canonical'],
        ];
    }
    $graph = [
        [
            '@type' => 'WebSite',
            '@id' => $id['origin'] . '/#website',
            'url' => $id['origin'] . '/',
            'name' => $id['name'],
            'description' => $id['desc'],
            'inLanguage' => 'bn-BD',
            'publisher' => ['@id' => $id['origin'] . '/#business'],
        ],
        $org,
        [
            '@type' => 'WebPage',
            '@id' => $meta['canonical'] . '#webpage',
            'url' => $meta['canonical'],
            'name' => $meta['title'],
            'description' => $meta['description'],
            'isPartOf' => ['@id' => $id['origin'] . '/#website'],
            'about' => ['@id' => $id['origin'] . '/#business'],
            'mainEntity' => ['@id' => $id['origin'] . '/#business'],
            'inLanguage' => 'bn-BD',
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $crumbs,
        ],
    ];
    if ($page === 'services' || $page === 'home') {
        $graph[] = [
            '@type' => 'Service',
            'name' => 'স্পেয়ার পার্টস বিক্রয়',
            'provider' => ['@id' => $id['origin'] . '/#business'],
            'areaServed' => 'BD',
            'url' => $id['origin'] . '/services.php',
        ];
        $graph[] = [
            '@type' => 'Service',
            'name' => 'ইঞ্জিনিয়ারিং ওয়ার্কশপ',
            'provider' => ['@id' => $id['origin'] . '/#business'],
            'areaServed' => 'BD',
            'url' => $id['origin'] . '/services.php',
        ];
    }
    return ['@context' => 'https://schema.org', '@graph' => $graph];
}

function ame_site_markdown(string $page): string
{
    $id = ame_site_identity();
    $meta = ame_site_meta($page);
    $lines = [
        '# ' . $id['name'],
        '',
        '> ' . $id['desc'],
        '',
        '## Summary',
        '',
        $meta['description'],
        '',
        '## Contact',
        '',
        '- ব্যবসা: ' . $id['name'],
        '- ঠিকানা: ' . $id['address'],
        '- ফোন: ' . $id['phone'],
        ...($id['email'] !== '' ? ['- ইমেইল: ' . $id['email']] : []),
        '- সাইট: ' . $id['origin'] . '/',
        '- [About](' . $id['origin'] . '/about.php)',
        '- [Contact](' . $id['origin'] . '/contact.php)',
        '',
        '## Services',
        '',
        '- স্পেয়ার পার্টস বিক্রয়',
        '- ইঞ্জিনিয়ারিং ওয়ার্কশপ',
        '- দোকান হিসাব ও স্টক',
        '',
        '## Pages',
        '',
    ];
    foreach (ame_site_pages() as $p) {
        $lines[] = '- [' . $p['title'] . '](' . $id['origin'] . $p['path'] . ')';
    }
    return implode("\n", $lines) . "\n";
}

function ame_site_md_path(string $page): string
{
    return $page === 'home' ? '/index.md' : '/' . $page . '.md';
}

function ame_site_accept_q(string $accept, string $type): float
{
    if (!preg_match('/' . preg_quote($type, '/') . '\s*(?:;[^,]*)?/i', $accept, $m)) {
        return -1.0;
    }
    if (preg_match('/;\s*q\s*=\s*(0(?:\.\d+)?|1(?:\.0+)?)/i', $m[0], $q)) {
        return (float) $q[1];
    }
    return 1.0;
}

function ame_site_wants_markdown(): bool
{
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    if ($accept === '') {
        return false;
    }
    $md = ame_site_accept_q($accept, 'text/markdown');
    if ($md < 0) {
        return false;
    }
    $html = ame_site_accept_q($accept, 'text/html');
    if ($html < 0) {
        return true;
    }
    return $md >= $html;
}

function ame_site_send_link_headers(string $page): void
{
    $id = ame_site_identity();
    $meta = ame_site_meta($page);
    $md = $id['origin'] . ame_site_md_path($page);
    header('Link: <' . $meta['canonical'] . '>; rel="canonical"', false);
    header('Link: <' . $id['origin'] . '/llms.txt>; rel="describedby"; type="text/plain"', false);
    header('Link: <' . $md . '>; rel="alternate"; type="text/markdown"', false);
    header('Link: <' . $id['origin'] . '/.well-known/mcp/server-card.json>; rel="mcp"; type="application/json"', false);
}

function ame_site_render(string $page): void
{
    ame_site_send_link_headers($page);
    if (ame_site_wants_markdown()) {
        header('Content-Type: text/markdown; charset=UTF-8');
        header('X-Robots-Tag: index, follow');
        echo ame_site_markdown($page);
        return;
    }
    $id = ame_site_identity();
    $meta = ame_site_meta($page);
    $pages = ame_site_pages();
    $json = ame_site_jsonld($page);
    $h = static function (string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    };
    $nav = '';
    foreach ($pages as $key => $p) {
        $on = $key === $page ? ' aria-current="page"' : '';
        $nav .= '<a href="' . $h($p['path']) . '"' . $on . '>' . $h($p['title']) . '</a>';
    }
    $telHref = $id['tel'] !== '' ? $id['tel'] : ame_site_tel($id['phone']);
    ob_start();
    if ($page === 'home') {
        ?>
        <header class="ps-hero">
          <p class="ps-kicker">স্পেয়ার পার্টস · ওয়ার্কশপ</p>
          <h1><?php echo $h($id['name']); ?></h1>
          <p class="ps-lead"><?php echo $h($id['tag']); ?></p>
          <p><?php echo $h($id['desc']); ?></p>
          <p class="ps-cta">
            <a class="ps-btn" href="/contact.php">যোগাযোগ</a>
            <a class="ps-btn ghost" href="/login.php">দোকান অ্যাপে প্রবেশ</a>
          </p>
        </header>
        <section>
          <h2>কী করি</h2>
          <ul class="ps-cards">
            <li><h3>যন্ত্রাংশ</h3><p>গাড়ি ও মেশিনের স্পেয়ার পার্টস বিক্রি ও স্টক রাখা।</p></li>
            <li><h3>ওয়ার্কশপ</h3><p>ইঞ্জিনিয়ারিং মেরামত, জব কার্ড ও খরচ হিসাব।</p></li>
            <li><h3>দোকান হিসাব</h3><p>বিক্রয়, ক্রয়, কাস্টমার বকেয়া, ক্যাশ ও ব্যাংক।</p></li>
          </ul>
        </section>
        <section>
          <h2>যোগাযোগ</h2>
          <p><?php echo $h($id['name']); ?></p>
          <p><?php echo $h($id['desc']); ?></p>
          <p>ওয়েব: <a href="<?php echo $h($id['origin']); ?>/"><?php echo $h($id['origin']); ?>/</a></p>
          <p>ঠিকানা: <?php echo $h($id['address']); ?></p>
          <p>ফোন: <a href="tel:<?php echo $h($telHref); ?>"><?php echo $h($id['phone']); ?></a></p>
          <?php if ($id['email'] !== '') { ?>
          <p>ইমেইল: <a href="mailto:<?php echo $h($id['email']); ?>"><?php echo $h($id['email']); ?></a></p>
          <?php } ?>
        </section>
        <?php
    } elseif ($page === 'about') {
        ?>
        <h1>আমাদের সম্পর্কে</h1>
        <p><strong><?php echo $h($id['name']); ?></strong> <?php echo $h($id['tag']); ?> পরিচালনা করে। দোকান ও ওয়ার্কশপের কাজ, স্টক এবং কাস্টমার হিসাব এক সিস্টেমে রাখা হয়।</p>
        <p>ঠিকানা: <?php echo $h($id['address']); ?>। ফোন: <a href="tel:<?php echo $h($telHref); ?>"><?php echo $h($id['phone']); ?></a>।</p>
        <?php
    } elseif ($page === 'services') {
        ?>
        <h1>সেবা ও পণ্য</h1>
        <ul class="ps-cards">
          <li><h2>স্পেয়ার পার্টস</h2><p>যন্ত্রাংশ বিক্রয়, স্টক ও দাম হিসাব।</p></li>
          <li><h2>ইঞ্জিনিয়ারিং ওয়ার্কশপ</h2><p>মেরামতের কাজ, জব ও খরচ।</p></li>
          <li><h2>কাস্টমার হিসাব</h2><p>বকেয়া, পেমেন্ট গ্রহণ, রসিদ।</p></li>
          <li><h2>নগদ ও ব্যাংক</h2><p>জমা, খরচ, সাপ্লায়ার পেমেন্ট, ট্রান্সফার।</p></li>
        </ul>
        <?php
    } elseif ($page === 'contact') {
        ?>
        <h1>যোগাযোগ</h1>
        <p><strong><?php echo $h($id['name']); ?></strong></p>
        <p><?php echo $h($id['tag']); ?></p>
        <p>ঠিকানা: <?php echo $h($id['address']); ?></p>
        <p>ফোন: <a href="tel:<?php echo $h($telHref); ?>"><?php echo $h($id['phone']); ?></a></p>
        <?php if ($id['email'] !== '') { ?>
        <p>ইমেইল: <a href="mailto:<?php echo $h($id['email']); ?>"><?php echo $h($id['email']); ?></a></p>
        <?php } ?>
        <p>ওয়েব: <a href="<?php echo $h($id['origin']); ?>/"><?php echo $h(str_replace('https://', '', $id['origin'])); ?></a></p>
        <?php
    } elseif ($page === 'privacy') {
        ?>
        <h1>গোপনীয়তা নীতি</h1>
        <p>এই পাবলিক পাতায় দোকানের নাম, ঠিকানা ও ফোন দেখানো হয় যাতে খদ্দের ও সার্চ ইঞ্জিন দোকান চিনতে পারে।</p>
        <p>দোকান অ্যাপের ভেতরের বিক্রয়, কাস্টমার খাতা, অর্ডার ও লগইন কেবল অনুমোদিত কর্মী দেখেন। সেগুলো সার্চ বা এআই ক্রলারে খোলা থাকে না।</p>
        <p>ওয়েবসাইট লগ (আইপি, ব্রাউজার) নিরাপত্তা ও ত্রুটি খুঁজতে সীমিত সময় রাখা হতে পারে।</p>
        <p>প্রশ্ন থাকলে ফোন করুন: <a href="tel:<?php echo $h($telHref); ?>"><?php echo $h($id['phone']); ?></a>।</p>
        <?php
    } elseif ($page === 'terms') {
        ?>
        <h1>ব্যবহারের শর্তাবলি</h1>
        <p>পাবলিক পাতা তথ্যের জন্য। দোকানের অ্যাপ শুধু কর্মীর লগইনে। পাসওয়ার্ড অন্যকে দেওয়া যাবে না।</p>
        <p>পণ্যের দাম, স্টক ও মেরামতের শর্ত দোকানে নিশ্চিত করতে হয় — ওয়েবের সাধারণ বর্ণনা চূড়ান্ত অফার নয়।</p>
        <p>বাংলাদেশের প্রযোজ্য আইন এই সাইটের ক্ষেত্রে প্রযোজ্য।</p>
        <?php
    } else {
        ?>
        <h1>সচরাচর জিজ্ঞাসা</h1>
        <h2>দোকান কোথায়?</h2>
        <p><?php echo $h($id['address']); ?></p>
        <h2>ফোন নম্বর কী?</h2>
        <p><a href="tel:<?php echo $h($telHref); ?>"><?php echo $h($id['phone']); ?></a></p>
        <h2>অ্যাপে কীভাবে ঢুকব?</h2>
        <p>কর্মীর ইউজারনেম দিয়ে <a href="/login.php">লগইন</a> করুন। খদ্দেরের জন্য অ্যাপ খোলা নয়।</p>
        <h2>কী বিক্রি ও সেবা আছে?</h2>
        <p><a href="/services.php">সেবা ও পণ্য</a> পাতা দেখুন।</p>
        <?php
    }
    $body = ob_get_clean();
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: index, follow');
    ?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $h($meta['title']); ?></title>
  <meta name="description" content="<?php echo $h($meta['description']); ?>">
  <link rel="canonical" href="<?php echo $h($meta['canonical']); ?>">
  <meta name="robots" content="index,follow">
  <meta property="og:type" content="<?php echo $h($meta['og_type']); ?>">
  <meta property="og:title" content="<?php echo $h($meta['title']); ?>">
  <meta property="og:description" content="<?php echo $h($meta['description']); ?>">
  <meta property="og:url" content="<?php echo $h($meta['canonical']); ?>">
  <meta property="og:image" content="<?php echo $h($id['origin'] . $id['logo']); ?>">
  <meta property="og:image:alt" content="<?php echo $h($id['name']); ?>">
  <meta property="og:locale" content="bn_BD">
  <meta property="og:site_name" content="<?php echo $h($id['name']); ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo $h($meta['title']); ?>">
  <meta name="twitter:description" content="<?php echo $h($meta['description']); ?>">
  <meta name="twitter:image" content="<?php echo $h($id['origin'] . $id['logo']); ?>">
  <link rel="alternate" type="text/markdown" href="<?php echo $h($id['origin'] . ame_site_md_path($page)); ?>">
  <link rel="describedby" href="<?php echo $h($id['origin']); ?>/llms.txt">
  <link rel="mcp" type="application/json" href="<?php echo $h($id['origin']); ?>/.well-known/mcp/server-card.json">
  <link rel="icon" href="/favicon.png">
  <link rel="stylesheet" href="/assets/css/public-site.css?v=<?php echo $h(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1'); ?>">
  <script type="application/ld+json"><?php echo json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
</head>
<body>
  <a class="ps-skip" href="#main">মূলে যান</a>
  <header class="ps-top">
    <a class="ps-brand" href="/">
      <img src="<?php echo $h($id['logo']); ?>" width="48" height="48" alt="<?php echo $h($id['name']); ?>">
      <span><?php echo $h($id['name']); ?></span>
    </a>
    <nav class="ps-nav"><?php echo $nav; ?></nav>
  </header>
  <main id="main" class="ps-main"><?php echo $body; ?></main>
  <footer class="ps-foot">
    <nav>
      <a href="/about.php">আমাদের সম্পর্কে</a>
      <a href="/contact.php">যোগাযোগ</a>
      <a href="/privacy.php">গোপনীয়তা</a>
      <a href="/terms.php">শর্তাবলি</a>
      <a href="/services.php">সেবা ও পণ্য</a>
      <a href="/faq.php">প্রশ্নোত্তর</a>
    </nav>
    <p><?php echo $h($id['name']); ?> · <?php echo $h($id['address']); ?> · <a href="tel:<?php echo $h($telHref); ?>"><?php echo $h($id['phone']); ?></a><?php if ($id['email'] !== '') { ?> · <a href="mailto:<?php echo $h($id['email']); ?>"><?php echo $h($id['email']); ?></a><?php } ?></p>
  </footer>
  <script type="application/json" id="ame-public-profile"><?php echo json_encode([
      'name' => $id['name'],
      'description' => $id['desc'],
      'url' => $id['origin'] . '/',
      'telephone' => $telHref,
      'email' => $id['email'],
      'address' => $id['address'],
      'pages' => ame_site_pages(),
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
  <script src="/assets/js/public-webmcp.js?v=<?php echo $h(defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1'); ?>" defer></script>
</body>
</html>
    <?php
}
