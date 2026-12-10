@extends('layouts.app')
@section('title', ($customerPos ?? false) ? 'Customer POS' : 'Create Order')
@section('page', 'orders.create')
@if($customerPos ?? false)
@section('hideBreadcrumbs', true)
@endif

@section('content')
    <script>
        window.__INITIAL_ORDER_CUSTOMER__ = @json($initialCustomer ? $initialCustomer->toArray() : null);
        window.__INITIAL_ORDER_TO_EDIT__ = @json($initialOrder ? $initialOrder->toArray() : null);
        window.__INITIAL_ORDER_COUPON__ = @json($initialCoupon ? $initialCoupon->toArray() : null);
    </script>

    <div class="order-create-page {{ ($customerPos ?? false) ? 'customer-pos-page' : '' }}" x-data="createOrderApp(window.__INITIAL_ORDER_CUSTOMER__, window.__INITIAL_ORDER_TO_EDIT__)"
         :class="{'pos-profile-open': showCustomerWorkspace}"
         @if($customerPos ?? false) x-init="viewMode = 'grid'; showCustomerAddresses = false" @endif
         @call-log-added.window="if(customerDetails && String($event.detail?.call_log?.customer_id) === String(customerDetails.id)) { isCallLoggedOrClosed = true; try { clearCartCache(); } catch (_) {} window.location.href = '{{ route('dashboard') }}'; }"
         @complaint-saved.window="loadAddresses()">
    
    {{-- Page Header --}}
    @unless($customerPos ?? false)
    <div class="d-flex justify-content-between align-items-center mb-4 mb-lg-5 mb-xl-6 order-create-header">
        <div>
            <h1 class="h3 mb-1 d-flex align-items-center">
                <template x-if="isConfirmMode"><span><i class="bi bi-check-circle me-2"></i>Confirm Order</span></template>
                <template x-if="!isConfirmMode"><span><i class="bi bi-cart-check me-2"></i><span x-text="editingOrderId ? 'Edit Order' : 'Create New Order'"></span></span></template>
                <template x-if="editingOrderId && originalOrder">
                    <span class="ms-2 text-primary">#<span x-text="originalOrder.order_no"></span></span>
                </template>
            </h1>
            <div class="text-body-secondary mb-0 d-flex align-items-center flex-wrap gap-2 mt-2">
                <span x-show="!editingOrderId && !isConfirmMode" x-cloak>Manage customer profile, add products to cart, and process order checkout.</span>
                <template x-if="editingOrderId && originalOrder">
                    <div class="d-flex align-items-center flex-wrap gap-3" x-cloak>
                        <div>
                            <span class="badge text-bg-warning" x-show="!isConfirmMode">Edit Mode</span>
                            <span class="badge text-bg-info" x-show="isConfirmMode">Confirmation Mode</span>
                        </div>
                        <div class="vr bg-secondary opacity-25"></div>
                        <div><i class="bi bi-tag me-1"></i><strong>Status:</strong> <span class="text-capitalize ms-1" x-text="(originalOrder.status || '').replace(/_/g, ' ')"></span></div>
                        <div class="vr bg-secondary opacity-25"></div>
                        <div><i class="bi bi-calendar3 me-1"></i><strong>Date:</strong> <span class="ms-1" x-text="new Date(originalOrder.order_date).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year:'numeric' })"></span></div>
                        <div class="vr bg-secondary opacity-25"></div>
                        <div><i class="bi bi-currency-rupee me-1"></i><strong>Net Total:</strong> <span class="ms-1" x-text="parseFloat(originalOrder.net_amount).toFixed(2)"></span></div>
                    </div>
                </template>
            </div>
        </div>
        @include('orders.partials.profile-actions')
    </div>
    @endunless

    @if($customerPos ?? false)
    @include('customers.partials.pos-toolbar')
    @endif

    {{-- Alert --}}
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-4">
        <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div @customer-updated.window="loadAddresses()" @open-cart-sidebar.window="isCartSidebarOpen = true" class="row g-4 {{ ($customerPos ?? false) ? 'pos-workspace-layout' : '' }}">
        <div :class="isCartSidebarOpen ? 'col-xl-8' : 'col-xl-12'" style="transition: all 0.3s ease;">
            {{-- Confirmation Details (Visible only in Confirm Mode) --}}
            <template x-if="isConfirmMode && originalOrder">
                <div class="card shadow-sm border-start border-4 border-primary mb-4 bg-info bg-opacity-10 border-info border-opacity-25">
                    <div class="card-header bg-transparent border-bottom-0 py-3 px-4">
                        <h5 class="mb-0 fw-bold text-info-emphasis"><i class="bi bi-info-circle me-2"></i>Confirmation Details</h5>
                    </div>
                    <div class="card-body p-4 pt-0 row">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <template x-if="originalOrder.scheduled_confirmation_date">
                                <div class="alert bg-body shadow-sm mb-0 rounded-3 border-0">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="bi bi-calendar-event fs-5 me-2 text-info"></i>
                                        <h6 class="fw-bold text-info-emphasis mb-0">Currently Scheduled</h6>
                                    </div>
                                    <div class="small ms-4 ps-1 text-body">
                                        <div class="mb-1"><strong class="text-body-emphasis">Date:</strong> <span class="fw-medium text-body" x-text="new Date(originalOrder.scheduled_confirmation_date).toLocaleString('en-IN', { day: '2-digit', month: 'short', year:'numeric', hour: '2-digit', minute:'2-digit', hour12: true })"></span></div>
                                        <div><strong class="text-body-emphasis">Previous Attempts:</strong> <span class="badge bg-warning text-body-emphasis ms-1" x-text="originalOrder.confirmation_attempts || 0"></span></div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!originalOrder.scheduled_confirmation_date">
                                <div class="text-body-secondary small fst-italic">No future confirmation scheduled.</div>
                            </template>
                        </div>
                        
                        <div class="col-md-6">
                            <template x-if="originalOrder.status_logs && originalOrder.status_logs.length > 0">
                                <div>
                                    <h6 class="fw-bold mb-3 text-body-emphasis border-bottom border-info border-opacity-25 pb-2">
                                        <i class="bi bi-clock-history me-2"></i>Status History
                                    </h6>
                                    <div class="position-relative ms-2 ps-3 border-start border-info border-opacity-50 border-2" style="max-height: 200px; overflow-y: auto;">
                                        <template x-for="log in originalOrder.status_logs" :key="log.id">
                                            <div class="position-relative mb-3">
                                                <div class="position-absolute bg-info rounded-circle" style="width: 10px; height: 10px; left: -22px; top: 5px;"></div>
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <p class="fw-bold text-body-emphasis mb-0 small text-capitalize" x-text="log.status.replace(/_/g, ' ')"></p>
                                                        <p class="text-body-secondary mb-0" style="font-size: 0.75rem;">
                                                            <span x-text="new Date(log.created_at).toLocaleString('en-IN', { day: '2-digit', month: 'short', year:'numeric', hour: '2-digit', minute:'2-digit', hour12: true })"></span>
                                                            <template x-if="log.user">
                                                                <span> &bull; by <span x-text="log.user.name"></span></span>
                                                            </template>
                                                        </p>
                                                        <p class="text-secondary small mt-1 lh-sm mb-0" x-show="log.notes" x-text="log.notes"></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!originalOrder.status_logs || originalOrder.status_logs.length === 0">
                                <div class="text-body-secondary small fst-italic">No status history available.</div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            <div id="customer-workspace" class="card shadow-sm border-start border-4 border-success mb-4">
                <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex justify-content-between align-items-center customer-workspace-header">
                    <div class="d-flex align-items-center gap-3">
                        <template x-if="customerDetails">
                            <div class="customer-workspace-overview d-flex align-items-center gap-4 flex-wrap">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center shadow-sm overflow-hidden" style="width: 48px; height: 48px;">
                                        <template x-if="customerDetails.avatar">
                                            <img :src="'/storage/' + customerDetails.avatar" class="w-100 h-100 object-fit-cover" :alt="customerDisplayName">
                                        </template>
                                        <template x-if="!customerDetails.avatar">
                                            <img src="{{ asset('assets/images/farmersprofileimage.png') }}" class="w-100 h-100 object-fit-cover" :alt="customerDisplayName">
                                        </template>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <h5 class="mb-0 fw-bold" x-text="customerDisplayName"></h5>
                                            <template x-if="computedTags.length > 0">
                                                <div class="d-flex gap-1 flex-wrap">
                                                    <template x-for="tag in computedTags" :key="tag.name">
                                                        <span class="badge d-inline-flex align-items-center gap-1 shadow-sm border border-secondary border-opacity-25"
                                                              :class="tag.color" 
                                                              style="font-size: 10px;">
                                                            <i class="bi" :class="tag.icon" style="font-size: 9px;"></i>
                                                            <span x-text="tag.name"></span>
                                                        </span>
                                                    </template>
                                                </div>
                                            </template>
                                            <i class="bi bi-info-circle-fill text-body-secondary cursor-help ms-1"
                                               style="font-size: 11px;" 
                                               title="Smart Tags Criteria:&#10;👤 New Customer: 0 Orders&#10;🥈 Silver: 1-5 Orders&#10;🥇 Gold: 6-9 Orders&#10;⭐ VIP: 10+ Orders&#10;💵 High Spender: Delivered Revenue > ₹50,000&#10;💳 Wallet Cash: Wallet Balance > 0&#10;⚠️ High Return Risk: Returns > 30% of total orders&#10;🚫 Blacklisted: Customer is blocked"></i>
                                        </div>
                                        <div class="small text-body-secondary d-flex align-items-center gap-2">
                                            <span class="cursor-pointer d-inline-flex align-items-center gap-1" title="Click to copy" x-data="{ copied: false }" @click="copyText(customerDetails.party_code).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="customerDetails.party_code"></span><i class="bi opacity-75" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></span>
                                            <span class="badge text-bg-success-subtle text-success-emphasis" x-text="customerDetails.status || 'Active'"></span>
                                            <span class="badge text-bg-info-subtle text-info-emphasis" x-show="customerDetails.kyc_completed">KYC Verified</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Referral Stats in Header -->
                                <div class="customer-workspace-stat-group d-flex gap-3 align-items-start border-start ps-3 ms-1 border-secondary border-opacity-25" x-show="customerDetails.referral_code || customerDetails?.referrer || customerDetails?.total_farmers_referred > 0" x-cloak>
                                    <!-- Referral Code -->
                                    <div x-show="customerDetails.referral_code" style="min-width: 110px;">
                                        <span class="text-body-secondary d-block fw-bold text-uppercase" style="font-size: 9px; letter-spacing: 0.5px;">Referral Code</span>
                                        <div class="d-flex align-items-center gap-2 mt-1" x-data="{ copied: false }">
                                            <span class="fw-bold text-primary font-monospace bg-primary bg-opacity-10 px-2 py-1 rounded d-flex align-items-center gap-1" 
                                                  style="letter-spacing: 1px; font-size: 11px; cursor: pointer; transition: all 0.2s;" 
                                                  title="Click to copy"
                                                  @click="copyText(customerDetails.referral_code).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })">
                                                <span x-text="customerDetails.referral_code"></span>
                                                <i class="bi" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i>
                                            </span>
                                            <span x-show="copied" x-transition class="text-success fw-bold" style="font-size: 9px;" x-cloak>Copied!</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Referrer Details -->
                                    <div x-show="customerDetails?.referrer" class="border-start ps-3 border-secondary border-opacity-25" style="min-width: 140px;">
                                        <span class="text-body-secondary d-block fw-bold text-uppercase" style="font-size: 9px; letter-spacing: 0.5px;">Referred By</span>
                                        <div class="d-flex flex-column mt-1">
                                            <span class="fw-bold text-body-emphasis lh-1" style="font-size: 11px;" x-text="(customerDetails?.referrer?.firstname || '') + ' ' + (customerDetails?.referrer?.lastname || '')"></span>
                                            <span class="text-body-secondary mt-1 lh-1 cursor-pointer" title="Click to copy" style="font-size: 10px;" x-data="{ copied: false }" @click="copyText(customerDetails?.referrer?.phone).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><i class="bi me-1" :class="copied ? 'bi-check-lg text-success' : 'bi-telephone text-primary opacity-75'" style="font-size: 9px;"></i><span x-text="customerDetails?.referrer?.phone"></span></span>
                                        </div>
                                    </div>

                                    <!-- Downline Stats -->
                                    <div x-data="{ showReferralsList: false }" x-show="customerDetails?.total_farmers_referred > 0" class="border-start ps-3 border-secondary border-opacity-25 position-relative" style="min-width: 130px;">
                                        <span class="text-body-secondary d-block fw-bold text-uppercase" style="font-size: 9px; letter-spacing: 0.5px;">Referred Network</span>
                                        <button type="button" @click="showReferralsList = !showReferralsList" class="btn btn-sm btn-outline-success border-0 text-start p-0 d-flex align-items-center gap-1 mt-1">
                                            <span class="fw-bold" style="font-size: 11px;"><i class="bi bi-people me-1"></i><span x-text="customerDetails?.total_farmers_referred || 0"></span> Farmers</span>
                                            <i class="bi" :class="showReferralsList ? 'bi-chevron-up' : 'bi-chevron-down'" style="font-size: 10px;"></i>
                                        </button>
                                        
                                        <!-- Absolute Dropdown -->
                                        <div x-show="showReferralsList" @click.away="showReferralsList = false" class="position-absolute shadow-lg rounded bg-body border border-success border-opacity-25 z-3 p-1 mt-2" style="width: 250px; left: 0; max-height: 200px; overflow-y: auto;" x-cloak>
                                            <template x-for="(ref, index) in customerDetails.referrals" :key="ref.id">
                                                <div class="d-flex flex-column py-2 px-2 border-bottom border-success border-opacity-10 bg-success bg-opacity-10 rounded mb-1">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="text-success-emphasis fw-bold text-truncate" style="font-size: 10px; max-width: 65%;">
                                                            <span class="text-success opacity-75 me-1" x-text="(index + 1) + '.'"></span><span x-text="(ref.firstname || '') + ' ' + (ref.lastname || '')"></span>
                                                        </span>
                                                        <span class="text-body-secondary cursor-pointer" title="Click to copy" style="font-size: 10px;" x-data="{ copied: false }" @click="copyText(ref.phone).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><i class="bi me-1" :class="copied ? 'bi-check-lg text-success' : 'bi-telephone text-success opacity-50'" style="font-size: 8px;"></i><span x-text="ref.phone"></span></span>
                                                    </div>
                                                    <div class="mt-1" style="padding-left: 12px;" x-show="ref.addresses && ref.addresses.length > 0 && ref.addresses[0].village">
                                                        <span class="text-body-secondary d-flex align-items-center gap-1 text-truncate" style="font-size: 9px; max-width: 100%;">
                                                            <i class="bi bi-geo-alt-fill text-success opacity-50" style="font-size: 8px;"></i>
                                                            <span x-text="[ref.addresses[0]?.village?.village_name, ref.addresses[0]?.village?.taluka_name, ref.addresses[0]?.village?.district_name].filter(Boolean).join(', ')"></span>
                                                        </span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Complaints Stats in Header -->
                                <div class="customer-workspace-stat-group d-flex gap-3 align-items-start border-start ps-3 border-secondary border-opacity-25" x-show="customerDetails.total_complaints > 0" x-cloak>
                                    <div style="min-width: 110px;">
                                        <span class="text-body-secondary d-block fw-bold text-uppercase" style="font-size: 9px; letter-spacing: 0.5px;">Complaints</span>
                                        <div class="d-flex align-items-center gap-1 mt-1">
                                            <span class="badge text-bg-warning-subtle border border-warning text-warning-emphasis shadow-sm" style="font-size: 10px;">
                                                <i class="bi bi-exclamation-circle me-1"></i> Total: <span x-text="customerDetails.total_complaints"></span>
                                            </span>
                                            <template x-if="customerDetails.active_complaints > 0">
                                                <span class="badge bg-danger shadow-sm" style="font-size: 10px;">
                                                    <i class="bi bi-activity me-1"></i> Active: <span x-text="customerDetails.active_complaints"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="customer-workspace-stat-group d-flex flex-column align-items-start gap-2 border-start ps-3 border-secondary border-opacity-25" x-show="customerDetails.created_at || customerDetails.updated_at" x-cloak>
                                    <div x-show="customerDetails.created_at" class="badge text-bg-primary-subtle text-primary-emphasis fw-medium" style="font-size: 10px; letter-spacing: 0.5px;">
                                        <i class="bi bi-clock-history me-1"></i> Since: <span x-text="new Date(customerDetails.created_at).toLocaleDateString()"></span> 
                                        (<span x-text="customerDetails.created_at ? Math.max(0, Math.floor((new Date() - new Date(customerDetails.created_at)) / 86400000)) : 0"></span> days)
                                    </div>
                                    <div x-show="customerDetails.updated_at" class="badge text-bg-secondary-subtle text-secondary-emphasis fw-medium" style="font-size: 10px; letter-spacing: 0.5px;">
                                        <i class="bi bi-activity me-1"></i> Active: <span x-text="customerDetails.updated_at ? Math.max(0, Math.floor((new Date() - new Date(customerDetails.updated_at)) / 86400000)) : 0"></span> days ago
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template x-if="!customerDetails">
                            <h5 class="mb-0 fw-bold"><i class="bi bi-person-badge me-2 text-primary"></i>Customer Workspace</h5>
                        </template>
                    </div>
                    <div class="d-flex align-items-center gap-3 customer-workspace-header-actions" x-show="customerDetails" x-cloak>
                        @can('customer-edit')
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm hover-shadow transition-all" @click="$dispatch('open-add-customer-modal', {customer: customerDetails})">
                            <i class="bi bi-pencil-square me-1"></i>Edit Profile
                        </button>
                        @endcan
                        <button type="button" class="btn btn-sm" :class="showCustomerWorkspace ? 'btn-outline-secondary' : 'btn-outline-primary'" @click="showCustomerWorkspace = !showCustomerWorkspace" :aria-expanded="showCustomerWorkspace.toString()" aria-controls="customer-profile-details">
                            <i class="bi me-1" :class="showCustomerWorkspace ? 'bi-eye-slash' : 'bi-eye'"></i>
                            <span x-text="showCustomerWorkspace ? 'Hide Profile' : 'View Profile'"></span>
                        </button>
                    </div>
                </div>
                <div id="customer-profile-details" class="card-body p-4 p-lg-4" x-show="showCustomerWorkspace" x-transition x-cloak>
                    <div class="card border shadow-sm mb-4" x-show="customerDetails" x-cloak>

                        <div class="card-body p-3">

                            <div class="row g-3 small mt-2">
                                <!-- Contact Profile -->
                                <div class="col-md-6 col-lg-3">
                                    <div class="card h-100 border-start border-4 border-warning bg-primary bg-opacity-10 shadow-sm rounded-4">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center mb-2 border-bottom border-primary border-opacity-25 pb-1">
                                                <i class="bi bi-person-lines-fill text-primary me-2"></i>
                                                <h6 class="fw-bold text-primary mb-0" style="text-transform: uppercase; font-size: 11px;">Contact</h6>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.phone && String(customerDetails.phone).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">Phone</span><span class="fw-bold text-body-emphasis cursor-pointer" title="Click to copy" style="font-size: 11px;" x-data="{ copied: false }" @click="copyText(customerDetails.phone).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><i class="bi me-1" :class="copied ? 'bi-check-lg text-success' : 'bi-telephone text-primary'" style="font-size: 9px;"></i><span x-text="customerDetails.phone"></span></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.alternatemobile && String(customerDetails.alternatemobile).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">Alt Phone</span><span class="fw-medium text-body-emphasis cursor-pointer" title="Click to copy" style="font-size: 11px;" x-data="{ copied: false }" @click="copyText(customerDetails.alternatemobile).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="customerDetails.alternatemobile"></span><i class="bi ms-1" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 9px;"></i></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.email && String(customerDetails.email).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">Email</span><span class="fw-medium text-body-emphasis text-truncate d-inline-block text-end cursor-pointer" style="max-width: 130px; font-size: 11px;" :title="customerDetails.email" x-data="{ copied: false }" @click="copyText(customerDetails.email).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="customerDetails.email"></span><i class="bi ms-1 opacity-75" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 9px;"></i></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.relative_name && String(customerDetails.relative_name).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">Relative</span><span class="fw-medium text-body-emphasis text-end cursor-pointer" title="Click to copy phone" style="font-size: 11px;" x-data="{ copied: false }" @click="copyText(String(customerDetails.relative_phone).trim().toLowerCase() !== 'null' ? customerDetails.relative_phone : '').then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="customerDetails.relative_name + (customerDetails.relative_phone && String(customerDetails.relative_phone).trim().toLowerCase() !== 'null' ? ' (' + customerDetails.relative_phone + ')' : '')"></span><i class="bi ms-1 opacity-75" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 9px;"></i></span></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Business Details -->
                                <div class="col-md-6 col-lg-3" x-show="customerDetails.category === 'business'" x-cloak>
                                    <div class="card h-100 border-start border-4 border-info bg-info bg-opacity-10 shadow-sm rounded-4">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center mb-2 border-bottom border-info border-opacity-25 pb-1">
                                                <i class="bi bi-building text-info me-2"></i>
                                                <h6 class="fw-bold text-info mb-0" style="text-transform: uppercase; font-size: 11px;">Business & Identity</h6>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.company_name && String(customerDetails.company_name).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">Company</span><span class="fw-bold text-body-emphasis text-truncate ms-2 cursor-pointer" title="Click to copy" style="font-size: 11px;" x-data="{ copied: false }" @click="copyText(customerDetails.company_name).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="customerDetails.company_name"></span><i class="bi ms-1 opacity-75" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 9px;"></i></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.category && String(customerDetails.category).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">Category</span><span class="fw-medium text-body-emphasis text-capitalize"><span class="badge bg-info text-body-emphasis bg-opacity-25" style="font-size: 9px;" x-text="customerDetails.category"></span></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.gst_no && String(customerDetails.gst_no).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">GST No</span><span class="fw-medium text-body-emphasis text-uppercase font-monospace cursor-pointer" title="Click to copy" style="font-size: 11px;" x-data="{ copied: false }" @click="copyText(customerDetails.gst_no).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="customerDetails.gst_no"></span><i class="bi ms-1 opacity-75" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 9px;"></i></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.pan_no && String(customerDetails.pan_no).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">PAN No</span><span class="fw-medium text-body-emphasis text-uppercase font-monospace cursor-pointer" title="Click to copy" style="font-size: 11px;" x-data="{ copied: false }" @click="copyText(customerDetails.pan_no).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="customerDetails.pan_no"></span><i class="bi ms-1 opacity-75" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 9px;"></i></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.tax_no && String(customerDetails.tax_no).trim().toLowerCase() !== 'null'"><span class="text-body-secondary small">Tax No</span><span class="fw-medium text-body-emphasis font-monospace" style="font-size: 11px;" x-text="customerDetails.tax_no"></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.aadhaar_last4"><span class="text-body-secondary small">Aadhaar</span><span class="fw-medium text-body-emphasis font-monospace" style="font-size: 11px;" x-text="'**' + customerDetails.aadhaar_last4"></span></div>
                                            <div class="text-center mt-2" x-show="!customerDetails.company_name && !customerDetails.gst_no && !customerDetails.pan_no && !customerDetails.tax_no && !customerDetails.category && !customerDetails.aadhaar_last4"><span class="text-body-secondary fst-italic small" style="font-size: 10px;">No business details</span></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Agriculture Snapshot -->
                                <div class="col-md-6 col-lg-3">
                                    <div class="card h-100 border-start border-4 border-danger bg-success bg-opacity-10 shadow-sm rounded-4">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center mb-2 border-bottom border-success border-opacity-25 pb-1">
                                                <i class="bi bi-tree text-success me-2"></i>
                                                <h6 class="fw-bold text-success mb-0" style="text-transform: uppercase; font-size: 11px;">Agriculture</h6>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1"><span class="text-body-secondary small">Land Area</span><span class="fw-bold text-body-emphasis" style="font-size: 11px;"><span x-text="customerDetails.land_area || '0'"></span> <span x-text="customerDetails.land_unit || ''"></span></span></div>
                                            <div class="d-flex justify-content-between align-items-start mb-1" x-show="customerDetails.crops && Object.keys(customerDetails.crops).length > 0">
                                                <span class="text-body-secondary small text-nowrap me-2 mt-1">Crops</span>
                                                <div class="d-flex gap-1 flex-wrap justify-content-end mt-1">
                                                    <template x-for="crop in Object.values(customerDetails.crops || {})"><span class="badge text-bg-success-subtle text-success-emphasis border border-success border-opacity-50" style="font-size: 9px;" x-text="typeof crop === 'object' ? (crop.name || crop.title || '') : crop"></span></template>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-start mb-1" x-show="customerDetails.irrigation_type && Object.keys(customerDetails.irrigation_type).length > 0">
                                                <span class="text-body-secondary small text-nowrap me-2 mt-1">Irrigation</span>
                                                <div class="d-flex gap-1 flex-wrap justify-content-end mt-1">
                                                    <template x-for="type in Object.values(customerDetails.irrigation_type || {})"><span class="badge bg-success text-white" style="font-size: 9px;" x-text="typeof type === 'object' ? (type.name || type.title || '') : type"></span></template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Financial Snapshot -->
                                <div class="col-md-6 col-lg-3">
                                    <div class="card h-100 border-start border-4 border-secondary bg-warning bg-opacity-10 shadow-sm rounded-4">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center mb-2 border-bottom border-warning border-opacity-25 pb-1">
                                                <i class="bi bi-wallet2 text-warning-emphasis me-2"></i>
                                                <h6 class="fw-bold text-warning-emphasis mb-0" style="text-transform: uppercase; font-size: 11px;">Financial</h6>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1"><span class="text-body-secondary small">Limit</span><span class="fw-bold text-body-emphasis" style="font-size: 11px;">₹ <span x-text="Number(customerDetails.credit_limit || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1"><span class="text-body-secondary small">Outstanding</span><span class="fw-bold" style="font-size: 11px;" :class="Number(customerDetails.calculated_outstanding) > 0 ? 'text-danger' : 'text-success'">₹ <span x-text="Number(customerDetails.calculated_outstanding || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></span></div>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="text-primary small cursor-pointer text-decoration-underline" @click="showWalletModal = true" title="View Wallet History">Wallet</span>
                                                <span class="fw-bold text-success" style="font-size: 11px;">₹ <span x-text="Number(customerDetails.wallet_balance || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></span>
                                            </div>
                                            
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="text-body-secondary small">Cr. Days</span><span class="fw-medium text-body-emphasis" style="font-size: 11px;" x-text="(customerDetails.credit_days || '0') + ' Days'"></span>
                                            </div>
                                            
                                            <div class="d-flex justify-content-between align-items-center mb-1 pt-1 border-top border-warning border-opacity-25">
                                                <span class="text-body-secondary small">Total Orders</span><span class="fw-bold text-primary" style="font-size: 11px;" x-text="Math.max(customerDetails.orders_count || 0, (customerDetails.orders || []).filter(o => String(o.lifecycle_status || o.status).toLowerCase() !== 'future_order').length)"></span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.orders && customerDetails.orders.length > 0" x-cloak>
                                                <span class="text-body-secondary small">Total Revenue</span>
                                                <span class="fw-bold text-primary" style="font-size: 11px;">₹ <span x-text="(customerDetails.orders || []).filter(o => o.lifecycle_status !== 'cancelled' && o.lifecycle_status !== 'future_order').reduce((sum, o) => sum + Number(o.net_amount), 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.orders && customerDetails.orders.length > 0" x-cloak>
                                                <span class="text-body-secondary small">Delivered / Rev</span>
                                                <span class="fw-medium text-success" style="font-size: 10px;">
                                                    <span x-text="(customerDetails.orders || []).filter(o => o.lifecycle_status === 'delivered').length"></span> | ₹ <span x-text="(customerDetails.orders || []).filter(o => o.lifecycle_status === 'delivered').reduce((sum, o) => sum + Number(o.net_amount), 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" x-show="customerDetails.orders && customerDetails.orders.length > 0" x-cloak>
                                                <span class="text-body-secondary small">Returned / Rev</span>
                                                <span class="fw-medium text-danger" style="font-size: 10px;">
                                                    <span x-text="(customerDetails.orders || []).filter(o => o.lifecycle_status === 'returned').length"></span> | ₹ <span x-text="(customerDetails.orders || []).filter(o => o.lifecycle_status === 'returned').reduce((sum, o) => sum + Number(o.net_amount), 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1 mt-1 pt-1 border-top border-warning border-opacity-25" x-show="customerDetails.orders?.length > 0 || (customerDetails.last_purchase_at && customerDetails.last_purchase_at !== '0000-00-00 00:00:00')" x-cloak>
                                                <span class="text-body-secondary small">Last Order</span>
                                                <span class="fw-medium text-body-emphasis" style="font-size: 11px;" x-text="customerDetails.orders?.length > 0 ? new Date(customerDetails.orders[0].created_at).toLocaleDateString() : (new Date(customerDetails.last_purchase_at).getFullYear() > 2000 ? new Date(customerDetails.last_purchase_at).toLocaleDateString() : 'N/A')"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                                <!-- Notes, Status & Complaints -->
                                <div class="col-12 mt-2 pt-2 border-top" x-show="customerDetails.internal_notes || customerDetails.is_blacklisted">
                                    <div class="d-flex flex-wrap gap-3 align-items-center">
                                        <div x-show="customerDetails.is_blacklisted"><span class="badge bg-danger"><i class="bi bi-slash-circle me-1"></i>Blacklisted</span></div>
                                        <div x-show="customerDetails.internal_notes">
                                            <span class="text-body-secondary me-1 fw-bold" style="font-size: 11px; text-transform: uppercase;">Notes:</span>
                                            <span class="fw-medium text-danger" x-text="customerDetails.internal_notes"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-body p-4 p-lg-4" :class="{'border-top': showCustomerWorkspace}" x-show="partyId" x-cloak>
                    {{-- Addresses Section --}}
                    <div id="addresses-section" class="customer-address-section transition-all">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-0 text-body fs-5"><i class="bi bi-geo-alt-fill me-2 text-primary"></i>Shipping Addresses</h6>
                                <div class="small text-body-secondary mt-1" x-show="!showCustomerAddresses && addresses.length">
                                    Selected: <span class="fw-semibold" x-text="(() => { const a = addresses.find(item => String(item.id) === String(shippingAddressId)); return a ? [a.label || 'Address', a.city, a.state, a.pincode].filter(Boolean).join(' · ') : 'No shipping address selected'; })()"></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @can('customeraddress-create')
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm" @click="$dispatch('open-address-modal', {customerId: partyId})">
                                    <i class="bi bi-plus-lg me-1"></i>Add Address
                                </button>
                                @endcan
                                <button type="button" class="btn btn-sm" :class="showCustomerAddresses ? 'btn-outline-secondary' : 'btn-outline-primary'" @click="showCustomerAddresses = !showCustomerAddresses" :aria-expanded="showCustomerAddresses.toString()" aria-controls="customer-address-details">
                                    <i class="bi me-1" :class="showCustomerAddresses ? 'bi-eye-slash' : 'bi-eye'"></i>
                                    <span x-text="showCustomerAddresses ? 'Hide Addresses' : 'View Addresses'"></span>
                                </button>
                            </div>
                        </div>
                        <div id="customer-address-details" x-show="showCustomerAddresses" x-transition x-cloak>
                        
                        <div class="row g-4">
                            <template x-for="addr in addresses" :key="addr.id">
                                    <div class="col-md-6 col-lg-4">
                                        <div class="w-100 h-100 cursor-pointer" style="display:block;" @click="shippingAddressId = addr.id">
                                            <div class="card h-100 border shadow-sm transition-all" :class="shippingAddressId == addr.id ? 'border-primary bg-primary bg-opacity-10' : 'bg-body'">
                                                <div class="card-body p-3 position-relative">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <span class="badge bg-secondary me-1" x-text="addr.label || 'Address'"></span>
                                                            <span x-show="addr.is_default" class="badge bg-success"><i class="bi bi-star-fill me-1"></i>Default</span>
                                                        </div>
                                                        <div class="position-absolute d-flex gap-2" style="top: 12px; right: 12px; z-index: 20;">
                                                            @can('customeraddress-edit')
                                                            <button type="button" class="btn btn-sm btn-outline-secondary border rounded-circle shadow-sm d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" @click.stop.prevent="$dispatch('open-address-modal', {customerId: partyId, address: addr})">
                                                                <i class="bi bi-pencil text-primary" style="font-size: 12px;"></i>
                                                            </button>
                                                            @endcan
                                                            @can('customeraddress-delete')
                                                            <button type="button" class="btn btn-sm btn-outline-danger border rounded-circle shadow-sm d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" @click.stop.prevent="confirmDeleteAddress(addr.id)">
                                                                <i class="bi bi-trash" style="font-size: 12px;"></i>
                                                            </button>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                    <p class="mb-1 small fw-bold" x-text="addr.address_line_1"></p>
                                                    <p class="mb-1 small text-body-secondary" x-show="addr.address_line_2" x-text="addr.address_line_2"></p>
                                                    <p class="mb-1 small text-body-secondary" x-show="addr.village || addr.village_name" x-text="[(addr.village?.village_name || addr.village_name) ? 'Vill: '+(addr.village?.village_name || addr.village_name) : null, (addr.village?.post_so_name || addr.post_office) ? 'PO: '+(addr.village?.post_so_name || addr.post_office) : null, (addr.village?.taluka_name || addr.taluka) ? 'Ta: '+(addr.village?.taluka_name || addr.taluka) : null, (addr.village?.district_name || addr.district) ? 'Dist: '+(addr.village?.district_name || addr.district) : null].filter(Boolean).join(', ')"></p>
                                                    <p class="mb-0 small text-body-secondary fw-medium">
                                                        <span x-show="addr.city" x-text="addr.city + ', '"></span>
                                                        <span x-show="addr.state" x-text="addr.state"></span>
                                                        <span x-show="addr.pincode" x-text="'- ' + addr.pincode"></span>
                                                    </p>
                                                    <div class="mt-3 pt-2 border-top">
                                                        <div class="small text-body-secondary fw-semibold text-uppercase mb-1" style="font-size: 10px; letter-spacing: .5px;">Available services</div>
                                                        <div class="d-flex flex-wrap gap-1" x-show="availableServices(addr).length">
                                                            <template x-for="(service, index) in availableServices(addr)" :key="service.id">
                                                                <span class="badge text-bg-success" x-text="`${Number(service.pivot?.priority) > 0 ? Number(service.pivot.priority) : index + 1}. ${service.name}`"></span>
                                                            </template>
                                                        </div>
                                                        <span class="small text-body-secondary" x-show="!availableServices(addr).length">No service available for this address</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                            </template>
                            <template x-if="addresses.length === 0">
                                <div class="col-12">
                                    <div class="alert border border-secondary border-opacity-25 rounded-4 d-flex align-items-center mb-0 p-4 shadow-sm bg-body-tertiary text-body">
                                        <div class="bg-secondary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-4" style="width: 50px; height: 50px;">
                                            <i class="bi bi-info-circle text-body-secondary fs-4"></i>
                                        </div>
                                        <div>
                                            <p class="mb-1 fw-bold fs-6 text-body">No addresses found.</p>
                                            <p class="mb-0 small text-body-secondary">Please add a shipping address to continue with your order.</p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Same as Shipping Toggle --}}
                        <div class="mt-4 form-check cursor-pointer d-flex align-items-center gap-2">
                            <input class="form-check-input mt-0" type="checkbox" id="sameAsShippingToggle" x-model="sameAsShipping" style="cursor: pointer;">
                            <label class="form-check-label small fw-bold text-body-secondary text-uppercase mt-1" for="sameAsShippingToggle" style="cursor: pointer; font-size: 11px; letter-spacing: 1px;">Billing address same as Shipping address</label>
                        </div>

                        {{-- Billing Address Section --}}
                        <div x-show="!sameAsShipping" x-cloak class="mt-4 pt-4 border-top transition-all">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h6 class="fw-bold mb-0 text-body fs-5"><i class="bi bi-receipt me-2 text-primary"></i>Billing Addresses</h6>
                            </div>
                            
                            <div class="row g-4">
                                <template x-for="addr in addresses" :key="addr.id">
                                    <div class="col-md-6 col-lg-4">
                                        <div class="w-100 h-100 cursor-pointer" style="display:block;" @click="billingAddressId = addr.id">
                                            <div class="card h-100 border shadow-sm transition-all" :class="billingAddressId == addr.id ? 'border-primary bg-primary bg-opacity-10' : 'bg-body'">
                                                <div class="card-body p-3 position-relative">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <span class="badge bg-secondary me-1" x-text="addr.label || 'Address'"></span>
                                                            <span x-show="addr.is_default" class="badge bg-success"><i class="bi bi-star-fill me-1"></i>Default</span>
                                                        </div>
                                                        <div class="position-absolute d-flex gap-2" style="top: 12px; right: 12px; z-index: 20;">
                                                            @can('customeraddress-edit')
                                                            <button type="button" class="btn btn-sm btn-outline-secondary border rounded-circle shadow-sm d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" @click.stop.prevent="$dispatch('open-address-modal', {customerId: partyId, address: addr})">
                                                                <i class="bi bi-pencil text-primary" style="font-size: 12px;"></i>
                                                            </button>
                                                            @endcan
                                                            @can('customeraddress-delete')
                                                            <button type="button" class="btn btn-sm btn-outline-danger border rounded-circle shadow-sm d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" @click.stop.prevent="confirmDeleteAddress(addr.id)">
                                                                <i class="bi bi-trash" style="font-size: 12px;"></i>
                                                            </button>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                    <p class="mb-1 small fw-bold" x-text="addr.address_line_1"></p>
                                                    <p class="mb-1 small text-body-secondary" x-show="addr.address_line_2" x-text="addr.address_line_2"></p>
                                                    <p class="mb-1 small text-body-secondary" x-show="addr.village || addr.village_name" x-text="[(addr.village?.village_name || addr.village_name) ? 'Vill: '+(addr.village?.village_name || addr.village_name) : null, (addr.village?.post_so_name || addr.post_office) ? 'PO: '+(addr.village?.post_so_name || addr.post_office) : null, (addr.village?.taluka_name || addr.taluka) ? 'Ta: '+(addr.village?.taluka_name || addr.taluka) : null, (addr.village?.district_name || addr.district) ? 'Dist: '+(addr.village?.district_name || addr.district) : null].filter(Boolean).join(', ')"></p>
                                                    <p class="mb-0 small text-body-secondary fw-medium">
                                                        <span x-show="addr.city" x-text="addr.city + ', '"></span>
                                                        <span x-show="addr.state" x-text="addr.state"></span>
                                                        <span x-show="addr.pincode" x-text="'- ' + addr.pincode"></span>
                                                    </p>
                                                    <div class="mt-3 pt-2 border-top">
                                                        <div class="small text-body-secondary fw-semibold text-uppercase mb-1" style="font-size: 10px; letter-spacing: .5px;">Available services</div>
                                                        <div class="d-flex flex-wrap gap-1" x-show="availableServices(addr).length">
                                                            <template x-for="service in availableServices(addr)" :key="service.id">
                                                                <span class="badge text-bg-success" x-text="service.name"></span>
                                                            </template>
                                                        </div>
                                                        <span class="small text-body-secondary" x-show="!availableServices(addr).length">No service available for this address</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="addresses.length === 0">
                                    <div class="col-12">
                                        <div class="alert border border-secondary border-opacity-25 rounded-4 d-flex align-items-center mb-0 p-4 shadow-sm bg-body-tertiary text-body">
                                            <div class="bg-secondary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-4" style="width: 50px; height: 50px;">
                                                <i class="bi bi-info-circle text-body-secondary fs-4"></i>
                                            </div>
                                            <div>
                                                <p class="mb-1 fw-bold fs-6 text-body">No addresses found.</p>
                                                <p class="mb-0 small text-body-secondary">Please add a billing address to continue with your order.</p>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                        </div>
                    </div>

                </div>

            </div>

            {{-- Local selling insights (read-only recommendations) --}}
            <div class="card pos-insights-panel shadow-sm border-start border-4 border-info mb-4" x-show="partyId" x-cloak>
                <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="fw-bold mb-1"><i class="bi bi-graph-up-arrow me-2 text-info"></i>Local Selling Insights</h5>
                        <div class="small text-body-secondary">
                            <span x-show="showNearbySellingInsights && nearbySellingInsights.location">Based on <span class="fw-semibold" x-text="nearbySellingInsights.location"></span> · last <span x-text="nearbyInsightsPeriodLabel"></span></span>
                            @unless($customerPos ?? false)
                            <span x-show="!nearbySellingInsights.location">Open to load local trends for the selected address.</span>
                            @endunless
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge text-bg-info-subtle text-info-emphasis" x-show="showNearbySellingInsights && nearbySellingInsights.location_level" x-text="['village', 'village_pincode'].includes(nearbySellingInsights.location_level) ? (nearbySellingInsights.location_level === 'village_pincode' ? 'Village / PIN area' : 'Village match') : (nearbySellingInsights.location_level === 'pincode' ? 'PIN code match' : 'District match')"></span>
                        <button type="button" class="btn btn-sm" :class="showNearbySellingInsights ? 'btn-outline-secondary' : 'btn-info'" @click="toggleNearbySellingInsights()" :aria-expanded="showNearbySellingInsights.toString()">
                            <i class="bi me-1" :class="showNearbySellingInsights ? 'bi-eye-slash' : 'bi-eye'"></i>
                            <span x-text="showNearbySellingInsights ? 'Hide insights' : 'Show insights'"></span>
                        </button>
                    </div>
                </div>
                <div class="card-body p-3 p-lg-4" x-show="showNearbySellingInsights" x-transition x-cloak>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <label class="small text-body-secondary d-flex align-items-center gap-2">Period
                            <select class="form-select form-select-sm w-auto" x-model="nearbyInsightsPeriodDays" @change="loadNearbySellingInsights()">
                                <option value="30">Last 30 days</option><option value="90">Last 90 days</option><option value="180">Last 6 months</option><option value="365">Last 12 months</option>
                            </select>
                        </label>
                        <label class="small text-body-secondary d-flex align-items-center gap-2">Area
                            <select class="form-select form-select-sm w-auto" x-model="nearbyInsightsScope" @change="loadNearbySellingInsights()">
                                <option value="auto">Village / PIN area</option><option value="village">Same village</option><option value="pincode">Same PIN code</option><option value="district">Same district</option>
                            </select>
                        </label>
                    </div>
                    <div class="text-center py-4" x-show="nearbySellingInsightsLoading" x-cloak>
                        <span class="spinner-border spinner-border-sm text-info me-2" role="status" aria-hidden="true"></span>
                        <span class="small text-body-secondary">Loading local sales insights…</span>
                    </div>
                    <div class="alert alert-warning py-2 mb-3" x-show="nearbySellingInsightsError" x-text="nearbySellingInsightsError" x-cloak></div>
                    <div class="row g-3" x-show="!nearbySellingInsightsLoading && nearbySellingInsights.location" x-cloak>
                        <div class="col-12 col-xl-6">
                            <div class="card h-100 border rounded-3">
                                <div class="card-header bg-body-tertiary py-2 px-3">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <h6 class="mb-0 fw-bold"><i class="bi bi-people me-2 text-primary"></i>Nearby Farmers Who Purchased</h6>
                                        <span class="badge text-bg-primary-subtle text-primary-emphasis" x-text="Number(nearbySellingInsights.customer_count || 0).toLocaleString('en-IN') + ' customers in this area'"></span>
                                    </div>
                                    <div class="small text-body-secondary mt-1">Showing up to 5 recent purchasers from this locality.</div>
                                </div>
                                <div class="list-group list-group-flush">
                                    <template x-for="(farmer, index) in nearbySellingInsights.customers" :key="'nearby-farmer-' + farmer.id">
                                        <div class="list-group-item d-flex align-items-center gap-3 py-2 px-3">
                                            <span class="badge rounded-pill text-bg-primary-subtle text-primary-emphasis" x-text="index + 1"></span>
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="fw-semibold text-truncate" x-text="farmer.name || 'Farmer'"></div>
                                                <div class="small text-body-secondary">Last purchase <span x-text="farmer.last_purchase_at ? new Date(farmer.last_purchase_at).toLocaleDateString('en-IN') : '—'"></span></div>
                                                <div class="small text-body-secondary" x-show="farmer.village_name" x-text="'Village: ' + farmer.village_name"></div>
                                            </div>
                                            <span class="badge text-bg-secondary-subtle text-secondary-emphasis" x-text="farmer.recent_order_count + (farmer.recent_order_count === 1 ? ' order' : ' orders')"></span>
                                        </div>
                                    </template>
                                    <div class="list-group-item small text-body-secondary py-3" x-show="nearbySellingInsights.customers.length === 0">No recent nearby purchases found for this location.</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-xl-6">
                            <div class="card h-100 border rounded-3">
                                <div class="card-header bg-body-tertiary py-2 px-3">
                                    <h6 class="mb-0 fw-bold"><i class="bi bi-basket me-2 text-success"></i>Top Products Sold Nearby</h6>
                                </div>
                                <div class="list-group list-group-flush">
                                    <template x-for="(product, index) in nearbySellingInsights.products" :key="'nearby-product-' + product.id">
                                        <div class="list-group-item nearby-product-row py-2 px-3">
                                            <span class="badge rounded-pill text-bg-success-subtle text-success-emphasis nearby-product-rank" x-text="index + 1"></span>
                                            <img :src="product.image_url || '/assets/images/product-placeholder.svg'" :alt="product.name" class="rounded border bg-body nearby-product-image" style="width: 48px; height: 48px; object-fit: cover;" x-on:error="$el.src='/assets/images/product-placeholder.svg'">
                                            <div class="nearby-product-details">
                                                <div class="fw-semibold text-truncate" x-text="product.name"></div>
                                                <div class="small text-body-secondary" x-text="product.sku || 'No SKU'"></div>
                                            </div>
                                            <div class="text-end nearby-product-metrics">
                                                <div class="fw-bold text-success" x-text="Number(product.units_sold).toLocaleString('en-IN') + ' sold'"></div>
                                                <div class="small text-body-secondary" x-text="'₹ ' + (Number(product.selling_price || 0) * (1 + (Number(product.tax_rate) || 0) / 100)).toFixed(2) + ' / unit incl. tax'"></div>
                                                <div class="small text-body-secondary" x-text="Number(product.order_count).toLocaleString('en-IN') + ' orders · ' + Number(product.buyer_count).toLocaleString('en-IN') + ' buyers'"></div>
                                                <div class="small text-body-secondary" x-text="'Sales ₹ ' + Number(product.sales_value || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2)}"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <div class="list-group-item small text-body-secondary py-3" x-show="nearbySellingInsights.products.length === 0">No recent product sales found for this location.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Product Search Card --}}
            <div id="catalog-section" class="card shadow-sm border-start border-4 border-primary mb-4">
                <div class="card-header bg-transparent border-bottom py-3">
                    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <div class="order-catalog-controls d-flex flex-wrap gap-2 flex-grow-1 justify-content-md-end align-items-center">

                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm" :class="viewMode === 'grid' ? 'btn-primary' : 'btn-outline-primary'" @click="viewMode = 'grid'" title="Grid View"><i class="bi bi-grid"></i></button>
                                <button type="button" class="btn btn-sm" :class="viewMode === 'table' ? 'btn-primary' : 'btn-outline-primary'" @click="viewMode = 'table'" title="Table View"><i class="bi bi-list-ul"></i></button>
                            </div>
                            <div class="position-relative" style="max-width:240px; width:100%;">
                                <input type="search" class="form-control pe-5" placeholder="Search SKU, name..." aria-label="Search products by name or SKU" x-model="productQuery" @input.debounce.350ms="searchProducts(true)">
                                <i class="bi bi-search position-absolute top-50 end-0 translate-middle-y me-3 text-body-secondary"></i>
                            </div>
                            <select class="form-select" style="max-width:180px" aria-label="Order warehouse" x-model="warehouseId" @change="handleWarehouseChange($event)">
                                @foreach($warehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                            <select class="form-select" style="max-width:140px" aria-label="Product stock filter" x-model="stockFilter" @change="searchProducts(true)">
                                <option value="in-stock">In Stock</option>
                                <option value="out-of-stock">Out of Stock</option>
                            </select>
                            <select class="form-select" style="max-width:160px" aria-label="Product category" x-model="categoryFilter" @change="searchProducts(true)">
                                <option value="">All Categories</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @foreach($cat->children as $child)
                                <option value="{{ $child->id }}">— {{ $child->name }}</option>
                                @endforeach
                                @endforeach
                            </select>
                            <select class="form-select" style="max-width:110px" x-model="perPage" @change="searchProducts(true)" title="Items per page">
                                <option value="5">5 / page</option>
                                <option value="10">10 / page</option>
                                <option value="15">15 / page</option>
                                <option value="20">20 / page</option>
                                <option value="25">25 / page</option>
                                <option value="30">30 / page</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    {{-- Loading --}}
                    <template x-if="searching">
                        <div class="text-center py-5"><div class="spinner-border text-primary"></div></div>
                    </template>
                    {{-- Empty --}}
                    <template x-if="!searching && filteredProducts.length === 0">
                        <div class="text-center py-5 text-body-secondary"><i class="bi bi-box-seam fs-1 d-block mb-2"></i>No products found</div>
                    </template>
                    {{-- Product Grid / Table --}}
                    <div class="p-3" x-show="!searching && filteredProducts.length > 0">
                        {{-- Grid View --}}
                        <div class="row g-3" x-show="viewMode === 'grid'">
                            <template x-for="p in filteredProducts" :key="p.id">
                                <div class="col-sm-6 col-md-4">
                                    <div class="card h-100 border shadow-sm transition-all" x-data="{ isHovered: false }" @mouseenter="isHovered = true" @mouseleave="isHovered = false" :style="(isHovered ? 'position: relative; z-index: 1050; ' : '') + (isInCart(p.id) ? 'background-color: rgba(var(--bs-primary-rgb, 13, 110, 253), 0.25) !important; border-color: var(--bs-primary) !important; box-shadow: 0 0 0 2px var(--bs-primary) !important;' : '')" :class="{'bg-body': !isInCart(p.id), 'opacity-50': !isSkuEnabled(p) || getMaxAllowedStock(p) <= 0}">
                                        <div class="card-body p-3">
                                            <div class="pos-product-identity d-flex gap-2 mb-3">
                                                <div x-show="p.grade" 
                                                     class="pos-product-grade badge border shadow-sm rounded-2 d-flex flex-column align-items-center justify-content-center flex-shrink-0"
                                                     style="width: 28px; height: 34px; font-size: 11px; padding: 2px;"
                                                     :class="{'bg-success-subtle text-success-emphasis border-success': p.grade === 'A', 'bg-warning-subtle text-warning-emphasis border-warning': p.grade === 'B', 'bg-danger-subtle text-danger-emphasis border-danger': p.grade === 'C', 'bg-secondary-subtle text-secondary-emphasis border-secondary': !['A','B','C'].includes(p.grade)}"
                                                     :title="'Grade ' + p.grade"
                                                     x-cloak>
                                                    <i class="bi bi-star-fill text-warning" style="font-size: 10px; line-height: 1; margin-bottom: 2px;"></i>
                                                    <span x-text="p.grade" style="line-height: 1; font-weight: 800;"></span>
                                                </div>
                                                <div class="pos-product-image position-relative cursor-pointer" @click="openProductModal(p)">
                                                    <img :alt="p.name" :src="p.image_url || '/assets/images/product-placeholder.svg'" class="rounded border bg-body" style="width:60px;height:60px;object-fit:cover;flex-shrink:0" x-on:error="$el.src='/assets/images/product-placeholder.svg'">
                                                    <div x-show="isInCart(p.id)" class="pos-product-selected position-absolute top-0 start-100 translate-middle p-1 bg-success border border-light rounded-circle text-white d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 10px;">
                                                        <i class="bi bi-check"></i>
                                                    </div>
                                                </div>
                                                <div class="pos-product-details flex-grow-1" style="min-width: 0;">
                                                    <div class="pos-product-name fw-bold text-truncate text-body cursor-pointer text-primary-hover mb-1" :title="p.name" x-text="p.name" @click="openProductModal(p)"></div>
                                                    <div class="pos-product-classification small text-body-secondary text-truncate mb-1" style="font-size: 10px;">
                                                        <span x-show="p.category && p.category.name" class="me-2"><i class="bi bi-tag-fill me-1 text-primary opacity-50"></i><span x-text="p.category?.name || ''"></span></span>
                                                        <span x-show="p.brand && p.brand.name"><i class="bi bi-award-fill me-1 text-warning opacity-75"></i><span x-text="p.brand?.name || ''"></span></span>
                                                    </div>
                                                    <div class="pos-product-codes d-flex align-items-center gap-1 mt-1">
                                                        <span class="badge text-bg-secondary-subtle text-secondary-emphasis" style="font-size: 9px;" x-text="p.sku"></span>
                                                        <span x-show="p.weight_g" class="badge bg-body-secondary border text-body-secondary" style="font-size: 9px;" x-text="p.weight_g + 'g'"></span>
                                                    </div>
                                                    <div class="pos-product-description text-body-tertiary text-truncate mt-1" style="font-size: 10px;" x-show="p.description" :title="p.description" x-text="p.description"></div>
                                                </div>
                                            </div>
                                            <div class="pos-product-pricing d-flex justify-content-between align-items-center mb-2 px-2 py-2 bg-body-tertiary rounded">
                                                <div class="pos-product-prices d-flex flex-row align-items-center flex-wrap gap-2">
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 text-decoration-line-through" x-show="p.mrp > (parseFloat(p.selling_price) * (1 + (parseFloat(p.tax_rate)||0)/100))" x-text="'MRP ₹' + parseFloat(p.mrp).toFixed(2)"></span>
                                                    <span class="badge bg-success text-white fw-bold shadow-sm" style="font-size: 13px;" x-text="'₹ ' + (parseFloat(p.selling_price) * (1 + (parseFloat(p.tax_rate)||0)/100)).toFixed(2)"></span>
                                                    <div class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" x-show="p.default_discount > 0" style="font-size: 10px;"><span x-text="p.default_discount"></span><span x-text="p.default_discount_type === 'percent' ? '%' : ' Rs'"></span> OFF</div>
                                                </div>
                                                <div class="pos-product-stock d-flex flex-row align-items-center gap-2">
                                                    @if($customerPos ?? false)<span class="pos-stock-label">Stock</span>@endif
                                                    <span class="badge shadow-sm" 
                                                          :class="{
                                                              'bg-success': (getWarehouseStock(p) + getOversellStock(p)) > (p.min_stock_level || 0),
                                                              'bg-warning text-body': (getWarehouseStock(p) + getOversellStock(p)) > 0 && (getWarehouseStock(p) + getOversellStock(p)) <= (p.min_stock_level || 0),
                                                              'bg-danger': (getWarehouseStock(p) + getOversellStock(p)) <= 0
                                                          }" 
                                                          x-text="getWarehouseStock(p) + getOversellStock(p)"></span>
                                                    <span x-show="getOversellStock(p) > 0" class="badge text-bg-warning-subtle text-warning-emphasis border border-warning border-opacity-25 shadow-sm"><i class="bi bi-infinity"></i> <span x-text="getOversellStock(p)"></span></span>
                                                </div>
                                            </div>
                                            <div class="pos-product-offers d-flex flex-wrap gap-1 mb-3" x-show="getProductPromotions(p).length > 0">
                                                @if($customerPos ?? false)
                                                <div class="position-relative" x-data="{ showTooltip: false, pos: 'bottom' }" @mouseenter="showTooltip = true; pos = $event.clientY > window.innerHeight / 2 ? 'top' : 'bottom'" @mouseleave="showTooltip = false">
                                                    <span class="badge border text-bg-primary-subtle text-primary-emphasis border-primary" style="font-size: 10px; cursor: pointer;">
                                                        <i class="bi bi-tags me-1"></i> View Offers (<span x-text="getProductPromotions(p).length"></span>)
                                                    </span>
                                                    <div x-show="showTooltip" x-transition.opacity class="position-absolute" :style="pos === 'top' ? 'bottom: 100%; margin-bottom: 8px; z-index: 9999; left: 0; width: 280px; cursor: default;' : 'top: 100%; margin-top: 8px; z-index: 9999; left: 0; width: 280px; cursor: default;'" x-cloak>
                                                        <div class="card border border-secondary-subtle shadow-lg rounded-3 overflow-hidden">
                                                            <div class="card-header bg-body-tertiary border-bottom border-secondary-subtle py-2 px-3 d-flex align-items-center justify-content-between">
                                                                <span class="fw-bold text-body" style="font-size: 12px;"><i class="bi bi-tags-fill me-1 text-primary"></i> Applicable Offers</span>
                                                                <span class="badge bg-primary rounded-pill" x-text="getProductPromotions(p).length"></span>
                                                            </div>
                                                            <div class="card-body p-0" style="max-height: 220px; overflow-y: auto;">
                                                                <template x-for="(promo, index) in getProductPromotions(p)">
                                                                    <div class="p-2 px-3 border-bottom border-secondary-subtle transition-all">
                                                                        <div class="d-flex align-items-start gap-2">
                                                                            <div class="rounded d-flex align-items-center justify-content-center flex-shrink-0 mt-1" :class="'bg-' + promo.color + ' bg-opacity-10 text-' + promo.color" style="width: 24px; height: 24px;">
                                                                                <i class="bi" :class="promo.icon"></i>
                                                                            </div>
                                                                            <div>
                                                                                <div class="fw-bold text-body mb-1" style="font-size: 12px; line-height: 1.3;" x-text="promo.title"></div>
                                                                                <div class="text-body-secondary" style="font-size: 11px; line-height: 1.4;" x-html="promo.tooltip"></div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </div>
                                                        <!-- Tooltip Arrow -->
                                                        <div class="position-absolute bg-body border-secondary-subtle" :class="pos === 'top' ? 'border-bottom border-end' : 'border-top border-start'" :style="pos === 'top' ? 'width: 12px; height: 12px; transform: rotate(45deg); bottom: -6px; left: 20px; z-index: -1;' : 'width: 12px; height: 12px; transform: rotate(45deg); top: -6px; left: 20px; z-index: -1;'"></div>
                                                    </div>
                                                </div>
                                                @else
                                                @include('orders.partials.product-offer-menu', ['surface' => 'grid'])
                                                @endif
                                            </div>
                                            <div class="d-flex flex-column gap-2 mt-auto">
                                                <div class="pos-product-quantity input-group shadow-sm flex-nowrap" style="min-height: 38px;">
                                                    <button class="btn btn-outline-secondary px-2 flex-shrink-0" type="button" @click="updateQtyByProductId(p.id, -1)" :disabled="getCartItemQty(p.id) <= 0"><i class="bi bi-dash"></i></button>
                                                    <input type="number" class="form-control text-center fw-bold px-1 no-spinners flex-grow-1" :value="getCartItemQty(p.id)" @change="setCartItemQty(p.id, $event.target.value)" min="0" :max="getMaxAllowedStock(p) || 9999" placeholder="Qty" :aria-label="'Quantity for ' + p.name" :disabled="!canAddToCart(p) && getCartItemQty(p.id) === 0" style="min-width: 0;">
                                                    <button class="btn btn-outline-secondary px-2 flex-shrink-0" type="button" @click="updateQtyByProductId(p.id, 1)" :disabled="!canAddToCart(p)"><i class="bi bi-plus"></i></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        
                        {{-- Table View --}}
                        <div class="table-responsive directory-table-region" x-show="viewMode === 'table'">
                            <table class="table table-hover mb-0">
                                <thead class="order-themed-table-head">
                                    <tr>
                                        <th scope="col">Product Details</th>
                                        <th scope="col" style="min-width: 150px;">Pricing & Offers</th>
                                        <th scope="col" style="min-width: 150px;">Inventory</th>
                                        <th scope="col" style="width: 140px;" class="text-end pe-4">Order Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="p in filteredProducts" :key="'tbl-'+p.id">
                                        <tr :class="{'opacity-50': !isSkuEnabled(p) || getMaxAllowedStock(p) <= 0}" :style="isInCart(p.id) ? '--bs-table-bg: rgba(var(--bs-primary-rgb, 13, 110, 253), 0.25); --bs-table-accent-bg: rgba(var(--bs-primary-rgb, 13, 110, 253), 0.25); box-shadow: inset 4px 0 0 var(--bs-primary);' : ''">
                                            <td class="align-middle">
                                                <div class="d-flex align-items-start gap-3">
                                                    <div class="position-relative flex-shrink-0 cursor-pointer" @click="openProductModal(p)">
                                                        <img :src="p.image_url || '/assets/images/product-placeholder.svg'"
                                                             class="rounded border shadow-sm object-fit-cover bg-body" 
                                                             style="width: 48px; height: 48px;" 
                                                             :alt="p.name"
                                                             x-on:error="$el.src='/assets/images/product-placeholder.svg'">
                                                        <div x-show="p.grade" 
                                                             class="position-absolute top-100 start-50 translate-middle badge border shadow-sm rounded-pill px-2 d-flex align-items-center" 
                                                             style="font-size: 9px; padding-top: 2px; padding-bottom: 2px;"
                                                             :class="{'bg-success-subtle text-success-emphasis border-success': p.grade === 'A', 'bg-warning-subtle text-warning-emphasis border-warning': p.grade === 'B', 'bg-danger-subtle text-danger-emphasis border-danger': p.grade === 'C', 'bg-secondary-subtle text-secondary-emphasis border-secondary': !['A','B','C'].includes(p.grade)}"
                                                             :title="'Grade ' + p.grade"
                                                             x-cloak>
                                                            <i class="bi bi-star-fill text-warning me-1" style="font-size: 8px;"></i><span x-text="p.grade" style="font-weight: 800;"></span>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex flex-column min-w-0 pt-1">
                                                        <a href="#" class="fw-bold text-decoration-none text-body-emphasis text-truncate mb-1 cursor-pointer" style="max-width: 220px;" @click.prevent="openProductModal(p)" x-text="p.name"></a>
                                                        <div class="small text-body-secondary text-truncate mb-1" style="font-size: 10px;">
                                                            <span x-show="p.category && p.category.name" class="me-2"><i class="bi bi-tag-fill me-1 text-primary opacity-50"></i><span x-text="p.category?.name || ''"></span></span>
                                                            <span x-show="p.brand && p.brand.name"><i class="bi bi-award-fill me-1 text-warning opacity-75"></i><span x-text="p.brand?.name || ''"></span></span>
                                                        </div>
                                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                            <span class="badge bg-secondary bg-opacity-10 text-secondary-emphasis border border-secondary border-opacity-25" style="font-size: 10px; padding: 0.25em 0.5em;" x-text="p.sku"></span>
                                                            <span x-show="p.weight_g" class="badge bg-body-secondary border text-body-secondary" style="font-size: 9px;" x-text="p.weight_g + 'g'"></span>
                                                        </div>
                                                        <div x-show="getProductPromotions(p).length > 0">
                                                            @if($customerPos ?? false)
                                                            <div class="position-relative d-inline-block" x-data="{ showTooltip: false, pos: 'bottom' }" @mouseenter="showTooltip = true; pos = $event.clientY > window.innerHeight / 2 ? 'top' : 'bottom'" @mouseleave="showTooltip = false" :style="showTooltip ? 'z-index: 1050;' : ''">
                                                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill py-0 px-2 d-inline-flex align-items-center gap-1 bg-body" style="font-size: 10px;">
                                                                    <i class="bi bi-gift-fill"></i> <span x-text="getProductPromotions(p).length + ' Offers'"></span>
                                                                </button>
                                                                <div x-show="showTooltip" x-transition.opacity class="position-absolute" :style="pos === 'top' ? 'bottom: 100%; margin-bottom: 8px; z-index: 9999; left: 0; width: 280px; cursor: default;' : 'top: 100%; margin-top: 8px; z-index: 9999; left: 0; width: 280px; cursor: default;'" x-cloak>
                                                                    <div class="card border border-secondary-subtle shadow-lg rounded-3 overflow-hidden">
                                                                        <div class="card-header bg-body-tertiary border-bottom border-secondary-subtle py-2 px-3 d-flex align-items-center justify-content-between">
                                                                            <span class="fw-bold text-body" style="font-size: 12px;"><i class="bi bi-tags-fill me-1 text-primary"></i> Applicable Offers</span>
                                                                            <span class="badge bg-primary rounded-pill" x-text="getProductPromotions(p).length"></span>
                                                                        </div>
                                                                        <div class="card-body p-0" style="max-height: 220px; overflow-y: auto;">
                                                                            <template x-for="(promo, index) in getProductPromotions(p)">
                                                                                <div class="p-2 px-3 border-bottom border-secondary-subtle transition-all">
                                                                                    <div class="d-flex align-items-start gap-2">
                                                                                        <div class="rounded d-flex align-items-center justify-content-center flex-shrink-0 mt-1" :class="'bg-' + promo.color + ' bg-opacity-10 text-' + promo.color" style="width: 24px; height: 24px;">
                                                                                            <i class="bi" :class="promo.icon"></i>
                                                                                        </div>
                                                                                        <div>
                                                                                            <div class="fw-bold text-body mb-1" style="font-size: 12px; line-height: 1.3;" x-text="promo.title"></div>
                                                                                            <div class="text-body-secondary" style="font-size: 11px; line-height: 1.4;" x-html="promo.tooltip"></div>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </template>
                                                                        </div>
                                                                    </div>
                                                                    <!-- Tooltip Arrow -->
                                                                    <div class="position-absolute bg-body border-secondary-subtle" :class="pos === 'top' ? 'border-bottom border-end' : 'border-top border-start'" :style="pos === 'top' ? 'width: 12px; height: 12px; transform: rotate(45deg); bottom: -6px; left: 20px; z-index: -1;' : 'width: 12px; height: 12px; transform: rotate(45deg); top: -6px; left: 20px; z-index: -1;'"></div>
                                                                </div>
                                                            </div>
                                                            @else
                                                            @include('orders.partials.product-offer-menu', ['surface' => 'table'])
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex flex-row align-items-center flex-wrap gap-2">
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 text-decoration-line-through" x-show="p.mrp > (parseFloat(p.selling_price) * (1 + (parseFloat(p.tax_rate)||0)/100))" x-text="'MRP ₹' + parseFloat(p.mrp).toFixed(2)"></span>
                                                    <span class="badge bg-success text-white fw-bold shadow-sm" style="font-size: 13px;" x-text="'₹' + (parseFloat(p.selling_price) * (1 + (parseFloat(p.tax_rate)||0)/100)).toFixed(2)"></span>
                                                    <div class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" x-show="p.default_discount > 0" style="font-size: 10px;"><span x-text="p.default_discount"></span><span x-text="p.default_discount_type === 'percent' ? '%' : ' Rs'"></span> OFF</div>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex flex-column gap-2">
                                                    <div class="p-2 bg-body-tertiary rounded border shadow-sm w-100" style="min-width: 160px; max-width: 200px;">
                                                        <div class="d-flex justify-content-between align-items-center mb-1 border-bottom border-secondary border-opacity-10 pb-1">
                                                            <span class="text-muted fw-medium" style="font-size: 9px; letter-spacing: 0.5px;">AVAILABLE FOR SELL</span>
                                                            <span class="badge" 
                                                                  :class="{
                                                                      'bg-success bg-opacity-10 text-success border border-success border-opacity-25': (getWarehouseStock(p) + getOversellStock(p)) > (p.min_stock_level || 0),
                                                                      'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25': (getWarehouseStock(p) + getOversellStock(p)) > 0 && (getWarehouseStock(p) + getOversellStock(p)) <= (p.min_stock_level || 0),
                                                                      'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25': (getWarehouseStock(p) + getOversellStock(p)) <= 0
                                                                  }"
                                                                  x-text="getWarehouseStock(p) + getOversellStock(p)"></span>
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center" style="font-size: 10px; min-height: 15px;">
                                                            <div>
                                                                <template x-if="p.warehouse_stocks && p.warehouse_stocks.length > 0 && !p.warehouse_stocks.some(w => String(w.warehouse_id) === String(warehouseId))">
                                                                    <span class="text-danger"><i class="bi bi-x-circle me-1"></i>Not in warehouse</span>
                                                                </template>
                                                            </div>
                                                            <span x-show="getOversellStock(p) > 0" class="text-warning fw-bold ms-auto" title="Overselling Allowed" x-text="'+' + getOversellStock(p) + ' (OS)'"></span>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-1" style="max-width: 180px;">
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25" style="font-size:9px;" x-show="p.batch_tracking" title="Batch Tracking"><i class="bi bi-layers me-1"></i>Batch</span>
                                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size:9px;" x-show="p.expiry_tracking" title="Expiry Tracking"><i class="bi bi-calendar-x me-1"></i>Expiry</span>
                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size:9px;" x-show="getOversellStock(p) > 0" title="Allow Overselling"><i class="bi bi-arrow-down-up me-1"></i>Oversell</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4 align-middle">
                                                <div class="d-flex flex-column gap-2 ms-auto" style="max-width: 130px;">
                                                    <div class="input-group input-group-sm shadow-sm flex-nowrap" style="min-height: 32px;">
                                                        <button class="btn btn-outline-secondary px-2 flex-shrink-0" type="button" @click="updateQtyByProductId(p.id, -1)" :disabled="getCartItemQty(p.id) <= 0"><i class="bi bi-dash"></i></button>
                                                        <input type="number" class="form-control text-center fw-bold px-1 no-spinners flex-grow-1" :value="getCartItemQty(p.id)" @change="setCartItemQty(p.id, $event.target.value)" min="0" :max="getMaxAllowedStock(p) || 9999" placeholder="Qty" :disabled="!canAddToCart(p) && getCartItemQty(p.id) === 0" style="min-width: 0;">
                                                        <button class="btn btn-outline-secondary px-2 flex-shrink-0" type="button" @click="updateQtyByProductId(p.id, 1)" :disabled="!canAddToCart(p)"><i class="bi bi-plus"></i></button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    {{-- Pagination --}}
                    <div class="d-flex justify-content-between align-items-center p-3 border-top" x-show="productTotal > 0">
                        <div class="text-muted small">
                            Showing <span x-text="productFrom"></span> to 
                            <span x-text="productTo"></span> of 
                            <span x-text="productTotal"></span> results
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <button type="button" class="btn btn-primary btn-sm" x-show="cart.length > 0 && !isCartSidebarOpen" @click="isCartSidebarOpen = true; @if($customerPos ?? false)scrollToSection('pos-checkout')@endif" x-cloak>
                                <i class="bi bi-cart-check"></i> View Cart & Checkout (<span x-text="cart.length"></span>)
                            </button>
                            <nav>
                                <ul class="pagination pagination-sm mb-0">
                                    <li class="page-item" :class="{ 'disabled': productPage <= 1 }">
                                        <a class="page-link" href="#" @click.prevent="if(productPage > 1) { productPage--; searchProducts(); }">Previous</a>
                                    </li>
                                    
                                    <template x-for="(page, index) in productVisiblePages" :key="`prod-page-${index}`">
                                        <li class="page-item" :class="{ 'active': page === productPage, 'disabled': page === '...' }">
                                            <a class="page-link" href="#" @click.prevent="if(page !== '...') { productPage = page; searchProducts(); }" x-text="page"></a>
                                        </li>
                                    </template>

                                    <li class="page-item" :class="{ 'disabled': productPage >= productLastPage }">
                                        <a class="page-link" href="#" @click.prevent="if(productPage < productLastPage) { productPage++; searchProducts(); }">Next</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Shopping Cart header --}}
            <div class="row align-items-center gy-3 mb-4 mt-2" x-show="false">
                <div class="col-sm">
                    <h4 class="mb-0 fw-black text-body d-flex align-items-center gap-2"><div class="text-bg-primary-subtle text-primary-emphasis rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="bi bi-cart3"></i></div> Shopping Cart (<span x-text="cart.length" class="text-primary"></span>)</h4>
                </div>
                <div class="col-sm-auto" x-show="cart.length > 0">
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-sm hover-shadow" @click="cart = []">
                        <i class="bi bi-trash3 me-1"></i> Clear Cart
                    </button>
                </div>
            </div>

            {{-- Cart Items List (Glossy Style) --}}
            <div class="mb-4 space-y-3" x-show="false">
                {{-- Empty Cart --}}
                <template x-if="cart.length === 0">
                    <div class="card border-start border-4 border-success shadow-sm rounded-4">
                        <div class="card-body d-flex flex-column align-items-center justify-content-center text-center p-5 opacity-50">
                            <div class="bg-body-secondary rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                <i class="bi bi-bag fs-1 text-body-secondary"></i>
                            </div>
                            <h5 class="fw-bold text-uppercase tracking-widest mb-2">Cart is empty</h5>
                            <p class="small text-body-secondary mb-3">Browse products and click <strong>Add</strong> to begin.</p>
                        </div>
                    </div>
                </template>

                {{-- Cart Item Cards --}}
                <template x-for="(item, idx) in cart" :key="item.id + '_' + (item.is_gift ? item.gift_source : 'paid')">
                    <div class="card border shadow-sm mb-3">
                        <div class="d-flex align-items-start gap-3 p-3">
                            <div class="rounded-3 bg-body-tertiary border flex-shrink-0 d-flex align-items-center justify-content-center overflow-hidden" style="width: 70px; height: 70px;">
                                <img :src="item.image_url || '/assets/images/product-placeholder.svg'" class="w-100 h-100 object-fit-cover" x-on:error="$el.src='/assets/images/product-placeholder.svg'">
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <h6 class="fw-bold text-truncate mb-0" x-text="item.name"></h6>
                                            <template x-if="item.is_gift">
                                                <span class="badge text-bg-success-subtle text-success-emphasis border-opacity-25 px-2 py-1" style="font-size: 0.6rem; line-height: 1;"><i class="bi bi-gift-fill me-1"></i>Free</span>
                                            </template>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="font-monospace text-body-secondary" style="font-size: 11px;" x-text="item.sku"></div>
                                            <span x-show="item._product && item._product.weight_g" class="badge bg-body-secondary border text-body-secondary" style="font-size: 9px;" x-text="(parseFloat(item._product.weight_g) * parseInt(item.quantity || 1)) + 'g'"></span>
                                        </div>
                                    </div>
                                    <template x-if="!item.is_gift">
                                        <button type="button" @click.prevent="cart.splice(idx,1)" class="btn btn-sm btn-outline-secondary text-body-secondary hover-danger rounded-3 p-1 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;" title="Remove">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </template>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-2">
                                    <span class="text-body-secondary fw-medium" style="font-size: 12px;" x-text="item.is_gift ? 'Free × ' + item.quantity : '₹ ' + Number(item.price).toFixed(2) + ' × ' + item.quantity"></span>
                                    <span class="fw-bold text-success fs-6" x-text="'₹ ' + Number(lineTotal(item)).toFixed(2)"></span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-1" x-show="item.taxRate > 0">
                                    <span class="text-body-secondary" style="font-size: 11px;" x-text="'+ GST ' + item.taxRate + '%'"></span>
                                    <span class="text-body-secondary" style="font-size: 11px;" x-text="'₹ ' + Number(lineTotal(item) * (item.taxRate / 100)).toFixed(2)"></span>
                                </div>
                            </div>
                        </div>
                        <div class="px-3 pb-3 d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex align-items-center bg-body-secondary border rounded-3 p-1 flex-shrink-0">
                                <template x-if="!item.is_gift">
                                    <button type="button" @click.prevent="updateQty(idx,-1)" class="btn btn-sm btn-link text-body text-decoration-none fw-bold p-0 d-flex align-items-center justify-content-center hover-bg-body rounded" style="width: 28px; height: 28px;">
                                        <i class="bi bi-dash"></i>
                                    </button>
                                </template>
                                <span class="fw-bold text-center" style="width: 32px; font-size: 13px;" x-text="item.quantity"></span>
                                <template x-if="!item.is_gift">
                                    <button type="button" @click.prevent="updateQty(idx,1)" class="btn btn-sm btn-link text-body text-decoration-none fw-bold p-0 d-flex align-items-center justify-content-center hover-bg-body rounded" style="width: 28px; height: 28px;">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                </template>
                            </div>
                            <div class="flex-grow-1 min-w-0 d-flex justify-content-end align-items-center gap-2">
                                <template x-if="item.discountValue > 0">
                                        <div class="badge bg-success bg-opacity-10 border border-success border-opacity-25 text-success d-flex align-items-center gap-1 px-2 py-1 rounded-3">
                                            <i class="bi bi-tag-fill"></i>
                                            <span class="fw-bold" style="font-size: 11px;" x-text="(['flat', 'amount', 'fixed'].includes((item.discountType || '').toLowerCase()) ? '₹ ' : '') + Number(item.discountValue).toFixed(item.discountValue % 1 === 0 ? 0 : 2) + (['flat', 'amount', 'fixed'].includes((item.discountType || '').toLowerCase()) ? ' off' : '% off')"></span>
                                        </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- RIGHT: Cart Summary + Calculations + Offers + Place Order (Glossy Style) --}}
        <div class="col-xl-4 pos-checkout-column" id="pos-checkout" x-show="isCartSidebarOpen || @json($customerPos ?? false)" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-4">
            <div class="sticky-side-div" style="position: sticky; top: 24px;">
                <div class="card shadow-sm border-start border-4 border-warning mb-4">
                    <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0 fw-bold"><i class="bi bi-cart3 me-2 text-primary"></i>Shopping Cart (<span x-text="cart.length" class="text-primary"></span>)</h5>
                            @unless($customerPos ?? false)
                            <p class="mb-0 small text-body-secondary">Pinned summary for the order you’re building.</p>
                            @endunless
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger" x-show="cart.length > 0" @click="cart = []">
                            <i class="bi bi-trash3 me-1"></i> Clear
                        </button>
                    </div>
                    <div class="card-body p-3 p-lg-4">
                        <template x-if="cart.length === 0">
                            <div class="text-center py-4 text-body-secondary">
                                <i class="bi bi-bag fs-1 d-block mb-2"></i>
                                Cart is empty
                            </div>
                        </template>
                        <template x-for="(item, idx) in cart" :key="item.id + '_' + (item.is_gift ? item.gift_source : 'paid')">
                            <div class="card border shadow-sm mb-3">
                                <div class="d-flex align-items-start gap-3 p-3">
                                    <div class="rounded-3 bg-body-secondary border flex-shrink-0 d-flex align-items-center justify-content-center overflow-hidden" style="width: 70px; height: 70px;">
                                        <img :src="item.image_url || '/assets/images/product-placeholder.svg'" class="w-100 h-100 object-fit-contain bg-body-secondary" x-on:error="$el.src='/assets/images/product-placeholder.svg'">
                                    </div>
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div style="min-width: 0;">
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <h6 class="fw-bold text-truncate mb-0" x-text="item.name"></h6>
                                                    <template x-if="item.is_gift">
                                                        <span class="badge text-bg-success-subtle text-success-emphasis border-opacity-25 px-2 py-1" style="font-size: 0.6rem; line-height: 1;"><i class="bi bi-gift-fill me-1"></i>Free</span>
                                                    </template>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="font-monospace text-body-secondary text-truncate" style="font-size: 11px;" x-text="item.sku"></div>
                                                    <span x-show="item._product && item._product.weight_g" class="badge bg-body-secondary border text-body-secondary" style="font-size: 9px;" x-text="(parseFloat(item._product.weight_g) * parseInt(item.quantity || 1)) + 'g'"></span>
                                                </div>
                                            </div>
                                            <template x-if="!item.is_gift">
                                                <button type="button" @click.prevent="cart.splice(idx,1)" class="btn btn-sm btn-outline-secondary text-body-secondary hover-danger rounded-3 p-1 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;" title="Remove">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </template>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between mt-2">
                                            <span class="text-body-secondary fw-medium" style="font-size: 12px;" x-text="item.is_gift ? 'Free × ' + item.quantity : '₹ ' + Number(item.price).toFixed(2) + ' × ' + item.quantity"></span>
                                            <span class="fw-bold text-success fs-6" x-text="'₹ ' + Number(lineTotal(item)).toFixed(2)"></span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between mt-1" x-show="item.taxRate > 0">
                                            <span class="text-body-secondary" style="font-size: 11px;" x-text="'+ GST ' + item.taxRate + '%'"></span>
                                            <span class="text-body-secondary" style="font-size: 11px;" x-text="'₹ ' + Number(itemTaxAmount(item)).toFixed(2)"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="px-3 pb-3 d-flex flex-wrap align-items-center gap-3">
                                    <div class="d-flex align-items-center bg-body-secondary border rounded-3 p-1 flex-shrink-0">
                                        <template x-if="!item.is_gift">
                                            <button type="button" @click.prevent="updateQty(idx,-1)" class="btn btn-sm btn-link text-body text-decoration-none fw-bold p-0 d-flex align-items-center justify-content-center hover-bg-body rounded" style="width: 28px; height: 28px;">
                                                <i class="bi bi-dash"></i>
                                            </button>
                                        </template>
                                        <span class="fw-bold text-center" style="width: 32px; font-size: 13px;" x-text="item.quantity"></span>
                                        <template x-if="!item.is_gift">
                                            <button type="button" @click.prevent="updateQty(idx,1)" class="btn btn-sm btn-link text-body text-decoration-none fw-bold p-0 d-flex align-items-center justify-content-center hover-bg-body rounded" style="width: 28px; height: 28px;">
                                                <i class="bi bi-plus"></i>
                                            </button>
                                        </template>
                                    </div>
                                    <div class="flex-grow-1 d-flex justify-content-end align-items-center gap-2" style="min-width: 0;">
                                        <template x-if="item.discountValue > 0">
                                            <div class="badge bg-success bg-opacity-10 border border-success border-opacity-25 text-success d-flex align-items-center gap-1 px-2 py-1 rounded-3">
                                                <i class="bi bi-tag-fill"></i>
                                                <span class="fw-bold" style="font-size: 11px;" x-text="(['flat', 'amount', 'fixed'].includes((item.discountType || '').toLowerCase()) ? '₹ ' : '') + Number(item.discountValue).toFixed(item.discountValue % 1 === 0 ? 0 : 2) + (['flat', 'amount', 'fixed'].includes((item.discountType || '').toLowerCase()) ? ' off' : '% off')"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="card shadow-sm border-start border-4 border-info mb-4">
                    <div class="card-body p-4 space-y-4">
                        
                        {{-- ── Promotions & Offers ── --}}
                        <div class="mb-4">
                            <button type="button" class="btn btn-outline-primary w-100 border p-3 d-flex align-items-center justify-content-between shadow-sm bg-body-tertiary" data-bs-toggle="modal" data-bs-target="#promotionsModal">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="text-bg-primary-subtle text-primary-emphasis rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 40px; height: 40px;">
                                        <i class="bi bi-tag-fill fs-5"></i>
                                    </div>
                                    <div class="text-start">
                                        <p class="mb-0 fw-bold fs-6">View Promos & Offers</p>
                                        <p class="mb-0 text-body-secondary small" x-text="(offersForCurrentOrder.length + activeCoupons.length) + ' available'"></p>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right text-body-secondary"></i>
                            </button>
                        </div>

                        {{-- Applied Promotions Tags --}}
                        <div class="space-y-3 mb-4" x-show="bestOrderOffer || selectedFreeProductOffer || couponApplied || bogoDiscount > 0" x-cloak>
                            
                            {{-- Offer applied --}}
                            <template x-if="bestOrderOffer">
                                <div class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-4 bg-primary-subtle border border-primary-subtle shadow-sm transition-all hover-shadow">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                            <i class="bi bi-tag-fill"></i>
                                        </div>
                                        <div>
                                            <p class="mb-0 fw-bold text-primary-emphasis fs-6" x-text="bestOrderOffer.name"></p>
                                            <span class="badge text-bg-secondary-subtle text-secondary-emphasis rounded-pill mt-1" x-text="'Offer ID: ' + bestOrderOffer.id"></span>
                                            <p class="mb-0 fw-semibold small d-flex flex-wrap gap-1 mt-1">
                                                <span class="badge rounded-pill text-bg-success-subtle text-success-emphasis" x-show="orderOfferDiscountAmount > 0" x-text="'You save ₹ ' + Number(orderOfferDiscountAmount).toFixed(2)"></span>
                                                <template x-if="bestOrderOffer.cashback_percent > 0 || bestOrderOffer.cashback_fixed > 0">
                                                    <span class="badge rounded-pill text-bg-info-subtle text-info-emphasis" x-text="'Cashback ₹ ' + Number(offerCashbackAmount(bestOrderOffer)).toFixed(2)"></span>
                                                </template>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Free-product offer applied --}}
                            <template x-if="selectedFreeProductOffer">
                                <div class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-4 bg-primary-subtle border border-primary-subtle shadow-sm">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                            <i class="bi bi-gift-fill fs-5"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="mb-0 fw-bold text-primary-emphasis fs-6" x-text="'Offer: ' + selectedFreeProductOffer.name"></p>
                                            <span class="badge text-bg-secondary-subtle text-secondary-emphasis rounded-pill mt-1" x-text="'Offer ID: ' + selectedFreeProductOffer.id"></span>
                                            <p class="mb-0 mt-1"><span class="badge rounded-pill text-bg-warning text-dark" x-text="cart.some(item => item.is_gift && item.gift_source === 'offer_' + selectedFreeProductOffer.id) ? 'Free Gift Applied' : 'Free Gift being added'"></span></p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill flex-shrink-0" @click.stop="removeOffer(selectedFreeProductOffer.id)" aria-label="Remove applied offer">
                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Remove
                                    </button>
                                </div>
                            </template>

                            {{-- Coupon applied --}}
                            <template x-if="couponApplied">
                                <div class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-4 bg-warning-subtle border border-warning-subtle shadow-sm transition-all hover-shadow">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                            <i class="bi bi-ticket-perforated fs-5"></i>
                                        </div>
                                        <div>
                                            <p class="mb-0 fw-bold text-warning-emphasis fs-6" x-text="'Coupon: ' + couponCode"></p>
                                            <span class="badge text-bg-secondary-subtle text-secondary-emphasis rounded-pill mt-1" x-show="appliedCouponObj && appliedCouponObj.id" x-text="'Coupon ID: ' + appliedCouponObj.id"></span>
                                            <p class="mb-0 fw-semibold small d-flex flex-wrap gap-1 mt-1">
                                                <template x-if="appliedCouponObj && appliedCouponObj.type === 'free_shipping'">
                                                    <span class="badge rounded-pill text-bg-warning text-dark">Free Shipping Applied</span>
                                                </template>
                                                <template x-if="appliedCouponObj && appliedCouponObj.type === 'free_product'">
                                                    <span class="badge rounded-pill text-bg-warning text-dark">Free Gift Applied</span>
                                                </template>
                                                <template x-if="appliedCouponObj && appliedCouponObj.type !== 'free_shipping' && appliedCouponObj.type !== 'free_product' && couponDiscount > 0">
                                                    <span class="badge rounded-pill text-bg-success-subtle text-success-emphasis" x-text="'You save ₹ ' + Number(couponDiscount).toFixed(2)"></span>
                                                </template>
                                                <template x-if="appliedCouponObj && (appliedCouponObj.cashback_percent > 0 || appliedCouponObj.cashback_fixed > 0)">
                                                    <span class="badge rounded-pill text-bg-info-subtle text-info-emphasis" x-text="'Cashback ₹ ' + Number(couponCashbackAmount(appliedCouponObj)).toFixed(2)"></span>
                                                </template>
                                            </p>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill flex-shrink-0"
                                            @click.stop="removeCoupon()" aria-label="Remove applied coupon">
                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Remove
                                    </button>
                                </div>
                            </template>

                            {{-- BOGO (auto-applied) --}}
                            <template x-if="bogoDiscount > 0">
                                <div class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-4 bg-info-subtle border border-info-subtle shadow-sm transition-all hover-shadow">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-info text-dark rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                            <i class="bi bi-lightning-charge-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <p class="mb-0 fw-bold text-info-emphasis fs-6">BOGO Savings</p>
                                            <p class="mb-1 text-info-emphasis small" x-text="appliedBogoOfferNames"></p>
                                            <span class="badge rounded-pill text-bg-info-subtle text-info-emphasis" x-text="'You save ₹ ' + Number(bogoDiscount).toFixed(2)"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                        </div>

                        <hr class="border-secondary opacity-10">

                        {{-- Order Summary Calculations --}}
                        <div class="space-y-2 mb-4">
                            <div class="d-flex justify-content-between fw-medium text-body-secondary" style="font-size: 13px;">
                                <span>Subtotal</span>
                                <span class="text-body fw-bold" x-text="'₹ ' + Number(subtotal).toFixed(2)"></span>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center fw-medium rounded-3 border border-secondary border-opacity-10 px-2 py-2" :class="bogoDiscount > 0 ? 'bg-info-subtle border-info-subtle text-info-emphasis' : 'text-body-secondary'" style="font-size: 13px;">
                                <div>
                                    <span>BOGO Savings</span>
                                    <span class="d-block opacity-75" style="font-size: 10px;" x-text="appliedBogoOfferNames"></span>
                                </div>
                                <span class="fw-bold align-top" x-text="'- ₹ ' + Number(bogoDiscount).toFixed(2)"></span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center fw-medium rounded-3 border border-secondary border-opacity-10 px-2 py-2" :class="bestOrderOffer ? 'bg-primary-subtle border-primary-subtle text-primary-emphasis' : 'text-body-secondary'" style="font-size: 13px;">
                                <div>
                                    <span>Order Discount</span>
                                    <span class="d-block opacity-75" style="font-size: 10px;" x-text="bestOrderOffer ? bestOrderOffer.name + ' (Offer ID: ' + bestOrderOffer.id + ')' : 'No active offer'"></span>
                                </div>
                                <span class="fw-bold align-top" x-text="'- ₹ ' + Number(orderOfferDiscountAmount).toFixed(2)"></span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center fw-medium rounded-3 border border-secondary border-opacity-10 px-2 py-2" :class="appliedCouponObj !== null ? 'bg-warning-subtle border-warning-subtle text-warning-emphasis' : 'text-body-secondary'" style="font-size: 13px;">
                                <div>
                                    <span>Coupon Savings</span>
                                    <span class="d-block opacity-75" style="font-size: 10px;" x-text="appliedCouponObj ? '(Code: ' + couponCode + (appliedCouponObj.id ? ' · Coupon ID: ' + appliedCouponObj.id : '') + ')' : 'No coupon applied'"></span>
                                </div>
                                <span class="fw-bold align-top" x-show="appliedCouponObj && (appliedCouponObj.type === 'free_shipping' || appliedCouponObj.type === 'free_product')" x-text="appliedCouponObj?.type === 'free_shipping' ? 'Free Shipping' : 'Free Gift'"></span>
                                <span class="fw-bold align-top" x-show="!appliedCouponObj || (appliedCouponObj.type !== 'free_shipping' && appliedCouponObj.type !== 'free_product')" x-text="'- ₹ ' + Number(couponDiscount).toFixed(2)"></span>
                            </div>

                            <div class="d-flex justify-content-between fw-medium text-body-secondary" style="font-size: 13px;">
                                <span>GST</span>
                                <span class="text-body" x-text="'₹ ' + Number(taxAmount).toFixed(2)"></span>
                            </div>

                            <template x-if="cashbackEarned > 0">
                                <div class="d-flex justify-content-between align-items-center fw-medium text-info-emphasis bg-info-subtle border border-info-subtle rounded-3 px-2 py-2 mt-2" style="font-size: 13px;">
                                    <div>
                                        <span>Cashback Earned</span>
                                        <span class="text-info opacity-75 d-block" style="font-size: 10px;" x-text="cashbackSources"></span>
                                    </div>
                                    <span class="text-info fw-bold align-top" x-text="'+ ₹ ' + Number(cashbackEarned).toFixed(2)"></span>
                                </div>
                            </template>

                            <hr class="border-secondary opacity-10 my-3">

                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="fw-bold text-uppercase tracking-widest text-body d-block" style="font-size: 14px;">Grand Total</span>
                                    <div class="text-body-secondary mt-1" style="font-size: 11px;" x-show="totalWeight > 0">
                                        <span>Est. Weight: <span class="fw-bold" :class="totalWeight > 35000 ? 'text-danger' : ''" x-text="(totalWeight / 1000).toFixed(2) + ' kg'"></span></span>
                                    </div>
                                </div>
                                <span class="fw-black text-primary fs-3" x-text="'₹ ' + Number(grandTotal).toFixed(2)"></span>
                            </div>

                            <template x-if="customerDetails && Number(customerDetails.wallet_balance) > 0">
                                <div class="mt-4 p-3 bg-body-tertiary rounded-4 border shadow-sm transition-all" :class="useWalletBalance ? 'border-primary' : ''">
                                    <div class="form-check form-switch d-flex align-items-center justify-content-between gap-3 p-0 m-0 cursor-pointer" @click="useWalletBalance = !useWalletBalance">
                                        <div>
                                            <label class="form-check-label fw-bold mb-0 text-body-emphasis" style="cursor: pointer;">Use Wallet Balance</label>
                                            <div class="small text-body-secondary mt-1" style="font-size: 11px;">
                                                Available Balance: <span class="text-success" x-text="'₹ ' + Number(customerDetails.wallet_balance).toFixed(2)"></span> 
                                            </div>
                                        </div>
                                        <input class="form-check-input fs-4 m-0" type="checkbox" role="switch" x-model="useWalletBalance" @click.stop>
                                    </div>
                                    <div x-show="useWalletBalance" x-cloak class="mt-3 pt-3 border-top">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-uppercase tracking-widest text-primary" style="font-size: 14px;">Net Payable</span>
                                            <span class="fw-black text-primary fs-4" x-text="'₹ ' + Math.max(0, Number(grandTotal) - Number(customerDetails.wallet_balance)).toFixed(2)"></span>
                                        </div>
                                        <div class="small text-body-secondary mt-1" x-show="(Number(grandTotal) - Number(customerDetails.wallet_balance)) < 0">
                                            * Remaining wallet: ₹ <span x-text="Math.abs(Number(grandTotal) - Number(customerDetails.wallet_balance)).toFixed(2)"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Schedule Order Toggle (Merged) --}}
                        <div class="mb-4 bg-body-tertiary rounded-4 p-3 border shadow-sm transition-all" :class="orderStatus === 'future_order' ? 'border-warning' : ''">
                            <div class="form-check form-switch d-flex align-items-center justify-content-between gap-3 p-0 m-0 cursor-pointer" @click="orderStatus = (orderStatus === 'future_order' ? 'pending' : 'future_order')">
                                <div>
                                    <label class="form-check-label fw-bold mb-0 text-body-emphasis" for="futureOrderSwitch">Schedule Future Order</label>
                                    @unless($customerPos ?? false)
                                    <div class="small text-body-secondary mt-1" style="font-size: 11px;">Save as a draft for later.</div>
                                    @endunless
                                </div>
                                <input class="form-check-input fs-4 m-0" type="checkbox" role="switch" id="futureOrderSwitch" :checked="orderStatus === 'future_order'" @change="orderStatus = $event.target.checked ? 'future_order' : 'pending'" @click.stop>
                            </div>
                            <div x-show="orderStatus === 'future_order'" x-cloak class="mt-3 pt-3 border-top">
                                <label class="form-label fw-semibold small text-body-secondary text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Delivery Date</label>
                                <input type="date" class="form-control form-control-sm border-warning bg-warning bg-opacity-10 fw-bold" :min="new Date().toISOString().split('T')[0]" x-model="futureOrderDate" required>
                            </div>
                        </div>

                        {{-- Action Panel --}}
                        <div x-show="isConfirmMode" x-cloak class="mb-4 bg-info bg-opacity-10 border border-info border-opacity-25 rounded-4 p-3 shadow-sm">
                            <h6 class="fw-bold text-info-emphasis mb-3"><i class="bi bi-check-circle-fill me-2"></i>Confirmation Options</h6>
                            
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="confirmAction" id="actionConfirmNow" value="now" x-model="confirmAction">
                                <label class="form-check-label fw-semibold text-body-emphasis" for="actionConfirmNow">Confirm Immediately</label>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="confirmAction" id="actionSchedule" value="schedule" x-model="confirmAction">
                                <label class="form-check-label fw-semibold text-body-emphasis" for="actionSchedule">Schedule for Future Confirmation</label>
                            </div>
                            
                            <div x-show="confirmAction === 'schedule'" x-cloak x-transition class="mb-3">
                                <label class="form-label fw-semibold small text-body-secondary text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Reason for Reschedule <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm mb-2" x-model="scheduleReason">
                                    <option value="" disabled selected>Select a reason...</option>
                                    <template x-for="reason in rescheduleReasons" :key="reason.id">
                                        <option :value="reason.reason" x-text="reason.reason"></option>
                                    </template>
                                </select>
                                
                                <label class="form-label fw-semibold small text-body-secondary text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Scheduled Date <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control form-control-sm" x-model="scheduledConfirmDate" :min="new Date().toISOString().slice(0,16)">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-body-secondary text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Internal Notes (Optional)</label>
                                <textarea class="form-control form-control-sm" rows="2" x-model="confirmNotes" placeholder="Any additional notes..."></textarea>
                            </div>
                            
                            <button type="button" @click.prevent="submitConfirmation()" :disabled="placing || cart.length === 0 || !partyId || !warehouseId || (confirmAction === 'schedule' && (!scheduleReason || !scheduledConfirmDate))"
                                class="btn btn-info w-100 py-3 fw-bold text-uppercase shadow-sm position-relative overflow-hidden" style="letter-spacing: 1px;">
                                <span x-show="placing" class="spinner-border spinner-border-sm me-2"></span>
                                <i x-show="!placing" class="bi bi-check2-all me-2 fs-5 align-middle"></i>
                                <span x-text="confirmAction === 'schedule' ? 'Save Schedule' : 'Submit Confirmation'" class="align-middle"></span>
                            </button>
                        </div>
                        
                        <button x-show="!isConfirmMode" type="button" @click.prevent="openOrderReviewModal()" :disabled="placing || cart.length === 0 || !partyId || !warehouseId"
                            class="pos-original-review btn btn-primary w-100 py-3 fw-bold text-uppercase shadow-sm position-relative overflow-hidden" style="letter-spacing: 1px;">
                            <i class="bi bi-search me-2 fs-5 align-middle"></i>
                            <span x-text="editingOrderId ? 'Review Update' : (orderStatus === 'future_order' ? 'Review Future Order' : 'Review Order')" class="align-middle"></span>
                        </button>
                        
                        <template x-if="formErrors.length">
                            <div class="alert mt-3 mb-0 p-3 shadow-sm small border border-danger-subtle bg-danger-subtle text-danger-emphasis">
                                <div class="d-flex align-items-center gap-2 mb-2 fw-bold"><i class="bi bi-exclamation-triangle-fill"></i> Please fix the following errors:</div>
                                <ul class="mb-0 ps-3">
                                    <template x-for="e in formErrors" :key="e"><li x-text="e"></li></template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            @if($customerPos ?? false)
            @include('customers.partials.pos-checkout-footer')
            @endif
        </div>
    </div>

    <div id="pos-order-activity" class="card border-start border-4 border-danger shadow-sm rounded-5 overflow-hidden glass-panel mt-2 mb-4" x-show="partyId && !editingOrderId && !isConfirmMode && new URLSearchParams(window.location.search).get('step') !== 'review'" x-cloak>
        <div class="card-header bg-body-tertiary border-bottom-0 p-3 p-lg-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm rounded-pill px-4 fw-bold" :class="bottomTab === 'history' ? 'btn-primary' : 'btn-outline-secondary'" @click="bottomTab = 'history'; ">Order History</button>
                    <button type="button" class="btn btn-sm rounded-pill px-4 fw-bold" :class="bottomTab === 'future' ? 'btn-primary' : 'btn-outline-secondary'" @click="bottomTab = 'future'; ">Future Orders</button>
                    <button type="button" class="btn btn-sm rounded-pill px-4 fw-bold" :class="bottomTab === 'tags' ? 'btn-primary' : 'btn-outline-secondary'" @click="bottomTab = 'tags'; ">Tagging</button>
                </div>
                @unless($customerPos ?? false)
                <div class="text-lg-end">
                    <h5 class="mb-1 fw-bold text-body-emphasis"><i class="bi bi-layers me-2 text-primary"></i>Order Center</h5>
                    <p class="mb-0 small text-body-secondary">Tap an order to view its details.</p>
                </div>
                @endunless
            </div>
        </div>
        <div class="card-body p-4 p-lg-4">
            <template x-if="bottomTab === 'history'">
                <div class="card border-start border-4 border-secondary shadow-sm rounded-4 bg-body overflow-hidden">
                    <template x-if="historyOrders && historyOrders.length > 0">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-hover table-sm align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="order-themed-table-head sticky-top" style="z-index: 1;">
                                    <tr>
                                        <th scope="col" class="text-nowrap ps-4 py-2 border-bottom-0">Order #</th>
                                        <th scope="col" class="text-nowrap py-2 border-bottom-0">Date & Time</th>
                                        <th scope="col" class="text-nowrap py-2 border-bottom-0">Status</th>
                                        <th scope="col" class="text-nowrap py-2 border-bottom-0">Warehouse & Items</th>
                                        <th scope="col" class="text-nowrap text-end pe-4 py-2 border-bottom-0">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0">
                                    <template x-for="(order, index) in historyOrders" :key="'history-' + order.id">
                                        <tr class="transition-all hover-bg-body-tertiary">
                                            <td class="text-nowrap ps-4 py-2 fw-bold text-body-emphasis">
                                                <span class="text-secondary opacity-75 me-1" x-text="(index + 1) + '.'"></span>
                                                <a href="#" @click.prevent="viewOrder(order.id)" class="text-decoration-none text-primary" title="View Order Details">
                                                    <span x-text="order.order_no || order.order_number || ('Order #' + order.id)"></span>
                                                </a>
                                                <i class="bi ms-2 text-secondary opacity-50" style="cursor: pointer; font-size: 0.85rem;" title="Copy Order Number" x-data="{ copied: false }" @click="copyText(order.order_no || order.order_number || ('Order #' + order.id)).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i>
                                            </td>
                                            <td class="text-nowrap py-2">
                                                <div class="fw-medium text-body-emphasis" x-text="order.order_date ? new Date(order.order_date).toLocaleDateString() : 'No date'"></div>
                                                <div class="small text-body-secondary" x-show="order.order_date" x-text="new Date(order.order_date).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})"></div>
                                                <div class="small text-body-secondary mt-1" x-show="order.creator" x-text="'by ' + (order.creator?.first_name ? (order.creator.first_name + ' ' + (order.creator.last_name || '')) : (order.creator?.name || ''))"></div>
                                            </td>
                                            <td class="py-2">
                                                <div class="mb-1">
                                                    <span class="badge rounded-pill px-2" :class="`bg-${getStatusTheme(order.lifecycle_status || order.status)}-subtle text-${getStatusTheme(order.lifecycle_status || order.status)}-emphasis border border-${getStatusTheme(order.lifecycle_status || order.status)}-subtle`" x-text="order.status_label || order.lifecycle_status || order.status || 'Pending'"></span>
                                                </div>
                                                <template x-if="order.open_complaints_count > 0">
                                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill" style="font-size: 0.7rem;" title="Open Complaints">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                        <span x-text="order.open_complaints_count + ' Open Complaint' + (order.open_complaints_count > 1 ? 's' : '')"></span>
                                                    </span>
                                                </template>
                                            </td>
                                            <td class="py-2 text-body-secondary">
                                                <span x-text="order.warehouse?.name ? order.warehouse.name : 'N/A'"></span>
                                                <span class="mx-1">•</span>
                                                <span x-text="(order.items ? order.items.length : 0) + ' items'"></span>
                                            </td>
                                            <td class="text-end pe-4 py-2 fw-bold text-body-emphasis" x-text="'₹ ' + Number(order.net_amount || 0).toFixed(2)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template x-if="!historyOrders || !historyOrders.length">
                        <div class="alert alert-secondary border-0 mb-0 p-5 text-center text-body-secondary">
                            <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                            No order history available.
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="bottomTab === 'future'">
                <div class="card border-start border-4 border-primary shadow-sm rounded-4 bg-body overflow-hidden">
                    <template x-if="futureOrders && futureOrders.length > 0">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-hover table-sm align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="order-themed-table-head sticky-top" style="z-index: 1;">
                                    <tr>
                                        <th scope="col" class="text-nowrap ps-4 py-2 border-bottom-0">Order #</th>
                                        <th scope="col" class="text-nowrap py-2 border-bottom-0">Future Date</th>
                                        <th scope="col" class="text-nowrap py-2 border-bottom-0">Status</th>
                                        <th scope="col" class="text-nowrap py-2 border-bottom-0">Warehouse & Items</th>
                                        <th scope="col" class="text-nowrap text-end pe-4 py-2 border-bottom-0">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="border-top-0 border-bottom">
                                    <template x-for="(order, index) in futureOrders" :key="'future-' + order.id">
                                        <tr class="transition-all hover-bg-body-tertiary">
                                            <td class="text-nowrap ps-4 py-2 fw-bold text-body-emphasis">
                                                <span class="text-secondary opacity-75 me-1" x-text="(index + 1) + '.'"></span>
                                                <a href="#" @click.prevent="viewOrder(order.id)" class="text-decoration-none text-primary" title="View Order Details">
                                                    <span x-text="order.order_no || order.order_number || ('Order #' + order.id)"></span>
                                                </a>
                                                <i class="bi ms-2 text-secondary opacity-50" style="cursor: pointer; font-size: 0.85rem;" title="Copy Order Number" x-data="{ copied: false }" @click="copyText(order.order_no || order.order_number || ('Order #' + order.id)).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i>
                                            </td>
                                            <td class="text-nowrap py-2">
                                                <div class="fw-medium text-body-emphasis" x-text="order.future_order_date ? new Date(order.future_order_date).toLocaleDateString() : 'No future date'"></div>
                                                <div class="small text-body-secondary" x-show="order.future_order_date" x-text="new Date(order.future_order_date).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})"></div>
                                                <div class="small text-body-secondary mt-1" x-show="order.creator" x-text="'by ' + (order.creator?.first_name ? (order.creator.first_name + ' ' + (order.creator.last_name || '')) : (order.creator?.name || ''))"></div>
                                            </td>
                                            <td class="py-2">
                                                <div class="mb-1">
                                                    <span class="badge rounded-pill px-2" :class="`bg-${getStatusTheme(order.lifecycle_status || order.status)}-subtle text-${getStatusTheme(order.lifecycle_status || order.status)}-emphasis border border-${getStatusTheme(order.lifecycle_status || order.status)}-subtle`" x-text="order.status_label || order.lifecycle_status || order.status || 'Pending'"></span>
                                                </div>
                                                <template x-if="order.open_complaints_count > 0">
                                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill" style="font-size: 0.7rem;" title="Open Complaints">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                        <span x-text="order.open_complaints_count + ' Open Complaint' + (order.open_complaints_count > 1 ? 's' : '')"></span>
                                                    </span>
                                                </template>
                                            </td>
                                            <td class="py-2 text-body-secondary">
                                                <span x-text="order.warehouse?.name ? order.warehouse.name : 'N/A'"></span>
                                                <span class="mx-1">•</span>
                                                <span x-text="(order.items ? order.items.length : 0) + ' items'"></span>
                                            </td>
                                            <td class="text-end pe-4 py-2 fw-bold text-body-emphasis" x-text="'₹ ' + Number(order.net_amount || 0).toFixed(2)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template x-if="!futureOrders || !futureOrders.length">
                        <div class="alert alert-secondary border-0 mb-0 p-5 text-center text-body-secondary">
                            <i class="bi bi-calendar-x fs-2 d-block mb-2 opacity-50"></i>
                            No future orders scheduled.
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="bottomTab === 'tags'">
                    <div class="card border-start border-4 border-success shadow-sm rounded-4 bg-body overflow-hidden">
                        <template x-if="customerDetails && customerDetails.call_logs && customerDetails.call_logs.length > 0">
                            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                <table class="table table-hover table-sm align-middle mb-0" style="font-size: 0.85rem;">
                                    <thead class="order-themed-table-head sticky-top" style="z-index: 1;">
                                        <tr>
                                            <th scope="col" class="text-nowrap ps-4 py-2 border-bottom-0">Date & Time</th>
                                            <th scope="col" class="text-nowrap py-2 border-bottom-0">Agent</th>
                                            <th scope="col" class="text-nowrap py-2 border-bottom-0">Classification Path</th>
                                            <th scope="col" class="py-2 border-bottom-0">Notes & Details</th>
                                        </tr>
                                    </thead>
                                    <tbody class="border-top-0">
                                        <template x-for="(log, index) in customerDetails.call_logs" :key="'log-' + log.id">
                                            <tr>
                                                <td class="text-nowrap ps-4 text-body-secondary py-2">
                                                    <div class="d-flex align-items-start gap-2">
                                                        <span class="text-secondary opacity-75 fw-bold" x-text="(index + 1) + '.'"></span>
                                                        <div>
                                                            <div class="text-body-emphasis" x-text="new Date(log.created_at).toLocaleString(undefined, {month:'short', day:'numeric', year:'numeric'})"></div>
                                                            <div class="small" x-text="new Date(log.created_at).toLocaleString(undefined, {hour:'2-digit', minute:'2-digit'})"></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-nowrap fw-medium py-2">
                                                    <i class="bi bi-person text-body-secondary me-1"></i>
                                                    <span x-text="(log.agent && log.agent.name) ? log.agent.name : 'Unknown'"></span>
                                                </td>
                                                <td class="py-2">
                                                    <div class="d-flex align-items-center flex-wrap gap-1">
                                                        <span class="badge text-bg-primary-subtle text-primary-emphasis px-2" x-text="(log.tag_l1 && log.tag_l1.name) ? log.tag_l1.name : 'N/A'"></span>
                                                        <i class="bi bi-caret-right-fill text-body-secondary" style="font-size: 8px;" x-show="log.tag_l2"></i>
                                                        <span class="badge text-bg-info-subtle text-info-emphasis px-2" x-show="log.tag_l2" x-text="log.tag_l2 ? log.tag_l2.name : ''"></span>
                                                        <i class="bi bi-caret-right-fill text-body-secondary" style="font-size: 8px;" x-show="log.tag_l3"></i>
                                                        <span class="badge text-bg-success-subtle text-success-emphasis px-2" x-show="log.tag_l3" x-text="log.tag_l3 ? log.tag_l3.name : ''"></span>
                                                    </div>
                                                </td>
                                                <td class="py-2">
                                                    <div class="text-truncate text-body-secondary fst-italic mb-1" style="max-width: 350px;" :title="log.notes" x-show="log.notes">
                                                        <i class="bi bi-chat-text text-body-secondary me-1"></i> <span x-text="log.notes"></span>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-2 mt-1" x-show="log.metas && log.metas.length > 0">
                                                        <template x-for="meta in log.metas" :key="meta.id">
                                                            <span class="badge bg-body-secondary text-body-secondary border fw-normal py-1 px-2">
                                                                <span x-text="meta.key.replace(/_/g, ' ')" class="text-capitalize opacity-75"></span>: 
                                                                <span class="fw-medium text-body-emphasis" x-text="(function(v) {
                                                                    try {
                                                                        let p = typeof v === 'string' ? JSON.parse(v) : v;
                                                                        return Array.isArray(p) ? p.join(', ') : p;
                                                                    } catch(e) { return v; }
                                                                })(meta.value)"></span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>
                        <template x-if="!customerDetails || !customerDetails.call_logs || customerDetails.call_logs.length === 0">
                            <div class="alert alert-secondary border-0 mb-0 p-5 text-center text-body-secondary">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No call history available for this customer.
                            </div>
                        </template>
                    </div>
            </template>
        </div>
    </div>

    {{-- Promotions Modal --}}
    <div class="modal fade" id="promotionsModal" tabindex="-1" aria-labelledby="promotionsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header bg-body-tertiary border-bottom-0 p-4">
                    <h5 class="modal-title fw-bold text-body-emphasis d-flex align-items-center gap-2">
                        <div class="text-bg-primary-subtle text-primary-emphasis rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="bi bi-tag-fill fs-6"></i>
                        </div>
                        <span id="promotionsModalLabel">Promotions &amp; Offers</span>
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close promotions and offers"></button>
                </div>
                <div class="modal-body p-0">
                    <ul class="nav nav-tabs nav-fill border-bottom-0 bg-body-tertiary px-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button id="promotions-offers-tab" class="nav-link active fw-semibold py-3 border-0 border-bottom border-3 border-transparent" data-bs-toggle="tab" data-bs-target="#tab-offers" type="button" role="tab" aria-controls="tab-offers" aria-selected="true">
                                Offers <span class="badge bg-secondary ms-1 rounded-pill" x-text="offersForCurrentOrder.length"></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button id="promotions-coupons-tab" class="nav-link fw-semibold py-3 border-0 border-bottom border-3 border-transparent" data-bs-toggle="tab" data-bs-target="#tab-coupons" type="button" role="tab" aria-controls="tab-coupons" aria-selected="false">
                                Coupons <span class="badge bg-secondary ms-1 rounded-pill" x-text="activeCoupons.length"></span>
                            </button>
                        </li>
                    </ul>
                    <div class="tab-content p-4 bg-body">
                        
                        {{-- Offers Tab --}}
                        <div class="tab-pane fade show active" id="tab-offers" role="tabpanel" aria-labelledby="promotions-offers-tab" tabindex="0">
                            <div class="alert alert-info py-2 mb-3" x-show="offerCandidates.length > 1 && !activeOfferId" x-cloak>
                                More than one offer is available. Choose one offer to apply to this order.
                            </div>
                            <template x-if="offersForCurrentOrder.length === 0">
                                <div class="text-center py-4 text-body-secondary">
                                    <i class="bi bi-gift fs-1 mb-2 d-block opacity-50"></i>
                                    <p class="mb-0 fw-medium">No offers available for your current cart.</p>
                                </div>
                            </template>
                            <div class="d-grid gap-3">
                                <template x-for="offer in sortedActiveOffers" :key="offer.id">
                                    <div class="card border-2 rounded-4 transition-all hover-shadow" 
                                         :class="String(activeOfferId) === String(offer.id) ? 'border-success bg-success bg-opacity-10' : (offerCandidates.some(o => String(o.id) === String(offer.id)) ? 'border-secondary border-opacity-25 bg-body-tertiary cursor-pointer' : 'border-secondary border-opacity-10 bg-body-secondary opacity-75')"
                                         @click="selectOffer(offer.id)">
                                        <div class="card-body p-3 d-flex align-items-start justify-content-between gap-3">
                                            <div class="d-flex align-items-start gap-3 flex-grow-1" style="min-width: 0;">
                                                <div class="border border-dashed border-2 rounded-3 p-2 bg-body text-center d-flex flex-column justify-content-center align-items-center flex-shrink-0" style="width: 76px; min-height: 76px;">
                                                    <template x-if="['bogo', 'free_product'].includes(offer.type)">
                                                        <div>
                                                            <i class="bi bi-gift-fill text-info fs-3 d-block mb-1"></i>
                                                            <span class="badge text-bg-info-subtle text-info-emphasis w-100" x-text="offer.type === 'bogo' ? 'BOGO' : 'GIFT'"></span>
                                                        </div>
                                                    </template>
                                                    <template x-if="['order_discount', 'category_discount'].includes(offer.type)">
                                                        <div>
                                                            <h5 class="fw-black text-body-emphasis mb-1" x-text="offer.discount_type === 'percentage' ? parseFloat(offer.value) + '%' : '₹ ' + parseFloat(offer.value)"></h5>
                                                            <span class="badge text-bg-primary-subtle text-primary-emphasis w-100">OFF</span>
                                                        </div>
                                                    </template>
                                                </div>
                                                
                                                <div class="flex-grow-1" style="min-width: 0; overflow-wrap: anywhere;">
                                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                        <h6 class="fw-bold mb-0" :class="String(activeOfferId) === String(offer.id) ? 'text-body-emphasis' : 'text-body'" x-text="offer.name"></h6>
                                                        <span class="badge text-bg-secondary-subtle text-secondary-emphasis rounded-pill px-2 py-1 small" style="font-size: 0.7rem;" x-text="'Offer ID: ' + offer.id"></span>
                                                        <span class="badge text-bg-warning text-dark rounded-pill px-2 py-1 small" style="font-size: 0.7rem;" x-show="offer.is_active === false && String(offer.id) === String(appliedOfferId)">Inactive · retained on this order</span>
                                                        <span class="badge text-bg-secondary-subtle text-secondary-emphasis rounded-pill px-2 py-1 small" style="font-size: 0.7rem;" x-text="'Priority: ' + offer.priority"></span>
                                                    </div>
                                                    
                                                    {{-- Common Rules --}}
                                                    <div class="mb-2 pe-3 ps-2 border-start border-2 border-secondary border-opacity-25">
                                                        <div x-show="offer.type === 'bogo'">
                                                            <p class="mb-1 small text-body-secondary" x-text="'Buy ' + offer.buy_qty + ' Get ' + offer.get_qty + ' Free on ' + offer.product_name"></p>
                                                        </div>
                                                        <div x-show="offer.type === 'free_product'">
                                                            <p class="mb-1 small text-body-secondary" x-text="'Free Gift: ' + offer.product_name"></p>
                                                        </div>
                                                        <div x-show="['order_discount', 'category_discount'].includes(offer.type)">
                                                            <p class="mb-1 small text-body-secondary" x-show="offer.max_discount > 0" x-text="'Max Discount: ₹ ' + Number(offer.max_discount).toFixed(2)"></p>
                                                        </div>
                                                        <p class="mb-1 small text-success" x-show="offer.cashback_percent > 0 || offer.cashback_fixed > 0" x-text="'Cashback: ' + (offer.cashback_percent > 0 ? Number(offer.cashback_percent) + '%' : '') + (offer.cashback_percent > 0 && offer.cashback_fixed > 0 ? ' + ' : '') + (offer.cashback_fixed > 0 ? '₹ ' + Number(offer.cashback_fixed).toFixed(2) : '')"></p>
                                                        <p class="mb-1 small text-body-secondary" x-show="offer.min_spend > 0" x-text="'Min. Spend: ₹ ' + Number(offer.min_spend).toFixed(2)"></p>
                                                        <p class="mb-0 small text-body-secondary" x-show="offer.ends_at" x-text="'Valid till ' + new Date(offer.ends_at).toLocaleDateString()"></p>
                                                    </div>

                                                    {{-- Savings/Unlock Status --}}
                                                    <div x-show="['bogo', 'free_product'].includes(offer.type)">
                                                        <p class="mb-0 small text-info" x-text="String(activeOfferId) === String(offer.id) ? 'Applied to this order' : (offerCandidates.some(o => String(o.id) === String(offer.id)) ? 'Available to apply' : 'Not eligible for this cart')"></p>
                                                    </div>
                                                    <div x-show="['order_discount', 'category_discount'].includes(offer.type)">
                                                        <div x-show="orderOfferDiscount(offer) > 0">
                                                            <p class="mb-0 small fw-medium">You save: <span class="text-success" x-text="'₹ ' + Number(orderOfferDiscount(offer)).toFixed(2)"></span></p>
                                                        </div>
                                                        <div x-show="orderOfferDiscount(offer) === 0">
                                                            <p class="mb-0 small text-danger"><i class="bi bi-info-circle me-1"></i>This offer is not eligible for the current cart.</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="flex-shrink-0 align-self-center">
                                                <template x-if="offerCandidates.some(o => String(o.id) === String(offer.id))">
                                                    <button type="button" class="btn btn-sm rounded-pill px-3 fw-medium" :class="String(activeOfferId) === String(offer.id) ? 'btn-success' : 'btn-outline-primary'" :disabled="String(activeOfferId) === String(offer.id) && offerCandidates.length === 1" @click.stop="selectOffer(offer.id)" x-text="String(activeOfferId) === String(offer.id) ? (offerCandidates.length > 1 ? 'Remove' : 'Applied') : 'Apply'"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                        
                        {{-- Coupons Tab --}}
                        <div class="tab-pane fade" id="tab-coupons" role="tabpanel" aria-labelledby="promotions-coupons-tab" tabindex="0">
                            
                            {{-- Manual Entry --}}
                            <div class="d-flex align-items-center gap-2 mb-4 p-3 bg-body-secondary rounded-4 border">
                                <i class="bi bi-ticket-perforated text-body-secondary fs-5 ms-1"></i>
                                <input type="text" x-model="couponInputTemp" @keydown.enter.prevent="applyCoupon(couponInputTemp)" placeholder="Enter promo code..." class="form-control border-0 bg-transparent shadow-none font-monospace text-uppercase fw-bold">
                                <button type="button" @click.prevent="applyCoupon(couponInputTemp)" class="btn btn-primary rounded-pill fw-bold text-uppercase tracking-widest px-4 flex-shrink-0 shadow-sm">
                                    Apply
                                </button>
                            </div>

                            <hr class="border-secondary opacity-10 mb-4">

                            <h6 class="fw-bold text-body-secondary text-uppercase tracking-widest small mb-3">Available Coupons</h6>
                            
                            <template x-if="couponsForDisplay.length === 0">
                                <div class="text-center py-4 text-body-secondary">
                                    <p class="mb-0 fw-medium">No coupons currently available.</p>
                                </div>
                            </template>

                            <div class="d-grid gap-3">
                                <template x-for="c in couponsSortedByEligibility" :key="c.id">
                                    <div class="card border-2 rounded-4 transition-all" :class="couponIsApplicable(c) ? 'border-success border-opacity-50 bg-success bg-opacity-10 hover-shadow cursor-pointer' : 'border-secondary border-opacity-10 bg-body-tertiary opacity-75'" @click="if (couponIsApplicable(c)) applyCoupon(c.code)">
                                        <div class="card-body p-3 d-flex align-items-start justify-content-between gap-3">
                                            <div class="d-flex align-items-start gap-3 flex-grow-1" style="min-width: 0;">
                                                <template x-if="!['free_product', 'free_shipping'].includes(c.type)">
                                                    <div class="border border-dashed border-2 rounded-3 p-2 bg-body text-center d-flex flex-column justify-content-center align-items-center flex-shrink-0" style="width: 76px; min-height: 76px;">
                                                        <h5 class="fw-black text-body-emphasis mb-1" x-text="c.type === 'percentage' ? parseFloat(c.value) + '%' : '₹ ' + parseFloat(c.value)"></h5>
                                                        <span class="badge text-bg-primary-subtle text-primary-emphasis w-100">OFF</span>
                                                    </div>
                                                </template>
                                                <template x-if="c.type === 'free_product'">
                                                    <div class="border border-dashed border-2 rounded-3 p-2 bg-body text-center d-flex flex-column justify-content-center align-items-center flex-shrink-0" style="width: 76px; min-height: 76px;">
                                                        <i class="bi bi-gift-fill fs-3 text-primary mb-1"></i>
                                                        <span class="badge text-bg-primary-subtle text-primary-emphasis w-100">GIFT</span>
                                                    </div>
                                                </template>
                                                <template x-if="c.type === 'free_shipping'">
                                                    <div class="border border-dashed border-2 rounded-3 p-2 bg-body text-center d-flex flex-column justify-content-center align-items-center flex-shrink-0" style="width: 76px; min-height: 76px;">
                                                        <i class="bi bi-truck fs-3 text-primary mb-1"></i>
                                                        <span class="badge text-bg-primary-subtle text-primary-emphasis w-100">SHIPPING</span>
                                                    </div>
                                                </template>
                                                <div class="flex-grow-1" style="min-width: 0; overflow-wrap: anywhere;">
                                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                                            <code class="fw-black text-body-emphasis fs-6 d-block" x-text="c.code"></code>
                                                            <span class="badge text-bg-secondary-subtle text-secondary-emphasis rounded-pill" style="font-size: 0.7rem;" x-text="'Coupon ID: ' + c.id"></span>
                                                            <span class="badge text-bg-warning text-dark rounded-pill" style="font-size: 0.7rem;" x-show="c.is_active === false && editingOrderId && originalCouponCode && String(c.code).toUpperCase() === String(originalCouponCode).toUpperCase()">Inactive · retained on this order</span>
                                                        </div>
                                                    </div>
                                                    <div class="pe-3 ps-2 border-start border-2 border-secondary border-opacity-25">
                                                        <p class="mb-1 fw-medium small text-primary" x-show="c.type === 'free_product'" x-text="(() => { let cp = products.find(p => String(p.id) === String(c.free_product_id)); return 'Free Gift: ' + (cp ? cp.name : 'Special Item'); })()"></p>
                                                        <p class="mb-1 small text-body-secondary" x-show="c.min_spend > 0" x-text="'Min. Spend: ₹ ' + Number(c.min_spend).toFixed(2)"></p>
                                                        <p class="mb-1 small text-body-secondary" x-show="c.max_discount > 0" x-text="'Max Discount: ₹ ' + Number(c.max_discount).toFixed(2)"></p>
                                                        <p class="mb-1 small text-success" x-show="c.cashback_percent > 0 || c.cashback_fixed > 0" x-text="'Cashback: ' + (c.cashback_percent > 0 ? Number(c.cashback_percent) + '%' : '') + (c.cashback_percent > 0 && c.cashback_fixed > 0 ? ' + ' : '') + (c.cashback_fixed > 0 ? '₹ ' + Number(c.cashback_fixed).toFixed(2) : '')"></p>
                                                        <p class="mb-1 small text-body-secondary" x-show="c.usage_limit > 0" x-text="'Remaining Uses: ' + Math.max(0, c.usage_limit - c.used_count)"></p>
                                                        <p class="mb-0 small text-body-secondary" x-show="c.expiry_date" x-text="'Valid till ' + new Date(c.expiry_date).toLocaleDateString()"></p>
                                                        <p class="mb-0 mt-1 small text-success fw-semibold" x-show="couponIsApplicable(c) && !(couponApplied && couponCode === c.code)">Applicable to this cart</p>
                                                        <p class="mb-0 mt-1 small text-body-secondary" x-show="!couponIsApplicable(c)" x-text="couponIneligibilityReason(c)"></p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex-shrink-0 align-self-center">
                                                <template x-if="couponApplied && couponCode === c.code">
                                                    <div class="d-flex flex-column align-items-end gap-2">
                                                        <span class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 28px; height: 28px;">
                                                            <i class="bi bi-check fs-5"></i>
                                                        </span>
                                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                                                @click.stop="removeCoupon()">
                                                            Remove
                                                        </button>
                                                    </div>
                                                </template>
                                                <template x-if="!(couponApplied && couponCode === c.code) && couponIsApplicable(c)">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-medium">Apply</button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Product Details Modal -->
    <div class="modal fade" id="productDetailsModal" tabindex="-1" aria-labelledby="productDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content bg-body border-0 shadow-lg" x-show="selectedProductForModal">
                <!-- Header -->
                <div class="modal-header bg-body-tertiary border-bottom py-3 px-4">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <h5 class="modal-title fw-bold mb-0" id="productDetailsModalLabel" x-text="selectedProductForModal ? selectedProductForModal.name : ''"></h5>
                        <span class="badge text-bg-secondary-subtle text-secondary-emphasis" x-text="selectedProductForModal ? selectedProductForModal.sku : ''"></span>
                        <span class="badge" :class="selectedProductForModal && selectedProductForModal.status === 'published' ? 'bg-success' : 'bg-warning text-body-emphasis'" x-text="selectedProductForModal ? selectedProductForModal.status : ''"></span>
                        <span class="spinner-border spinner-border-sm text-primary ms-2" role="status" x-show="productModalLoading"></span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Body: scrollable single column -->
                <div class="modal-body p-0" style="overflow-y: auto;">
                    <div class="row g-0" style="min-height: 100%;">
                        <!-- Left: Image & Meta (fixed panel) -->
                        <div class="col-md-4 bg-body-tertiary border-end p-3" style="position: sticky; top: 0; height: fit-content; align-self: flex-start;">
                            <div class="card border border-secondary border-opacity-25 mb-3 rounded-4 overflow-hidden position-relative bg-body-secondary" style="aspect-ratio:1;width:100%;">
                                <img :src="selectedProductForModal ? (selectedProductForModal.image_url || '/assets/images/product-placeholder.svg') : ''" class="w-100 h-100 object-fit-contain bg-body-secondary" x-on:error="$el.src='/assets/images/product-placeholder.svg'">
                                <span class="position-absolute top-0 end-0 m-2 badge bg-success shadow-sm" x-show="selectedProductForModal && selectedProductForModal.default_discount > 0" x-text="selectedProductForModal ? selectedProductForModal.default_discount + (selectedProductForModal.default_discount_type === 'percent' ? '%' : '') + ' OFF' : ''"></span>
                            </div>
                            <div x-show="selectedProductForModal">
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span x-show="selectedProductForModal && selectedProductForModal.category" class="badge text-bg-primary-subtle text-primary-emphasis border-opacity-25 py-2 px-3"><i class="bi bi-tag-fill me-1"></i><span x-text="selectedProductForModal ? selectedProductForModal.category : ''"></span></span>
                                    <span x-show="selectedProductForModal && selectedProductForModal.brand" class="badge bg-secondary-subtle text-secondary-emphasis border py-2 px-3"><i class="bi bi-award-fill me-1"></i><span x-text="selectedProductForModal ? selectedProductForModal.brand : ''"></span></span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-borderless small mb-0 text-body-secondary">
                                        <tbody>
                                            <tr x-show="selectedProductForModal && selectedProductForModal.weight_g"><th class="ps-0" style="width:100px;">Weight</th><td x-text="selectedProductForModal ? selectedProductForModal.weight_g + 'g' : ''"></td></tr>
                                            <tr x-show="selectedProductForModal && selectedProductForModal.uom"><th class="ps-0">UOM</th><td x-text="selectedProductForModal ? selectedProductForModal.uom : ''"></td></tr>
                                            <tr x-show="selectedProductForModal && selectedProductForModal.grade"><th class="ps-0">Grade</th><td x-text="selectedProductForModal ? selectedProductForModal.grade : ''"></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Right: All Data Cards (scrolls with modal-body) -->
                        <div class="col-md-8 p-3">

                            <!-- Pricing Card -->
                            <div class="card mb-3 border border-secondary border-opacity-25 shadow-sm rounded-4 bg-body-secondary">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom border-secondary border-opacity-25">
                                        <div class="text-bg-primary-subtle text-primary-emphasis rounded-2 d-flex align-items-center justify-content-center" style="width:24px;height:24px;"><i class="bi bi-tag-fill" style="font-size:12px;"></i></div>
                                        <h6 class="mb-0 fw-bold text-uppercase text-body" style="font-size:11px;letter-spacing:1px;">Pricing Breakdown</h6>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-4 border-end border-secondary border-opacity-25">
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">Selling Price (Inc. GST)</label>
                                            <div class="fw-black text-primary" style="font-size:18px;" x-text="selectedProductForModal ? '₹ ' + (parseFloat(selectedProductForModal.selling_price||0) * (1 + (parseFloat(selectedProductForModal.tax_rate)||0)/100)).toFixed(2) : ''"></div>
                                            <div class="text-body-secondary text-decoration-line-through" style="font-size:10px;" x-show="selectedProductForModal && selectedProductForModal.mrp > (parseFloat(selectedProductForModal.selling_price||0) * (1 + (parseFloat(selectedProductForModal.tax_rate)||0)/100))" x-text="selectedProductForModal ? 'MRP ₹ ' + parseFloat(selectedProductForModal.mrp||0).toFixed(2) : ''"></div>
                                        </div>
                                        <div class="col-4 border-end border-secondary border-opacity-25 ps-3">
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">Purchase Price</label>
                                            <div class="fw-bold text-body-emphasis" style="font-size:14px;" x-text="selectedProductForModal ? '₹ ' + parseFloat(selectedProductForModal.purchase_price||0).toFixed(2) : ''"></div>
                                        </div>
                                        <div class="col-4 ps-3">
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">Profit Margin</label>
                                            <div class="fw-bold text-success" style="font-size:14px;" x-text="selectedProductForModal && selectedProductForModal.selling_price > 0 && selectedProductForModal.purchase_price > 0 ? (((selectedProductForModal.selling_price - selectedProductForModal.purchase_price) / selectedProductForModal.purchase_price) * 100).toFixed(1) + '%' : 'N/A'"></div>
                                        </div>
                                    </div>
                                    <div class="row g-2 pt-2 border-top border-secondary border-opacity-25">
                                        <div class="col-6 border-end border-secondary border-opacity-25">
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">Taxes</label>
                                            <div class="fw-bold text-body-emphasis" style="font-size:13px;" x-text="selectedProductForModal && selectedProductForModal.tax_rate > 0 ? (selectedProductForModal.tax_rate + '%') : 'No Tax'"></div>
                                        </div>
                                        <div class="col-6 ps-3">
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">HSN / SAC Code</label>
                                            <div class="fw-bold text-body-emphasis" style="font-size:13px;" x-text="selectedProductForModal ? (selectedProductForModal.hsn_code || 'Not Set') : ''"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Inventory & Specs Row -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="card h-100 border border-secondary border-opacity-25 shadow-sm rounded-4 bg-body-secondary">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center gap-2 pb-2 mb-2 border-bottom border-secondary border-opacity-25">
                                                <div class="bg-warning bg-opacity-10 text-warning rounded-2 d-flex align-items-center justify-content-center" style="width:24px;height:24px;"><i class="bi bi-box-seam-fill" style="font-size:12px;"></i></div>
                                                <h6 class="mb-0 fw-bold text-uppercase text-body" style="font-size:11px;letter-spacing:1px;">Inventory</h6>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-secondary border-opacity-25">
                                                <div>
                                                    <div class="fw-bold text-body-emphasis" style="font-size:16px;" x-text="selectedProductForModal ? (parseFloat(selectedProductForModal.available_stock) + ' ' + (selectedProductForModal.uom || 'Units')) : ''"></div>
                                                    <div class="text-body-secondary" style="font-size:10px;">Available to Order</div>
                                                </div>
                                                <span class="badge" style="font-size:10px;" :class="selectedProductForModal && selectedProductForModal.available_stock > (selectedProductForModal.min_stock_level || 0) ? 'bg-success' : (selectedProductForModal && selectedProductForModal.available_stock > 0 ? 'bg-warning text-body-emphasis' : 'bg-danger')" x-text="selectedProductForModal && selectedProductForModal.available_stock > 0 ? 'In Stock' : 'Out of Stock'"></span>
                                            </div>
                                            <div class="row text-center g-1 mb-2">
                                                <div class="col-4"><div class="fw-semibold" style="font-size:13px;" x-text="selectedProductForModal ? (selectedProductForModal.physical_available || selectedProductForModal.stock) : 0"></div><div class="text-body-secondary" style="font-size:9px;">Physical</div></div>
                                                <div class="col-4 border-start border-end border-secondary border-opacity-25"><div class="fw-semibold text-warning" style="font-size:13px;" x-text="selectedProductForModal ? ((selectedProductForModal.reserved_qty || 0) + (selectedProductForModal.pending_qty || 0)) : 0"></div><div class="text-body-secondary" style="font-size:9px;">Reserved</div></div>
                                                <div class="col-4"><div class="fw-semibold text-danger" style="font-size:13px;" x-text="selectedProductForModal ? selectedProductForModal.min_stock_level : 0"></div><div class="text-body-secondary" style="font-size:9px;">Min Level</div></div>
                                            </div>
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">Tracking</label>
                                            <div class="list-group list-group-flush border border-secondary border-opacity-25 rounded-3">
                                                <div class="list-group-item d-flex justify-content-between align-items-center px-2 py-1 bg-transparent"><span class="text-body-secondary" style="font-size:10px;"><i class="bi bi-box me-1"></i>Batch</span><span class="badge" style="font-size:9px;" :class="selectedProductForModal && selectedProductForModal.batch_tracking ? 'bg-success' : 'bg-secondary'" x-text="selectedProductForModal && selectedProductForModal.batch_tracking ? 'ON' : 'OFF'"></span></div>
                                                <div class="list-group-item d-flex justify-content-between align-items-center px-2 py-1 bg-transparent"><span class="text-body-secondary" style="font-size:10px;"><i class="bi bi-calendar-x me-1"></i>Expiry</span><span class="badge" style="font-size:9px;" :class="selectedProductForModal && selectedProductForModal.expiry_tracking ? 'bg-success' : 'bg-secondary'" x-text="selectedProductForModal && selectedProductForModal.expiry_tracking ? 'ON' : 'OFF'"></span></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card h-100 border border-secondary border-opacity-25 shadow-sm rounded-4 bg-body-secondary">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-center gap-2 pb-2 mb-2 border-bottom border-secondary border-opacity-25">
                                                <div class="text-bg-info-subtle text-info-emphasis rounded-2 d-flex align-items-center justify-content-center" style="width:24px;height:24px;"><i class="bi bi-list-stars" style="font-size:12px;"></i></div>
                                                <h6 class="mb-0 fw-bold text-uppercase text-body" style="font-size:11px;letter-spacing:1px;">Technical Specs</h6>
                                            </div>
                                            <div x-show="productModalLoading" class="text-center p-3 text-body-secondary"><div class="spinner-border spinner-border-sm mb-1" role="status"></div><div style="font-size:10px;">Loading...</div></div>
                                            <div x-show="!productModalLoading">
                                                <template x-if="selectedProductForModal && selectedProductForModal.attributes && selectedProductForModal.attributes.length > 0">
                                                    <table class="table table-sm table-hover mb-0" style="font-size:11px;">
                                                        <tbody>
                                                            <template x-for="attr in selectedProductForModal.attributes" :key="attr.id">
                                                                <tr><th class="ps-2 text-body-secondary w-50 border-0" x-text="attr.attribute"></th><td class="pe-2 fw-semibold text-end border-0"><div class="d-flex align-items-center justify-content-end gap-1"><span x-show="attr.color_code" class="rounded-circle border" :style="'width:8px;height:8px;background-color:'+attr.color_code"></span><span x-text="attr.value"></span></div></td></tr>
                                                            </template>
                                                        </tbody>
                                                    </table>
                                                </template>
                                                <template x-if="!selectedProductForModal || !selectedProductForModal.attributes || selectedProductForModal.attributes.length === 0">
                                                    <div class="text-center text-body-secondary py-3" style="font-size:10px;">No specifications recorded.</div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Details & Usage -->
                            <div class="card mb-3 border border-secondary border-opacity-25 shadow-sm rounded-4 bg-body-secondary">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom border-secondary border-opacity-25">
                                        <div class="text-bg-secondary-subtle text-secondary-emphasis rounded-2 d-flex align-items-center justify-content-center" style="width:24px;height:24px;"><i class="bi bi-file-text-fill" style="font-size:12px;"></i></div>
                                        <h6 class="mb-0 fw-bold text-uppercase text-body" style="font-size:11px;letter-spacing:1px;">Details & Usage</h6>
                                    </div>
                                    <div x-show="productModalLoading" class="text-center p-3 text-body-secondary"><div class="spinner-border spinner-border-sm" role="status"></div></div>
                                    <div x-show="!productModalLoading" class="row g-3">
                                        <div class="col-md-6 border-end border-secondary border-opacity-25">
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">Product Description</label>
                                            <div style="font-size:11px;" x-show="selectedProductForModal && selectedProductForModal.description" x-html="selectedProductForModal ? selectedProductForModal.description : ''"></div>
                                            <div style="font-size:11px;" x-show="!selectedProductForModal || !selectedProductForModal.description" class="text-body-secondary fst-italic">No description available.</div>
                                        </div>
                                        <div class="col-md-6 ps-3">
                                            <label class="form-label mb-1 fw-bold text-body-secondary text-uppercase d-block" style="font-size:9px;">Application / Dosage</label>
                                            <div style="font-size:11px;" x-show="selectedProductForModal && selectedProductForModal.application_instructions" x-html="selectedProductForModal ? selectedProductForModal.application_instructions : ''"></div>
                                            <div style="font-size:11px;" x-show="!selectedProductForModal || !selectedProductForModal.application_instructions" class="text-body-secondary fst-italic">No instructions available.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Promotions -->
                            <div x-show="productModalOffers && productModalOffers.length > 0" class="card mb-3 border border-primary border-opacity-25 shadow-sm rounded-4 bg-primary-subtle">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center gap-2 pb-2 mb-2 border-bottom border-primary border-opacity-25">
                                        <div class="bg-primary text-white rounded-2 d-flex align-items-center justify-content-center" style="width:24px;height:24px;"><i class="bi bi-stars" style="font-size:12px;"></i></div>
                                        <h6 class="mb-0 fw-bold text-uppercase text-primary" style="font-size:11px;letter-spacing:1px;">Available Promotions</h6>
                                    </div>
                                    <div class="row g-2">
                                        <template x-for="offer in productModalOffers" :key="'pmo-'+offer.id">
                                            <div class="col-md-6">
                                                <div class="d-flex align-items-center gap-2 p-2 rounded-3 border border-primary border-opacity-10 bg-body">
                                                    <div class="text-bg-primary-subtle text-primary-emphasis rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:28px;height:28px;"><i class="bi bi-tag-fill" style="font-size:12px;"></i></div>
                                                    <div class="min-w-0">
                                                        <div class="fw-bold text-body-emphasis text-truncate" style="font-size:11px;" x-text="offer.name + ' (ID: ' + offer.id + ')' "></div>
                                                        <div class="text-body-secondary text-truncate" style="font-size:9px;" x-text="offer.type === 'percentage' ? offer.value + '% off' : 'Flat ₹ ' + offer.value + ' off'"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <!-- end col-md-8 -->
                    </div>
                    <!-- end row -->
                </div>
                <!-- end modal-body -->

                <!-- Footer -->
                <div class="modal-footer bg-body-tertiary border-top p-3 d-flex justify-content-between align-items-center">
                    <div class="text-body-secondary small">
                        <span x-show="selectedProductForModal && isInCart(selectedProductForModal.id)" class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i>Currently in cart</span>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-secondary me-2 fw-medium" data-bs-dismiss="modal">Close</button>
                        <button x-show="selectedProductForModal" type="button" class="btn btn-primary fw-bold px-4" @click="selectedProductForModal && addToCart(selectedProductForModal); bootstrap.Modal.getInstance(document.getElementById('productDetailsModal')).hide();">
                            <i class="bi" :class="selectedProductForModal && isInCart(selectedProductForModal.id) ? 'bi-cart-plus-fill' : 'bi-cart-plus'"></i>
                            <span x-text="selectedProductForModal && isInCart(selectedProductForModal.id) ? 'Add More' : 'Add to Cart'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Review Modal -->
    <div class="modal fade" id="orderReviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg {{ ($customerPos ?? false) ? '' : 'modal-dialog-scrollable' }}">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary bg-opacity-10 border-bottom-0 pb-3">
                    <h5 class="modal-title fw-bold text-primary"><i class="bi bi-card-checklist me-2"></i>Review Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 pt-0">
                    
                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded h-100 border shadow-sm">
                                <h6 class="fw-bold text-body-secondary mb-3" style="font-size:11px; text-transform:uppercase; letter-spacing:1px;"><i class="bi bi-person me-1"></i> Customer</h6>
                                <div class="d-flex gap-3 align-items-center mb-3">
                                    <div class="rounded-circle overflow-hidden shadow-sm flex-shrink-0 bg-body-secondary border" style="width: 48px; height: 48px;">
                                        <template x-if="customerDetails?.avatar">
                                            <img :src="'/storage/' + customerDetails.avatar" class="w-100 h-100 object-fit-cover" :alt="customerDisplayName">
                                        </template>
                                        <template x-if="!customerDetails?.avatar">
                                            <img src="{{ asset('assets/images/farmersprofileimage.png') }}" class="w-100 h-100 object-fit-cover" :alt="customerDisplayName">
                                        </template>
                                    </div>
                                    <div>
                                        <div class="fw-bold fs-6 mb-1 lh-1" x-text="customerDisplayName"></div>
                                        <div class="small text-body-secondary lh-sm"><i class="bi bi-telephone me-1 text-primary"></i><span x-text="customerDetails?.phone || 'N/A'"></span></div>
                                        <div class="small text-body-secondary lh-sm" x-show="customerDetails?.email"><i class="bi bi-envelope me-1 text-primary"></i><span x-text="customerDetails?.email"></span></div>
                                    </div>
                                </div>
                                
                                <div class="small text-body-secondary mt-2 border-top pt-2 border-secondary border-opacity-25" 
                                     x-show="customerDetails?.company_name || customerDetails?.gst_no || customerDetails?.calculated_outstanding > 0 || customerDetails?.credit_limit > 0 || recentOrders?.length > 0 || customerDetails?.total_complaints > 0" x-cloak>
                                    <div x-show="customerDetails?.company_name" x-cloak><i class="bi bi-building me-1 text-primary opacity-75"></i><span x-text="customerDetails.company_name"></span></div>
                                    <div x-show="customerDetails?.gst_no" x-cloak class="font-monospace">GST: <span x-text="customerDetails.gst_no"></span></div>
                                    <div class="d-flex justify-content-between align-items-center mt-1" x-show="customerDetails?.calculated_outstanding > 0 || customerDetails?.credit_limit > 0" x-cloak>
                                        <div x-show="customerDetails?.credit_limit > 0">Limit: ₹<span x-text="Number(customerDetails.credit_limit).toFixed(2)"></span></div>
                                        <div x-show="customerDetails?.calculated_outstanding > 0" class="text-danger fw-bold">Out: ₹<span x-text="Number(customerDetails.calculated_outstanding).toFixed(2)"></span></div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <div class="text-success fw-medium" x-show="recentOrders?.length > 0" x-cloak>
                                            <i class="bi bi-bag-check me-1"></i><span x-text="recentOrders.length"></span> Past Orders
                                        </div>
                                        <div class="text-warning-emphasis fw-medium" x-show="customerDetails?.total_complaints > 0" x-cloak>
                                            <i class="bi bi-exclamation-circle me-1"></i><span x-text="customerDetails.total_complaints"></span> Complaints
                                        </div>
                                    </div>
                                    
                                    <div class="mt-1 d-flex gap-1 flex-wrap" x-show="customerDetails?.land_area || (customerDetails?.crops && customerDetails.crops.length > 0)" x-cloak>
                                        <span class="badge text-bg-success-subtle text-success-emphasis border border-success border-opacity-25" x-show="customerDetails?.land_area" x-cloak>
                                            Land: <span x-text="customerDetails.land_area"></span> <span x-text="customerDetails.land_unit"></span>
                                        </span>
                                        <template x-for="crop in (customerDetails?.crops || [])" :key="crop">
                                            <span class="badge text-bg-secondary-subtle text-secondary-emphasis" x-text="crop"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded h-100 border shadow-sm">
                                <h6 class="fw-bold text-body-secondary mb-2" style="font-size:11px; text-transform:uppercase; letter-spacing:1px;"><i class="bi bi-geo-alt me-1"></i> Delivery To</h6>
                                <template x-if="shippingAddressId">
                                    <div x-data="{ get addr() { return addresses.find(a => String(a.id) === String(shippingAddressId)) || {} } }">
                                        <div class="small fw-bold mb-1" x-text="addr.address_line_1"></div>
                                        <div class="small text-body-secondary mb-1" x-show="addr.address_line_2" x-text="addr.address_line_2"></div>
                                        <div class="small text-body-secondary mb-1" x-show="addr.village || addr.village_name" x-text="[(addr.village?.village_name || addr.village_name) ? 'Vill: '+(addr.village?.village_name || addr.village_name) : null, (addr.village?.post_so_name || addr.post_office) ? 'PO: '+(addr.village?.post_so_name || addr.post_office) : null, (addr.village?.taluka_name || addr.taluka) ? 'Ta: '+(addr.village?.taluka_name || addr.taluka) : null, (addr.village?.district_name || addr.district) ? 'Dist: '+(addr.village?.district_name || addr.district) : null].filter(Boolean).join(', ')"></div>
                                        <div class="small text-body-secondary" x-text="[addr.city, addr.state + ' - ' + addr.pincode].filter(Boolean).join(', ')"></div>
                                    </div>
                                </template>

                                <hr class="my-2 border-secondary opacity-25">
                                <h6 class="fw-bold text-body-secondary mb-2 mt-2" style="font-size:11px; text-transform:uppercase; letter-spacing:1px;"><i class="bi bi-receipt me-1"></i> Billing To</h6>
                                <div class="small text-body-secondary mb-1" x-show="sameAsShipping">Same as Delivery Address</div>
                                <template x-if="!sameAsShipping && billingAddressId">
                                    <div x-data="{ get addr() { return addresses.find(a => String(a.id) === String(billingAddressId)) || {} } }">
                                        <div class="small fw-bold mb-1" x-text="addr.address_line_1"></div>
                                        <div class="small text-body-secondary mb-1" x-show="addr.address_line_2" x-text="addr.address_line_2"></div>
                                        <div class="small text-body-secondary mb-1" x-show="addr.village || addr.village_name" x-text="[(addr.village?.village_name || addr.village_name) ? 'Vill: '+(addr.village?.village_name || addr.village_name) : null, (addr.village?.post_so_name || addr.post_office) ? 'PO: '+(addr.village?.post_so_name || addr.post_office) : null, (addr.village?.taluka_name || addr.taluka) ? 'Ta: '+(addr.village?.taluka_name || addr.taluka) : null, (addr.village?.district_name || addr.district) ? 'Dist: '+(addr.village?.district_name || addr.district) : null].filter(Boolean).join(', ')"></div>
                                        <div class="small text-body-secondary" x-text="[addr.city, addr.state + ' - ' + addr.pincode].filter(Boolean).join(', ')"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <h6 class="fw-bold text-body-secondary mb-3" style="font-size:11px; text-transform:uppercase; letter-spacing:1px;"><i class="bi bi-cart me-1"></i> Order Items</h6>
                        <div class="table-responsive border rounded shadow-sm" style="max-height: 250px; overflow-y: auto;">
                            <table class="table table-sm table-borderless table-striped mb-0 text-center align-middle" style="font-size:12px;">
                                <thead class="order-themed-table-head border-bottom position-sticky top-0 z-1">
                                    <tr>
                                        <th class="text-start ps-3 py-2">Item</th>
                                        <th class="py-2">Qty</th>
                                        <th class="py-2">Price</th>
                                        <th class="text-end pe-3 py-2">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(item, idx) in cart" :key="item.id + '_' + (item.is_gift ? item.gift_source : 'paid')">
                                        <tr>
                                            <td class="text-start ps-3 py-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded border shadow-sm overflow-hidden flex-shrink-0 bg-body-secondary" style="width: 32px; height: 32px;">
                                                        <img :src="item.image_url || '/assets/images/product-placeholder.svg'" class="w-100 h-100 object-fit-contain" x-on:error="$el.src='/assets/images/product-placeholder.svg'" :alt="item.name">
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-body" x-text="item.name"></div>
                                                        <div class="text-body-secondary d-flex align-items-center gap-1 mt-1" style="font-size:10px;">
                                                            <span x-text="item.sku"></span>
                                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-1 py-0" style="font-size:9px;" x-show="item.taxRate > 0" x-text="'GST ' + item.taxRate + '%'"></span>
                                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-1 py-0" style="font-size:9px;" x-show="item.discountValue > 0" x-text="item.discountType === 'percent' ? item.discountValue+'% OFF' : '₹'+item.discountValue+' OFF'"></span>
                                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-1 py-0" style="font-size:9px;" x-show="item.is_gift">FREE GIFT</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-2 fw-bold" x-text="item.quantity"></td>
                                            <td class="py-2">
                                                <span x-show="!item.is_gift" x-text="'₹ ' + Number(item.price).toFixed(2)"></span>
                                                <span x-show="item.is_gift" class="text-success fw-bold">₹ 0.00</span>
                                            </td>
                                            <td class="text-end pe-3 py-2 fw-bold">
                                                <span x-show="!item.is_gift" x-text="'₹ ' + Number(lineTotal(item)).toFixed(2)"></span>
                                                <span x-show="item.is_gift" class="text-success">₹ 0.00</span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded h-100 border shadow-sm">
                                <h6 class="fw-bold text-body-secondary mb-2" style="font-size:11px; text-transform:uppercase; letter-spacing:1px;"><i class="bi bi-info-circle me-1"></i> Order Info</h6>
                                <div x-data="{ get wh() { return warehouses.find(w => w.id == warehouseId) || {} } }">
                                    <div class="fw-bold fs-6 mb-1" x-text="wh.name"></div>
                                    <div class="small text-body-secondary mb-1" x-show="wh.company_name"><i class="bi bi-building me-1 text-primary"></i><span x-text="wh.company_name"></span></div>
                                    <div class="small text-body-secondary mb-1" x-show="wh.phone"><i class="bi bi-telephone me-1 text-primary"></i><span x-text="wh.phone"></span></div>
                                    <div class="small text-body-secondary mb-1" x-show="wh.email"><i class="bi bi-envelope me-1 text-primary"></i><span x-text="wh.email"></span></div>
                                    
                                    <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                                        <div class="small fw-bold mb-1"><i class="bi bi-geo-alt me-1 text-primary"></i> Warehouse Address</div>
                                        <div class="small text-body-secondary" x-text="wh.address_line_1"></div>
                                        <div class="small text-body-secondary" x-show="wh.address_line_2" x-text="wh.address_line_2"></div>
                                        <div class="small text-body-secondary" x-show="wh.village_name || wh.post_office || wh.taluka || wh.district" x-text="[wh.village_name ? 'Vill: '+wh.village_name : null, wh.post_office ? 'PO: '+wh.post_office : null, wh.taluka ? 'Ta: '+wh.taluka : null, wh.district ? 'Dist: '+wh.district : null].filter(Boolean).join(', ')"></div>
                                        <div class="small text-body-secondary" x-text="[wh.city, wh.state + (wh.pincode ? ' - ' + wh.pincode : '')].filter(Boolean).join(', ')"></div>
                                    </div>
                                </div>
                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                                    <div class="d-flex justify-content-between mb-1 small"><span class="text-body-secondary">Type:</span> <span class="fw-bold text-capitalize" x-text="(orderStatus === 'future_order' ? 'Future Order' : 'Immediate').replace('_', ' ')"></span></div>
                                    <template x-if="orderStatus === 'future_order' && futureOrderDate">
                                        <div class="d-flex justify-content-between mb-1 small"><span class="text-body-secondary">Scheduled Date:</span> <span class="fw-bold text-primary" x-text="new Date(futureOrderDate).toLocaleDateString('en-IN')"></span></div>
                                    </template>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mt-3 mt-md-0">
                            <div class="p-3 bg-primary bg-opacity-10 border border-primary border-opacity-25 rounded h-100 shadow-sm">
                                <h6 class="fw-bold text-primary mb-3" style="font-size:11px; text-transform:uppercase; letter-spacing:1px;"><i class="bi bi-receipt me-1"></i> Summary</h6>
                                <div class="d-flex justify-content-between mb-1 small"><span class="text-body-secondary">Subtotal:</span> <span class="fw-bold" x-text="'₹ ' + Number(serverQuote?.subtotal ?? subtotal).toFixed(2)"></span></div>
                                
                                <div class="d-flex justify-content-between mb-1 small text-success" x-show="(serverQuote?.bogo_discount ?? bogoDiscount) > 0" x-cloak>
                                    <div>
                                        <span>BOGO Savings:</span>
                                        <div style="font-size: 9px; opacity: 0.8;" x-text="appliedBogoOfferNames"></div>
                                    </div>
                                    <span class="fw-bold" x-text="'- ₹ ' + Number(serverQuote?.bogo_discount ?? bogoDiscount).toFixed(2)"></span>
                                </div>

                                <div class="d-flex justify-content-between mb-1 small text-success" x-show="(serverQuote?.order_discount_amount ?? orderOfferDiscountAmount) > 0" x-cloak>
                                    <div>
                                        <span>Order Discount:</span>
                                        <div style="font-size: 9px; opacity: 0.8;" x-text="bestOrderOffer ? bestOrderOffer.name + ' (Offer ID: ' + bestOrderOffer.id + ')' : ''"></div>
                                    </div>
                                    <span class="fw-bold" x-text="'- ₹ ' + Number(serverQuote?.order_discount_amount ?? orderOfferDiscountAmount).toFixed(2)"></span>
                                </div>

                                <div class="d-flex justify-content-between mb-1 small text-success" x-show="couponApplied && appliedCouponObj && appliedCouponObj.type !== 'free_shipping' && appliedCouponObj.type !== 'free_product'" x-cloak>
                                    <div>
                                        <span>Coupon Savings:</span>
                                        <div style="font-size: 9px; opacity: 0.8;" x-text="couponDisplayLabel"></div>
                                    </div>
                                    <span class="fw-bold" x-text="'- ₹ ' + Number(serverQuote?.coupon_discount ?? couponDiscount).toFixed(2)"></span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-1 small text-success" x-show="couponApplied && appliedCouponObj && appliedCouponObj.type === 'free_product'" x-cloak>
                                    <div>
                                        <span>Coupon (Free Gift):</span>
                                        <div style="font-size: 9px; opacity: 0.8;" x-text="couponDisplayLabel"></div>
                                    </div>
                                    <span class="fw-bold">Applied</span>
                                </div>

                                <div class="d-flex justify-content-between mb-1 small">
                                    <span class="text-body-secondary">Tax Amount (GST):</span> 
                                    <span class="fw-bold" x-text="'₹ ' + Number(serverQuote?.tax_amount ?? taxAmount).toFixed(2)"></span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-1 small text-success" x-show="couponApplied && appliedCouponObj && appliedCouponObj.type === 'free_shipping'" x-cloak>
                                    <div>
                                        <span>Shipping:</span>
                                        <div style="font-size: 9px; opacity: 0.8;" x-text="couponDisplayLabel"></div>
                                    </div>
                                    <span class="fw-bold">Free</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1 small" x-show="(!couponApplied || !appliedCouponObj || appliedCouponObj.type !== 'free_shipping') && shippingFee > 0" x-cloak>
                                    <span class="text-body-secondary">Shipping:</span> <span class="fw-bold" x-text="'₹ ' + Number(shippingFee).toFixed(2)"></span>
                                </div>

                                <div class="d-flex justify-content-between mb-1 small text-info" x-show="(serverQuote?.cashback_earned ?? cashbackEarned) > 0" x-cloak>
                                    <div>
                                        <span class="text-info">Cashback Earned:</span>
                                        <div style="font-size: 9px; opacity: 0.8;" x-text="cashbackSources"></div>
                                    </div>
                                    <span class="fw-bold" x-text="'+ ₹ ' + Number(serverQuote?.cashback_earned ?? cashbackEarned).toFixed(2)"></span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-1 small" x-show="serverQuote && serverQuote.rounding_adjustment" x-cloak>
                                    <span>Rounding:</span><span x-text="'₹ ' + Number(serverQuote?.rounding_adjustment || 0).toFixed(2)"></span>
                                </div>
                                <div class="d-flex justify-content-between mt-2 pt-2 border-top border-primary border-opacity-25 fs-5">
                                    <div>
                                        <span class="fw-bold text-primary d-block">Grand Total:</span>
                                        <div class="text-body-secondary mt-1" style="font-size: 11px;" x-show="totalWeight > 0">
                                            <span>Est. Weight: <span class="fw-bold" :class="totalWeight > 35000 ? 'text-danger' : ''" x-text="(totalWeight / 1000).toFixed(2) + ' kg'"></span></span>
                                        </div>
                                    </div>
                                    <span class="fw-bold text-primary" x-text="'₹ ' + Number(serverQuote?.grand_total ?? grandTotal).toFixed(2)"></span>
                                </div>
                                <template x-if="serverQuote ? serverQuote.wallet_amount_used > 0 : (useWalletBalance && customerDetails && Number(customerDetails.wallet_balance) > 0)">
                                    <div class="mt-2 pt-2 border-top border-primary border-opacity-25">
                                        <div class="d-flex justify-content-between mb-1 small text-success">
                                            <span>Wallet Applied:</span>
                                            <span class="fw-bold" x-text="'- ₹ ' + (serverQuote?.wallet_amount_used ?? Math.min(Number(grandTotal), Number(customerDetails.wallet_balance))).toFixed(2)"></span>
                                        </div>
                                        <div class="d-flex justify-content-between fs-5 mt-1">
                                            <span class="fw-bold text-primary d-block">Net Payable:</span>
                                            <span class="fw-bold text-primary" x-text="'₹ ' + (serverQuote?.payable ?? Math.max(0, Number(grandTotal) - Number(customerDetails.wallet_balance))).toFixed(2)"></span>
                                        </div>
                                        <div class="small text-body-secondary mt-1" x-show="serverQuote ? serverQuote.wallet_balance_after > 0 : (Number(grandTotal) - Number(customerDetails.wallet_balance)) < 0">
                                            * Remaining wallet: ₹ <span x-text="(serverQuote?.wallet_balance_after ?? Math.abs(Number(grandTotal) - Number(customerDetails.wallet_balance))).toFixed(2)"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer bg-body-tertiary border-top-0 pt-3 pb-3">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-bold shadow-sm" data-bs-dismiss="modal">Go Back</button>
                    <button type="button" @click.prevent="confirmPlaceOrder()" :disabled="placing"
                        class="btn btn-primary px-4 fw-bold shadow-sm text-uppercase d-flex align-items-center" style="letter-spacing:1px;">
                        <span x-show="placing" class="spinner-border spinner-border-sm me-2"></span>
                        <i x-show="!placing" class="bi bi-check-circle-fill me-2 fs-5"></i>
                        <span x-text="editingOrderId ? 'Confirm Update' : (orderStatus === 'future_order' ? 'Confirm Future Order' : 'Confirm Order')"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>


    <!-- ═══════════════════════ Cancel Order Modal ═══════════════════════════ -->
    <div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" id="cancelOrderModalLabel">
                        <i class="bi bi-x-circle me-2 text-danger"></i>Cancel Order <span class="text-danger" x-text="cancelModalOrder?.orderNumber"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="alert alert-danger bg-danger bg-opacity-10 border-danger border-opacity-25 shadow-sm rounded-3">
                        <div class="d-flex align-items-center mb-1">
                            <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger"></i>
                            <h6 class="fw-bold text-danger mb-0">Warning</h6>
                        </div>
                        <div class="small ms-4 ps-1 text-danger-emphasis">
                            Are you sure you want to cancel this order? This action will release inventory.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason for Cancellation <span class="text-danger">*</span></label>
                        <select class="form-select" x-model="cancelReason">
                            <option value="" disabled selected>Select a reason...</option>
                            @foreach($cancelReasons ?? [] as $reason)
                                <option value="{{ $reason->reason }}">{{ $reason->reason }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Internal Notes (Optional)</label>
                        <textarea class="form-control" rows="2" x-model="cancelNotes" placeholder="Any additional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-danger" @click="submitCancelOrder()">Confirm Cancel</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Delete Address Confirmation Modal -->
    <div class="modal fade" id="deleteAddressModal" tabindex="-1" aria-labelledby="deleteAddressModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-body p-4 text-center">
                    <div class="text-danger mb-3">
                        <i class="bi bi-exclamation-triangle-fill" style="font-size: 3rem;"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Delete Address?</h5>
                    <p class="small text-muted mb-4">Are you sure you want to delete this address? This action cannot be undone.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger rounded-pill px-4" @click="executeDeleteAddress()">Delete</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
        
<!-- ═══════════════════════ Order Details Modal ═══════════════════════════ -->
<div class="modal fade order-detail-modal" id="orderDetailModal" aria-labelledby="orderDetailModalLabel" aria-hidden="true" style="z-index: 1070;">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0 rounded-4" x-show="selectedOrder">
            <template x-if="selectedOrder">
                <div class="d-flex flex-column h-100 bg-body rounded-4 overflow-hidden">
                    
                    <!-- Header with Gradient and Status -->
                    <div class="modal-header border-bottom-0 pb-4 pt-4 px-4 px-lg-5 bg-body-tertiary">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between w-100 gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-body-secondary text-primary p-3 rounded-circle shadow-sm d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                    <i class="bi bi-receipt fs-3"></i>
                                </div>
                                <div>
                                    <h4 class="modal-title fw-bolder mb-1" id="orderDetailModalLabel" style="letter-spacing: -0.5px;">
                                        Order <span class="text-primary cursor-pointer d-inline-flex align-items-center gap-1" title="Click to copy" x-data="{ copied: false }" @click="copyText(selectedOrder.orderNumber).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="selectedOrder.orderNumber"></span><i class="bi opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 0.6em;"></i></span>
                                    </h4>
                                    <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                                        <p class="text-muted small mb-0 d-flex align-items-center gap-2">
                                            <i class="bi bi-calendar3"></i> <span x-text="selectedOrder.orderDate ? new Date(selectedOrder.orderDate).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' }) : 'N/A'"></span>
                                        </p>
                                        <template x-if="selectedOrder.warehouse">
                                            <span class="badge text-bg-secondary-subtle text-secondary-emphasis" title="Fulfillment Warehouse">
                                                <i class="bi bi-building me-1"></i><span x-text="selectedOrder.warehouse.name"></span>
                                            </span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge rounded-pill px-4 py-2 fs-6 shadow-sm" 
                                      :class="`bg-${getStatusTheme(selectedOrder.status)}-subtle text-${getStatusTheme(selectedOrder.status)}-emphasis border border-${getStatusTheme(selectedOrder.status)}-subtle`">
                                    <i class="bi bi-circle-fill me-2" style="font-size: 0.5rem; vertical-align: middle;"></i>
                                    <span x-text="selectedOrder.statusLabel"></span>
                                </span>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                        </div>
                    </div>

                    <div class="modal-body p-0" style="overflow-y: auto;">
                        <div class="row g-0" style="min-height: 100%;">
                            
                            <!-- Left Column: Details & Items -->
                            <div class="col-lg-8 p-4 p-lg-5 bg-body-tertiary">
                                <!-- Quick Stats Row -->
                                <div class="row g-3 mb-4">
                                    <div class="col-sm-4">
                                        <div class="card h-100 border-start border-4 border-warning shadow-sm rounded-4">
                                            <div class="card-body p-3 d-flex align-items-center gap-3">
                                                <div class="text-bg-primary-subtle text-primary-emphasis p-2 rounded-3"><i class="bi bi-credit-card fs-5"></i></div>
                                                <div>
                                                    <p class="small text-muted mb-0 fw-semibold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Payment</p>
                                                    <p class="fw-bold mb-0 text-body-emphasis" x-text="selectedOrder.paymentMethod || 'N/A'"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="card h-100 border-start border-4 border-info shadow-sm rounded-4">
                                            <div class="card-body p-3 d-flex align-items-center gap-3">
                                                <div class="text-bg-success-subtle text-success-emphasis p-2 rounded-3"><i class="bi bi-tag fs-5"></i></div>
                                                <div>
                                                    <p class="small text-muted mb-0 fw-semibold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Order Type</p>
                                                    <p class="fw-bold mb-0 text-body-emphasis text-capitalize" x-text="selectedOrder.type || 'Sale'"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="card h-100 border-start border-4 border-danger shadow-sm rounded-4">
                                            <div class="card-body p-3 d-flex align-items-center gap-3">
                                                <div class="text-bg-info-subtle text-info-emphasis p-2 rounded-3"><i class="bi bi-person-badge fs-5"></i></div>
                                                <div>
                                                    <p class="small text-muted mb-0 fw-semibold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Created By</p>
                                                    <p class="fw-bold mb-0 text-body-emphasis" x-text="selectedOrder.createdBy.name"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Customer Info -->
                                <div class="card border-start border-4 border-secondary shadow-sm rounded-4 mb-4">
                                    <div class="card-header bg-body border-bottom-0 pt-4 pb-0 px-4">
                                        <h6 class="fw-bold mb-0 text-body-emphasis d-flex align-items-center gap-2">
                                            <i class="bi bi-person-hearts text-danger fs-5"></i> Customer & Fulfillment
                                        </h6>
                                    </div>
                                    <div class="card-body p-4">
                                        <div class="row g-4">
                                            <div class="col-md-6 border-end-md">
                                                <div class="d-flex align-items-start gap-3 mb-3">
                                                    <img :src="selectedOrder.customer.avatar" class="rounded-circle shadow-sm" width="48" height="48" alt="Customer">
                                                    <div>
                                                        <h6 class="fw-bold mb-1" x-text="selectedOrder.customer.name"></h6>
                                                        <p class="text-muted small mb-1 d-flex align-items-center gap-1"><i class="bi bi-envelope"></i> <span class="cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="copyText(selectedOrder.customer.email).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="selectedOrder.customer.email"></span><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></span></p>
                                                        <p class="text-muted small mb-1 d-flex align-items-center gap-1"><i class="bi bi-telephone"></i> <span class="cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="copyText(selectedOrder.customer.phone).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="selectedOrder.customer.phone || 'N/A'"></span><template x-if="selectedOrder.customer.phone"><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></template></span></p>
                                                        <template x-if="selectedOrder.customer.secondaryPhone">
                                                            <p class="text-muted small mb-1 d-flex align-items-center gap-1"><i class="bi bi-telephone-plus"></i> <span class="cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="copyText(selectedOrder.customer.secondaryPhone).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="selectedOrder.customer.secondaryPhone"></span><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></span></p>
                                                        </template>
                                                        <template x-if="selectedOrder.customer.relativeName">
                                                            <p class="text-muted small mb-1 d-flex align-items-center gap-1"><i class="bi bi-people"></i> <span x-text="selectedOrder.customer.relativeName"></span> <span x-show="selectedOrder.customer.relativePhone" class="cursor-pointer ms-1" title="Click to copy phone" x-data="{ copied: false }" @click="copyText(selectedOrder.customer.relativePhone).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="`(${selectedOrder.customer.relativePhone})`"></span><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></span></p>
                                                        </template>
                                                        <template x-if="selectedOrder.customer.company">
                                                            <p class="text-muted small mb-1 d-flex align-items-center gap-1"><i class="bi bi-building"></i> <span class="cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="copyText(selectedOrder.customer.company).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="selectedOrder.customer.company"></span><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></span></p>
                                                        </template>
                                                        <template x-if="selectedOrder.customer.pan">
                                                            <p class="text-muted small mb-1 d-flex align-items-center gap-1"><i class="bi bi-card-text"></i> PAN: <span class="cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="copyText(selectedOrder.customer.pan).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="selectedOrder.customer.pan"></span><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></span></p>
                                                        </template>
                                                        <template x-if="selectedOrder.customer.gstin">
                                                            <p class="text-muted small mb-0 d-flex align-items-center gap-1"><i class="bi bi-receipt"></i> GSTIN: <span class="cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="copyText(selectedOrder.customer.gstin).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })"><span x-text="selectedOrder.customer.gstin"></span><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i></span></p>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <p class="fw-bold small text-muted text-uppercase mb-1" style="font-size: 0.7rem;">Shipping Address</p>
                                                    <p class="small mb-0 text-body-emphasis cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="if(selectedOrder.shippingAddress) { copyText(selectedOrder.shippingAddress.formatted).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } }) }"><span x-text="selectedOrder.shippingAddress ? selectedOrder.shippingAddress.formatted : 'N/A'"></span><template x-if="selectedOrder.shippingAddress"><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 0.9em;"></i></template></p>
                                                </div>
                                                <div>
                                                    <p class="fw-bold small text-muted text-uppercase mb-1" style="font-size: 0.7rem;">Billing Address</p>
                                                    <p class="small mb-0 text-body-emphasis cursor-pointer" title="Click to copy" x-data="{ copied: false }" @click="if(selectedOrder.billingAddress) { copyText(selectedOrder.billingAddress.formatted).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } }) }"><span x-text="selectedOrder.billingAddress ? selectedOrder.billingAddress.formatted : 'N/A'"></span><template x-if="selectedOrder.billingAddress"><i class="bi ms-1 opacity-50" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'" style="font-size: 0.9em;"></i></template></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Order Items Table -->
                                <div class="card border-start border-4 border-primary shadow-sm rounded-4 mb-4 overflow-hidden">
                                    <div class="card-header bg-body border-bottom pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                                        <h6 class="fw-bold mb-0 text-body-emphasis d-flex align-items-center gap-2">
                                            <i class="bi bi-box-seam text-primary fs-5"></i> Order Items
                                        </h6>
                                        <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill px-3" x-text="`${selectedOrder.itemCount} Items`"></span>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-borderless table-hover align-middle mb-0 text-nowrap">
                                            <thead class="bg-body-tertiary">
                                                <tr>
                                                    <th class="fw-semibold text-muted small py-3 ps-4">Product Details</th>
                                                    <th class="fw-semibold text-muted small py-3 text-end">Price</th>
                                                    <th class="fw-semibold text-muted small py-3 text-center">Qty</th>
                                                    <th class="fw-semibold text-muted small py-3 text-end">Discount</th>
                                                    <th class="fw-semibold text-muted small py-3 text-end">Tax</th>
                                                    <th class="fw-semibold text-muted small py-3 text-end pe-4">Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="(item, idx) in selectedOrder.items" :key="idx">
                                                    <tr class="border-bottom">
                                                        <td class="ps-4 py-3">
                                                            <div class="d-flex align-items-center gap-3">
                                                                <img :src="item.image || '/assets/images/product-placeholder.svg'"
                                                                     class="rounded-3 shadow-sm object-fit-contain bg-body-secondary"
                                                                     width="48"
                                                                     height="48"
                                                                     :alt="item.name"
                                                                     x-on:error="$el.src='/assets/images/product-placeholder.svg'">
                                                                <div>
                                                                    <p class="fw-bold text-body-emphasis mb-0" x-text="item.name"></p>
                                                                    <p class="text-muted small mb-0 font-monospace" style="font-size: 0.75rem;" x-text="item.sku || 'No SKU'"></p>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="text-end py-3">
                                                            <span class="text-body-emphasis fw-medium" x-text="`₹ ${parseFloat(item.price || 0).toFixed(2)}`"></span>
                                                        </td>
                                                        <td class="text-center py-3">
                                                            <span class="badge bg-secondary bg-opacity-10 text-body-emphasis px-2 py-1 rounded-3" x-text="item.quantity || 0"></span>
                                                        </td>
                                                        <td class="text-end py-3 small">
                                                            <div class="text-success fw-medium mb-1" x-show="parseFloat(item.discount || 0) > 0" x-text="`-₹ ${parseFloat(item.discount || 0).toFixed(2)}`"></div>
                                                            <template x-if="parseFloat(item.discount || 0) > 0 && item.discountBadgeLabel">
                                                                <div class="badge bg-success bg-opacity-10 border border-success border-opacity-25 text-success d-inline-flex align-items-center gap-1 px-2 py-1 rounded-3 mt-1">
                                                                    <i class="bi bi-tag-fill"></i>
                                                                    <span class="fw-bold" style="font-size: 11px;" x-text="item.discountBadgeLabel"></span>
                                                                </div>
                                                            </template>
                                                            <div class="text-muted" x-show="!item.discount || parseFloat(item.discount) == 0">—</div>
                                                        </td>
                                                        <td class="text-end py-3 small">
                                                            <div class="text-muted fw-medium" x-text="`+₹ ${parseFloat(item.tax || 0).toFixed(2)}`"></div>
                                                            <div class="text-muted opacity-75" style="font-size: 0.7rem;" x-show="parseFloat(item.taxRate || 0) > 0" x-text="`(${parseFloat(item.taxRate).toFixed(0)}%)`"></div>
                                                        </td>
                                                        <td class="text-end pe-4 py-3">
                                                            <span class="fw-bold text-primary" x-text="`₹ ${((parseFloat(item.price || 0) * parseFloat(item.quantity || 0)) - parseFloat(item.discount || 0) + parseFloat(item.tax || 0)).toFixed(2)}`"></span>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Financial Summary -->
                                <div class="card border-start border-4 border-success shadow-sm rounded-4">
                                    <div class="card-body p-4 bg-body rounded-4">
                                        <div class="row justify-content-end">
                                            <div class="col-md-6 col-lg-5">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-muted fw-medium">Subtotal</span>
                                                    <span class="text-body-emphasis fw-bold" x-text="`₹ ${formatCurrency(selectedOrder.subtotal)}`"></span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <div>
                                                        <span class="text-muted fw-medium">Discount</span>
                                                        <span x-show="selectedOrder.couponCode" class="badge bg-success ms-2 rounded-pill" x-text="selectedOrder.couponCode"></span>
                                                        <span x-show="selectedOrder.couponId" class="badge text-bg-secondary-subtle text-secondary-emphasis ms-1 rounded-pill" x-text="'Coupon ID: ' + selectedOrder.couponId"></span>
                                                        <span x-show="selectedOrder.appliedOfferName" class="text-muted d-block" style="font-size: 10px;" x-text="selectedOrder.appliedOfferName + (selectedOrder.appliedOfferId ? ' (Offer ID: ' + selectedOrder.appliedOfferId + ')' : '')"></span>
                                                    </div>
                                                    <span class="text-success fw-bold" x-text="`-₹ ${formatCurrency(selectedOrder.discountTotal)}`"></span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-3 border-bottom pb-3">
                                                    <span class="text-muted fw-medium">Tax</span>
                                                    <span class="text-body-emphasis fw-bold" x-text="`₹ ${formatCurrency(selectedOrder.taxTotal)}`"></span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <span class="text-body-emphasis fw-bolder fs-5 d-block">Grand Total</span>
                                                        <span class="text-muted d-block mt-1" style="font-size: 11px;" x-show="selectedOrder && selectedOrder.items" x-data="{
                                                            get totalW() {
                                                                if (!selectedOrder || !selectedOrder.items) return 0;
                                                                return selectedOrder.items.reduce((acc, item) => {
                                                                    let w = (item.product && item.product.weight_g) ? parseFloat(item.product.weight_g) : 500;
                                                                    return acc + (w * item.quantity);
                                                                }, 0);
                                                            }
                                                        }">
                                                            Est. Weight: <span class="fw-bold" :class="totalW > 35000 ? 'text-danger' : ''" x-text="(totalW / 1000).toFixed(2) + ' kg'"></span>
                                                        </span>
                                                    </div>
                                                    <span class="text-primary fw-bolder fs-4" x-text="`₹ ${formatCurrency(selectedOrder.total)}`"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right Column: Warehouse / Logistics / Timeline -->
                            <div class="col-lg-4 p-4 p-lg-5 border-start bg-body" style="height: fit-content; align-self: flex-start;">
                                
                                <!-- Logistics / Warehouse -->
                                <div class="card border-start border-4 border-warning shadow-sm rounded-4 mb-4">
                                    <div class="card-header bg-body border-bottom-0 pt-4 pb-2 px-4">
                                        <h6 class="fw-bold mb-0 text-body-emphasis d-flex align-items-center gap-2">
                                            <i class="bi bi-building text-secondary fs-5"></i> Fulfillment Center
                                        </h6>
                                    </div>
                                    <div class="card-body p-4 pt-2">
                                        <div class="p-3 bg-body-tertiary rounded-4 border">
                                            <p class="mb-1 fw-bold text-body-emphasis" x-text="selectedOrder.warehouse ? selectedOrder.warehouse.name : 'Unassigned'"></p>
                                            <p class="small text-muted mb-2 lh-sm" x-text="selectedOrder.warehouse ? selectedOrder.warehouse.address : 'N/A'"></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-secondary bg-opacity-10 text-body-emphasis rounded-pill fw-medium px-2 py-1"><i class="bi bi-telephone-fill me-1"></i> <span x-text="selectedOrder.warehouse ? selectedOrder.warehouse.phone : 'N/A'"></span></span>
                                                <template x-if="selectedOrder.warehouse && selectedOrder.warehouse.gstin && selectedOrder.warehouse.gstin !== 'N/A'">
                                                    <span class="badge text-bg-info-subtle text-info-emphasis rounded-pill fw-medium px-2 py-1"><i class="bi bi-receipt me-1"></i> <span x-text="selectedOrder.warehouse.gstin"></span></span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Shipment Tracking -->
                                <template x-if="selectedOrder.shipment">
                                    <div class="card border-start border-4 border-info shadow-sm rounded-4 mb-4 bg-primary bg-opacity-10 border border-primary border-opacity-25">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-3 text-primary d-flex align-items-center gap-2">
                                                <i class="bi bi-truck fs-5"></i> Shipping Details
                                            </h6>
                                            <template x-if="selectedOrder.shipment">
                                                <div class="bg-body p-3 rounded-4 shadow-sm mb-3">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <p class="small text-muted mb-0 text-uppercase fw-semibold" style="font-size: 0.65rem;">Tracking Number</p>
                                                        @can('orders.ship')
                                                        
                                                        @endcan
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <p class="fw-bold text-body-emphasis font-monospace mb-0 fs-6" x-text="selectedOrder.shipment.trackingNo"></p>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 me-auto ms-2"
                                                                x-data="{ copied: false }"
                                                                :disabled="!selectedOrder.shipment.trackingNo || selectedOrder.shipment.trackingNo === 'N/A'"
                                                                title="Copy tracking number" aria-label="Copy tracking number"
                                                                @click.stop="copyText(selectedOrder.shipment.trackingNo).then((success) => { if (success) { copied = true; setTimeout(() => copied = false, 2000); } })">
                                                            <i class="bi" :class="copied ? 'bi-check-lg text-success' : 'bi-copy'"></i>
                                                            <span class="ms-1" x-text="copied ? 'Copied' : 'Copy'"></span>
                                                        </button>
                                                        <span class="badge text-bg-info-subtle text-info-emphasis border-opacity-25 rounded-pill" x-text="selectedOrder.shipment.carrier"></span>
                                                    </div>
                                                </div>
                                            </template>

                                            <template x-if="selectedOrder.assignedService">
                                                <div class="bg-body p-3 rounded-4 shadow-sm mb-3">
                                                    <p class="small text-muted mb-2 text-uppercase fw-semibold" style="font-size: 0.65rem;">Assigned Service</p>
                                                    <div class="border rounded-3 p-3">
                                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                                            <div>
                                                                <p class="fw-bold text-body-emphasis mb-1" x-text="selectedOrder.assignedService.name"></p>
                                                                <p class="small text-muted mb-0" x-show="selectedOrder.assignedService.code" x-text="`Code: ${selectedOrder.assignedService.code}`"></p>
                                                                <p class="small text-secondary mb-0 mt-1" x-show="selectedOrder.assignedService.description" x-text="selectedOrder.assignedService.description"></p>
                                                            </div>
                                                            <span class="badge text-bg-primary-subtle text-primary-emphasis rounded-pill" x-text="`Priority ${selectedOrder.assignedService.priority}`"></span>
                                                        </div>
                                                        <div class="mt-2 pt-2 border-top" x-show="selectedOrder.assignedService.providers.length">
                                                            <p class="small text-muted mb-1">Mapped service providers</p>
                                                            <template x-for="provider in selectedOrder.assignedService.providers" :key="`${selectedOrder.assignedService.name}-${provider.name}-${provider.phone}`">
                                                                <div class="small d-flex align-items-center justify-content-between mb-1" :class="String(selectedOrder.shipment.serviceProviderId) === String(provider.id) ? 'text-primary fw-bold' : 'text-body-emphasis'">
                                                                    <div>
                                                                        <i class="bi bi-person-fill me-1"></i><span x-text="provider.name"></span>
                                                                        <template x-if="provider.phone"><span class="text-muted ms-2 fw-normal"><i class="bi bi-telephone-fill me-1"></i><span x-text="provider.phone"></span></span></template>
                                                                    </div>
                                                                    <template x-if="String(selectedOrder.shipment.serviceProviderId) === String(provider.id)">
                                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill" style="font-size: 0.6rem;"><i class="bi bi-check-circle-fill me-1"></i>Assigned</span>
                                                                    </template>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                            
                                            <template x-if="selectedOrder.shipment.events && selectedOrder.shipment.events.length">
                                                <div class="position-relative ms-2 ps-3 border-start border-primary border-opacity-25 border-2">
                                                    <template x-for="(event, i) in selectedOrder.shipment.events" :key="event.id">
                                                        <div class="position-relative mb-3">
                                                            <div class="position-absolute bg-primary rounded-circle" style="width: 10px; height: 10px; left: -22px; top: 5px;"></div>
                                                            <p class="fw-bold text-body-emphasis mb-0 small" x-text="event.status"></p>
                                                            <p class="text-muted mb-0" style="font-size: 0.75rem;" x-text="formatDateTime(event.created_at)"></p>
                                                            <p class="text-secondary small mt-1 lh-sm" x-text="event.description || event.remark"></p>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <!-- Invoice Details -->
                                <template x-if="selectedOrder.invoice">
                                    <div class="card border-start border-4 border-danger shadow-sm rounded-4 mb-4 bg-secondary bg-opacity-10 border border-secondary border-opacity-25">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-3 text-secondary d-flex align-items-center gap-2">
                                                <i class="bi bi-receipt fs-5"></i> Invoice Details
                                            </h6>
                                            <div class="bg-body p-3 rounded-4 shadow-sm">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="small text-muted">Invoice No:</span>
                                                    <span class="fw-bold text-body-emphasis" x-text="selectedOrder.invoice.number"></span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="small text-muted">Date:</span>
                                                    <span class="fw-medium small" x-text="formatDate(selectedOrder.invoice.date)"></span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="small text-muted">Status:</span>
                                                    <span class="badge bg-secondary" x-text="selectedOrder.invoice.status"></span>
                                                </div>
                                                <hr class="my-2">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="small text-muted">Paid:</span>
                                                    <span class="text-success fw-bold" x-text="`₹ ${selectedOrder.invoice.paid.toFixed(2)}`"></span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="small text-muted">Due:</span>
                                                    <span class="text-danger fw-bold" x-text="`₹ ${selectedOrder.invoice.due.toFixed(2)}`"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Payments Tracking -->
                                <template x-if="selectedOrder.payments && selectedOrder.payments.length > 0">
                                    <div class="card border-start border-4 border-secondary shadow-sm rounded-4 mb-4 bg-success bg-opacity-10 border border-success border-opacity-25">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-3 text-success d-flex align-items-center gap-2">
                                                <i class="bi bi-cash-stack fs-5"></i> Payments
                                            </h6>
                                            <div class="position-relative ms-2 ps-3 border-start border-success border-opacity-25 border-2">
                                                <template x-for="(payment, i) in selectedOrder.payments" :key="payment.id">
                                                    <div class="position-relative mb-3">
                                                        <div class="position-absolute bg-success rounded-circle" style="width: 10px; height: 10px; left: -22px; top: 5px;"></div>
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <p class="fw-bold text-body-emphasis mb-0 small" x-text="`₹ ${payment.amount}`"></p>
                                                                <p class="text-muted mb-0" style="font-size: 0.75rem;" x-text="formatDateTime(payment.date)"></p>
                                                                <p class="text-secondary small mt-1 lh-sm mb-0">
                                                                    <span x-text="payment.method"></span>
                                                                    <span x-show="payment.transactionId && payment.transactionId !== 'N/A'" x-text="` | Txn: ${payment.transactionId}`"></span>
                                                                </p>
                                                            </div>
                                                            <span class="badge" 
                                                                  :class="{
                                                                    'bg-success': payment.status === 'completed',
                                                                    'bg-warning': payment.status === 'pending' || payment.status === 'authorized',
                                                                    'bg-danger': payment.status === 'failed' || payment.status === 'refunded'
                                                                  }"
                                                                  x-text="payment.statusLabel"></span>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Returns Tracking -->
                                <template x-if="selectedOrder.original && (selectedOrder.original.order_returns && selectedOrder.original.order_returns.length > 0 || selectedOrder.original.orderReturns && selectedOrder.original.orderReturns.length > 0)">
                                    <div class="card border-start border-4 border-primary shadow-sm rounded-4 mb-4 bg-danger bg-opacity-10 border border-danger border-opacity-25">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-3 text-danger d-flex align-items-center gap-2">
                                                <i class="bi bi-arrow-return-left fs-5"></i> Returns & Refunds
                                            </h6>
                                            <div class="position-relative ms-2 ps-3 border-start border-danger border-opacity-25 border-2">
                                                <template x-for="(ret, i) in (selectedOrder.original.order_returns || selectedOrder.original.orderReturns)" :key="ret.id || i">
                                                    <div class="position-relative mb-3">
                                                        <div class="position-absolute bg-danger rounded-circle" style="width: 10px; height: 10px; left: -22px; top: 5px;"></div>
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <p class="fw-bold text-body-emphasis mb-0 small" x-text="ret.return_no || 'Return'"></p>
                                                                <p class="text-muted mb-0" style="font-size: 0.75rem;" x-text="formatDateTime(ret.created_at)"></p>
                                                                <p class="text-secondary small mt-1 lh-sm mb-0">Reason: <span x-text="ret.reason || 'N/A'"></span></p>
                                                                <p class="text-danger small fw-medium mt-1 mb-0" x-show="ret.refund_amount > 0">Refund: ₹ <span x-text="ret.refund_amount"></span></p>
                                                            </div>
                                                            <span class="badge bg-danger" x-text="ret.status"></span>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Order Status Timeline -->
                                <template x-if="selectedOrder.original && selectedOrder.original.status_logs && selectedOrder.original.status_logs.length > 0">
                                    <div class="card border-start border-4 border-success shadow-sm rounded-4 mb-4 bg-secondary bg-opacity-10 border border-secondary border-opacity-25">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-3 text-secondary d-flex align-items-center gap-2">
                                                <i class="bi bi-clock-history fs-5"></i> Order Status Timeline
                                            </h6>
                                            <div class="position-relative ms-2 ps-3 border-start border-secondary border-opacity-25 border-2">
                                                <template x-for="log in selectedOrder.original.status_logs" :key="log.id">
                                                    <div class="position-relative mb-3">
                                                        <div class="position-absolute bg-secondary rounded-circle" style="width: 10px; height: 10px; left: -22px; top: 5px;"></div>
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <div>
                                                                <p class="fw-bold text-body-emphasis mb-0 small text-capitalize" x-text="log.status.replace(/_/g, ' ')"></p>
                                                                <p class="text-muted mb-0" style="font-size: 0.75rem;" x-text="formatDateTime(log.created_at)"></p>
                                                                <p class="text-secondary small mt-1 lh-sm mb-0" x-show="log.notes" x-text="log.notes"></p>
                                                                <p class="text-secondary opacity-75" style="font-size: 0.7rem; margin-top: 2px;" x-show="log.user">
                                                                    <i class="bi bi-person me-1"></i><span x-text="log.user.name || (log.user.first_name + ' ' + (log.user.last_name || ''))"></span>
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-body-tertiary">
                        @can('complaints.create')
                        <button type="button" x-show="['dispatched', 'delivered', 'returned', 'return_requested', 'delivery_attempted'].includes(selectedOrder.original.status || selectedOrder.original.lifecycle_status)" @click="$dispatch('open-complaint-modal', { order_no: selectedOrder.original.order_no || selectedOrder.original.order_number || '', customer_id: selectedOrder.original.party_id || '' }); bootstrap.Modal.getInstance(document.getElementById('orderDetailModal')).hide()" class="btn btn-outline-warning rounded-pill px-4 fw-bold">
                            <i class="bi bi-headset me-1"></i> Raise Complaint
                            <span x-show="selectedOrder.original.complaints_count > 0" x-cloak class="badge bg-warning text-dark border border-warning border-opacity-75 ms-1" x-text="selectedOrder.original.complaints_count"></span>
                        </button>
                        @endcan
                        @can('orders.edit')
                        <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold" @click="editOrder(selectedOrder.original.id); bootstrap.Modal.getInstance(document.getElementById('orderDetailModal')).hide()" x-show="!['delivered', 'cancelled', 'returned', 'return_requested', 'dispatched', 'delivery_attempted'].includes(selectedOrder.original.status || selectedOrder.original.lifecycle_status)">
                            <i class="bi bi-pencil-square me-1"></i> Edit Order
                        </button>
                        @endcan
                        @can('orders.cancel')
                        <button type="button" class="btn btn-outline-danger rounded-pill px-4 fw-bold" @click="cancelOrder(selectedOrder.original.id, selectedOrder.original.order_no || selectedOrder.original.order_number); bootstrap.Modal.getInstance(document.getElementById('orderDetailModal')).hide()" x-show="!['delivered', 'cancelled', 'returned', 'return_requested', 'dispatched', 'delivery_attempted'].includes(selectedOrder.original.status || selectedOrder.original.lifecycle_status)">
                            <i class="bi bi-x-circle me-1"></i> Cancel Order
                        </button>
                        @endcan

                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<!-- Wallet History Modal -->
