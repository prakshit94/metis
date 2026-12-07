<div class="pos-checkout-footer" x-show="!isConfirmMode">
    <div><small>Total</small><strong x-text="'₹ ' + Number(grandTotal || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})">₹ 0.00</strong></div>
    <button type="button" class="btn btn-primary" @click.prevent="openOrderReviewModal()" :disabled="placing || cart.length === 0 || !partyId || !warehouseId">
        <span x-text="placing ? 'Please wait…' : (editingOrderId ? 'Review update' : (orderStatus === 'future_order' ? 'Review future order' : 'Review order'))">Review order</span><span aria-hidden="true" class="ms-2">→</span>
    </button>
</div>
