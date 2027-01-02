<?php
$product_update_notice = $_SESSION['product_update_notice'] ?? null;
$product_update_page = basename($_SERVER['SCRIPT_NAME']);
if ($product_update_page === 'edit.php') {
    $product_update_page .= '?id=' . (int)($_GET['id'] ?? 0);
}
if (!is_array($product_update_notice) || ($product_update_notice['target'] ?? '') !== $product_update_page) {
    return;
}
unset($_SESSION['product_update_notice']);
$product_update_is_error = ($product_update_notice['type'] ?? '') === 'error';
$product_update_escape = static function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<style>
.product-update-notice {
    --notice-accent: #15803d;
    position: fixed;
    z-index: 9999;
    right: max(16px, env(safe-area-inset-right));
    bottom: max(16px, env(safe-area-inset-bottom));
    width: min(390px, calc(100vw - 32px));
    box-sizing: border-box;
    overflow: hidden;
    border-radius: 18px;
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 12px 35px rgba(15, 23, 42, .18);
    animation: product-notice-enter .3s ease-out both;
}
.product-update-notice--error { --notice-accent: #b91c1c; }
.product-update-notice::before {
    content: "";
    display: block;
    height: 5px;
    background: var(--notice-accent);
}
.product-update-notice__body { display: flex; gap: 14px; padding: 20px; align-items: flex-start; }
.product-update-notice__icon {
    display: grid;
    flex: 0 0 44px;
    width: 44px;
    height: 44px;
    place-items: center;
    border: 2px solid var(--notice-accent);
    border-radius: 50%;
    color: var(--notice-accent);
    animation: product-notice-icon .4s ease-out both;
}
.product-update-notice__icon svg { width: 25px; height: 25px; }
.product-update-notice__content { min-width: 0; flex: 1; }
.product-update-notice__title { margin: 0 0 5px; font-size: 19px; line-height: 1.3; font-weight: 700; }
.product-update-notice__message { margin: 0; font-size: 15px; line-height: 1.5; overflow-wrap: anywhere; }
.product-update-notice__button {
    margin-top: 16px;
    padding: 9px 22px;
    border: 0;
    border-radius: 999px;
    background: var(--notice-accent);
    color: #ffffff;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}
.product-update-notice__button:focus-visible { outline: 3px solid #0f172a; outline-offset: 3px; }
@keyframes product-notice-enter { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
@keyframes product-notice-icon { from { opacity: 0; transform: scale(.7); } to { opacity: 1; transform: scale(1); } }
@media (prefers-reduced-motion: reduce) {
    .product-update-notice, .product-update-notice__icon { animation: none; }
}
</style>
<div class="product-update-notice<?php echo $product_update_is_error ? ' product-update-notice--error' : ''; ?>"
     role="<?php echo $product_update_is_error ? 'alert' : 'status'; ?>" aria-atomic="true">
    <div class="product-update-notice__body">
        <span class="product-update-notice__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <?php if ($product_update_is_error): ?>
                    <path d="M12 7v6m0 4h.01"/>
                <?php else: ?>
                    <path d="m5 12 4.5 4.5L19 7"/>
                <?php endif; ?>
            </svg>
        </span>
        <div class="product-update-notice__content">
            <h2 class="product-update-notice__title"><?php echo $product_update_escape($product_update_notice['title']); ?></h2>
            <p class="product-update-notice__message"><?php echo $product_update_escape($product_update_notice['message']); ?></p>
            <button type="button" class="product-update-notice__button" onclick="this.closest('.product-update-notice').remove()"><?php echo $product_update_escape($product_update_notice['button']); ?></button>
        </div>
    </div>
</div>