<div x-show="showWalletModal" style="display: none; z-index: 1060;" class="position-fixed inset-0" x-cloak>
    <div class="modal d-block align-items-center justify-content-center" tabindex="-1" style="background: rgba(0,0,0,0.5); z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable" @click.away="showWalletModal = false">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header bg-success bg-opacity-10 border-bottom-0 pb-3">
                    <h5 class="modal-title fw-bold text-success"><i class="bi bi-wallet2 me-2"></i>Wallet History</h5>
                    <button type="button" class="btn-close" @click="showWalletModal = false"></button>
                </div>
                <div class="modal-body p-4 pt-0" style="max-height: 70vh; overflow-y: auto;">
                    <template x-if="!customerDetails?.wallet_transactions || customerDetails.wallet_transactions.length === 0">
                        <div class="text-center p-4 text-secondary">
                            <i class="bi bi-inbox fs-2 mb-2"></i>
                            <p>No wallet transactions found.</p>
                        </div>
                    </template>
                    <template x-if="customerDetails?.wallet_transactions?.length > 0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="order-themed-table-head sticky-top">
                                    <tr>
                                        <th>Date</th>
                                        <th>Description</th>
                                        <th>Type</th>
                                        <th>Bal. Before</th>
                                        <th>Amount</th>
                                        <th>Bal. After</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="tx in customerDetails.wallet_transactions" :key="tx.id">
                                        <tr>
                                            <td style="font-size: 11px;" x-text="new Date(tx.created_at).toLocaleString('en-IN', { day: '2-digit', month: 'short', year:'numeric', hour: '2-digit', minute:'2-digit', hour12: true })"></td>
                                            <td style="font-size: 11px;">
                                                <span x-text="tx.description"></span>
                                                <div class="text-secondary opacity-75" style="font-size: 9px;" x-show="tx.reference_type" x-text="(tx.reference_type || '').replace(/_/g, ' ').toUpperCase() + (tx.reference_id ? ' #' + tx.reference_id : '')"></div>
                                            </td>
                                            <td>
                                                <span class="badge" style="font-size: 9px;" :class="tx.type === 'credit' ? 'bg-success' : 'bg-danger'" x-text="tx.type.toUpperCase()"></span>
                                            </td>
                                            <td class="text-secondary" style="font-size: 11px;">₹<span x-text="Number(tx.balance_before || 0).toFixed(2)"></span></td>
                                            <td class="fw-bold" style="font-size: 11px;" :class="tx.type === 'credit' ? 'text-success' : 'text-danger'">
                                                <span x-text="tx.type === 'credit' ? '+' : '-'"></span>₹<span x-text="Number(tx.amount).toFixed(2)"></span>
                                            </td>
                                            <td class="fw-medium text-primary" style="font-size: 11px;">₹<span x-text="Number(tx.balance_after || 0).toFixed(2)"></span></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
    </div>

