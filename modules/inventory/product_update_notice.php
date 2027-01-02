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
.product-update-notice-overlay {
    position: fixed;
    inset: 0;
    z-index: 2147483647;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
    background: rgba(15, 23, 42, 0.25);
}
.product-update-notice {
    --notice-accent: #15803d;
    width: 100%;
    max-width: 390px;
    max-height: calc(100vh - 32px);
    max-height: calc(100dvh - 32px);
    box-sizing: border-box;
    overflow: auto;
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
    display: block;
    margin: 16px auto 0;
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
@keyframes product-notice-enter { from { opacity: 0; } to { opacity: 1; } }
@keyframes product-notice-icon { from { opacity: 0; transform: scale(.7); } to { opacity: 1; transform: scale(1); } }
@media (prefers-reduced-motion: reduce) {
    .product-update-notice, .product-update-notice__icon { animation: none; }
}
</style>
<div class="product-update-notice-overlay">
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
                <button type="button" class="product-update-notice__button"><?php echo $product_update_escape($product_update_notice['button']); ?></button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const overlay = document.currentScript.previousElementSibling;
    document.body.appendChild(overlay);

    function dismiss() {
        document.removeEventListener('keydown', onKeydown);
        overlay.remove();
    }

    function onKeydown(event) {
        if (event.key === 'Escape') dismiss();
    }

    overlay.querySelector('.product-update-notice__button').addEventListener('click', dismiss);
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) dismiss();
    });
    document.addEventListener('keydown', onKeydown);
}());
</script>
