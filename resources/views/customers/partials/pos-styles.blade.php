<style>
/* Customer-page presentation only; order methods, endpoints and payloads are shared. */
.customer-pos-page {
    --pos-accent: #0f766e;
    --pos-accent-soft: #eaf6f1;
    --pos-border: var(--bs-border-color);
    --bs-primary-rgb: 15, 118, 110;
    padding: 24px;
    border: 1px solid var(--pos-border);
    border-radius: 24px;
    background: var(--bs-tertiary-bg);
    min-width: 0;
}
.customer-pos-page .order-create-header { justify-content: flex-end !important; margin-bottom: 12px !important; gap: 12px; }
.customer-pos-page .pos-cart-label { font-size: 12px; font-weight: 600; }
.customer-pos-page .order-create-header-actions { gap: 8px !important; }
.customer-pos-page .order-create-header-actions .btn { font-size: 11px; border-radius: 10px; padding: 11px 14px; box-shadow: none !important; }
.customer-pos-page .btn-primary { --bs-btn-bg: var(--pos-accent); --bs-btn-border-color: var(--pos-accent); --bs-btn-hover-bg: #115e59; --bs-btn-hover-border-color: #115e59; --bs-btn-active-bg: #115e59; --bs-btn-active-border-color: #115e59; }
.customer-pos-page .btn-primary { background-color: var(--pos-accent) !important; border-color: var(--pos-accent) !important; color: #fff !important; }
.customer-pos-page .btn-outline-primary { --bs-btn-color: var(--pos-accent); --bs-btn-border-color: var(--pos-accent); --bs-btn-hover-bg: var(--pos-accent); --bs-btn-hover-border-color: var(--pos-accent); --bs-btn-active-bg: var(--pos-accent); --bs-btn-active-border-color: var(--pos-accent); }
.customer-pos-page .btn-outline-primary { color: var(--pos-accent) !important; border-color: var(--pos-accent) !important; }
.customer-pos-page .btn-outline-primary:hover { color: #fff !important; background-color: #115e59 !important; }
.customer-pos-page .text-primary { color: var(--pos-accent) !important; }
.customer-pos-page .pos-command-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 7px; margin-bottom: 20px; border: 1px solid var(--pos-border); border-radius: 14px; background: var(--bs-body-bg); }
.customer-pos-page .pos-cart-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-left: auto; }
.customer-pos-page .pos-cart-actions .order-create-header-actions { flex-wrap: wrap; width: auto; }
.customer-pos-page .pos-workspace-nav { display: flex; flex-wrap: wrap; align-items: center; gap: 4px; }
.customer-pos-page .pos-workspace-nav button { display: flex; align-items: center; gap: 7px; padding: 12px 14px; border: 0; border-radius: 9px; background: transparent; color: var(--bs-secondary-color); font-size: 12px; font-weight: 600; white-space: nowrap; }
.customer-pos-page .pos-workspace-nav button:hover { background: var(--bs-tertiary-bg); color: var(--bs-body-color); }
.customer-pos-page .pos-workspace-nav .is-current { background: var(--pos-accent-soft); color: var(--pos-accent); }
.customer-pos-page .pos-basket-summary { display: flex; align-items: center; gap: 15px; padding: 4px 16px; border: 0; border-left: 1px solid var(--pos-border); background: transparent; color: var(--bs-body-color); text-align: left; }
.customer-pos-page .pos-basket-icon { position: relative; font-size: 22px; color: var(--pos-accent); }
.customer-pos-page .pos-basket-icon > span { position: absolute; top: -4px; right: -8px; display: grid; place-items: center; min-width: 15px; height: 15px; border-radius: 50%; background: var(--pos-accent); color: #fff; font-size: 9px; }
.customer-pos-page .pos-workspace-layout { display: grid; grid-template-columns: minmax(0, 1fr) minmax(330px, 370px); align-items: start; gap: 20px; margin: 0; }
.customer-pos-page .pos-workspace-layout > :first-child { display: flex; flex-direction: column; width: 100%; min-width: 0; padding: 0; margin: 0; }
.customer-pos-page .pos-workspace-layout > :first-child > #customer-workspace { order: 0; }
.customer-pos-page .pos-workspace-layout > :first-child > #catalog-section { order: 1; }
.customer-pos-page .pos-workspace-layout > :first-child > .pos-insights-panel { order: 2; }
.customer-pos-page .pos-workspace-layout > :first-child > .card { margin-bottom: 18px !important; }
.customer-pos-page .pos-workspace-layout > .pos-checkout-column { position: sticky; top: calc(var(--header-height, 70px) + 16px); width: 100%; min-width: 0; padding: 0; margin: 0; }
.customer-pos-page .pos-checkout-column > .sticky-side-div { position: static !important; max-height: var(--pos-checkout-space, clamp(240px, calc(100dvh - 430px), 650px)); overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; border-radius: 16px; }
.customer-pos-page .pos-workspace-layout .card { border-left-width: 1px !important; border-radius: 16px; box-shadow: none !important; }
.customer-pos-page .pos-workspace-layout .card.border-4 { border: 1px solid var(--pos-border) !important; }
.customer-pos-page #customer-workspace { border-top: 3px solid var(--pos-accent) !important; }
.customer-pos-page .customer-workspace-header { padding: 16px !important; gap: 12px !important; }
.customer-pos-page .customer-workspace-header > div:first-child { flex: 1 1 230px; }
.customer-pos-page .customer-workspace-overview { gap: 12px !important; }
.customer-pos-page .customer-workspace-overview .rounded-circle { flex-shrink: 0; }
.customer-pos-page:not(.pos-profile-open) .customer-workspace-stat-group { display: none !important; }
.customer-pos-page .customer-workspace-header-actions { gap: 4px !important; }
.customer-pos-page .customer-workspace-header-actions .btn { padding: 6px 8px !important; font-size: 10px; }
.customer-pos-page #catalog-section > .card-header { padding: 20px !important; }
.customer-pos-page #catalog-section .card-header .position-relative:has(> input[type="search"]) { order: -1; flex: 1 1 240px; max-width: none !important; }
.customer-pos-page #catalog-section .form-control, .customer-pos-page #catalog-section .form-select { min-height: 38px; border-radius: 9px; background-color: var(--bs-tertiary-bg); font-size: 11px; }
.customer-pos-page #catalog-section .form-control:focus { border-color: var(--pos-accent); box-shadow: 0 0 0 3px #0f766e14; }
.customer-pos-page #catalog-section .row.g-3 > [class*="col-"] { width: 50%; }
.customer-pos-page #catalog-section .card.h-100 { border-radius: 10px; transition: border-color .15s, box-shadow .15s; }
.customer-pos-page #catalog-section .row.g-3 { --bs-gutter-x: .5rem; --bs-gutter-y: .5rem; }
.customer-pos-page #catalog-section .card.h-100 > .card-body { padding: 6px !important; }
.customer-pos-page #catalog-section .card.h-100 .mb-3 { margin-bottom: 4px !important; }
.customer-pos-page #catalog-section .card.h-100 .form-control { min-height: 30px; padding-block: 2px; font-size: 11px; }
.customer-pos-page #catalog-section .card.h-100 .lh-sm { font-size: 11px !important; }
.customer-pos-page #catalog-section .card.h-100:hover { border-color: var(--pos-accent) !important; box-shadow: 0 4px 16px #0f766e0d !important; }
.customer-pos-page #catalog-section .card-footer { background: var(--bs-body-bg); }
.customer-pos-page #catalog-section .card.h-100 > .card-body { display: flex; flex-direction: column; min-width: 0; }
/* Separate the image and grade from the full-width product details. */
.customer-pos-page #catalog-section .pos-product-identity { display: grid !important; grid-template-columns: 44px minmax(0, 1fr); align-items: center; gap: 6px !important; }
.customer-pos-page #catalog-section .pos-product-image { grid-column: 1; grid-row: 1; width: 44px; height: 44px; }
.customer-pos-page #catalog-section .pos-product-image > img { display: block; width: 44px !important; height: 44px !important; object-fit: contain !important; padding: 2px; border-radius: 7px !important; }
.customer-pos-page #catalog-section .pos-product-grade { grid-column: 2; grid-row: 1; justify-self: end; position: static; width: auto !important; max-width: 100%; height: auto !important; min-height: 22px; padding: 4px 6px !important; flex-direction: row !important; gap: 4px; font-size: 10px !important; white-space: normal; overflow-wrap: anywhere; }
.customer-pos-page #catalog-section .pos-product-grade > i { font-size: 9px !important; margin-bottom: 0 !important; }
.customer-pos-page #catalog-section .pos-product-selected { top: 0 !important; left: auto !important; right: 0; transform: translate(25%, -25%) !important; width: 15px !important; height: 15px !important; padding: 1px !important; font-size: 9px !important; }
.customer-pos-page #catalog-section .pos-product-details { grid-column: 1 / -1; min-width: 0; }
.customer-pos-page #catalog-section .pos-product-name { overflow: visible !important; text-overflow: clip !important; white-space: normal !important; overflow-wrap: anywhere; font-size: 11px; line-height: 1.3; }
.customer-pos-page #catalog-section .pos-product-classification { display: flex; flex-wrap: wrap; gap: 3px; white-space: normal !important; line-height: 1.3; font-size: 9px !important; }
.customer-pos-page #catalog-section .pos-product-classification > span { margin-right: 0 !important; }
.customer-pos-page #catalog-section .pos-product-codes { flex-wrap: wrap; gap: 3px !important; }
.customer-pos-page #catalog-section .pos-product-codes .badge { max-width: 100%; white-space: normal; overflow-wrap: anywhere; padding: 3px 4px; font-size: 8px !important; }
.customer-pos-page #catalog-section .pos-product-description { font-size: 9px !important; line-height: 1.3; }
.customer-pos-page #catalog-section .pos-product-pricing { flex-direction: column; align-items: stretch !important; gap: 5px; padding: 6px !important; }
.customer-pos-page #catalog-section .pos-product-prices { gap: 4px !important; }
.customer-pos-page #catalog-section .pos-product-prices .badge { max-width: 100%; white-space: normal; overflow-wrap: anywhere; font-size: 9px !important; }
.customer-pos-page #catalog-section .pos-product-prices .bg-success.text-white { font-size: 12px !important; }
.customer-pos-page #catalog-section .pos-product-stock { width: 100%; flex-wrap: wrap; justify-content: flex-end; gap: 4px !important; }
.customer-pos-page #catalog-section .pos-stock-label { margin-right: auto; color: var(--bs-secondary-color); font-size: 9px; }
.customer-pos-page #catalog-section .pos-product-stock .badge { font-size: 9px; }
.customer-pos-page #catalog-section .pos-product-offers { min-width: 0; }
.customer-pos-page #catalog-section .pos-product-quantity { min-height: 30px !important; border-radius: 6px; }
.customer-pos-page #catalog-section .pos-product-quantity .btn { width: 28px; min-height: 30px; padding-inline: 0 !important; }
.customer-pos-page .pos-checkout-column > .sticky-side-div > .card { border: 1px solid var(--pos-border); border-top: 3px solid var(--pos-accent); margin-bottom: 0 !important; }
.customer-pos-page .pos-checkout-column .card-header { padding: 18px !important; }
.customer-pos-page .pos-checkout-column .card-header h5 { font-size: 17px; letter-spacing: -.4px; }
.customer-pos-page .pos-checkout-column .card-header p { margin-top: 4px !important; font-size: 11px; }
.customer-pos-page .pos-checkout-column > .sticky-side-div > .card > .card-body { padding: 16px !important; }
.customer-pos-page .pos-checkout-column .card .card { border-radius: 11px; }
.customer-pos-page .pos-checkout-column .btn-primary.w-100 { padding: 14px !important; border-radius: 11px !important; font-size: 14px; }
.customer-pos-page .pos-checkout-column .pos-original-review { display: none !important; }
.customer-pos-page .pos-checkout-footer { display: flex; align-items: center; gap: 14px; padding: 16px; margin-top: 10px; border: 1px solid var(--pos-border); border-radius: 14px; background: var(--bs-body-bg); box-shadow: 0 4px 18px #0f766e08; }
.customer-pos-page .pos-checkout-footer > div { flex: 0 0 auto; }
.customer-pos-page .pos-checkout-footer small { display: block; color: var(--bs-secondary-color); font-size: 8px; letter-spacing: 1px; }
.customer-pos-page .pos-checkout-footer strong { display: block; font-size: 20px; letter-spacing: -.5px; }
.customer-pos-page .pos-checkout-footer .btn { flex: 1; padding: 12px 8px; border-radius: 9px; font-size: 12px; font-weight: 650; }
.customer-pos-page #pos-order-activity { margin-top: 20px !important; border: 1px solid var(--pos-border) !important; border-radius: 16px !important; box-shadow: none !important; }
.customer-pos-page [id] { scroll-margin-top: calc(var(--header-height, 70px) + 20px); }
.customer-pos-page button:focus-visible { outline: 2px solid var(--pos-accent); outline-offset: 3px; }
html[data-bs-theme="dark"] .customer-pos-page { --pos-accent: #5eead4; --pos-accent-soft: #143b36; }
html[data-bs-theme="dark"] .customer-pos-page .btn-primary { color: #063e38 !important; }
@media (min-width: 1200px) { .customer-pos-page #catalog-section .row.g-3 > [class*="col-"] { width: 25%; } }
@media (min-width: 1600px) { .customer-pos-page #catalog-section .row.g-3 > [class*="col-"] { width: 20%; } }
@media (min-width: 768px) and (max-width: 991.98px) { .customer-pos-page #catalog-section .row.g-3 > [class*="col-"] { width: 25%; } }
@media (max-width: 1199.98px) {
    .customer-pos-page { padding: 18px; }
    .customer-pos-page .pos-workspace-layout { grid-template-columns: minmax(0, 1fr) 330px; gap: 14px; }
    .customer-pos-page .pos-workspace-nav button { padding: 10px; }
    .customer-pos-page .pos-basket-summary { padding-inline: 10px; }
}
@media (max-width: 991.98px) {
    .customer-pos-page .pos-workspace-layout { grid-template-columns: minmax(0, 1fr); }
    .customer-pos-page .pos-workspace-layout > .pos-checkout-column { position: static; }
    .customer-pos-page .pos-checkout-column > .sticky-side-div { max-height: none; overflow: visible; }
    .customer-pos-page .pos-command-bar { flex-wrap: wrap; }
    .customer-pos-page .pos-cart-actions { width: 100%; padding-top: 8px; border-top: 1px solid var(--pos-border); }
    .customer-pos-page .pos-cart-actions .order-create-header-actions { flex: 1; justify-content: flex-end; }
    .customer-pos-page .pos-basket-summary { width: auto; padding: 10px; border: 0; }
}
@media (max-width: 575.98px) {
    .customer-pos-page { padding: 12px; border-radius: 16px; }
    .customer-pos-page .pos-workspace-nav { gap: 0; }
    .customer-pos-page .pos-workspace-nav button { padding: 9px; font-size: 11px; }
    .customer-pos-page #catalog-section > .card-header { padding: 14px !important; }
    .customer-pos-page #catalog-section .row.g-3 > [class*="col-"] { width: 50%; }
}
@media (max-width: 359.98px) { .customer-pos-page #catalog-section .row.g-3 > [class*="col-"] { width: 100%; } }
@media (prefers-reduced-motion: reduce) { .customer-pos-page #catalog-section .card.h-100 { transition: none; } }
</style>
<script>
// Fit the checkout to the visible screen as the customer panel opens or scrolls.
// This changes layout only; order state and transaction methods are untouched.
(function () {
    const root = document.querySelector('.customer-pos-page');
    const checkout = root?.querySelector('.pos-checkout-column');
    if (!checkout) return;
    let frame = 0;
    function measure() {
        frame = 0;
        if (window.innerWidth < 992) return;
        const top = Math.max(0, checkout.getBoundingClientRect().top);
        const height = Math.max(240, window.innerHeight - top - 96) + 'px';
        if (checkout.style.getPropertyValue('--pos-checkout-space') !== height) {
            checkout.style.setProperty('--pos-checkout-space', height);
        }
    }
    function schedule() {
        if (!frame) frame = requestAnimationFrame(measure);
    }
    window.addEventListener('scroll', schedule, {passive: true});
    window.addEventListener('resize', schedule);
    window.addEventListener('load', schedule, {once: true});
    document.addEventListener('DOMContentLoaded', schedule, {once: true});
    if (typeof ResizeObserver !== 'undefined') new ResizeObserver(schedule).observe(root);
    schedule();
})();
</script>