<style>
    html[data-bs-theme="dark"] .order-create-page img[src$="/product-placeholder.svg"] {
        filter: invert(1) hue-rotate(180deg);
    }

    .order-create-page .order-themed-table-head {
        --bs-table-bg: var(--bs-tertiary-bg);
        --bs-table-color: var(--bs-emphasis-color);
        --bs-table-border-color: var(--bs-border-color);
        color: var(--bs-emphasis-color);
    }

    .nearby-product-row {
        display: grid !important;
        grid-template-columns: auto 48px minmax(0, 1fr) auto;
        align-items: center;
        gap: .75rem;
    }

    .nearby-product-rank,
    .nearby-product-image,
    .nearby-product-details,
    .nearby-product-metrics {
        min-width: 0;
    }

    .customer-workspace-header {
        align-items: flex-start !important;
        gap: 1rem;
    }

    .customer-workspace-header > div:first-child {
        flex: 1 1 720px;
        min-width: 0;
    }

    .customer-workspace-overview {
        align-items: flex-start !important;
        gap: 1rem !important;
    }

    .customer-workspace-overview > div,
    .customer-workspace-stat-group {
        min-width: 0;
        max-width: 100%;
    }

    .customer-workspace-header-actions {
        flex: 0 0 auto;
        align-self: flex-start;
        flex-wrap: wrap;
    }

    .customer-address-section .btn {
        white-space: nowrap;
    }

    #customer-address-details > .row {
        align-items: stretch;
    }

    #customer-address-details > .row > [class*="col-"] {
        display: flex;
    }

    #customer-address-details > .row > [class*="col-"] > * {
        flex: 1 1 auto;
        min-width: 0;
    }

    /* Hide number input spin buttons */
    .no-spinners::-webkit-inner-spin-button,
    .no-spinners::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .no-spinners {
        -moz-appearance: textfield;
    }

    /* Product Details Modal — two-column layout */
    #productDetailsModal .modal-body > .row {
        display: flex;
        flex-wrap: nowrap;
        align-items: flex-start;
    }
    #productDetailsModal .modal-body > .row > .col-md-4 {
        min-width: 300px;
        max-width: 300px;
    }
    #productDetailsModal .modal-body > .row > .col-md-8 {
        flex: 1;
        min-width: 0;
    }

    @media (max-width: 767.98px) {
        .order-create-header {
            flex-wrap: wrap;
            gap: 1rem;
        }

        .order-create-header > div:first-child,
        .order-create-header-actions {
            width: 100%;
            min-width: 0;
        }

        .order-create-header-actions {
            flex-wrap: wrap;
            justify-content: flex-start;
        }

        .customer-workspace-header {
            flex-wrap: wrap;
            gap: 1rem;
        }

        .customer-workspace-header > div:first-child,
        .customer-workspace-header-actions {
            width: 100%;
            min-width: 0;
        }

        .customer-workspace-header-actions {
            justify-content: flex-start;
            flex-wrap: wrap;
        }

        .customer-workspace-overview {
            width: 100%;
        }

        .customer-workspace-stat-group {
            border-left: 0 !important;
            border-top: 1px solid var(--bs-border-color);
            padding: .75rem 0 0 !important;
            margin: 0 !important;
            width: 100%;
        }

        .customer-address-section > .d-flex {
            align-items: flex-start !important;
        }

        .customer-address-section > .d-flex > div:last-child {
            flex-wrap: wrap;
            justify-content: flex-start;
        }

        #productDetailsModal .modal-body > .row {
            flex-wrap: wrap;
        }

        #productDetailsModal .modal-body > .row > .col-md-4 {
            min-width: 0;
            max-width: 100%;
            width: 100%;
        }

        #productDetailsModal .modal-body > .row > .col-md-8 {
            flex: 0 0 100%;
            width: 100%;
        }
    }

    @media (max-width: 575.98px) {
        .nearby-product-row {
            grid-template-columns: auto 40px minmax(0, 1fr);
            gap: .5rem;
        }

        .nearby-product-image {
            width: 40px !important;
            height: 40px !important;
        }

        .nearby-product-metrics {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: baseline;
            gap: .5rem;
            text-align: left !important;
        }

        .nearby-product-metrics .small {
            text-align: right;
        }
    }
