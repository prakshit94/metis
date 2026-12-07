<div class="d-flex gap-2 order-create-header-actions">
    <template x-if="editingOrderId || isConfirmMode">
        <a href="{{ route('orders') }}" data-bypass="true" class="btn btn-outline-danger shadow-sm" @click="clearCartCache(); isCallLoggedOrClosed = true">
            <i class="bi bi-x-circle me-1"></i> <span x-text="isConfirmMode ? 'Cancel Confirmation' : 'Cancel Edit Mode'"></span>
        </a>
    </template>
    @can('skip-call-log')
    <button type="button" class="btn btn-outline-danger shadow-sm" x-show="customerDetails" @click="clearCartCache(); isCallLoggedOrClosed = true; window.location.href = '{{ route('dashboard') }}'" title="Bypass Call Logging">
        <i class="bi bi-door-closed me-1"></i> Close Profile
    </button>
    @endcan
    <button type="button" class="btn btn-primary shadow-sm" x-show="customerDetails" @click="$dispatch('open-call-tagging-modal', {customerId: customerDetails ? customerDetails.id : null})">
        <i class="bi bi-headset me-2"></i> Log Call & Close Profile
    </button>
</div>
