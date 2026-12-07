<div class="pos-command-bar" x-data="{ posSection: 'products' }">
    <nav class="pos-workspace-nav" aria-label="Customer POS sections">
        <button type="button" :class="{'is-current': posSection === 'products'}" @click="posSection = 'products'; scrollToSection('catalog-section')"><i class="bi bi-grid"></i> Products</button>
        <button type="button" :class="{'is-current': posSection === 'customer'}" @click="posSection = 'customer'; showCustomerWorkspace = true; $nextTick(() => scrollToSection('customer-workspace'))"><i class="bi bi-person"></i> Customer</button>
        <button type="button" :class="{'is-current': posSection === 'addresses'}" @click="posSection = 'addresses'; showCustomerWorkspace = true; showCustomerAddresses = true; $nextTick(() => scrollToSection('addresses-section'))"><i class="bi bi-geo-alt"></i> Addresses</button>
        <button type="button" :class="{'is-current': posSection === 'activity'}" @click="posSection = 'activity'; bottomTab = 'history'; scrollToSection('pos-order-activity')"><i class="bi bi-clock-history"></i> Activity</button>
        <button type="button" data-bs-toggle="modal" data-bs-target="#promotionsModal"><i class="bi bi-ticket-perforated-fill"></i> Offers</button>
    </nav>
    <div class="pos-cart-actions">
        <button type="button" class="pos-basket-summary" @click="scrollToSection('pos-checkout')" aria-label="Go to current order">
            <span class="pos-basket-icon"><i class="bi bi-bag"></i><span x-text="cart.length">0</span></span>
            <span class="pos-cart-label">Cart</span>
            <i class="bi bi-chevron-down"></i>
        </button>
        @include('orders.partials.profile-actions')
    </div>
</div>