</style>

@if($customerPos ?? false)
@include('customers.partials.pos-styles')
@else
@include('orders.partials.create-ui-styles')
@endif

@push('scripts')
@php
    $offersArray = $activeOffers->map(fn($o) => [
        'id' => $o->id,
        'name' => $o->name,
        'type' => $o->type,
        'is_active' => (bool) $o->is_active,
        'discount_type' => $o->discount_type,
        'value' => (float)$o->value,
        'min_spend' => (float)$o->min_spend,
        'max_discount' => $o->max_discount ? (float)$o->max_discount : null,
        'product_id' => $o->product_id,
        'buy_qty' => (int)$o->buy_qty,
        'get_qty' => (int)$o->get_qty,
        'ends_at' => $o->ends_at,
        'priority' => (int)$o->priority,
        'cashback_percent' => (float)($o->cashback_percent ?? 0),
        'cashback_fixed' => (float)($o->cashback_fixed ?? 0),
        'product_name' => $o->product ? $o->product->name : 'Any Product',
        'applicable_categories' => $o->applicable_categories,
        'excluded_categories' => $o->excluded_categories,
        'applicable_products' => $o->applicable_products,
        'excluded_products' => $o->excluded_products,

    ])->values()->all();
@endphp
<script>
const createOrderSearchControllers = new WeakMap();

