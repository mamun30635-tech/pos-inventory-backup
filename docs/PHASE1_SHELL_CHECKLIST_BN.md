# ধাপ ১ — Shell (হেডার + সাইডবার) টর্চ মোড চেকলিস্ট

ভার্সন: **10.98.1120** (প্যাক: `phase1_shell`)

## আপলোড ফাইল

- `assets/css/ame-shell-phase1.css`
- `assets/css/ame-platform-contract.css` (যদি হেডারে নতুন লিংক হয়)
- `partials/header.php`
- `VERSION.txt`, `APONSHOP_STACK_UPDATE.txt`

## পরীক্ষা (মোবাইল WebView)

1. হোম → থ্রি-ডট → সাইডবার খোলা/বন্ধ, ব্যাকড্রপ ট্যাপে বন্ধ।
2. সাইডবার আইকন চিপ ২৪px SVG, ভারী বর্ডার নেই।
3. হেডার আইকন ট্যাপ টার্গেট ~৪৪px।
4. ড্যাশবোর্ড `#main-content` সাইড গাটার সমান (কোণ কাটা নয়)।
5. POS (`modules/sales/pos.php`) — শেল ভাঙে না (POS স্কিন আলাদা থাকবে)।

## পরীক্ষা (ট্যাবলেট + ডেস্কটপ)

6. ৫৭৬–৯৯২px: সাইডবার ওভারলে; ডেস্কটপে `margin-left` (যদি আগে থেকে থাকে)।
7. Chrome Android → **Desktop site**: অনুভূমিক স্ক্রল শুধু টেবিল র‍্যাপে।
8. `ledger` / payment / purchase — শুধু ভিজুয়াল; টাকার লজিক পরিবর্তন নেই।

## রিগ্রেশন

9. CSRF ফর্ম সাবমিট (যেকোনো সেটিংস ফর্ম)।
10. `offline-queue` / `sw.js` — কনসোলে error নেই।