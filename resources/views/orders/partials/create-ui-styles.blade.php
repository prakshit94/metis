<style>
/* Standard order entry only: presentation fixes, with no order-state changes. */
.order-create-page:not(.customer-pos-page) { min-width: 0; }
.order-create-page:not(.customer-pos-page) .order-create-header { flex-wrap: wrap; gap: 1rem; }
.order-create-page:not(.customer-pos-page) .order-create-header > div { min-width: 0; max-width: 100%; }
.order-create-page:not(.customer-pos-page) .order-create-header h1 { flex-wrap: wrap; gap: .5rem; overflow-wrap: anywhere; }
.order-create-page:not(.customer-pos-page) .order-create-header-actions { flex-wrap: wrap; }
.order-create-page:not(.customer-pos-page) .customer-workspace-header { flex-wrap: wrap; }
.order-create-page:not(.customer-pos-page) .customer-workspace-overview .rounded-circle { flex-shrink: 0; }
.order-create-page:not(.customer-pos-page) .customer-workspace-overview > .d-flex { flex-wrap: wrap; min-width: 0; }
.order-create-page:not(.customer-pos-page) #customer-workspace h5 { overflow-wrap: anywhere; }
.order-create-page:not(.customer-pos-page) .order-catalog-controls { justify-content: flex-start !important; }
.order-create-page:not(.customer-pos-page) .order-catalog-controls > .position-relative { flex: 1 1 220px; max-width: none !important; min-width: 0; }
.order-create-page:not(.customer-pos-page) .order-catalog-controls .form-control { min-height: 38px; }
.order-create-page:not(.customer-pos-page) .sticky-side-div { top: calc(var(--header-height, 70px) + 16px) !important; }
.order-create-page:not(.customer-pos-page) .pos-checkout-column h6.text-truncate { white-space: normal !important; overflow-wrap: anywhere; }
.order-create-page:not(.customer-pos-page) .modal-footer { flex-wrap: wrap; gap: .5rem; }
.order-create-page:not(.customer-pos-page) .modal-footer > div { display: flex; flex-wrap: wrap; gap: .5rem; }
.order-offer-popover { width: min(280px, calc(100vw - 16px)); min-width: 0; padding: 0; }
.order-offer-popover .order-offer-list { max-height: min(260px, calc(100dvh - 100px)); overflow-y: auto; overscroll-behavior: contain; }
.order-offer-popover .dropdown-item:focus-visible { outline: 2px solid var(--bs-primary); outline-offset: -2px; }
@media (max-width: 767.98px) {
    .order-create-page:not(.customer-pos-page) .order-catalog-controls { width: 100%; }
    .order-create-page:not(.customer-pos-page) .order-catalog-controls > .position-relative { flex-basis: 100%; order: -1; width: 100% !important; }
    .order-create-page:not(.customer-pos-page) .order-catalog-controls > select { flex: 1 1 140px; max-width: none !important; min-width: 0; }
    .order-create-page:not(.customer-pos-page) #productDetailsModal .modal-body > .row { gap: 1rem; }
    .order-create-page:not(.customer-pos-page) #productDetailsModal .modal-body > .row > [class*="col-"] { padding-inline: .75rem; }
}
</style>