function createOrderApp(initialCustomer = null, initialOrder = null) {
    return {
        activeTab: 'customer',
        selectedOrder: null,
        showWalletModal: false,
        formatMoney(value) {
            const amount = Number.parseFloat(value ?? 0);
            return Number.isFinite(amount) ? amount : 0;
        },

        formatDate(value) {
            if (!value) return 'N/A';
            const date = new Date(value);
            return Number.isNaN(date.getTime()) ? 'N/A' : date.toLocaleDateString();
        },
getStatusTheme(status) {
      const themes = {
        future_order: 'secondary',
        pending: 'secondary',
        unfulfillable: 'danger',
        pending_confirmation: 'warning',
        confirmed: 'info',
        processing: 'primary',
        ready_to_ship: 'dark',
        dispatched: 'info',
        delivery_attempted: 'danger',
        delivered: 'success',
        cancelled: 'danger',
        return_requested: 'warning',
        returned: 'danger'
      };
      return themes[status] || 'secondary';
    },
mapOrder(o) {
      const formatAddress = (orderObj, prefix) => {
        const addressObj = prefix === 'shipping' ? orderObj.shipping_address : (prefix === 'billing' ? orderObj.billing_address : null);
        
        if (addressObj) {
            const villageName = addressObj.village ? addressObj.village.village_name : addressObj.village_name;
            const taluka = addressObj.village ? addressObj.village.taluka_name : addressObj.taluka;
            const district = addressObj.village ? addressObj.village.district_name : addressObj.district;
            const po = addressObj.village ? addressObj.village.post_so_name : addressObj.post_office;

            const parts = [
              addressObj.address_line_1,
              addressObj.address_line_2,
              villageName ? `Vill: ${villageName}` : null,
              taluka ? `Ta: ${taluka}` : null,
              district ? `Dist: ${district}` : null,
              po ? `PO: ${po}` : null,
              addressObj.city,
              addressObj.state,
              addressObj.pincode,
            ].filter(Boolean);

            return {
              id: addressObj.id,
              label: addressObj.label || '',
              line1: addressObj.address_line_1 || '',
              line2: addressObj.address_line_2 || '',
              city: addressObj.city || '',
              state: addressObj.state || '',
              pincode: addressObj.pincode || '',
              country: 'India',
              village: {
                name: villageName || '',
                taluka: taluka || '',
                district: district || '',
                state: addressObj.state || '',
                postOffice: po || '',
              },
              formatted: parts.join(', ') || 'N/A',
              raw: addressObj,
            };
        }

        // Fallback to old flat structure if relation is missing
        if (!orderObj || !orderObj[`${prefix}_address_id`]) return null;

        const parts = [
          orderObj[`${prefix}_address_line_1`],
          orderObj[`${prefix}_address_line_2`],
          orderObj[`${prefix}_village_name`] ? `Vill: ${orderObj[`${prefix}_village_name`]}` : null,
          orderObj[`${prefix}_taluka`] ? `Ta: ${orderObj[`${prefix}_taluka`]}` : null,
          orderObj[`${prefix}_district`] ? `Dist: ${orderObj[`${prefix}_district`]}` : null,
          orderObj[`${prefix}_post_office`] ? `PO: ${orderObj[`${prefix}_post_office`]}` : null,
          orderObj[`${prefix}_city`],
          orderObj[`${prefix}_state`],
          orderObj[`${prefix}_pincode`],
        ].filter(Boolean);

        return {
          id: orderObj[`${prefix}_address_id`],
          label: '',
          line1: orderObj[`${prefix}_address_line_1`] || '',
          line2: orderObj[`${prefix}_address_line_2`] || '',
          city: orderObj[`${prefix}_city`] || '',
          state: orderObj[`${prefix}_state`] || '',
          pincode: orderObj[`${prefix}_pincode`] || '',
          country: 'India',
          village: orderObj[`${prefix}_village_name`] ? {
            name: orderObj[`${prefix}_village_name`] || '',
            taluka: orderObj[`${prefix}_taluka`] || '',
            district: orderObj[`${prefix}_district`] || '',
            state: orderObj[`${prefix}_state`] || '',
            postOffice: orderObj[`${prefix}_post_office`] || '',
          } : null,
          formatted: parts.join(', ') || 'N/A',
          raw: orderObj,
        };
      };

      const formatMoney = (value) => {
        const amount = Number.parseFloat(value ?? 0);
        return Number.isFinite(amount) ? amount : 0;
      };

      const shipment = Array.isArray(o.shipments) && o.shipments.length ? o.shipments[0] : null;
      const shipmentEvents = shipment && Array.isArray(shipment.events)
        ? shipment.events.map(event => ({
            ...event,
            status: event.status || event.event_name || '',
            created_at: event.created_at || event.occurred_at || null,
          }))
        : [];
      const availableServices = (o.shipping_address?.village?.services || [])
        .filter(service => {
          const pivot = service.pivot || {};
          return service.is_active && (pivot.is_available === true || pivot.is_available === 1 || pivot.is_available === '1');
        })
        .sort((a, b) => {
          const priorityA = Number.isFinite(Number(a.pivot?.priority)) ? Number(a.pivot.priority) : 0;
          const priorityB = Number.isFinite(Number(b.pivot?.priority)) ? Number(b.pivot.priority) : 0;
          return priorityA - priorityB || String(a.name).localeCompare(String(b.name));
        })
        .map(service => ({
          name: service.name || 'N/A',
          code: service.code || '',
          description: service.description || '',
          priority: Number.isFinite(Number(service.pivot?.priority)) ? Number(service.pivot.priority) : 0,
          providers: (service.providers || []).map(provider => ({
            id: provider.id,
            name: provider.name || 'N/A',
            phone: provider.phone || '',
          })),
        }));
      const availableCarrierOptions = availableServices.map(service => ({
        name: service.name,
        priority: service.priority,
      }));
      const assignedService = shipment
        ? availableServices.find(service =>
          service.name.trim().toLowerCase() === String(shipment.carrier_name || '').trim().toLowerCase()
        ) || null
        : null;
      const invoice = o.invoice || null;
      const invoicePayments = invoice && Array.isArray(invoice.payments) ? invoice.payments : [];
      const paidAmount = invoicePayments
        .filter(payment => payment.status === 'completed')
        .reduce((sum, payment) => sum + formatMoney(payment.amount || 0), 0);
      const netAmount = formatMoney(invoice ? (invoice.net_amount ?? 0) : 0);
      const payments = Array.isArray(o.payments) ? o.payments : [];
      const latestPaymentWithMethod = [...payments, ...invoicePayments]
        .filter(payment => String(payment.payment_method || '').trim())
        .sort((a, b) => new Date(b.payment_date || 0) - new Date(a.payment_date || 0))[0] || null;
      const formattedPaymentMethod = latestPaymentWithMethod
        ? latestPaymentWithMethod.payment_method.toUpperCase().replace(/_/g, ' ')
        : (invoice ? 'PENDING PAYMENT' : 'NOT RECORDED');

      return {
        id: o.id,
        partyId: o.party_id || null,
        warehouseId: o.warehouse_id || null,
        shippingAddressId: o.shipping_address_id || null,
        billingAddressId: o.billing_address_id || null,
        orderNumber: o.order_no,
        type: o.type || 'sale',
        orderDate: o.order_date,
        rawStatus: o.status,
        status: o.lifecycle_status || o.status,
        scheduledConfirmDate: o.scheduled_confirmation_date,
        confirmAttempts: o.confirmation_attempts || 0,
        statusLabel: o.status_label || (o.lifecycle_status || o.status || '').charAt(0).toUpperCase() + (o.lifecycle_status || o.status || '').slice(1).replace(/_/g, ' '),
        customer: {
          name: o.party ? [o.party.firstname, o.party.middlename, o.party.lastname].map((part) => String(part ?? '').trim()).filter(Boolean).join(' ') || 'N/A' : 'N/A',
          email: o.party ? o.party.email : 'N/A',
          avatar: o.party && o.party.avatar ? o.party.avatar : '/assets/images/default_avatar.jpeg',
          phone: o.party ? o.party.phone : '',
          secondaryPhone: o.party ? o.party.alternatemobile : '',
          relativeName: o.party ? (o.party.relative_name || o.party.relative_name) : '',
          relativePhone: o.party ? o.party.relative_phone : '',
          company: o.party ? o.party.company_name : '',
          pan: o.party ? o.party.pan_no : '',
          gstin: o.party ? o.party.gst_no : ''
        },
        warehouse: o.warehouse ? {
          name: o.warehouse.name || o.warehouse.company_name || 'N/A',
          phone: o.warehouse.phone || 'N/A',
          gstin: o.warehouse.gstin || 'N/A',
          address: [
            o.warehouse.address_line_1,
            o.warehouse.address_line_2,
            o.warehouse.city,
            o.warehouse.state,
            o.warehouse.pincode,
          ].filter(Boolean).join(', ') || 'N/A',
        } : null,
        shippingAddress: formatAddress(o, 'shipping'),
        availableCarrierOptions,
        assignedService,
        billingAddress: formatAddress(o, 'billing'),
        invoice: invoice ? {
          number: invoice.invoice_no || 'N/A',
          date: invoice.invoice_date || null,
          status: invoice.status || 'N/A',
          total: formatMoney(invoice.total_amount ?? invoice.total_amount),
          tax: formatMoney(invoice.tax_amount ?? 0),
          net: netAmount,
          paid: paidAmount,
          due: Math.max(0, netAmount - paidAmount),
          paymentCount: invoicePayments.length,
        } : null,
        shipment: shipment ? {
          no: shipment.shipment_no || 'N/A',
          carrier: shipment.carrier_name || 'N/A',
          trackingNo: shipment.tracking_no || 'N/A',
          status: shipment.status || 'N/A',
          serviceProviderId: shipment.service_provider_id || null,
          shippedAt: shipment.shipped_at || null,
          deliveredAt: shipment.delivered_at || null,
          delivery_attempts: shipment.delivery_attempts || 0,
          next_followup_date: shipment.next_followup_date || null,
          reschedule_reason: shipment.reschedule_reason || null,
          events: shipmentEvents,
        } : null,
        orderReturn: (o.order_returns && o.order_returns.length) ? {
          reason: o.order_returns[o.order_returns.length - 1].reason || 'N/A',
          notes: o.order_returns[o.order_returns.length - 1].notes || '',
        } : (o.orderReturns && o.orderReturns.length ? {
          reason: o.orderReturns[o.orderReturns.length - 1].reason || 'N/A',
          notes: o.orderReturns[o.orderReturns.length - 1].notes || '',
        } : null),
        payments: payments.map(payment => ({
          id: payment.id,
          no: payment.payment_no || 'N/A',
          amount: formatMoney(payment.amount || 0),
          method: payment.payment_method || 'N/A',
          status: payment.status || 'N/A',
          statusLabel: payment.status || 'N/A',
          date: payment.payment_date || null,
          transactionId: payment.transaction_id || 'N/A',
        })),
        items: (o.items || []).map(item => {
          const qty = formatMoney(item.quantity) || 1;
          const uPrice = formatMoney(item.unit_price);
          const discAmt = formatMoney(item.discount_amount);
          const type = item.product ? (item.product.default_discount_type || 'percent') : 'percent';
          const baseAmount = uPrice * qty;
          const val = item.product && formatMoney(item.product.default_discount) > 0
            ? formatMoney(item.product.default_discount)
            : (discAmt > 0 
                ? (['flat', 'fixed', 'amount'].includes(type.toLowerCase()) 
                    ? (qty > 0 ? discAmt / qty : 0) 
                    : (baseAmount > 0 ? (discAmt / baseAmount) * 100 : 0)) 
                : 0);

          const isFlat = ['flat', 'fixed', 'amount'].includes(type.toLowerCase());
          const displayVal = Number.isFinite(val) ? val : 0;
          const formattedVal = displayVal % 1 === 0 ? displayVal.toFixed(0) : displayVal.toFixed(2);
          const badgeLabel = displayVal > 0 ? (isFlat ? `₹ ${formattedVal} off` : `${formattedVal}% off`) : '';

          return {
            product_id: item.product_id || (item.product ? item.product.id : null),
            name: item.product ? item.product.name : 'Unknown Product',
            sku: item.product ? item.product.sku || '' : '',
            image: item.product?.image_url || (item.product?.image_path ? `/storage/${String(item.product.image_path).replace(/^\/+/, '')}` : null),
            quantity: item.quantity,
            price: item.unit_price,
            discount: discAmt,
            discountType: type,
            discountValue: displayVal,
            discountBadgeLabel: badgeLabel,
            tax: item.tax_amount || 0,
            taxRate: item.tax_rate || 0,
            net: item.total_amount || 0,
            isOutOfStock: item.is_out_of_stock || false,
            availableStock: item.available_stock || 0
          };
        }),
        itemCount: o.items_count || (o.items ? o.items.length : 0),
        total: formatMoney(o.net_amount),
        subtotal: (o.items || []).reduce((sum, item) => sum + (formatMoney(item.unit_price) * formatMoney(item.quantity)), 0),
        taxTotal: formatMoney(o.tax_amount),
        discountTotal: Math.max(0, (o.items || []).reduce((sum, item) => sum + (formatMoney(item.unit_price) * formatMoney(item.quantity)), 0) + formatMoney(o.tax_amount) - formatMoney(o.net_amount)),
        paymentMethod: formattedPaymentMethod,
        couponCode: o.coupon_code || '',
        couponId: o.coupon?.id || null,
        appliedOfferId: o.selected_offer?.id || o.applied_offer?.id || o.selected_offer_id || o.applied_offer_id || null,
        appliedOfferName: o.selected_offer?.name || o.applied_offer?.name || '',
        isDraft: o.status === 'future_order',
        futureOrderDate: o.future_order_date || null,
        createdBy: {
          name: o.creator ? (o.creator.name || [o.creator.first_name, o.creator.last_name].filter(Boolean).join(' ')).trim() : 'N/A',
          email: o.creator ? (o.creator.email || '') : '',
          avatar: o.creator && (o.creator.avatar || o.creator.photo) ? (o.creator.avatar || o.creator.photo) : '/assets/images/default_avatar.jpeg',
        },
        updatedBy: o.updater ? `${o.updater.name || ''}`.trim() : 'N/A',
        isUnfulfillable: o.is_unfulfillable || false,
        original: o
      };
    },

    formatCurrency(value) {
      const amount = Number.parseFloat(value ?? 0);
      return Number.isFinite(amount) ? amount.toFixed(2) : '0.00';
    },

    formatDateTime(value) {
      if (!value) return 'N/A';
      const date = new Date(value);
      return Number.isNaN(date.getTime()) ? 'N/A' : date.toLocaleString();
    },
        async viewOrder(orderId) {
            const order = this.historyOrders.find(o => String(o.id) === String(orderId)) || this.futureOrders.find(o => String(o.id) === String(orderId));
            if (!order) return;

            this.selectedOrder = this.mapOrder(order);
            const modalEl = document.getElementById('orderDetailModal');
            if (modalEl) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }

            try {
                const response = await fetch(`/admin/orders/${encodeURIComponent(orderId)}?_t=${Date.now()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await response.json();
                if (!response.ok || !data.order) {
                    throw new Error(data.error || data.message || 'Unable to load complete order details.');
                }

                // Ignore a late response if the user has opened a different order.
                if (String(this.selectedOrder?.id) === String(orderId)) {
                    this.selectedOrder = this.mapOrder(data.order);
                }
            } catch (error) {
                if (String(this.selectedOrder?.id) === String(orderId)) {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'error', message: error.message || 'Unable to load complete order details.' },
                    }));
                }
            }
        },

        viewMode: 'table',
        showCustomerWorkspace: false,
        showCustomerAddresses: true,
        isCartSidebarOpen: false, useWalletBalance: false,
        partyId: initialCustomer?.id || new URLSearchParams(window.location.search).get('customer_id') || '', defaultWarehouseId: '{{ $warehouses->where("is_default", true)->first()->id ?? ($warehouses->first()->id ?? "") }}', warehouseId: '{{ $warehouses->where("is_default", true)->first()->id ?? ($warehouses->first()->id ?? "") }}', previousWarehouseId: '{{ $warehouses->where("is_default", true)->first()->id ?? ($warehouses->first()->id ?? "") }}', shippingAddressId: '', billingAddressId: '', sameAsShipping: true, orderType: 'sale', shippingFee: 0,
        orderDate: (() => { const d = new Date(); const o = d.getTimezoneOffset() * 60000; return new Date(d - o).toISOString().slice(0, 19).replace('T', ' '); })(),
        orderStatus: 'pending', futureOrderDate: '',
        editingOrderId: null,
        editingOrderNo: null,
        addresses: [],
        recentOrders: [],
        nearbySellingInsights: { location: null, location_level: null, customer_count: 0, customers: [], products: [] },
        nearbySellingInsightsLoading: false,
        nearbySellingInsightsError: '',
        nearbySellingInsightsRequestId: 0,
        showNearbySellingInsights: false,
        nearbyInsightsPeriodDays: '30',
        nearbyInsightsScope: 'auto',
        nearbySellingInsightsAbortController: null,
        products: [], productQuery: '', stockFilter: 'in-stock', categoryFilter: '', perPage: 10,
        searching: false, productPage: 1, productLastPage: 1, productTotal: 0, productFrom: 0, productTo: 0,
        cart: [], couponCode: '', couponApplied: false, appliedCouponObj: null, originalCouponCode: '', appliedOfferId: null,
        offerSelectionTouched: false,
        placing: false, formErrors: [], serverQuote: null, quoting: false, _couponRequestId: 0,
        warehouses: @json($warehouses->map(fn($w) => $w->toArray())),
        activeOffers: @json($offersArray),
        activeCoupons: @json($activeCoupons),
        couponInputTemp: '',

        selectedProductForModal: null,
        productModalOffers: [],
        productModalLoading: false,
        productModalTab: 'overview',

        sanitizeCustomerData(data) {
            if (!data || typeof data !== 'object') return data;
            let cleaned = Array.isArray(data) ? [] : {};
            for (let key in data) {
                if (typeof data[key] === 'string' && data[key].trim().toLowerCase() === 'null') {
                    cleaned[key] = null;
                } else if (typeof data[key] === 'object' && data[key] !== null) {
                    cleaned[key] = this.sanitizeCustomerData(data[key]);
                } else {
                    cleaned[key] = data[key];
                }
            }
            return cleaned;
        },

        customerDetails: null, // Will be set in init()
        
        get computedTags() {
            let result = [];
            if (!this.customerDetails) return result;
            
            // 1. Manual Tags (From DB)
            if (this.customerDetails.tags && Object.keys(this.customerDetails.tags).length > 0) {
                Object.values(this.customerDetails.tags).forEach(t => {
                    const name = typeof t === 'object' ? (t.name || t.title || JSON.stringify(t)) : t;
                    if (name) {
                        result.push({
                            name: name,
                            icon: 'bi-tag',
                            color: 'bg-secondary text-white',
                            tooltip: 'Manually assigned tag'
                        });
                    }
                });
            }
            

            // 2. Computed Analytics Tags
            const wallet = Number(this.customerDetails.wallet_balance || 0);
            const orders = this.customerDetails.orders || [];
            const validOrders = orders.filter(o => String(o.lifecycle_status || o.status).toLowerCase() !== 'future_order');
            const ordersCount = Math.max(this.customerDetails.orders_count || 0, validOrders.length);
            
            const deliveredOrders = orders.filter(o => o.lifecycle_status === 'delivered');
            const deliveredRev = deliveredOrders.reduce((sum, o) => sum + Number(o.net_amount), 0);
            const returnedOrders = orders.filter(o => o.lifecycle_status === 'returned');
            const isBlacklisted = this.customerDetails.is_blacklisted;
            
            if (isBlacklisted) {
                result.push({ name: 'Blacklisted', icon: 'bi-slash-circle-fill', color: 'bg-dark text-white', tooltip: 'Customer is manually blacklisted' });
            }
            if (wallet > 0) {
                result.push({ name: 'Wallet Cash: ₹ ' + wallet.toLocaleString('en-IN', {minimumFractionDigits: 2}), icon: 'bi-wallet-fill', color: 'bg-success text-white', tooltip: 'Available Wallet Balance' });
            }
            
            // Order Tiers
            if (ordersCount === 0) {
                result.push({ name: 'New Customer', icon: 'bi-person-plus-fill', color: 'bg-primary text-white', tooltip: '0 completed orders' });
            } else if (ordersCount >= 1 && ordersCount <= 5) {
                result.push({ name: 'Silver', icon: 'bi-award', color: 'bg-secondary text-white', tooltip: '1 to 5 orders placed' });
            } else if (ordersCount >= 6 && ordersCount <= 9) {
                result.push({ name: 'Gold', icon: 'bi-award-fill', color: 'text-bg-warning text-dark', tooltip: '6 to 9 orders placed' });
            } else if (ordersCount >= 10) {
                result.push({ name: 'VIP', icon: 'bi-star-fill', color: 'bg-danger text-white', tooltip: '10+ orders placed' });
            }
            
            // Revenue & Risk
            if (deliveredRev >= 50000) {
                result.push({ name: 'High Spender', icon: 'bi-cash-stack', color: 'bg-info text-dark', tooltip: 'Over ₹50,000 in delivered revenue' });
            }
            if (ordersCount > 2 && returnedOrders.length > 0) {
                const returnRate = returnedOrders.length / ordersCount;
                if (returnRate >= 0.3) {
                    result.push({ name: 'High Return Risk', icon: 'bi-exclamation-octagon-fill', color: 'bg-danger text-white', tooltip: 'Returns exceed 30% of total orders' });
                }
            }
            
            // Remove duplicates by name
            return result.filter((v, i, a) => a.findIndex(t => t.name.toLowerCase() === v.name.toLowerCase()) === i);
        },
        bottomTab: 'history',
        
        expandedOrderId: null,
        
        isConfirmMode: new URLSearchParams(window.location.search).get('step') === 'confirm',
        confirmAction: 'now',
        scheduleReason: '',
        scheduledConfirmDate: '',
        confirmNotes: '',
        rescheduleReasons: @json($rescheduleReasons ?? []),
        originalOrder: window.__INITIAL_ORDER_TO_EDIT__ || null,
        
        isCallLoggedOrClosed: false,

        cancelModalOrder: null,
        cancelReason: '',
        cancelNotes: '',
        cancelReasons: @json($cancelReasons ?? []),
        
        clearCartCache() {
            localStorage.removeItem(`ecommerce_create_order_cart_${this.partyId}`);
            localStorage.removeItem(`ecommerce_create_order_cart_total_${this.partyId}`);
            this.cart = [];
            window.dispatchEvent(new CustomEvent('cart-updated'));
            window.dispatchEvent(new CustomEvent('cart-total-updated', { detail: 0 }));
        },

        async init() {
            this.customerDetails = this.sanitizeCustomerData(initialCustomer || window.__INITIAL_ORDER_CUSTOMER__ || null);
            
            // Push initial state to trap back button
            const trapBack = () => {
                if (window.history.state !== 'trap') {
                    window.history.pushState('trap', null, '');
                }
            };
            trapBack();
            
            // Re-arm the trap on first user interaction to bypass modern browser anti-hijack policies after a refresh
            document.addEventListener('click', trapBack, { once: true });
            document.addEventListener('keydown', trapBack, { once: true });

            window.addEventListener('popstate', (e) => {
                if (this.customerDetails && !this.isCallLoggedOrClosed) {
                    if (e.state !== 'trap') {
                        window.history.pushState('trap', null, '');
                        const blockedModal = window.bootstrap.Modal.getOrCreateInstance(document.getElementById('actionBlockedModal'));
                        blockedModal.show();
                        window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'danger', message: 'You must Log a Call before leaving this profile.' }}));
                    }
                }
            });


            // Actively block link clicks across the entire page (including header)
            document.addEventListener('click', (e) => {
                if (this.customerDetails && !this.isCallLoggedOrClosed) {
                    const link = e.target.closest('a');
                    if (link && link.href && !link.href.startsWith('javascript') && !link.getAttribute('href').startsWith('#') && link.target !== '_blank' && !link.hasAttribute('data-bypass')) {
                        e.preventDefault();
                        e.stopPropagation();
                        const blockedModal = new window.bootstrap.Modal(document.getElementById('actionBlockedModal'));
                        blockedModal.show();
                    }
                }
            }, true);
            
            this.searchProducts();
            if (this.customerDetails) {
                this.addresses = this.customerDetails.addresses || [];
                this.recentOrders = this.customerDetails.orders || [];
                if (this.addresses.length) {
                    this.shippingAddressId = this.addresses.find(a => a.is_default)?.id || this.addresses[0].id;
                    this.billingAddressId = this.shippingAddressId;
                }
            }
            if (this.partyId && !this.customerDetails) {
                await this.loadAddresses();
            }

            if (initialOrder) {
                this.applyOrderForEdit(initialOrder);
                // Reload products after restoring the order's warehouse.
                await this.searchProducts(true);
                localStorage.removeItem(`ecommerce_create_order_cart_${this.partyId}`);
                localStorage.removeItem(`ecommerce_create_order_cart_total_${this.partyId}`);
                this.isCartSidebarOpen = true;
            } else {
                // User requested fresh cart when opening new order
                this.clearCartCache();
            }

            this.$watch('cart', async (v) => {
                localStorage.setItem(`ecommerce_create_order_cart_${this.partyId}`, JSON.stringify(v));
                window.dispatchEvent(new CustomEvent('cart-updated'));
                if (v.length === 0) {
                    this.removeCoupon();
                    this.appliedOfferId = null;
                    this.offerSelectionTouched = false;
                    this.isCartSidebarOpen = false;
                } else {
                    if (this.couponApplied && !(this.editingOrderId && this.originalCouponCode && String(this.couponCode).toUpperCase() === String(this.originalCouponCode).toUpperCase())) {
                        this.applyCoupon();
                    }
                    this.syncOfferSelection();
                    this.reconcileSelectedBogoQuantities();
                }
                await this.evaluateFreeProducts();
            });

            this.syncOfferSelection();
            this.reconcileSelectedBogoQuantities();
            await this.evaluateFreeProducts();

            /*
            this.$watch('shippingAddressId', (newVal) => {
                if (newVal) {
                    const selectedAddress = this.addresses.find(a => String(a.id) === String(newVal));
                    if (selectedAddress && selectedAddress.state) {
                        const whSelect = document.querySelector('select[x-model="warehouseId"]');
                        if (whSelect) {
                            const options = Array.from(whSelect.options);
                            const matchingOption = options.find(opt => opt.getAttribute('data-state') === selectedAddress.state);
                            if (matchingOption) {
                                this.warehouseId = matchingOption.value;
                                setTimeout(() => { this.searchProducts(true); }, 50);
                            }
                        }
                    }
                }
            });
            */

            this.$watch('grandTotal', v => {
                localStorage.setItem(`ecommerce_create_order_cart_total_${this.partyId}`, v);
                window.dispatchEvent(new CustomEvent('cart-total-updated', { detail: v }));
            });
            localStorage.setItem(`ecommerce_create_order_cart_total_${this.partyId}`, this.grandTotal);

            // Listen for notify events (e.g. address saved, profile updated)
            window.addEventListener('notify', (e) => {
                const { type = 'success', message = '' } = e.detail || {};
                const container = document.getElementById('toast-container');
                if (!container || !message) return;
                const iconMap = {
                    success: 'bi-check-circle-fill',
                    error:   'bi-x-circle-fill',
                    danger:  'bi-x-circle-fill',
                    warning: 'bi-exclamation-triangle-fill',
                    info:    'bi-info-circle-fill',
                };
                const bsType = type === 'error' ? 'danger' : type;
                const id = 'toast-' + Date.now();
                const el = document.createElement('div');
                el.id = id;
                el.className = `toast align-items-center text-bg-${bsType} border-0 show mb-2`;
                el.setAttribute('role', 'alert');
                el.setAttribute('aria-live', 'assertive');
                el.setAttribute('aria-atomic', 'true');
                el.innerHTML = `<div class="d-flex">
                    <div class="toast-body fw-semibold d-flex align-items-center gap-2">
                        <i class="bi ${iconMap[type] || iconMap.info} flex-shrink-0"></i>
                        <span>${message}</span>
                    </div>
                    <button type="button" class="btn-close btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>`;
                container.appendChild(el);
                setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 400); }, 4000);
            });

            // Listen to cart changes from header dropdown or other components
            window.addEventListener('cart-updated', () => {
                const updated = localStorage.getItem(`ecommerce_create_order_cart_${this.partyId}`);
                if (updated) {
                    try {
                        const parsed = JSON.parse(updated);
                        if (JSON.stringify(this.cart) !== JSON.stringify(parsed)) {
                            this.cart = parsed;
                        }
                    } catch (e) {}
                } else if (this.cart.length > 0) {
                    this.cart = [];
                }
            });

            this.$watch('shippingAddressId', () => {
                if (this.showNearbySellingInsights) this.loadNearbySellingInsights();
            });
        },
        
        getAppliedItemOffers(order) {
            let names = [];
            if (!order || !order.items || !this.offersForCurrentOrder) return names;
            order.items.forEach(item => {
                if (Number(item.discount_amount || 0) > 0) {
                    let match = this.offersForCurrentOrder.find(o => o.type === 'bogo' && (
                        (o.applicable_products && (o.applicable_products.includes(item.product_id) || o.applicable_products.includes(String(item.product_id)))) ||
                        (o.applicable_categories && (o.applicable_categories.includes(item.product?.category_id) || o.applicable_categories.includes(String(item.product?.category_id))))
                    ));
                    if (match && !names.includes(match.name)) names.push(match.name);
                }
                if (Number(item.unit_price || 0) === 0 || Number(item.total_amount || 0) === 0) {
                    let match = this.offersForCurrentOrder.find(o => o.type === 'free_product' && Number(o.product_id) === Number(item.product_id));
                    if (match && !names.includes(match.name)) names.push(match.name);
                }
            });
            return names;
        },

        getSingleItemOffer(item) {
            if (!this.offersForCurrentOrder) return null;
            if (Number(item.discount_amount || 0) > 0) {
                let match = this.offersForCurrentOrder.find(o => o.type === 'bogo' && (
                    (o.applicable_products && (o.applicable_products.includes(item.product_id) || o.applicable_products.includes(String(item.product_id)))) ||
                    (o.applicable_categories && (o.applicable_categories.includes(item.product?.category_id) || o.applicable_categories.includes(String(item.product?.category_id))))
                ));
                if (match) return match.name;
            }
            if (Number(item.unit_price || 0) === 0 || Number(item.total_amount || 0) === 0) {
                let match = this.offersForCurrentOrder.find(o => o.type === 'free_product' && Number(o.product_id) === Number(item.product_id));
                if (match) return match.name;
            }
            return null;
        },

        get selectedBogoOffer() {
            return this.eligibleBogoOffers.find(o => String(o.id) === String(this.activeOfferId)) || null;
        },
        get selectedFreeProductOffer() {
            return this.eligibleFreeProductOffers.find(o => String(o.id) === String(this.activeOfferId)) || null;
        },

        getBogoMatch(productId) {
            const offer = this.selectedBogoOffer;
            if (!offer) return null;
            let apps = offer.applicable_products;
            if (typeof apps === 'string') { try { apps = JSON.parse(apps); } catch(e) { apps = null; } }
            let cats = offer.applicable_categories;
            if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
            const p = this.products.find(x => String(x.id) === String(productId)) || this.cart.find(x => String(x.id) === String(productId));
            const cid = p && p.category_id != null ? String(p.category_id) : null;
            if ((!apps || apps.length === 0) && (!cats || cats.length === 0)) return offer;
            if (apps && apps.length > 0 && (apps.includes(productId) || apps.includes(String(productId)))) return offer;
            if (cats && cats.length > 0 && cid && (cats.includes(cid) || cats.includes(String(cid)))) return offer;
            return null;
        },

        getProductPromotions(p) {
            let promos = [];
            this.offersForCurrentOrder.forEach(o => {
                let cashbackInfo = '';
                if (Number(o.cashback_percent) > 0 || Number(o.cashback_fixed) > 0) {
                    let parts = [];
                    if (Number(o.cashback_percent) > 0) parts.push(Number(o.cashback_percent) + '%');
                    if (Number(o.cashback_fixed) > 0) parts.push('₹' + Number(o.cashback_fixed));
                    cashbackInfo = ' + Cashback (' + parts.join(' & ') + ')';
                }

                if (o.type === 'bogo') {
                    let apps = o.applicable_products;
                    if (typeof apps === 'string') { try { apps = JSON.parse(apps); } catch(e) { apps = null; } }
                    let cats = o.applicable_categories;
                    if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
                    
                    let match = false;
                    if ((!apps || apps.length === 0) && (!cats || cats.length === 0)) match = true;
                    if (apps && apps.length > 0 && (apps.includes(p.id) || apps.includes(String(p.id)))) match = true;
                    if (cats && cats.length > 0 && (cats.includes(p.category_id) || cats.includes(String(p.category_id)))) match = true;
                    
                    if (match) {
                        let reward = o.product_name ? ` (${o.product_name})` : '';
                        promos.push({
                            title: o.name + (cashbackInfo ? ' 💰' : ''), 
                            icon: 'bi-gift-fill', 
                            color: 'info', 
                            tooltip: `Buy ${o.buy_qty} Get ${o.get_qty} Free${reward}${cashbackInfo}.<br>Min Spend: ₹${o.min_spend || 0}`
                        });
                    }
                }
                if (o.type === 'free_product') {
                    let apps = o.applicable_products;
                    if (typeof apps === 'string') { try { apps = JSON.parse(apps); } catch(e) { apps = null; } }
                    let cats = o.applicable_categories;
                    if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
                    
                    let match = false;
                    if ((!apps || apps.length === 0) && (!cats || cats.length === 0)) match = true;
                    if (apps && apps.length > 0 && (apps.includes(p.id) || apps.includes(String(p.id)))) match = true;
                    if (cats && cats.length > 0 && (cats.includes(p.category_id) || cats.includes(String(p.category_id)))) match = true;
                    
                    if (match) {
                        let reward = o.product_name && o.product_name !== 'Any Product' ? ` (${o.product_name})` : '';
                        promos.push({
                            title: o.name + (cashbackInfo ? ' 💰' : ''), 
                            icon: 'bi-gift', 
                            color: 'success', 
                            tooltip: `Buy ${o.buy_qty || 1} Get ${o.get_qty} Free Gift${reward}${cashbackInfo}.<br>Min Spend: ₹${o.min_spend || 0}`
                        });
                    }
                }
                if (o.type === 'category_discount') {
                    let cats = o.applicable_categories;
                    if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
                    if (cats && cats.length > 0 && (cats.includes(p.category_id) || cats.includes(String(p.category_id)))) {
                        promos.push({
                            title: o.name + (cashbackInfo ? ' 💰' : ''), 
                            icon: 'bi-tags', 
                            color: 'primary', 
                            tooltip: `Category Discount: ${o.discount_type === 'percentage' ? o.value+'%' : '₹'+o.value} OFF${cashbackInfo}.<br>Min Spend: ₹${o.min_spend || 0}`
                        });
                    }
                }
                
                if (o.type === 'order_discount') {
                    let apps = o.applicable_products;
                    if (typeof apps === 'string') { try { apps = JSON.parse(apps); } catch(e) { apps = null; } }
                    let cats = o.applicable_categories;
                    if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
                    
                    let match = false;
                    if ((!apps || apps.length === 0) && (!cats || cats.length === 0)) match = true;
                    if (apps && apps.length > 0 && (apps.includes(p.id) || apps.includes(String(p.id)))) match = true;
                    if (cats && cats.length > 0 && (cats.includes(p.category_id) || cats.includes(String(p.category_id)))) match = true;
                    if (o.product_id && String(o.product_id) === String(p.id)) match = true;

                    if (match) {
                        promos.push({
                            title: o.name + (cashbackInfo ? ' 💰' : ''),
                            icon: 'bi-tag-fill',
                            color: 'primary',
                            tooltip: `Product Discount: ${o.discount_type === 'percentage' ? o.value+'%' : '₹'+o.value} OFF${cashbackInfo}.<br>Min Spend: ₹${o.min_spend || 0}`
                        });
                    }
                }
            });
            this.activeCoupons.forEach(c => {
                let cashbackInfo = '';
                if (Number(c.cashback_percent) > 0 || Number(c.cashback_fixed) > 0) {
                    let parts = [];
                    if (Number(c.cashback_percent) > 0) parts.push(Number(c.cashback_percent) + '%');
                    if (Number(c.cashback_fixed) > 0) parts.push('₹' + Number(c.cashback_fixed));
                    cashbackInfo = ' + Cashback (' + parts.join(' & ') + ')';
                }

                let apps = c.applicable_products;
                if (typeof apps === 'string') { try { apps = JSON.parse(apps); } catch(e) { apps = null; } }
                let cats = c.applicable_categories;
                if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
                
                let match = false;
                if ((!apps || apps.length === 0) && (!cats || cats.length === 0)) match = true;
                if (apps && apps.length > 0 && (apps.includes(p.id) || apps.includes(String(p.id)))) match = true;
                if (cats && cats.length > 0 && (cats.includes(p.category_id) || cats.includes(String(p.category_id)))) match = true;
                
                if (match) {
                    let reward = '';
                    if (c.type === 'free_product' && c.free_product_id) {
                        let cp = this.products.find(prod => String(prod.id) === String(c.free_product_id));
                        if (cp) reward = ` (${cp.name})`;
                    }
                    let desc = c.type === 'free_product' ? `Free Gift${reward} with Coupon` : `${c.type === 'percentage' ? parseFloat(c.value)+'%' : '₹'+parseFloat(c.value)} OFF`;
                    promos.push({
                        title: `Coupon: ${c.code}` + (cashbackInfo ? ' 💰' : ''), 
                        icon: 'bi-ticket-perforated', 
                        color: 'warning', 
                        tooltip: `${desc}${cashbackInfo}.<br>Min Spend: ₹${c.min_spend || 0}`
                    });
                }
            });
            return promos;
        },

        addressToDelete: null,
        
        confirmDeleteAddress(addressId) {
            this.addressToDelete = addressId;
            const modal = new bootstrap.Modal(document.getElementById('deleteAddressModal'));
            modal.show();
        },
        
        async executeDeleteAddress() {
            if (!this.addressToDelete) return;
            const addressId = this.addressToDelete;
            this.addressToDelete = null;
            
            const modalEl = document.getElementById('deleteAddressModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) {
                modal.hide();
            }
            
            try {
                const response = await fetch(`/api/customers/${this.partyId}/addresses/${addressId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                if (response.ok) {
                    window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'success', message: 'Address deleted successfully' }}));
                    this.loadAddresses();
                } else {
                    window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'error', message: 'Failed to delete address' }}));
                }
            } catch (e) {
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'error', message: 'Network error occurred' }}));
            }
        },

        async loadAddresses() {
            if (!this.partyId) {
                this.addresses = [];
                this.recentOrders = [];
                this.customerDetails = null;
                this.nearbySellingInsights = { location: null, location_level: null, customer_count: 0, customers: [], products: [] };
                return;
            }
            try {
                const res = await fetch(`/admin/customers/${this.partyId}?_t=${Date.now()}`, { headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} });
                const json = await res.json();
                this.customerDetails = this.sanitizeCustomerData(json.data);
                this.addresses = json.data?.addresses || [];
                this.recentOrders = json.data?.orders || [];
                if (this.addresses.length) {
                    // Only auto-assign the default address when creating a new order.
                    // When editing an existing order, the address is already set from
                    // the saved order data and must not be silently overwritten here.
                    if (!this.editingOrderId) {
                        this.shippingAddressId = this.addresses.find(a=>a.is_default)?.id || this.addresses[0].id;
                        this.billingAddressId = this.shippingAddressId;
                    }

                    /*
                    if (!this.warehouseId || String(this.warehouseId) === String(this.defaultWarehouseId)) {
                        const defaultAddress = this.addresses.find(a => String(a.id) === String(this.shippingAddressId));
                        if (defaultAddress && defaultAddress.state) {
                            const whSelect = document.querySelector('select[x-model="warehouseId"]');
                            if (whSelect) {
                                const options = Array.from(whSelect.options);
                                const matchingOption = options.find(opt => opt.getAttribute('data-state') === defaultAddress.state);
                                if (matchingOption) {
                                    this.warehouseId = matchingOption.value;
                                    setTimeout(() => { this.searchProducts(true); }, 50);
                                }
                            }
                        }
                    }
                    */
                }
                if (this.showNearbySellingInsights) this.loadNearbySellingInsights();
            } catch(e) { console.error(e); }
        },

        get nearbyInsightsPeriodLabel() {
            return ({ '30': '30 days', '90': '90 days', '180': '6 months', '365': '12 months' })[String(this.nearbyInsightsPeriodDays)] || '30 days';
        },

        toggleNearbySellingInsights() {
            this.showNearbySellingInsights = !this.showNearbySellingInsights;
            if (this.showNearbySellingInsights) {
                this.loadNearbySellingInsights();
                return;
            }
            this.nearbySellingInsightsRequestId++;
            this.nearbySellingInsightsAbortController?.abort();
            this.nearbySellingInsightsAbortController = null;
            this.nearbySellingInsightsLoading = false;
        },

        async loadNearbySellingInsights() {
            if (!this.showNearbySellingInsights) return;
            const requestId = ++this.nearbySellingInsightsRequestId;
            this.nearbySellingInsightsAbortController?.abort();
            if (!this.partyId) {
                this.nearbySellingInsights = { location: null, location_level: null, customer_count: 0, customers: [], products: [] };
                this.nearbySellingInsightsLoading = false;
                this.nearbySellingInsightsError = '';
                return;
            }

            this.nearbySellingInsightsLoading = true;
            this.nearbySellingInsightsError = '';
            const abortController = new AbortController();
            this.nearbySellingInsightsAbortController = abortController;
            try {
                const params = new URLSearchParams({ customer_id: this.partyId, period_days: String(this.nearbyInsightsPeriodDays), scope: this.nearbyInsightsScope });
                if (this.shippingAddressId) params.set('address_id', this.shippingAddressId);
                const response = await fetch(`/admin/orders/nearby-selling-insights?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: abortController.signal,
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to load local sales insights.');
                }
                if (requestId === this.nearbySellingInsightsRequestId) {
                    this.nearbySellingInsights = result.data || { location: null, location_level: null, customer_count: 0, customers: [], products: [] };
                }
            } catch (error) {
                if (error.name === 'AbortError') return;
                if (requestId === this.nearbySellingInsightsRequestId) {
                    this.nearbySellingInsights = { location: null, location_level: null, customer_count: 0, customers: [], products: [] };
                    this.nearbySellingInsightsError = error.message || 'Unable to load local sales insights.';
                }
            } finally {
                if (requestId === this.nearbySellingInsightsRequestId) {
                    this.nearbySellingInsightsLoading = false;
                    this.nearbySellingInsightsAbortController = null;
                }
            }
        },

        async openProductModal(p) {
            this.selectedProductForModal = p;
            this.productModalTab = 'overview';
            this.productModalOffers = this.offersForCurrentOrder.filter(o => o.product_id === p.id || o.product_id === null);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('productDetailsModal')).show();
            
            this.productModalLoading = true;
            try {
                const res = await fetch(`/api/products/${p.id}?_t=${Date.now()}`, { headers: {'Accept':'application/json'} });
                const json = await res.json();
                if (json && json.data) {
                    this.selectedProductForModal = { ...p, ...json.data };
                }
            } catch(e) { console.error(e); }
            this.productModalLoading = false;
        },

        applyOrderForEdit(order) {
            if (!order) return;

            this.editingOrderId = order.id || null;
            this.editingOrderNo = order.order_no || order.orderNumber || null;
            this.partyId = order.party_id || this.partyId;
            this.orderType = order.type || this.orderType;
            this.warehouseId = order.warehouse_id || this.warehouseId;
            this.shippingAddressId = order.shipping_address_id || '';
            this.billingAddressId = order.billing_address_id || order.shipping_address_id || '';
            this.sameAsShipping = !order.billing_address_id || String(order.billing_address_id) === String(order.shipping_address_id);
            this.orderDate = order.order_date ? String(order.order_date).replace('T', ' ').substring(0, 19) : this.orderDate;
            this.orderStatus = order.status;
            this.futureOrderDate = order.future_order_date ? String(order.future_order_date).substring(0, 10) : '';
            const savedCouponCode = String(order.coupon_code || '').trim();
            const savedCoupon = savedCouponCode
                ? (this.activeCoupons || []).find(coupon => String(coupon.code || '').toUpperCase() === savedCouponCode.toUpperCase())
                    || (window.__INITIAL_ORDER_COUPON__ && String(window.__INITIAL_ORDER_COUPON__.code || '').toUpperCase() === savedCouponCode.toUpperCase() ? window.__INITIAL_ORDER_COUPON__ : null)
                : null;
            this.originalCouponCode = savedCouponCode;
            this.couponCode = savedCouponCode;
            this.appliedCouponObj = savedCoupon ? { ...savedCoupon, _isSavedOrderCoupon: true } : (savedCouponCode ? { code: savedCouponCode, type: 'unavailable', _unavailable: true, _isSavedOrderCoupon: true } : null);
            this.couponApplied = Boolean(savedCouponCode);
            this.appliedOfferId = order.selected_offer_id || order.applied_offer_id || null;
            // Never auto-apply a newly eligible offer while restoring an order.
            // Persisted selections are restored above; legacy orders without a
            // saved selection must remain unchanged until the user chooses one.
            this.offerSelectionTouched = Boolean(order.id) || Boolean(order.selected_offer_id || order.applied_offer_id);
            this.customerDetails = this.sanitizeCustomerData(order.party
                ? {
                    ...(this.customerDetails || {}),
                    ...order.party,
                    addresses: order.party.addresses || this.customerDetails?.addresses || [],
                }
                : this.customerDetails);
            const walletAmountUsed = Math.max(0, Number(order.wallet_amount_used) || 0);
            this.useWalletBalance = walletAmountUsed > 0;
            if (walletAmountUsed && this.customerDetails) {
                this.customerDetails.wallet_balance = (Number(this.customerDetails.wallet_balance) || 0) + walletAmountUsed;
            }
            this.addresses = order.party?.addresses || this.addresses;
            this.recentOrders = order.party?.orders || this.recentOrders;

            this.cart = (order.items || []).map(item => {
                const quantity = Number(item.quantity || 1);
                const discountValue = quantity > 0
                    ? Number(item.discount_amount || item.discountValue || 0) / quantity
                    : 0;
                const price = Number(item.unit_price ?? item.price ?? 0);
                const productId = item.product_id || item.id;
                const fullyDiscounted = price > 0 && Math.abs(price - discountValue) < 0.01;
                const couponGift = this.appliedCouponObj
                    && this.appliedCouponObj.type === 'free_product'
                    && String(this.appliedCouponObj.free_product_id) === String(productId)
                    && fullyDiscounted;
                const selectedGiftOffer = this.offersForCurrentOrder.find(offer => String(offer.id) === String(order.selected_offer_id || ''));
                const offerGift = selectedGiftOffer
                    && selectedGiftOffer.type === 'free_product'
                    && String(selectedGiftOffer.product_id) === String(productId)
                    && fullyDiscounted;
                const hasSavedGiftState = item.is_gift !== null && item.is_gift !== undefined;
                const is_gift = hasSavedGiftState ? Boolean(item.is_gift) : Boolean(couponGift || offerGift);
                const gift_source = item.gift_source || (couponGift
                    ? 'coupon_' + this.appliedCouponObj.code
                    : (offerGift ? 'offer_' + selectedGiftOffer.id : null));

                return {
                    id: productId,
                    _product: item.product,
                    name: item.product?.name || item.product_name || 'Product',
                    sku: item.product?.sku || item.sku || '',
                    price: price,
                    image_url: item.product?.image_url || (item.product?.image_path ? `/storage/${String(item.product.image_path).replace(/^\/+/, '')}` : null),
                    quantity: quantity,
                    available: item.product?.available_stock ?? item.available ?? null,
                    taxRate: Number(item.tax_rate > 0 ? item.tax_rate : (item.taxRate || item.product?.tax_rate?.rate || item.product?.taxRate?.rate || 0)),
                    discountValue: discountValue,
                    discountType: 'flat',
                    category_id: item.product?.category_id || null,
                    is_gift: is_gift,
                    gift_source: gift_source
                };
            });

            // Saved item quantities include free BOGO units. Reconstruct their
            // paid base so cart reconciliation doesn't add the same units again.
            const savedBogo = this.offersForCurrentOrder.find(offer => String(offer.id) === String(order.selected_offer_id || order.applied_offer_id || ''));
            if (savedBogo && savedBogo.type === 'bogo') {
                const apps = typeof savedBogo.applicable_products === 'string' ? JSON.parse(savedBogo.applicable_products) : (savedBogo.applicable_products || []);
                const cats = typeof savedBogo.applicable_categories === 'string' ? JSON.parse(savedBogo.applicable_categories) : (savedBogo.applicable_categories || []);
                const buyQty = Math.max(1, parseInt(savedBogo.buy_qty) || 1);
                const getQty = Math.max(1, parseInt(savedBogo.get_qty) || 1);
                this.cart.forEach(item => {
                    if (item.is_gift) return;
                    const productMatches = !apps.length || apps.some(id => String(id) === String(item.id));
                    const categoryMatches = !cats.length || cats.some(id => String(id) === String(item.category_id));
                    if ((!apps.length && !cats.length) || (apps.length && productMatches) || (cats.length && categoryMatches)) {
                        const totalQty = parseInt(item.quantity) || 0;
                        const cycles = Math.floor(totalQty / (buyQty + getQty));
                        item._bogoBaseQuantity = totalQty - (cycles * getQty);
                    }
                });
            }

            if (this.cart.length > 0) {
                localStorage.setItem(`ecommerce_create_order_cart_${this.partyId}`, JSON.stringify(this.cart));
            }
        },

        scrollToSection(sectionId) {
            const el = document.getElementById(sectionId);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        get customerDisplayName() {
            if (!this.customerDetails) {
                return this.partyId ? `Customer #${this.partyId}` : 'Selected customer';
            }
            const parts = [
                this.customerDetails.firstname || '',
                this.customerDetails.middlename || '',
                this.customerDetails.lastname || '',
            ].filter(Boolean);
            return parts.join(' ').replace(/\s+/g, ' ').trim() || this.customerDetails.company_name || this.customerDetails.name || `Customer #${this.partyId || ''}`;
        },

        get selectedWarehouseName() {
            const match = (this.warehouses || []).find(w => String(w.id) === String(this.warehouseId));
            return match ? match.name : 'Select warehouse';
        },

        getTotalWarehouseStock(p) {
            if (!p) return 0;
            let available = 0;
            if (!this.warehouseId || !p.warehouse_stocks || p.warehouse_stocks.length === 0) {
                available = parseFloat(p.stock_qty || 0) - parseFloat(p.reserved_qty || 0) - parseFloat(p.pending_qty || 0);
            } else {
                const match = p.warehouse_stocks.find(w => String(w.warehouse_id) === String(this.warehouseId));
                available = match ? parseFloat(match.available || 0) : 0;
            }
            
            // Only add back the current order's qty if the warehouse has NOT changed from the original.
            // If the user switches to a different warehouse, those original items are not in the new warehouse,
            // so adding them back would incorrectly inflate the available stock.
            let currentOrderQty = 0;
            const originalOrder = window.__INITIAL_ORDER_TO_EDIT__;
            const originalWarehouseId = originalOrder?.warehouse_id;
            const warehouseUnchanged = originalWarehouseId && String(originalWarehouseId) === String(this.warehouseId);
            const stockWasAccountedFor = ['future_order', 'pending', 'pending_confirmation'].includes(originalOrder?.status)
                || (originalOrder?.status === 'confirmed' && originalOrder?.type === 'sale');
            if (warehouseUnchanged && stockWasAccountedFor && Array.isArray(originalOrder?.items)) {
                currentOrderQty = originalOrder.items
                    .filter(i => String(i.product_id) === String(p.id) && !i.is_gift)
                    .reduce((total, item) => total + (parseFloat(item.quantity) || 0), 0);
            }
            return available + currentOrderQty;
        },

        getWarehouseStock(p) {
            if (!p) return 0;
            const totalStock = this.getTotalWarehouseStock(p);
            const cartQty = this.cart.filter(i => String(i.id) === String(p.id)).reduce((sum, item) => sum + item.quantity, 0);
            return Math.max(0, totalStock - cartQty);
        },

        async handleWarehouseChange(event) {
            let notifyWarning = false;
            let removedCount = 0;
            
            await this.searchProducts(true);

            const missingCartItemIds = this.cart.filter(item => !item.is_gift && !this.products.some(p => String(p.id) === String(item.id))).map(item => item.id);
            let missingProducts = [];
            if (missingCartItemIds.length > 0) {
                try {
                    const p = new URLSearchParams({ ids: missingCartItemIds.join(','), warehouse_id: this.warehouseId, perPage: 100, exclude_future_orders: '1', _t: Date.now() });
                    const res = await fetch(`/admin/products-search-api?${p}`, { headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'} });
                    const json = await res.json();
                    missingProducts = json.data || [];
                } catch(e) {}
            }

            this.cart = this.cart.map(item => {
                if (item.is_gift) return item;
                
                // Always prefer freshly-fetched product data (with correct warehouse stock)
                // over the stale _product from the initial order load.
                let p = this.products.find(prod => String(prod.id) === String(item.id)) || missingProducts.find(prod => String(prod.id) === String(item.id));
                // A missing fresh record may have been disabled or removed.
                // Never retain eligibility from a previous warehouse snapshot.
                if (!p) {
                    item.quantity = 0;
                    return item;
                }

                if (!this.isSkuEnabled(p)) {
                    item.quantity = 0;
                    return item;
                }
                
                const maxAllowed = this.getMaxAllowedStock(p);
                item.available = maxAllowed;
                
                if (item.quantity > maxAllowed) {
                    notifyWarning = true;
                    item.quantity = maxAllowed;
                }
                
                // Update the cached _product reference with the freshly loaded data
                // so that subsequent stock checks are accurate for the new warehouse.
                item._product = p;
                
                return item;
            }).filter(item => {
                if (item.quantity > 0) return true;
                if (!item.is_gift) removedCount++;
                return false;
            });
            
            if (notifyWarning) {
                window.dispatchEvent(new CustomEvent('notify',{detail:{type:'warning',message:'Cart quantities adjusted based on warehouse stock.'}}));
            }
            if (removedCount > 0) {
                window.dispatchEvent(new CustomEvent('notify',{detail:{type:'warning',message:removedCount + ' item(s) removed due to being disabled or out of stock.'}}));
            }
        },

        getOversellStock(p) {
            if (!p) return 0;
            let allow = p.allow_overselling;
            let limit = parseInt(p.overselling_qty) || 999;
            
            if (this.warehouseId && p.warehouse_stocks) {
                const match = p.warehouse_stocks.find(w => String(w.warehouse_id) === String(this.warehouseId));
                if (match) {
                    allow = match.allow_overselling ?? allow;
                    limit = match.overselling_qty ?? limit;
                }
            }
            
            if (!allow) return 0;
            
            const totalStock = this.getTotalWarehouseStock(p);
            const cartQty = this.cart.filter(i => String(i.id) === String(p.id)).reduce((sum, item) => sum + item.quantity, 0);
            const usedOversell = Math.max(0, cartQty - totalStock);
            return Math.max(0, limit - usedOversell);
        },

        getMaxAllowedStock(p) {
            if (!p) return 0;
            const totalStock = this.getTotalWarehouseStock(p);
            
            let allow = p.allow_overselling;
            let limit = parseInt(p.overselling_qty) || 999;
            
            if (this.warehouseId && p.warehouse_stocks) {
                const match = p.warehouse_stocks.find(w => String(w.warehouse_id) === String(this.warehouseId));
                if (match) {
                    allow = match.allow_overselling ?? allow;
                    limit = match.overselling_qty ?? limit;
                }
            }
            
            if (allow) {
                return totalStock + limit;
            }
            return totalStock;
        },

        isSkuEnabled(p) {
            if (!p) return false;
            if (this.warehouseId && p.warehouse_stocks) {
                const match = p.warehouse_stocks.find(w => String(w.warehouse_id) === String(this.warehouseId));
                if (match && match.is_sku_enabled !== null && match.is_sku_enabled !== undefined) {
                    return match.is_sku_enabled;
                }
            }
            return Boolean(p.is_sku_enabled);
        },

        canAddToCart(p) {
            if (!p || !this.isSkuEnabled(p)) return false;
            const cartQty = this.cart.filter(i => String(i.id) === String(p.id)).reduce((sum, item) => sum + item.quantity, 0);
            return cartQty < this.getMaxAllowedStock(p);
        },

        get futureOrders() {
            return (this.recentOrders || []).filter(order => order.lifecycle_status === 'future_order' || order.status_label === 'Future Order' || order.status === 'future_order');
        },

        get historyOrders() {
            return (this.recentOrders || []).filter(order => !(order.lifecycle_status === 'future_order' || order.status_label === 'Future Order' || order.status === 'future_order'));
        },

        get customerTags() {
            const tags = this.customerDetails?.tags;
            if (Array.isArray(tags)) return tags.filter(Boolean);
            if (typeof tags === 'string' && tags.trim()) {
                return tags.split(',').map(tag => tag.trim()).filter(Boolean);
            }
            return [];
        },

        toggleOrderDetails(orderId) {
            this.expandedOrderId = this.expandedOrderId === orderId ? null : orderId;
        },

        addressSummary(address) {
            if (!address) return 'Select address';
            const parts = [
                address.label,
                address.address_line_1,
                address.address_line_2,
                address.city,
                address.state,
                address.pincode,
            ].filter(Boolean);
            return parts.join(', ');
        },

        availableServices(address) {
            const today = new Date().toISOString().slice(0, 10);

            return (address?.village?.services || []).filter(service => {
                const pivot = service.pivot || {};
                const isActive = service.is_active !== false && service.is_active !== 0;
                const isAvailable = pivot.is_available === true || pivot.is_available === 1 || pivot.is_available === '1';
                const hasStarted = !pivot.serviceable_from_date || pivot.serviceable_from_date <= today;
                const hasNotEnded = !pivot.serviceable_to_date || pivot.serviceable_to_date >= today;

                return isActive && isAvailable && hasStarted && hasNotEnded;
            }).sort((a, b) => {
                const priorityA = Number(a.pivot?.priority ?? 0);
                const priorityB = Number(b.pivot?.priority ?? 0);
                return priorityA - priorityB || String(a.name).localeCompare(String(b.name));
            });
        },

        get shippingAddressSummary() {
            return this.addressSummary(this.addresses.find(a => String(a.id) === String(this.shippingAddressId)));
        },

        get billingAddressSummary() {
            if (this.sameAsShipping) return 'Same as shipping';
            return this.addressSummary(this.addresses.find(a => String(a.id) === String(this.billingAddressId)));
        },

        
        get filteredProducts() {
            if (!this.products) return [];
            return this.products.filter(p => {
                if (!this.isSkuEnabled(p)) return false;
                // Use the server-computed available_stock (already in the API response)
                // instead of recomputing via getMaxAllowedStock() which could disagree with
                // the server's warehouse-scoped aggregate calculation.
                const avail = parseFloat(p.available_stock ?? 0);
                if (this.stockFilter === 'in-stock' && avail <= 0) return false;
                if (this.stockFilter === 'out-of-stock' && avail > 0) return false;
                return true;
            });
        },

        async searchProducts(reset = false) {
            if (reset) this.productPage = 1;
            this.searching = true;

            // Cancel any in-flight request to prevent race conditions / stale data
            createOrderSearchControllers.get(this)?.abort();
            const controller = new AbortController();
            createOrderSearchControllers.set(this, controller);
            let timedOut = false;
            const timeout = setTimeout(() => {
                timedOut = true;
                controller.abort();
            }, 30000);

            try {
                const p = new URLSearchParams({
                    q: this.productQuery,
                    category: this.categoryFilter,
                    stock: this.stockFilter,
                    perPage: parseInt(this.perPage, 10) || 10,
                    page: this.productPage,
                    warehouse_id: this.warehouseId,
                    exclude_future_orders: '1',
                    _t: Date.now(),
                });
                const res = await fetch(`/admin/products-search-api?${p}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                });
                if (controller.signal.aborted) return;
                if (!res.ok) {
                    // Non-200 (403, 500 etc.) — clear stale data and report error
                    this.products = [];
                    this.productTotal = 0; this.productFrom = 0; this.productTo = 0; this.productLastPage = 1;
                    const errBody = await res.json().catch(() => ({}));
                    const msg = errBody?.message || `Server error (${res.status})`;
                    window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'error', message: msg } }));
                    return;
                }
                const json = await res.json();
                if (controller.signal.aborted) return;
                this.products = (json.data || []).map(p => ({ ...p, _qty: 0, _disc: parseFloat(p.default_discount) || 0 }));
                this.productTotal = json.total || 0;
                this.productFrom = json.from || 0;
                this.productTo = json.to || 0;
                this.productLastPage = json.last_page || 1;
            } catch (e) {
                // Superseded searches must not overwrite the current request's state.
                if (createOrderSearchControllers.get(this) !== controller) return;
                if (e?.name === 'AbortError' && !timedOut) return;
                this.products = [];
                this.productTotal = 0; this.productFrom = 0; this.productTo = 0; this.productLastPage = 1;
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'error', message: timedOut ? 'Loading products timed out. Please try again.' : 'Failed to load products. Please try again.' } }));
            } finally {
                clearTimeout(timeout);
                if (createOrderSearchControllers.get(this) === controller) {
                    createOrderSearchControllers.delete(this);
                    this.searching = false;
                }
            }
        },

        get productVisiblePages() {
            let pages = [];
            if (!this.productLastPage || this.productLastPage <= 1) return [1];
            
            let start = Math.max(1, this.productPage - 1);
            let end = Math.min(this.productLastPage, this.productPage + 1);
            
            if (start > 1) {
                pages.push(1);
                if (start > 2) pages.push('...');
            }
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            if (end < this.productLastPage) {
                if (end < this.productLastPage - 1) pages.push('...');
                pages.push(this.productLastPage);
            }
            return pages;
        },

        async evaluateFreeProducts() {
            let expectedGifts = [];
            
            // Only evaluate free products if there are actual items in the cart
            if (this.cart.some(item => !item.is_gift)) {
                const fpOffers = this.eligibleFreeProductOffers.filter(o => String(o.id) === String(this.activeOfferId));
                for (const o of fpOffers) {
                    if (this.subtotal >= (parseFloat(o.min_spend)||0)) {
                        const apps = typeof o.applicable_products === 'string' ? JSON.parse(o.applicable_products) : o.applicable_products;
                        const cats = typeof o.applicable_categories === 'string' ? JSON.parse(o.applicable_categories) : o.applicable_categories;
                        
                        if ((apps && apps.length > 0) || (cats && cats.length > 0)) {
                            let triggerQty = 0;
                            this.cart.forEach(item => {
                                if (item.is_gift) return;
                                if (apps && apps.length > 0 && (apps.includes(item.id) || apps.includes(String(item.id)))) {
                                    triggerQty += parseInt(item.quantity) || 0;
                                } else if (cats && cats.length > 0 && (cats.includes(item.category_id) || cats.includes(String(item.category_id)))) {
                                    triggerQty += parseInt(item.quantity) || 0;
                                }
                            });
                            
                            if (triggerQty > 0) {
                                const buyQty = parseInt(o.buy_qty) || 1;
                                const cycles = Math.floor(triggerQty / buyQty);
                                if (cycles > 0) {
                                    expectedGifts.push({ product_id: o.product_id, qty: cycles * (parseInt(o.get_qty) || 1), source: 'offer_' + o.id });
                                    break;
                                }
                            }
                        } else {
                            expectedGifts.push({ product_id: o.product_id, qty: parseInt(o.get_qty)||1, source: 'offer_' + o.id });
                            break;
                        }
                    }
                }
                if (this.couponApplied && this.appliedCouponObj && this.couponIsApplicable(this.appliedCouponObj) && this.appliedCouponObj.type === 'free_product' && this.appliedCouponObj.free_product_id) {
                    if (this.subtotal >= (parseFloat(this.appliedCouponObj.min_spend)||0)) {
                        expectedGifts.push({ product_id: this.appliedCouponObj.free_product_id, qty: parseInt(this.appliedCouponObj.free_qty)||1, source: 'coupon_' + this.appliedCouponObj.code });
                    }
                }
            }
            const validSources = expectedGifts.map(g => g.source);
            let cleanedCart = this.cart.filter(item => !item.is_gift || validSources.includes(item.gift_source));
            for (const gift of expectedGifts) {
                const existing = cleanedCart.find(i => i.is_gift && i.gift_source === gift.source);
                if (existing) {
                    if (existing.quantity !== gift.qty) existing.quantity = gift.qty;
                } else {
                    const productObj = this.products.find(p => p.id === gift.product_id) || await this.fetchProductDetails(gift.product_id);
                    if (productObj) {
                        cleanedCart.push({
                            id: productObj.id, name: productObj.name, sku: productObj.sku, price: productObj.selling_price, image_url: productObj.image_url,
                            quantity: gift.qty, available: this.getWarehouseStock(productObj), taxRate: 0, discountValue: productObj.selling_price, discountType: 'amount', category_id: productObj.category_id, is_gift: true, gift_source: gift.source
                        });
                        window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'success', message: `Free Gift added: ${productObj.name}` }}));
                    }
                }
            }
            if (JSON.stringify(cleanedCart) !== JSON.stringify(this.cart)) {
                this.cart = cleanedCart;
            }
        },
        async fetchProductDetails(id) {
            try {
                const params = new URLSearchParams({
                    warehouse_id: this.warehouseId || '',
                    exclude_future_orders: '1',
                    _t: Date.now(),
                });
                const res = await fetch('/api/products/' + id + '?' + params, { headers: {'Accept':'application/json'} });
                const json = await res.json();
                return json.data;
            } catch(e) { return null; }
        },
        isInCart(id) { return this.cart.some(i => String(i.id) === String(id) && !i.is_gift); },
        getCartItemQty(id) {
            const item = this.cart.find(i => String(i.id) === String(id) && !i.is_gift);
            return item ? parseInt(item.quantity) : 0;
        },
        updateQtyByProductId(id, delta) {
            const idx = this.cart.findIndex(i => String(i.id) === String(id) && !i.is_gift);
            if (idx !== -1) {
                this.updateQty(idx, delta);
            } else if (delta > 0) {
                const p = this.products.find(x => String(x.id) === String(id));
                if (p) {
                    let originalQty = p._qty;
                    p._qty = delta;
                    this.addToCart(p);
                    p._qty = originalQty;
                }
            }
        },
        setCartItemQty(id, val) {
            const requestedQty = Math.max(0, parseInt(val) || 0);
            const item = this.cart.find(i => String(i.id) === String(id) && !i.is_gift);
            let newVal = requestedQty;
            const match = this.getBogoMatch(id);
            if (item && match) {
                // The input displays paid plus free units. Convert its requested
                // displayed quantity back to the paid quantity that drives BOGO.
                const buyQty = parseInt(match.buy_qty) || 1;
                const getQty = parseInt(match.get_qty) || 1;
                let low = 0;
                let high = requestedQty;
                while (low < high) {
                    const mid = Math.ceil((low + high) / 2);
                    const displayedQty = mid + Math.floor(mid / buyQty) * getQty;
                    if (displayedQty <= requestedQty) low = mid;
                    else high = mid - 1;
                }
                newVal = low;
            }
            const currentQty = item ? (parseInt(item._bogoBaseQuantity ?? item.quantity) || 0) : 0;
            const delta = newVal - currentQty;
            if (delta !== 0) {
                this.updateQtyByProductId(id, delta);
            }
        },



        addToCart(p) {
            let qtyToAdd = parseInt(p._qty)||1;
            const disc = parseFloat(p._disc)||0;
            if (qtyToAdd <= 0) return;

            const existing = this.cart.findIndex(i => String(i.id) === String(p.id) && !i.is_gift);
            const maxAllowed = this.getMaxAllowedStock(p);
            
            let newQty;
            if (existing >= 0) {
                const item = this.cart[existing];
                const baseQty = (parseInt(item._bogoBaseQuantity ?? item.quantity) || 0) + qtyToAdd;
                newQty = baseQty;
                if (maxAllowed !== null && maxAllowed !== undefined && newQty > maxAllowed) {
                    window.dispatchEvent(new CustomEvent('notify',{detail:{type:'warning',message:'Cannot exceed available stock ('+maxAllowed+')'}}));
                    return;
                }
                item._bogoBaseQuantity = baseQty;
                this.cart[existing].quantity = newQty;
            } else {
                newQty = qtyToAdd;
                if (maxAllowed !== null && maxAllowed !== undefined && newQty > maxAllowed) {
                    window.dispatchEvent(new CustomEvent('notify',{detail:{type:'warning',message:'Cannot exceed available stock ('+maxAllowed+')'}}));
                    return;
                }
                this.cart.push({ id:p.id, _product: p, name:p.name, sku:p.sku, price:p.selling_price, image_url:p.image_url, quantity:newQty, _bogoBaseQuantity: qtyToAdd, available:maxAllowed, taxRate:parseFloat(p.tax_rate)||0, discountValue:disc, discountType:p.default_discount_type||'percent', category_id:p.category_id, batch_number:'' });
            }
            this.reconcileSelectedBogoQuantities();
            window.dispatchEvent(new CustomEvent('notify',{detail:{type:'success',message:`Added ${qtyToAdd} item(s) of ${p.name} to cart`}}));
        },

        updateQty(idx, delta) {
            const item = this.cart[idx];
            if (!item) return;
            
            const currentQty = item.is_gift ? item.quantity : (parseInt(item._bogoBaseQuantity ?? item.quantity) || 0);
            let newQty = currentQty + delta;

            if (newQty <= 0) {
                this.cart.splice(idx,1);
            } else {
                let p = item._product;
                if (!p) p = this.products.find(prod => String(prod.id) === String(item.id));
                if (p) {
                    const maxAllowed = this.getMaxAllowedStock(p);
                    if (maxAllowed !== null && maxAllowed !== undefined && newQty > maxAllowed) {
                        window.dispatchEvent(new CustomEvent('notify',{detail:{type:'warning',message:'Cannot exceed available stock ('+maxAllowed+')'}}));
                        return;
                    }
                    item.available = maxAllowed;
                } else if (item.available !== null && item.available !== undefined && newQty > item.available) {
                    window.dispatchEvent(new CustomEvent('notify',{detail:{type:'warning',message:'Cannot exceed available stock ('+item.available+')'}}));
                    return;
                }
                if (!item.is_gift) item._bogoBaseQuantity = newQty;
                item.quantity = newQty;
                if (!item.is_gift) this.reconcileSelectedBogoQuantities();
            }
        },

        lineTotal(item) {
            const base = (parseFloat(item.price)||0) * (parseInt(item.quantity)||0);
            const disc = parseFloat(item.discountValue)||0;
            if (disc <= 0) return base;
            const d = ['flat','amount','fixed'].includes((item.discountType||'').toLowerCase())
                ? Math.min(disc * item.quantity, base)
                : Math.min(base * (disc/100), base);
            return Math.max(0, base - d);
        },

        get subtotal() { return this.cart.reduce((t,i) => t + this.lineTotal(i), 0); },
        get totalWeight() { 
            return this.cart.reduce((t, i) => {
                let w = (i._product && i._product.weight_g) ? parseFloat(i._product.weight_g) : 500;
                return t + (w * parseInt(i.quantity || 1));
            }, 0); 
        },
        itemBogoDiscount(item) {
            if (item.is_gift) return 0; // Skip gifts
            const match = this.getBogoMatch(item.id);
            if(!match) return 0;
            
            // Enforce minimum spend (check against total subtotal)
            if ((parseFloat(match.min_spend) || 0) > this.subtotal) return 0;

            const buyQty = parseInt(match.buy_qty)||1;
            const getQty = parseInt(match.get_qty)||1;
            const cycle = buyQty + getQty;
            const qty = parseInt(item.quantity)||0;
            if(qty<cycle) return 0;
            const free = Math.floor(qty/cycle)*getQty;
            const eff = qty>0 ? this.lineTotal(item)/qty : 0;
            let d = Math.min(eff*free, this.lineTotal(item));
            if ((parseFloat(match.max_discount)||0) > 0) d = Math.min(d, parseFloat(match.max_discount));
            return d;
        },
        offerEligibleSubtotal(o) {
            if (!o) return 0;
            if (o.type === 'category_discount' && o.applicable_categories && o.applicable_categories.length > 0) {
                const cats = typeof o.applicable_categories === 'string' ? JSON.parse(o.applicable_categories) : o.applicable_categories;
                return this.cart.reduce((t, item) => {
                    if (!item.is_gift && (cats.includes(item.category_id) || cats.includes(String(item.category_id)))) {
                        return t + this.lineTotal(item);
                    }
                    return t;
                }, 0);
            } else if (o.type === 'order_discount') {
                const apps = typeof o.applicable_products === 'string' ? JSON.parse(o.applicable_products) : o.applicable_products;
                let hasApps = apps && apps.length > 0;
                let hasPid = !!o.product_id;
                
                if (hasApps || hasPid) {
                    return this.cart.reduce((t, item) => {
                        if (item.is_gift) return t;
                        if (hasApps && !apps.includes(item.id) && !apps.includes(String(item.id))) return t;
                        if (hasPid && item.id !== o.product_id && String(item.id) !== String(o.product_id)) return t;
                        return t + this.lineTotal(item);
                    }, 0);
                }
            }
            return this.subtotal;
        },
        get orderEligibleSubtotal() {
            return this.offerEligibleSubtotal(this.bestOrderOffer);
        },
        get couponEligibleSubtotal() {
            const c = this.couponApplied ? this.appliedCouponObj : null;
            if (!c || c.type === 'free_shipping' || c.type === 'free_product') return 0;
            return this.couponApplicableSubtotal(c);
        },
        couponApplicableSubtotal(c) {
            if (!c) return 0;
            return this.cart.reduce((t, item) => {
                if (item.is_gift) return t;
                const apps = typeof c.applicable_products === 'string' ? JSON.parse(c.applicable_products) : c.applicable_products;
                const excs = typeof c.excluded_products === 'string' ? JSON.parse(c.excluded_products) : c.excluded_products;
                const appCats = typeof c.applicable_categories === 'string' ? JSON.parse(c.applicable_categories) : c.applicable_categories;
                const excCats = typeof c.excluded_categories === 'string' ? JSON.parse(c.excluded_categories) : c.excluded_categories;
                if (apps && apps.length > 0 && !apps.includes(item.id) && !apps.includes(String(item.id))) return t;
                if (excs && excs.length > 0 && (excs.includes(item.id) || excs.includes(String(item.id)))) return t;
                if (appCats && appCats.length > 0 && !appCats.includes(item.category_id) && !appCats.includes(String(item.category_id))) return t;
                if (excCats && excCats.length > 0 && (excCats.includes(item.category_id) || excCats.includes(String(item.category_id)))) return t;
                return t + Math.max(0, this.lineTotal(item) - this.itemBogoDiscount(item));
            }, 0);
        },
        couponIsApplicable(c) {
            if (!c || !this.cart.length) return false;
            const isSavedCoupon = this.editingOrderId && this.originalCouponCode && String(c.code || '').toUpperCase() === String(this.originalCouponCode).toUpperCase();
            if (c._unavailable || c.deleted_at || ((c.is_active === false || c.is_active === 0 || c.is_active === '0') && !isSavedCoupon)) return false;
            if (!isSavedCoupon && Number(c.usage_limit) > 0 && Number(c.used_count || 0) >= Number(c.usage_limit)) return false;
            if (c.expiry_date) {
                const expiryDate = String(c.expiry_date).slice(0, 10);
                const now = new Date();
                const today = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
                if (expiryDate < today) return false;
            }

            // Match the validator's cart and product eligibility checks for display.
            const cartSubtotal = this.cart.reduce((total, item) => {
                if (item.is_gift) return total;
                return total + this.lineTotal(item);
            }, 0);
            return cartSubtotal >= (parseFloat(c.min_spend) || 0) && this.couponEligibilitySubtotal(c) > 0;
        },
        couponEligibilitySubtotal(c) {
            if (!c) return 0;
            return this.cart.reduce((total, item) => {
                if (item.is_gift) return total;
                const apps = typeof c.applicable_products === 'string' ? JSON.parse(c.applicable_products) : c.applicable_products;
                const excs = typeof c.excluded_products === 'string' ? JSON.parse(c.excluded_products) : c.excluded_products;
                const appCats = typeof c.applicable_categories === 'string' ? JSON.parse(c.applicable_categories) : c.applicable_categories;
                const excCats = typeof c.excluded_categories === 'string' ? JSON.parse(c.excluded_categories) : c.excluded_categories;
                if (apps && apps.length > 0 && !apps.includes(item.id) && !apps.includes(String(item.id))) return total;
                if (excs && excs.length > 0 && (excs.includes(item.id) || excs.includes(String(item.id)))) return total;
                if (appCats && appCats.length > 0 && !appCats.includes(item.category_id) && !appCats.includes(String(item.category_id))) return total;
                if (excCats && excCats.length > 0 && (excCats.includes(item.category_id) || excCats.includes(String(item.category_id)))) return total;
                return total + this.lineTotal(item);
            }, 0);
        },
        couponIneligibilityReason(c) {
            if (!c || !this.cart.length) return 'Add products to check coupon eligibility';
            if (c._unavailable) return 'Coupon details are unavailable';
            if (c.deleted_at) return 'Coupon is no longer available';
            const isSavedCoupon = this.editingOrderId && this.originalCouponCode && String(c.code || '').toUpperCase() === String(this.originalCouponCode).toUpperCase();
            if ((c.is_active === false || c.is_active === 0 || c.is_active === '0') && !isSavedCoupon) return 'Coupon is inactive';
            if (!isSavedCoupon && Number(c.usage_limit) > 0 && Number(c.used_count || 0) >= Number(c.usage_limit)) return 'Usage limit reached';
            if (c.expiry_date) {
                const expiryDate = String(c.expiry_date).slice(0, 10);
                const now = new Date();
                const today = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
                if (expiryDate < today) return 'Coupon expired';
            }
            if (this.cart.reduce((total, item) => total + (item.is_gift ? 0 : this.lineTotal(item)), 0) < (parseFloat(c.min_spend) || 0)) return 'Minimum spend not reached';
            return 'No qualifying products in this cart';
        },
        couponCashbackAmount(c) {
            if (!c) return 0;
            const eligibleSubtotal = this.couponApplicableSubtotal(c);
            if (eligibleSubtotal < (parseFloat(c.min_spend) || 0)) return 0;
            return eligibleSubtotal * (parseFloat(c.cashback_percent) || 0) / 100 + (parseFloat(c.cashback_fixed) || 0);
        },
        offerCashbackAmount(o) {
            if (!o) return 0;
            const eligibleSubtotal = this.offerEligibleSubtotal(o);
            if (eligibleSubtotal < (parseFloat(o.min_spend) || 0)) return 0;
            return eligibleSubtotal * (parseFloat(o.cashback_percent) || 0) / 100 + (parseFloat(o.cashback_fixed) || 0);
        },
        itemTaxableAmount(i) {
            const postBogo = Math.max(0, this.lineTotal(i) - this.itemBogoDiscount(i));
            let taxableAmount = postBogo;
            if (taxableAmount > 0) {
                const o = this.bestOrderOffer;
                const orderEligibleSubtotal = this.orderEligibleSubtotal;
                if (o && orderEligibleSubtotal > 0) {
                    let isEligible = true;
                    if (o.type === 'category_discount' && o.applicable_categories && o.applicable_categories.length > 0) {
                        const cats = typeof o.applicable_categories === 'string' ? JSON.parse(o.applicable_categories) : o.applicable_categories;
                        if (!cats.includes(i.category_id) && !cats.includes(String(i.category_id))) isEligible = false;
                    } else if (o.type === 'order_discount') {
                        const apps = typeof o.applicable_products === 'string' ? JSON.parse(o.applicable_products) : o.applicable_products;
                        if (apps && apps.length > 0 && !apps.includes(i.id) && !apps.includes(String(i.id))) isEligible = false;
                        if (o.product_id && i.id !== o.product_id && String(i.id) !== String(o.product_id)) isEligible = false;
                    }
                    if (isEligible) {
                        taxableAmount -= (this.orderOfferDiscountAmount * (postBogo / orderEligibleSubtotal));
                    }
                }
                const c = this.couponApplied ? this.appliedCouponObj : null;
                const couponEligibleSubtotal = this.couponEligibleSubtotal;
                if (c && couponEligibleSubtotal > 0 && !i.is_gift) {
                    let isEligible = true;
                    const apps = typeof c.applicable_products === 'string' ? JSON.parse(c.applicable_products) : c.applicable_products;
                    const excs = typeof c.excluded_products === 'string' ? JSON.parse(c.excluded_products) : c.excluded_products;
                    const appCats = typeof c.applicable_categories === 'string' ? JSON.parse(c.applicable_categories) : c.applicable_categories;
                    const excCats = typeof c.excluded_categories === 'string' ? JSON.parse(c.excluded_categories) : c.excluded_categories;
                    if (apps && apps.length > 0 && !apps.includes(i.id) && !apps.includes(String(i.id))) isEligible = false;
                    if (excs && excs.length > 0 && (excs.includes(i.id) || excs.includes(String(i.id)))) isEligible = false;
                    if (appCats && appCats.length > 0 && !appCats.includes(i.category_id) && !appCats.includes(String(i.category_id))) isEligible = false;
                    if (excCats && excCats.length > 0 && (excCats.includes(i.category_id) || excCats.includes(String(i.category_id)))) isEligible = false;
                    if (isEligible) {
                        taxableAmount -= (this.couponDiscount * (postBogo / couponEligibleSubtotal));
                    }
                }
                taxableAmount = Math.max(0, taxableAmount);
            }
            return taxableAmount;
        },
        itemTaxAmount(i) {
            return this.itemTaxableAmount(i) * ((parseFloat(i.taxRate)||0)/100);
        },
        get taxAmount() { 
            return this.cart.reduce((t,i) => t + this.itemTaxAmount(i), 0); 
        },
        get bogoDiscount() {
            return this.cart.reduce((t,item) => t + this.itemBogoDiscount(item), 0);
        },
        get appliedBogoOfferNames() {
            const names = new Map();
            this.cart.forEach(item => {
                if (item.is_gift) return;
                const match = this.getBogoMatch(item.id);
                if (match && this.itemBogoDiscount(item) > 0) {
                    names.set(String(match.id), `${match.name} (Offer ID: ${match.id})`);
                }
            });
            const arr = Array.from(names.values());
            return arr.length > 0 ? arr.join(', ') : 'No active offer';
        },
        get couponDisplayLabel() {
            const couponId = this.appliedCouponObj?.id;
            return `${this.couponCode}${couponId ? ` (Coupon ID: ${couponId})` : ''}`;
        },
        get appliedBogoIds() {
            const ids = [];
            this.cart.forEach(item => {
                if (item.is_gift) return;
                const match = this.getBogoMatch(item.id);
                if(match && !ids.includes(match.id)) {
                    const cycle = parseInt(match.buy_qty||1) + parseInt(match.get_qty||1);
                    if(item.quantity >= cycle) ids.push(match.id);
                }
            });
            return ids;
        },
        get offersForCurrentOrder() {
            return (this.activeOffers || []).filter(offer =>
                offer.is_active !== false || (this.appliedOfferId && String(offer.id) === String(this.appliedOfferId))
            );
        },
        get sortedActiveOffers() {
            const eligibleOfferIds = new Set(this.offerCandidates.map(offer => String(offer.id)));
            return [...this.offersForCurrentOrder].sort((a,b) => {
                const aEligible = eligibleOfferIds.has(String(a.id));
                const bEligible = eligibleOfferIds.has(String(b.id));
                if (aEligible !== bEligible) return aEligible ? -1 : 1;
                if (a.type !== b.type) return (a.type === 'bogo' || a.type === 'free_product') ? -1 : 1;
                return (b.priority - a.priority) || (a.id - b.id);
            });
        },
        get couponsSortedByEligibility() {
            const eligibleCouponIds = new Set(
                this.couponsForDisplay
                    .filter(coupon => this.couponIsApplicable(coupon))
                    .map(coupon => String(coupon.id))
            );
            return [...this.couponsForDisplay].sort((a, b) => {
                const aEligible = eligibleCouponIds.has(String(a.id));
                const bEligible = eligibleCouponIds.has(String(b.id));
                return aEligible === bEligible ? 0 : (aEligible ? -1 : 1);
            });
        },
        get couponsForDisplay() {
            const coupons = [...(this.activeCoupons || [])].filter(c => !c.recipient_party_id || String(c.recipient_party_id) === String(this.partyId));
            const saved = this.appliedCouponObj;
            if (saved && saved.code && !coupons.some(coupon => String(coupon.code).toUpperCase() === String(saved.code).toUpperCase())) {
                coupons.unshift(saved);
            }
            return coupons;
        },
        get availableOrderOffers() {
            return this.offersForCurrentOrder.filter(o => {
                if (!['order_discount', 'category_discount'].includes(o.type)) return false;
                if ((parseFloat(o.min_spend)||0) > this.subtotal) return false;
                
                if (o.type === 'category_discount' && o.applicable_categories) {
                    const cats = typeof o.applicable_categories === 'string' ? JSON.parse(o.applicable_categories) : o.applicable_categories;
                    if (cats && cats.length > 0) {
                        if (!this.cart.some(i => !i.is_gift && (cats.includes(i.category_id) || cats.includes(String(i.category_id))))) return false;
                    }
                }
                
                if (o.type === 'order_discount') {
                    const apps = typeof o.applicable_products === 'string' ? JSON.parse(o.applicable_products) : o.applicable_products;
                    const cats = typeof o.applicable_categories === 'string' ? JSON.parse(o.applicable_categories) : o.applicable_categories;
                    let hasApps = apps && apps.length > 0;
                    let hasCats = cats && cats.length > 0;
                    let hasPid = !!o.product_id;
                    
                    if (hasApps || hasCats || hasPid) {
                        return this.cart.some(i => {
                            if (i.is_gift) return false;
                            if (hasApps && (apps.includes(i.id) || apps.includes(String(i.id)))) return true;
                            if (hasCats && (cats.includes(i.category_id) || cats.includes(String(i.category_id)))) return true;
                            if (hasPid && (i.id === o.product_id || String(i.id) === String(o.product_id))) return true;
                            return false;
                        });
                    }
                }
                return true;
            });
        },
        get eligibleBogoOffers() {
            return this.offersForCurrentOrder.filter(o => {
                if (o.type !== 'bogo' || this.subtotal < (parseFloat(o.min_spend) || 0)) return false;
                let apps = o.applicable_products;
                if (typeof apps === 'string') { try { apps = JSON.parse(apps); } catch(e) { apps = null; } }
                let cats = o.applicable_categories;
                if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
                const buyQty = parseInt(o.buy_qty) || 1;
                const getQty = parseInt(o.get_qty) || 1;
                return this.cart.some(item => {
                    const baseQty = parseInt(item._bogoBaseQuantity ?? item.quantity) || 0;
                    if (item.is_gift || baseQty < buyQty) return false;
                    // Product search replaces this.products with only the current
                    // result page. Keep using the cart's product snapshot when its
                    // SKU is no longer in those results; otherwise stock resolves to
                    // zero and a still-valid BOGO is incorrectly dropped.
                    const p = this.products.find(x => String(x.id) === String(item.id)) || item._product || item;
                    const cid = p && p.category_id != null ? String(p.category_id) : null;
                    const matches = ((!apps || apps.length === 0) && (!cats || cats.length === 0))
                        || (apps && apps.length > 0 && (apps.includes(item.id) || apps.includes(String(item.id))) )
                        || (cats && cats.length > 0 && cid && (cats.includes(cid) || cats.includes(String(cid))));
                    if (!matches) return false;
                    const requiredQty = baseQty + Math.floor(baseQty / buyQty) * getQty;
                    const maxAllowed = this.getMaxAllowedStock(p);
                    return maxAllowed === null || maxAllowed === undefined || requiredQty <= maxAllowed;
                });
            });
        },
        get eligibleFreeProductOffers() {
            return this.offersForCurrentOrder.filter(o => {
                if (o.type !== 'free_product' || !o.product_id || this.subtotal < (parseFloat(o.min_spend) || 0)) return false;
                let apps = o.applicable_products;
                if (typeof apps === 'string') { try { apps = JSON.parse(apps); } catch(e) { apps = null; } }
                let cats = o.applicable_categories;
                if (typeof cats === 'string') { try { cats = JSON.parse(cats); } catch(e) { cats = null; } }
                if ((!apps || apps.length === 0) && (!cats || cats.length === 0)) return true;
                const triggerQty = this.cart.reduce((total, item) => {
                    if (item.is_gift) return total;
                    const productMatch = apps && apps.length > 0 && (apps.includes(item.id) || apps.includes(String(item.id)));
                    const categoryMatch = cats && cats.length > 0 && (cats.includes(item.category_id) || cats.includes(String(item.category_id)));
                    return total + (productMatch || categoryMatch ? (parseInt(item.quantity) || 0) : 0);
                }, 0);
                return triggerQty >= (parseInt(o.buy_qty) || 1);
            });
        },
        get offerCandidates() {
            const orderOffers = this.availableOrderOffers.filter(o => {
                const cashback = this.offerCashbackAmount(o);
                return this.orderOfferDiscount(o) > 0 || cashback > 0;
            });
            return [...orderOffers, ...this.eligibleBogoOffers, ...this.eligibleFreeProductOffers];
        },
        get activeOfferId() {
            const candidates = this.offerCandidates;
            // Keep an already-applied offer selected while it remains eligible.
            // A newly added cart item can make other offers eligible, but should
            // not silently remove the customer's current BOGO selection.
            if (this.appliedOfferId && candidates.some(o => String(o.id) === String(this.appliedOfferId))) return this.appliedOfferId;
            if (!this.offerSelectionTouched && candidates.length > 1) return null;
            return !this.offerSelectionTouched && candidates.length === 1 ? candidates[0].id : null;
        },
        syncOfferSelection() {
            const candidates = this.offerCandidates;
            if (this.appliedOfferId && !candidates.some(o => String(o.id) === String(this.appliedOfferId))) {
                this.appliedOfferId = null;
                this.offerSelectionTouched = Boolean(this.editingOrderId);
            }
            if (!this.appliedOfferId && !this.offerSelectionTouched && candidates.length === 1) {
                this.appliedOfferId = candidates[0].id;
            }
        },
        selectOffer(offerId) {
            const candidates = this.offerCandidates;
            if (!candidates.some(o => String(o.id) === String(offerId))) return;
            if (String(this.activeOfferId) === String(offerId) && candidates.length === 1) return;
            const previousOfferId = this.appliedOfferId;
            const previousTouched = this.offerSelectionTouched;
            this.appliedOfferId = String(this.activeOfferId) === String(offerId) ? null : offerId;
            this.offerSelectionTouched = true;
            if (!this.reconcileSelectedBogoQuantities()) {
                this.appliedOfferId = previousOfferId;
                this.offerSelectionTouched = previousTouched;
                this.reconcileSelectedBogoQuantities();
                return;
            }
            this.evaluateFreeProducts();
        },
        removeOffer(offerId) {
            if (String(this.activeOfferId) !== String(offerId)) return;
            const previousOfferId = this.appliedOfferId;
            const previousTouched = this.offerSelectionTouched;
            this.appliedOfferId = null;
            this.offerSelectionTouched = true;
            if (!this.reconcileSelectedBogoQuantities()) {
                this.appliedOfferId = previousOfferId;
                this.offerSelectionTouched = previousTouched;
                this.reconcileSelectedBogoQuantities();
                return;
            }
            this.evaluateFreeProducts();
        },
        reconcileSelectedBogoQuantities() {
            const offer = this.selectedBogoOffer;
            const updates = [];
            for (const item of this.cart) {
                if (item.is_gift) continue;
                const baseQty = parseInt(item._bogoBaseQuantity ?? item.quantity) || 0;
                item._bogoBaseQuantity = baseQty;
                let desiredQty = baseQty;
                const match = offer ? this.getBogoMatch(item.id) : null;
                if (match) {
                    const buyQty = parseInt(match.buy_qty) || 1;
                    const getQty = parseInt(match.get_qty) || 1;
                    desiredQty += Math.floor(baseQty / buyQty) * getQty;
                }
                const product = item._product || this.products.find(p => String(p.id) === String(item.id));
                const maxAllowed = product ? this.getMaxAllowedStock(product) : item.available;
                if (maxAllowed !== null && maxAllowed !== undefined && desiredQty > maxAllowed) {
                    window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'warning', message: 'Not enough stock to apply this BOGO offer.' } }));
                    return false;
                }
                updates.push([item, desiredQty]);
            }
            updates.forEach(([item, quantity]) => { item.quantity = quantity; });
            return true;
        },
        orderOfferDiscount(o) {
            if (!o || !['order_discount', 'category_discount'].includes(o.type)) return 0;
            if ((parseFloat(o.min_spend)||0) > this.subtotal) return 0;
            
            const eligibleSubtotal = this.offerEligibleSubtotal(o);
            
            if (eligibleSubtotal <= 0) return 0;

            let d = o.discount_type === 'percentage' ? eligibleSubtotal * (parseFloat(o.value) / 100) : parseFloat(o.value);
            if ((parseFloat(o.max_discount)||0) > 0) d = Math.min(d, parseFloat(o.max_discount));
            return Math.min(d, eligibleSubtotal);
        },
        get bestOrderOffer() {
            return this.availableOrderOffers.find(o => String(o.id) === String(this.activeOfferId)) || null;
        },
        get orderOfferDiscountAmount() {
            const best = this.bestOrderOffer;
            return best ? this.orderOfferDiscount(best) : 0;
        },
        get couponDiscount() {
            if (!this.couponApplied || !this.appliedCouponObj || !this.couponIsApplicable(this.appliedCouponObj)) return 0;
            const c = this.appliedCouponObj;
            if (c.type === 'free_shipping' || c.type === 'free_product') return 0;
            if ((parseFloat(c.min_spend) || 0) > this.subtotal) return 0;
            
            // Check applicable/excluded
            const eligibleSubtotal = this.couponApplicableSubtotal(c);

            if (eligibleSubtotal <= 0) return 0;

            let d = c.type === 'percentage' ? eligibleSubtotal * (parseFloat(c.value) / 100) : parseFloat(c.value);
            if ((parseFloat(c.max_discount) || 0) > 0) d = Math.min(d, parseFloat(c.max_discount));
            return Math.min(d, eligibleSubtotal);
        },
        get totalDiscount() { return Math.min(this.subtotal, this.bogoDiscount + this.couponDiscount + this.orderOfferDiscountAmount); },
        get grandTotal() { 
            let shipping = this.shippingFee;
            if (this.couponApplied && this.appliedCouponObj && this.couponIsApplicable(this.appliedCouponObj) && this.appliedCouponObj.type === 'free_shipping') {
                if (this.subtotal >= (parseFloat(this.appliedCouponObj.min_spend) || 0)) {
                    shipping = 0;
                }
            }
            return Math.round(Math.max(0, this.subtotal - this.totalDiscount + this.taxAmount + shipping)); 
        },
        get cashbackSources() {
            let sources = [];
            if (this.couponApplied && this.appliedCouponObj && (parseFloat(this.appliedCouponObj.cashback_percent) > 0 || parseFloat(this.appliedCouponObj.cashback_fixed) > 0)) {
                sources.push('Coupon: ' + this.appliedCouponObj.code + (this.appliedCouponObj.id ? ' (ID: ' + this.appliedCouponObj.id + ')' : ''));
            }
            if (this.bestOrderOffer && (parseFloat(this.bestOrderOffer.cashback_percent) > 0 || parseFloat(this.bestOrderOffer.cashback_fixed) > 0)) {
                sources.push('Offer: ' + this.bestOrderOffer.name + ' (ID: ' + this.bestOrderOffer.id + ')');
            }
            return sources.join(' & ');
        },
        get cashbackEarned() {
            let cashback = 0;
            if (this.couponApplied && this.appliedCouponObj) {
                const c = this.appliedCouponObj;
                cashback += this.couponCashbackAmount(c);
            }
            if (this.bestOrderOffer) {
                const o = this.bestOrderOffer;
                cashback += this.offerCashbackAmount(o);
            }
            return Math.round(cashback * 100) / 100;
        },

        async applyCoupon(codeToApply = null) {
            const code = (codeToApply || this.couponInputTemp || this.couponCode).toUpperCase().trim();
            if (!code) return;
            const requestId = ++this._couponRequestId;
            if (this.editingOrderId && this.originalCouponCode && String(code).toUpperCase() === String(this.originalCouponCode).toUpperCase()) {
                const savedCoupon = window.__INITIAL_ORDER_COUPON__;
                if (savedCoupon && this.couponIsApplicable(savedCoupon)) {
                    this.couponCode = savedCoupon.code;
                    this.appliedCouponObj = { ...savedCoupon, _isSavedOrderCoupon: true };
                    this.couponApplied = true;
                    this.couponInputTemp = '';
                    bootstrap.Modal.getInstance(document.getElementById('promotionsModal'))?.hide();
                    await this.evaluateFreeProducts();
                    return;
                }
            }
            try {
                const res = await fetch('/admin/coupons/validate', {method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Accept':'application/json'}, body:JSON.stringify({code,type:this.orderType,party_id:this.partyId,warehouse_id:this.warehouseId,selected_offer_id:this.activeOfferId,subtotal:this.subtotal,items:this.cart.map(item=>({product_id:item.id,quantity:item.quantity,is_gift:Boolean(item.is_gift),gift_source:item.gift_source || null}))})});
                const json = await res.json();
                if (requestId !== this._couponRequestId) return;
                if (!res.ok) throw new Error(Object.values(json.errors || {}).flat().join(' ') || json.message || 'Could not validate coupon.');
                if (json.valid) {
                    this.couponCode = code;
                    this.appliedCouponObj = json.coupon;
                    this.couponApplied = true;
                    this.couponInputTemp = ''; // clear temp
                    bootstrap.Modal.getInstance(document.getElementById('promotionsModal'))?.hide();
                    await this.evaluateFreeProducts();
                } else {
                    this.appliedCouponObj = null;
                    this.couponApplied = false;
                    await this.evaluateFreeProducts();
                }
                window.dispatchEvent(new CustomEvent('notify',{detail:{type:json.valid?'success':'error',message:json.message}}));
            } catch (error) {
                if (requestId === this._couponRequestId) window.dispatchEvent(new CustomEvent('notify', {detail:{type:'error',message:error.message || 'Could not validate coupon. Please retry.'}}));
            }
        },

        async removeCoupon() { ++this._couponRequestId; this.couponCode=''; this.appliedCouponObj=null; this.couponApplied=false; await this.evaluateFreeProducts(); },

        editOrder(orderId) {
            const query = new URLSearchParams();
            if (this.partyId) query.set('customer_id', this.partyId);
            query.set('order_id', orderId);
            query.set('step', 'review');
            window.location.href = `/admin/orders/create?${query.toString()}`;
        },

        cancelOrder(orderId, orderNo) {
            this.cancelModalOrder = { id: orderId, orderNumber: orderNo };
            this.cancelReason = '';
            this.cancelNotes = '';
            new bootstrap.Modal(document.getElementById('cancelOrderModal')).show();
        },
        async submitCancelOrder() {
            if (!this.cancelReason) {
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'danger', message: 'Please select a reason for cancellation' }}));
                return;
            }
            try {
                const res = await fetch(`/admin/orders/${this.cancelModalOrder.id}/cancel`, {
                    method: 'POST', 
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                    body: JSON.stringify({ reason: this.cancelReason, notes: this.cancelNotes })
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || json.error || 'Failed to cancel order');
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'success', message: json.message || 'Order cancelled successfully' }}));
                bootstrap.Modal.getInstance(document.getElementById('cancelOrderModal')).hide();
                this.loadAddresses();
            } catch (e) {
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'danger', message: e.message }}));
            }
        },

        buildCartPayload() {
            return this.cart.map(item => {
                const base = item.quantity * (parseFloat(item.price)||0);
                const disc = this.lineTotal(item) < base ? base - this.lineTotal(item) : 0;
                const tax = this.lineTotal(item) * ((parseFloat(item.taxRate)||0)/100);
                return { 
                    product_id: item.id, 
                    quantity: item.quantity, 
                    unit_price: item.price, 
                    discount_amount: parseFloat(disc.toFixed(2)), 
                    tax_amount: parseFloat(tax.toFixed(2)), 
                    total_amount: parseFloat(this.lineTotal(item).toFixed(2)),
                    is_gift: item.is_gift ? 1 : 0,
                    gift_source: item.gift_source || null
                };
            });
        },

        buildOrderPayload() {
            return {
                    order_id: this.editingOrderId || null,
                    type: this.orderType,
                    party_id: this.partyId,
                    warehouse_id: this.warehouseId,
                    shipping_address_id: this.shippingAddressId || null,
                    billing_address_id: this.sameAsShipping ? (this.shippingAddressId || null) : (this.billingAddressId || null),
                    order_date: this.orderDate,
                    items: this.buildCartPayload(),
                    status: this.orderStatus,
                    future_order_date: this.orderStatus === 'future_order' ? this.futureOrderDate : null,
                    coupon_code: this.couponApplied ? this.couponCode : null,
                    applied_offer_id: this.bestOrderOffer ? this.bestOrderOffer.id : null,
                    selected_offer_id: this.activeOfferId,
                    applied_bogo_ids: this.appliedBogoIds,
                    total_amount: parseFloat(this.subtotal.toFixed(2)),
                    tax_amount: parseFloat(this.taxAmount.toFixed(2)),
                    discount_amount: parseFloat(this.totalDiscount.toFixed(2)),
                    net_amount: parseFloat(this.grandTotal.toFixed(2)),
                    cashback_earned: this.cashbackEarned,
                    use_wallet_balance: this.useWalletBalance ? 1 : 0,
                };
        },
        validateOrderDraft() {
            this.formErrors = [];
            if (!this.partyId) { this.formErrors.push('Please select a customer.'); return false; }
            if (!this.warehouseId) { this.formErrors.push('Please select a warehouse.'); return false; }
            if (!this.shippingAddressId) { this.formErrors.push('Please select a shipping address.'); return false; }
            if (!this.sameAsShipping && !this.billingAddressId) { this.formErrors.push('Please select a billing address.'); return false; }
            if (this.cart.length === 0) { this.formErrors.push('Cart is empty.'); return false; }
            if (this.orderStatus === 'future_order' && !this.futureOrderDate) { this.formErrors.push('Please set future order date.'); return false; }
            if (!this.orderDate) this.formErrors.push('Please select an order date.');
            if (this.cart.some(item => !Number.isFinite(Number(item.quantity)) || Number(item.quantity) <= 0)) {
                this.formErrors.push('Every item must have a valid quantity greater than zero.');
            }
            return this.formErrors.length === 0;
        },
        async fetchServerQuote() {
            if (this.quoting) return null;
            if (!this.validateOrderDraft()) return null;
            this.quoting = true;
            this.serverQuote = null;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 30000);
            try {
                const payload = this.buildOrderPayload();
                const res = await fetch(@json(route('orders.preview', [], false)), {
                    signal: controller.signal,
                    credentials: 'same-origin',
                    method: 'POST', headers: {'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
                    body: JSON.stringify(payload)
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const messages = {
                        401: 'Your session has expired. Sign in again, then retry.',
                        403: 'You do not have permission to calculate this order. Contact an administrator.',
                        419: 'Your session has expired. Refresh this page and sign in again if required.',
                        429: 'Too many requests. Please wait a moment and retry.',
                    };
                    this.formErrors = Object.values(json.errors || {}).flat();
                    if (!this.formErrors.length) this.formErrors = [messages[res.status] || (res.status >= 500 ? 'The server could not calculate totals. Please retry or contact an administrator.' : json.message) || 'Could not calculate the current order total.'];
                    return null;
                }
                if (JSON.stringify(this.buildOrderPayload()) !== JSON.stringify(payload)) {
                    this.formErrors = ['The cart changed while calculating totals. Review it again.'];
                    return null;
                }
                if (!json.quote || !/^[a-f0-9]{64}$/.test(json.quote.quote_hash || '') || !Number.isFinite(json.quote.grand_total)) {
                    this.formErrors = ['The server returned an invalid order quote. Refresh the page and retry.'];
                    return null;
                }
                this.serverQuote = json.quote;
                return json.quote;
            } catch (error) {
                this.formErrors = [error.name === 'AbortError' ? 'Calculating totals timed out. Please retry.' : 'Could not fetch the order quote. Check your connection and retry.'];
                return null;
            } finally { clearTimeout(timeout); this.quoting = false; }
        },
        async saveOrderData() {
            this.formErrors = [];
            if (!this.validateOrderDraft()) return false;

            try {
                const previousQuote = this.serverQuote?.quote_hash;
                const quote = await this.fetchServerQuote();
                if (!quote) return false;
                if (!previousQuote || previousQuote !== quote.quote_hash) {
                    this.formErrors = ['Please review the current server totals before saving. Prices or benefits may have changed.'];
                    new bootstrap.Modal(document.getElementById('orderReviewModal')).show();
                    return false;
                }
                const payload = { ...this.buildOrderPayload(), expected_quote: quote.quote_hash, expected_wallet_amount: quote.wallet_amount_used };
                const url = this.editingOrderId ? `/admin/orders/${this.editingOrderId}` : '/admin/orders';
                const res = await fetch(url, { 
                    method: this.editingOrderId ? 'PUT' : 'POST', 
                    headers: {
                        'Content-Type':'application/json',
                        'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,
                        'Accept':'application/json'
                    }, 
                    body:JSON.stringify(payload) 
                });
                
                const json = await res.json();
                if (!res.ok) {
                    this.formErrors = Object.values(json.errors||{}).flat();
                    if (!this.formErrors.length && json.message) this.formErrors.push(json.message);
                    return false;
                }
                if (json && json.data && json.data.id) {
                    this.editingOrderId = json.data.id;
                }
                
                return true;
            } catch(e) {
                this.formErrors.push('An unexpected error occurred while saving the order data.');
                return false;
            }
        },

        async submitConfirmation() {
            this.formErrors = [];
            if (!this.editingOrderId) {
                this.formErrors.push('Select an existing order before confirming it.');
                return;
            }
            if (this.confirmAction === 'schedule') {
                if (!this.scheduleReason) this.formErrors.push('Please provide a reason for rescheduling.');
                if (!this.scheduledConfirmDate) this.formErrors.push('Please select a scheduled date.');
            }
            if (this.formErrors.length > 0) return;

            this.placing = true;
            try {
                // FIRST: Save the order changes (if any)
                const isSaved = await this.saveOrderData();
                if (!isSaved) return; // Halt if save failed

                // SECOND: Confirm the order
                const payload = {
                    action: this.confirmAction,
                    reason: this.scheduleReason,
                    scheduled_date: this.scheduledConfirmDate,
                    notes: this.confirmNotes
                };
                
                const response = await fetch(`/admin/orders/${this.editingOrderId}/confirm`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify(payload)
                });
                
                const data = await response.json();
                
                if (!response.ok) {
                    this.formErrors = Object.values(data.errors || {}).flat();
                    if (!this.formErrors.length && data.error) this.formErrors.push(data.error);
                    if (!this.formErrors.length && data.message) this.formErrors.push(data.message);
                    if (!this.formErrors.length) this.formErrors.push('Failed to confirm order.');
                    return;
                }

                let finalMessage = this.confirmAction === 'schedule' 
                    ? 'Order updated and scheduled for follow-up!' 
                    : 'Order updated and successfully confirmed!';
                    
                this.isCallLoggedOrClosed = true;
                window.location.href = '{{ route("orders") }}?success=' + encodeURIComponent(finalMessage);
            } catch (error) {
                this.formErrors.push(error.message);
            } finally {
                this.placing = false;
            }
        },
        
        async openOrderReviewModal() {
            this.formErrors = [];
            if (!this.partyId) { this.formErrors.push('Please select a customer.'); return; }
            if (this.cart.length === 0) { this.formErrors.push('Cart is empty.'); return; }
            if (!this.shippingAddressId) { 
                this.formErrors.push('Please select a shipping address.'); return; 
            } else {
                const shippingAddress = this.addresses.find(a => String(a.id) === String(this.shippingAddressId));
                if (shippingAddress && (!shippingAddress.address_line_1 || !shippingAddress.address_line_1.trim())) {
                    this.formErrors.push('Shipping address is missing Address Line 1.'); return;
                }
            }
            
            if (!this.sameAsShipping) {
                if (!this.billingAddressId) { 
                    this.formErrors.push('Please select a billing address.'); return; 
                } else {
                    const billingAddress = this.addresses.find(a => String(a.id) === String(this.billingAddressId));
                    if (billingAddress && (!billingAddress.address_line_1 || !billingAddress.address_line_1.trim())) {
                        this.formErrors.push('Billing address is missing Address Line 1.'); return;
                    }
                }
            }
            if (!this.warehouseId) { this.formErrors.push('Please select a warehouse.'); return; }
            
            if (!await this.fetchServerQuote()) return;
            const modalEl = document.getElementById('orderReviewModal');
            if (modalEl) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            }
        },

        async confirmPlaceOrder() {
            const modalEl = document.getElementById('orderReviewModal');
            if (modalEl) {
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            }
            if (this.isConfirmMode) await this.submitConfirmation();
            else await this.placeOrder();
        },

        async placeOrder() {
            const wasEditing = Boolean(this.editingOrderId);
            if (this.placing) return;
            this.placing = true;
            try {
                const isSaved = await this.saveOrderData();
                if (!isSaved) return;
                
                localStorage.removeItem(`ecommerce_create_order_cart_${this.partyId}`);
                this.cart = [];
                this.serverQuote = null;
                const successMsg = wasEditing ? 'Order Updated!' : 'Order Placed!';
                window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'success', message: successMsg } }));
                
                // Clear the global order cache so old item quantities aren't artificially added to stock
                window.__INITIAL_ORDER_TO_EDIT__ = null;
                this.originalOrder = null;
                
                // Clear the form fields to fully "refresh" the internal state natively
                this.orderStatus = 'pending';
                this.futureOrderDate = '';
                this.couponCode = '';
                this.couponApplied = false;
                this.appliedCouponObj = null;
                this.appliedOfferId = null;
                this.offerSelectionTouched = false;
                this.useWalletBalance = false;
                this.formErrors = [];
                
                await this.loadAddresses(); // Refresh the customer's recent orders list and wallet balance
                this.searchProducts(); // Refresh the products list to update inventory stock
                this.activeTab = 'customer'; // Revert back to the customer profile natively
                
                if (this.editingOrderId) {
                    this.editingOrderId = null;
                    this.editingOrderNo = null;
                    const url = new URL(window.location.href);
                    url.searchParams.delete('order_id');
                    url.searchParams.delete('step');
                    window.history.pushState({}, '', url);
                }
            } catch(e) { 
                this.formErrors.push('An unexpected error occurred.'); 
            } finally { 
                this.placing = false; 
            }
        },

        getStatusTheme(status) {
            if (!status) return 'secondary';
            const themes = {
                future_order: 'secondary',
                pending: 'secondary',
                unfulfillable: 'danger',
                pending_confirmation: 'warning',
                confirmed: 'info',
                processing: 'primary',
                ready_to_ship: 'dark',
                dispatched: 'info',
                delivery_attempted: 'danger',
                delivered: 'success',
                cancelled: 'danger',
                return_requested: 'warning',
                returned: 'danger'
            };
            return themes[String(status).toLowerCase()] || 'secondary';
        },

        getOrderReturn(order) {
            if (!order) return null;
            const returns = order.order_returns || order.orderReturns || [];
            if (!returns.length) return null;
            return returns[returns.length - 1];
        }
    };
}
</script>
@endpush
@push('modals')
<x-add-customer-modal />
<x-customer-address-modal />
<x-call-tagging-modal />

<x-complaint-modal />

<!-- Action Blocked Modal -->
<div class="modal fade" id="actionBlockedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger bg-opacity-10 border-bottom-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center pt-0">
                <div class="text-bg-danger-subtle text-danger-emphasis rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px;">
                    <i class="bi bi-shield-lock-fill fs-1"></i>
                </div>
                <h5 class="fw-bold mb-2 text-danger">Action Blocked</h5>
                <p class="text-body-secondary mb-0 small">You must <strong>Log a Call</strong> or explicitly <strong>Close the Profile</strong> before leaving this page.</p>
            </div>
            <div class="modal-footer border-top-0 justify-content-center pb-4 pt-0">
                <button type="button" class="btn btn-danger px-4 shadow-sm rounded-pill" data-bs-dismiss="modal">I Understand</button>
            </div>
        </div>
    </div>
</div>
@endpush

@endsection
