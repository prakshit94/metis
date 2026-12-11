@php
    $current = request()->route() ? request()->route()->getName() : 'dashboard';

    // Detail and editor pages belong to the same navigation item as their list.
    foreach ([
        'customers.' => 'customers',
        'orders.' => 'orders',
        'invoices.' => 'invoices.index',
        'payments.' => 'payments.index',
        'returns.' => 'returns.index',
        'targets.' => 'targets.index',
    ] as $prefix => $destination) {
        if (Str::startsWith($current ?? '', $prefix)) {
            $current = $destination;
            break;
        }
    }
@endphp

<!-- Sidebar -->
<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-content">

        <div class="px-3 mb-2 mt-2 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted small fw-bold text-uppercase text-truncate pe-2">Navigation</span>
                <button type="button" class="btn btn-sm btn-link text-body-secondary p-1 text-decoration-none d-inline-flex align-items-center gap-1" id="toggle-all-menus" title="Show menus" aria-label="Show all navigation menus">
                    <i class="bi bi-arrows-expand" aria-hidden="true"></i><span class="small sidebar-menu-toggle-label">Show menus</span>
                </button>
                <button type="button" class="btn btn-sm btn-link text-body-secondary d-lg-none p-1" data-sidebar-close aria-label="Close navigation">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            @if(Auth::user()?->lob_state_name)
                <div class="mt-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">
                        <i class="bi bi-geo-alt-fill me-1"></i>LOB: {{ Auth::user()->lob_state_name }}
                    </span>
                </div>
            @endif
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var btn = document.getElementById('toggle-all-menus');
                if(btn) {
                    const updateMenuLabel = () => {
                        const anyOpen = !!document.querySelector('.admin-sidebar .collapse.show');
                        btn.querySelector('span').textContent = anyOpen ? 'Hide menus' : 'Show menus';
                        btn.title = anyOpen ? 'Hide menus' : 'Show menus';
                        btn.setAttribute('aria-label', anyOpen ? 'Hide all navigation menus' : 'Show all navigation menus');
                    };
                    document.getElementById('admin-sidebar').addEventListener('shown.bs.collapse', updateMenuLabel);
                    document.getElementById('admin-sidebar').addEventListener('hidden.bs.collapse', updateMenuLabel);
                    updateMenuLabel();
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        var collapses = document.querySelectorAll('.admin-sidebar .collapse');
                        var anyOpen = Array.from(collapses).some(c => c.classList.contains('show'));
                        
                        collapses.forEach(c => {
                            var bsCollapse = window.bootstrap.Collapse.getInstance(c);
                            if (!bsCollapse) {
                                bsCollapse = new window.bootstrap.Collapse(c, {toggle: false});
                            }
                            if (anyOpen) {
                                bsCollapse.hide();
                            } else {
                                bsCollapse.show();
                            }
                        });
                    });
                }
            });
        </script>

        <nav class="sidebar-nav" aria-label="Sidebar navigation">
            <ul class="nav flex-column gap-1">

                @can('dashboard-view')
                <li class="nav-item">
                    <a class="nav-link {{ $current === 'dashboard' ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Dashboard</span>
                    </a>
                </li>
                @endcan

                @canany(['analytics-view', 'reports-view', 'target-view', 'target-view-all'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['analytics', 'reports', 'targets.index']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#overviewSubmenu"
                       aria-expanded="{{ in_array($current, ['analytics', 'reports', 'targets.index']) ? 'true' : 'false' }}"
                       aria-controls="overviewSubmenu">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Performance &amp; Reports</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['analytics', 'reports', 'targets.index']) ? 'show' : '' }}" id="overviewSubmenu">
                        <ul class="nav nav-submenu">
                            @can('analytics-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'analytics' ? 'active' : '' }}" href="{{ route('analytics') }}">
                                    <i class="bi bi-bar-chart-line-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Business Analytics</span>
                                </a>
                            </li>
                            @endcan

                            @can('reports-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'reports' ? 'active' : '' }}" href="{{ route('reports') }}">
                                    <i class="bi bi-file-earmark-bar-graph-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Reports</span>
                                </a>
                            </li>
                            @endcan

                            @canany(['target-view', 'target-view-all'])
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'targets.index' ? 'active' : '' }}" href="{{ route('targets.index') }}">
                                    <i class="bi bi-award-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Targets &amp; Progress</span>
                                </a>
                            </li>
                            @endcanany
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['customer-view', 'village-view', 'calltag-view', 'settings-view', 'orders.view', 'invoices.view', 'payments.view', 'returns.view', 'refunds.view', 'credit-notes.view', 'complaints.view', 'orderreason-view', 'promotions-view', 'coupon-view'])
                <li class="nav-item sidebar-section-label mt-3">
                    <small class="text-muted px-3 text-uppercase fw-bold">Sales &amp; Customers</small>
                </li>
                @endcanany

                @canany(['customer-view', 'village-view', 'calltag-view', 'settings-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['customers', 'villages', 'call-tags.index', 'customer-settings.index']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#crmSubmenu"
                       aria-expanded="{{ in_array($current, ['customers', 'villages', 'call-tags.index', 'customer-settings.index']) ? 'true' : 'false' }}"
                       aria-controls="crmSubmenu">
                        <i class="bi bi-people-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Customers</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['customers', 'villages', 'call-tags.index', 'customer-settings.index']) ? 'show' : '' }}" id="crmSubmenu">
                        <ul class="nav nav-submenu">
                            @can('customer-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'customers' ? 'active' : '' }}" href="{{ route('customers') }}">
                                    <i class="bi bi-person-lines-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Customers</span>
                                </a>
                            </li>
                            @endcan
                            @can('village-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'villages' ? 'active' : '' }}" href="{{ route('villages') }}">
                                    <i class="bi bi-geo-alt-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Village Directory</span>
                                </a>
                            </li>
                            @endcan
                            @can('calltag-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'call-tags.index' ? 'active' : '' }}" href="{{ route('call-tags.index') }}">
                                    <i class="bi bi-tags"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Call Labels</span>
                                </a>
                            </li>
                            @endcan
                            @can('settings-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'customer-settings.index' ? 'active' : '' }}" href="{{ route('customer-settings.index') }}">
                                    <i class="bi bi-gear-wide-connected"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Customer Settings</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['orders.view', 'invoices.view', 'payments.view', 'returns.view', 'refunds.view', 'credit-notes.view', 'complaints.view', 'orderreason-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['orders', 'invoices.index', 'payments.index', 'returns.index', 'refunds.index', 'credit-notes.index', 'complaints.index', 'order.reasons']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#orderManagementSubmenu"
                       aria-expanded="{{ in_array($current, ['orders', 'invoices.index', 'payments.index', 'returns.index', 'refunds.index', 'credit-notes.index', 'complaints.index', 'order.reasons']) ? 'true' : 'false' }}"
                       aria-controls="orderManagementSubmenu">
                        <i class="bi bi-cart-check-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Orders &amp; Payments</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['orders', 'invoices.index', 'payments.index', 'returns.index', 'refunds.index', 'credit-notes.index', 'complaints.index', 'order.reasons']) ? 'show' : '' }}" id="orderManagementSubmenu">
                        <ul class="nav nav-submenu">
                            @can('orders.view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'orders' ? 'active' : '' }}" href="{{ route('orders') }}">
                                    <i class="bi bi-bag-check-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Orders</span>
                                </a>
                            </li>
                            @endcan
                            @can('invoices.view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'invoices.index' ? 'active' : '' }}" href="{{ route('invoices.index') }}">
                                    <i class="bi bi-receipt"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Invoices</span>
                                </a>
                            </li>
                            @endcan
                            @can('payments.view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'payments.index' ? 'active' : '' }}" href="{{ route('payments.index') }}">
                                    <i class="bi bi-credit-card"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Payments</span>
                                </a>
                            </li>
                            @endcan
                            @can('returns.view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'returns.index' ? 'active' : '' }}" href="{{ route('returns.index') }}">
                                    <i class="bi bi-arrow-return-left"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Product Returns</span>
                                </a>
                            </li>
                            @endcan
                            @can('refunds.view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'refunds.index' ? 'active' : '' }}" href="{{ route('refunds.index') }}">
                                    <i class="bi bi-cash-coin"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Refunds</span>
                                </a>
                            </li>
                            @endcan
                            @can('credit-notes.view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'credit-notes.index' ? 'active' : '' }}" href="{{ route('credit-notes.index') }}">
                                    <i class="bi bi-receipt-cutoff"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Credit Notes</span>
                                </a>
                            </li>
                            @endcan
                            @can('complaints.view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'complaints.index' ? 'active' : '' }}" href="{{ route('complaints.index') }}">
                                    <i class="bi bi-headset"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Customer Complaints</span>
                                </a>
                            </li>
                            @endcan
                            @can('orderreason-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'order.reasons' ? 'active' : '' }}" href="{{ route('order.reasons') }}">
                                    <i class="bi bi-list-task"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Order Reasons</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['promotions-view', 'coupon-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['promotions.offers', 'promotions.coupons', 'referrals.programs.index']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#marketingSubmenu"
                       aria-expanded="{{ in_array($current, ['promotions.offers', 'promotions.coupons', 'referrals.programs.index']) ? 'true' : 'false' }}"
                       aria-controls="marketingSubmenu">
                        <i class="bi bi-megaphone-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Offers &amp; Promotions</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['promotions.offers', 'promotions.coupons', 'referrals.programs.index']) ? 'show' : '' }}" id="marketingSubmenu">
                        <ul class="nav nav-submenu">
                            @can('promotions-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'promotions.offers' ? 'active' : '' }}" href="{{ route('promotions.offers') }}">
                                    <i class="bi bi-star-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Offers</span>
                                </a>
                            </li>
                            @endcan
                            @can('coupon-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'promotions.coupons' ? 'active' : '' }}" href="{{ route('promotions.coupons') }}">
                                    <i class="bi bi-ticket-perforated-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Discount Coupons</span>
                                </a>
                            </li>
                            @endcan
                            @can('promotions-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'referrals.programs.index' ? 'active' : '' }}" href="{{ route('referrals.programs.index') }}">
                                    <i class="bi bi-diagram-3-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Customer Referrals</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['product-view', 'category-view', 'brand-view', 'productattribute-view', 'unitofmeasure-view', 'hsncode-view', 'taxrate-view', 'warehouse-dashboard-view', 'stockmanagement-view', 'stocktransfer-view', 'inventoryadjustment-view'])
                <li class="nav-item sidebar-section-label mt-3">
                    <small class="text-muted px-3 text-uppercase fw-bold">Catalog &amp; Inventory</small>
                </li>
                @endcanany

                @canany(['product-view', 'category-view', 'brand-view', 'productattribute-view', 'unitofmeasure-view', 'hsncode-view', 'taxrate-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['catalog.products', 'catalog.categories', 'catalog.brands', 'catalog.attributes', 'catalog.uom', 'catalog.hsn-codes', 'catalog.tax-rates']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#catalogSubmenu"
                       aria-expanded="{{ in_array($current, ['catalog.products', 'catalog.categories', 'catalog.brands', 'catalog.attributes', 'catalog.uom', 'catalog.hsn-codes', 'catalog.tax-rates']) ? 'true' : 'false' }}"
                       aria-controls="catalogSubmenu">
                        <i class="bi bi-shop-window"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Product Catalog</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['catalog.products', 'catalog.categories', 'catalog.brands', 'catalog.attributes', 'catalog.uom', 'catalog.hsn-codes', 'catalog.tax-rates']) ? 'show' : '' }}" id="catalogSubmenu">
                        <ul class="nav nav-submenu">
                            @can('product-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.products' ? 'active' : '' }}" href="{{ route('catalog.products') }}">
                                    <i class="bi bi-box-seam-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Products</span>
                                </a>
                            </li>
                            @endcan
                            @can('category-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.categories' ? 'active' : '' }}" href="{{ route('catalog.categories') }}">
                                    <i class="bi bi-diagram-3-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Product Categories</span>
                                </a>
                            </li>
                            @endcan
                            @can('brand-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.brands' ? 'active' : '' }}" href="{{ route('catalog.brands') }}">
                                    <i class="bi bi-patch-check-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Brands</span>
                                </a>
                            </li>
                            @endcan
                            @can('productattribute-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.attributes' ? 'active' : '' }}" href="{{ route('catalog.attributes') }}">
                                    <i class="bi bi-sliders2"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Product Attributes</span>
                                </a>
                            </li>
                            @endcan
                            @can('unitofmeasure-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.uom' ? 'active' : '' }}" href="{{ route('catalog.uom') }}">
                                    <i class="bi bi-rulers"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Measurement Units</span>
                                </a>
                            </li>
                            @endcan
                            @can('hsncode-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.hsn-codes' ? 'active' : '' }}" href="{{ route('catalog.hsn-codes') }}">
                                    <i class="bi bi-upc-scan"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">HSN Tax Codes</span>
                                </a>
                            </li>
                            @endcan
                            @can('taxrate-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.tax-rates' ? 'active' : '' }}" href="{{ route('catalog.tax-rates') }}">
                                    <i class="bi bi-percent"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Tax Rates</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['warehouse-dashboard-view', 'stockmanagement-view', 'stocktransfer-view', 'inventoryadjustment-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['inventory.dashboard', 'inventory.stock-management', 'inventory.stock-transfers', 'inventory.adjustments']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#inventorySubmenu"
                       aria-expanded="{{ in_array($current, ['inventory.dashboard', 'inventory.stock-management', 'inventory.stock-transfers', 'inventory.adjustments']) ? 'true' : 'false' }}"
                       aria-controls="inventorySubmenu">
                        <i class="bi bi-archive-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Inventory &amp; Stock</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['inventory.dashboard', 'inventory.stock-management', 'inventory.stock-transfers', 'inventory.adjustments']) ? 'show' : '' }}" id="inventorySubmenu">
                        <ul class="nav nav-submenu">
                            @can('warehouse-dashboard-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'inventory.dashboard' ? 'active' : '' }}" href="{{ route('inventory.dashboard') }}">
                                    <i class="bi bi-buildings"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Warehouse Dashboard</span>
                                </a>
                            </li>
                            @endcan
                            @can('stockmanagement-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'inventory.stock-management' ? 'active' : '' }}" href="{{ route('inventory.stock-management') }}">
                                    <i class="bi bi-box-seam-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Stock Overview</span>
                                </a>
                            </li>
                            @endcan
                            @can('stocktransfer-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'inventory.stock-transfers' ? 'active' : '' }}" href="{{ route('inventory.stock-transfers') }}">
                                    <i class="bi bi-arrow-left-right"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Stock Transfers</span>
                                </a>
                            </li>
                            @endcan
                            @can('inventoryadjustment-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'inventory.adjustments' ? 'active' : '' }}" href="{{ route('inventory.adjustments') }}">
                                    <i class="bi bi-sliders2"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Stock Adjustments</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['supplier-view', 'purchaseorder-view', 'goodsreceipt-view', 'warehouse-view', 'shipping-view'])
                <li class="nav-item sidebar-section-label mt-3">
                    <small class="text-muted px-3 text-uppercase fw-bold">Purchasing &amp; Shipping</small>
                </li>
                @endcanany

                @canany(['supplier-view', 'purchaseorder-view', 'goodsreceipt-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['procurement.suppliers.index', 'procurement.purchase-orders.index', 'procurement.goods-receipts.index']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#procurementSubmenu"
                       aria-expanded="{{ in_array($current, ['procurement.suppliers.index', 'procurement.purchase-orders.index', 'procurement.goods-receipts.index']) ? 'true' : 'false' }}"
                       aria-controls="procurementSubmenu">
                        <i class="bi bi-truck-flatbed"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Purchasing</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['procurement.suppliers.index', 'procurement.purchase-orders.index', 'procurement.goods-receipts.index']) ? 'show' : '' }}" id="procurementSubmenu">
                        <ul class="nav nav-submenu">
                            @can('supplier-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'procurement.suppliers.index' ? 'active' : '' }}" href="{{ route('procurement.suppliers.index') }}">
                                    <i class="bi bi-truck-flatbed"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Suppliers</span>
                                </a>
                            </li>
                            @endcan
                            @can('purchaseorder-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'procurement.purchase-orders.index' ? 'active' : '' }}" href="{{ route('procurement.purchase-orders.index') }}">
                                    <i class="bi bi-receipt"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Purchase Orders</span>
                                </a>
                            </li>
                            @endcan
                            @can('goodsreceipt-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'procurement.goods-receipts.index' ? 'active' : '' }}" href="{{ route('procurement.goods-receipts.index') }}">
                                    <i class="bi bi-clipboard-check"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Stock Received</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['warehouse-view', 'shipping-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['catalog.warehouses', 'shipping.shipments', 'shipping.services', 'shipping.settings']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#shippingSubmenu"
                       aria-expanded="{{ in_array($current, ['catalog.warehouses', 'shipping.shipments', 'shipping.services', 'shipping.settings']) ? 'true' : 'false' }}"
                       aria-controls="shippingSubmenu">
                        <i class="bi bi-truck"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Warehouses &amp; Shipping</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['catalog.warehouses', 'shipping.shipments', 'shipping.services', 'shipping.settings']) ? 'show' : '' }}" id="shippingSubmenu">
                        <ul class="nav nav-submenu">
                            @can('warehouse-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'catalog.warehouses' ? 'active' : '' }}" href="{{ route('catalog.warehouses') }}">
                                    <i class="bi bi-buildings-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Warehouses</span>
                                </a>
                            </li>
                            @endcan
                            @can('shipping-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'shipping.shipments' ? 'active' : '' }}" href="{{ route('shipping.shipments') }}">
                                    <i class="bi bi-geo-alt-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Shipment Tracking</span>
                                </a>
                            </li>
                            @endcan
                            @can('shipping-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'shipping.services' ? 'active' : '' }}" href="{{ route('shipping.services') }}">
                                    <i class="bi bi-gear-wide-connected"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Delivery Services</span>
                                </a>
                            </li>
                            @endcan
                            @can('shipping-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'shipping.settings' ? 'active' : '' }}" href="{{ route('shipping.settings') }}">
                                    <i class="bi bi-sliders"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Shipping Settings</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['user-view', 'team-view', 'department-view', 'role-view', 'permission-view', 'attendance-view', 'leave-view'])
                <li class="nav-item sidebar-section-label mt-3">
                    <small class="text-muted px-3 text-uppercase fw-bold">People &amp; Organisation</small>
                </li>
                @endcanany

                @canany(['user-view', 'team-view', 'department-view', 'role-view', 'permission-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['users', 'teams', 'departments', 'roles-permissions']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#peopleSubmenu"
                       aria-expanded="{{ in_array($current, ['users', 'teams', 'departments', 'roles-permissions']) ? 'true' : 'false' }}"
                       aria-controls="peopleSubmenu">
                        <i class="bi bi-people-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Users &amp; Organisation</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['users', 'teams', 'departments', 'roles-permissions']) ? 'show' : '' }}" id="peopleSubmenu">
                        <ul class="nav nav-submenu">
                            @can('user-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'users' ? 'active' : '' }}" href="{{ route('users') }}">
                                    <i class="bi bi-person-fill-gear"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Users</span>
                                </a>
                            </li>
                            @endcan
                            @can('team-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'teams' ? 'active' : '' }}" href="{{ route('teams') }}">
                                    <i class="bi bi-buildings-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">States &amp; Offices</span>
                                </a>
                            </li>
                            @endcan
                            @can('department-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'departments' ? 'active' : '' }}" href="{{ route('departments') }}">
                                    <i class="bi bi-diagram-3-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Departments</span>
                                </a>
                            </li>
                            @endcan
                            @canany(['role-view', 'permission-view'])
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'roles-permissions' ? 'active' : '' }}" href="{{ route('roles-permissions') }}">
                                    <i class="bi bi-shield-lock-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Roles &amp; Access</span>
                                </a>
                            </li>
                            @endcanany
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['trips-use', 'trips-review-direct-reports', 'trips-manage-settings', 'trips-manage-maps'])
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('trips.*') ? 'active' : 'collapsed' }}"
                       href="#" data-bs-toggle="collapse" data-bs-target="#employeeTripsSubmenu"
                       aria-expanded="{{ request()->routeIs('trips.*') ? 'true' : 'false' }}" aria-controls="employeeTripsSubmenu">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="flex-shrink-0" aria-hidden="true" focusable="false" viewBox="0 0 16 16">
  <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10m0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6"/>
</svg>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Employee Trips</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ request()->routeIs('trips.*') ? 'show' : '' }}" id="employeeTripsSubmenu">
                        <ul class="nav nav-submenu">
                @canany(['trips-use', 'trips-review-direct-reports'])
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('trips.index') ? 'active' : '' }}" href="{{ route('trips.index') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="flex-shrink-0" aria-hidden="true" focusable="false" viewBox="0 0 16 16">
  <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10m0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6"/>
</svg>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">All Trips</span>
                    </a>
                </li>
                @endcanany

                @can('trips-manage-settings')
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('trips.settings') && request('kind', 'purpose') !== 'vehicle' ? 'active' : '' }}" href="{{ route('trips.settings', ['kind' => 'purpose']) }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="flex-shrink-0" aria-hidden="true" focusable="false" viewBox="0 0 16 16">
  <path fill-rule="evenodd" d="M5 11.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5M3.854 2.146a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 1 1 .708-.708L2 3.293l1.146-1.147a.5.5 0 0 1 .708 0m0 4a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 1 1 .708-.708L2 7.293l1.146-1.147a.5.5 0 0 1 .708 0m0 4a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 0 1 .708-.708l.146.147 1.146-1.147a.5.5 0 0 1 .708 0"/>
</svg>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Trip Purposes</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('trips.settings') && request('kind') === 'vehicle' ? 'active' : '' }}" href="{{ route('trips.settings', ['kind' => 'vehicle']) }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="flex-shrink-0" aria-hidden="true" focusable="false" viewBox="0 0 16 16">
  <path d="M2.52 3.515A2.5 2.5 0 0 1 4.82 2h6.362c1 0 1.904.596 2.298 1.515l.792 1.848c.075.175.21.319.38.404.5.25.855.715.965 1.262l.335 1.679q.05.242.049.49v.413c0 .814-.39 1.543-1 1.997V13.5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1-.5-.5v-1.338c-1.292.048-2.745.088-4 .088s-2.708-.04-4-.088V13.5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1-.5-.5v-1.892c-.61-.454-1-1.183-1-1.997v-.413a2.5 2.5 0 0 1 .049-.49l.335-1.68c.11-.546.465-1.012.964-1.261a.8.8 0 0 0 .381-.404l.792-1.848ZM3 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2m10 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2M6 8a1 1 0 0 0 0 2h4a1 1 0 1 0 0-2zM2.906 5.189a.51.51 0 0 0 .497.731c.91-.073 3.35-.17 4.597-.17s3.688.097 4.597.17a.51.51 0 0 0 .497-.731l-.956-1.913A.5.5 0 0 0 11.691 3H4.309a.5.5 0 0 0-.447.276L2.906 5.19Z"/>
</svg>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Vehicle Types</span>
                    </a>
                </li>
                @endcan

                @can('trips-manage-maps')
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('trips.maps.*') ? 'active' : '' }}" href="{{ route('trips.maps.settings') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="flex-shrink-0" aria-hidden="true" focusable="false" viewBox="0 0 16 16">
  <path fill-rule="evenodd" d="M15.817.113A.5.5 0 0 1 16 .5v14a.5.5 0 0 1-.402.49l-5 1a.5.5 0 0 1-.196 0L5.5 15.01l-4.902.98A.5.5 0 0 1 0 15.5v-14a.5.5 0 0 1 .402-.49l5-1a.5.5 0 0 1 .196 0L10.5.99l4.902-.98a.5.5 0 0 1 .415.103M10 1.91l-4-.8v12.98l4 .8zm1 12.98 4-.8V1.11l-4 .8zm-6-.8V1.11l-4 .8v12.98z"/>
</svg>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Google Maps Settings</span>
                    </a>
                </li>
                @endcan

                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['attendance-view', 'leave-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['attendances', 'leaves']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#timeManagementSubmenu"
                       aria-expanded="{{ in_array($current, ['attendances', 'leaves']) ? 'true' : 'false' }}"
                       aria-controls="timeManagementSubmenu">
                        <i class="bi bi-clock-history"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Attendance &amp; Leave</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['attendances', 'leaves']) ? 'show' : '' }}" id="timeManagementSubmenu">
                        <ul class="nav nav-submenu">
                            @can('attendance-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'attendances' ? 'active' : '' }}" href="{{ route('attendances') }}">
                                    <i class="bi bi-calendar-check-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Attendance</span>
                                </a>
                            </li>
                            @endcan
                            @can('leave-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'leaves' ? 'active' : '' }}" href="{{ route('leaves') }}">
                                    <i class="bi bi-calendar-minus-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Leave Requests</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['messages-view', 'calendar-view', 'forms-view', 'files-view', 'help-view', 'settings-view'])
                <li class="nav-item sidebar-section-label mt-3">
                    <small class="text-muted px-3 text-uppercase fw-bold">Workspace</small>
                </li>
                @endcanany

                @canany(['messages-view', 'calendar-view', 'forms-view', 'files-view'])
                <li class="nav-item">
                    <a class="nav-link {{ in_array($current, ['messages', 'calendar', 'forms', 'files']) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#workspaceSubmenu"
                       aria-expanded="{{ in_array($current, ['messages', 'calendar', 'forms', 'files']) ? 'true' : 'false' }}"
                       aria-controls="workspaceSubmenu">
                        <i class="bi bi-folder2-open"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Workspace Tools</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ in_array($current, ['messages', 'calendar', 'forms', 'files']) ? 'show' : '' }}" id="workspaceSubmenu">
                        <ul class="nav nav-submenu">
                            @can('messages-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'messages' ? 'active' : '' }}" href="{{ route('messages') }}">
                                    <i class="bi bi-chat-dots-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Messages</span>
                                    <span class="badge bg-danger rounded-pill ms-auto">3</span>
                                </a>
                            </li>
                            @endcan
                            @can('calendar-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'calendar' ? 'active' : '' }}" href="{{ route('calendar') }}">
                                    <i class="bi bi-calendar-week-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Calendar</span>
                                </a>
                            </li>
                            @endcan
                            @can('forms-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'forms' ? 'active' : '' }}" href="{{ route('forms') }}">
                                    <i class="bi bi-ui-checks-grid"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Forms</span>
                                </a>
                            </li>
                            @endcan
                            @can('files-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'files' ? 'active' : '' }}" href="{{ route('files') }}">
                                    <i class="bi bi-folder2-open"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Files</span>
                                </a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                @canany(['help-view', 'settings-view', 'messages-view', 'calendar-view', 'forms-view'])
                <li class="nav-item">
                    <a class="nav-link {{ (in_array($current, ['help', 'elements']) || Str::startsWith($current, 'elements')) ? 'active' : 'collapsed' }}"
                       href="#"
                       data-bs-toggle="collapse"
                       data-bs-target="#toolsSubmenu"
                       aria-expanded="{{ (in_array($current, ['help', 'elements']) || Str::startsWith($current, 'elements')) ? 'true' : 'false' }}"
                       aria-controls="toolsSubmenu">
                        <i class="bi bi-wrench-adjustable-circle-fill"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Tools &amp; Support</span>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </a>
                    <div class="collapse {{ (in_array($current, ['help', 'elements']) || Str::startsWith($current, 'elements')) ? 'show' : '' }}" id="toolsSubmenu">
                        <ul class="nav nav-submenu">
                            @can('help-view')
                            <li class="nav-item">
                                <a class="nav-link {{ $current === 'help' ? 'active' : '' }}" href="{{ route('help') }}">
                                    <i class="bi bi-question-circle-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Help &amp; Support</span>
                                </a>
                            </li>
                            @endcan
                            @can('settings-view')
                            <li class="nav-item">
                                <a class="nav-link {{ Str::startsWith($current, 'elements') ? 'active' : '' }}" href="{{ route('elements') }}">
                                    <i class="bi bi-puzzle-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">Interface Components</span>
                                </a>
                            </li>
                            @endcan
                            @canany(['messages-view', 'calendar-view', 'forms-view', 'settings-view', 'help-view'])
                            <li class="nav-item">
                                <a class="nav-link" href="{{ url('/docs/api') }}" target="_blank">
                                    <i class="bi bi-file-earmark-code-fill"></i>
                                    <span class="text-truncate flex-grow-1" style="min-width: 0;">API Documentation</span>
                                </a>
                            </li>
                            @endcanany
                        </ul>
                    </div>
                </li>
                @endcanany

                <li class="nav-item sidebar-section-label mt-3">
                    <small class="text-muted px-3 text-uppercase fw-bold">System &amp; Security</small>
                </li>

                @can('audit-log-view')
                <li class="nav-item">
                    <a class="nav-link {{ $current === 'admin.audit-logs.index' ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}">
                        <i class="bi bi-journal-medical"></i>
                        <span class="text-truncate flex-grow-1" style="min-width: 0;">Activity Logs</span>
                    </a>
                </li>
                @endcan

                <li class="nav-item"><a class="nav-link {{ $current === 'security' ? 'active' : '' }}" href="{{ route('security') }}"><i class="bi bi-shield-fill-check"></i><span>My Account Security</span></a></li>

            </ul>
        </nav>
    </div>
</aside>

<style>
/* Sidebar presentation only; routes, visibility gates and collapse behaviour stay intact. */
#admin-sidebar .sidebar-nav { padding-inline: .125rem; }
#admin-sidebar .sidebar-section-label small { font-size: .7rem; letter-spacing: .06em; opacity: 1; padding-top: .75rem; padding-bottom: .5rem; }
#admin-sidebar .sidebar-nav .nav-link { min-height: 42px; line-height: 1.4; }
#admin-sidebar .sidebar-nav .nav-link > .text-truncate { white-space: normal !important; overflow: visible; text-overflow: clip; overflow-wrap: anywhere; }
#admin-sidebar .sidebar-nav .nav-link > i { flex-shrink: 0; }
#admin-sidebar .sidebar-nav .nav-link > .bi-chevron-down { font-size: .7rem; }
#admin-sidebar .sidebar-nav .nav-submenu { margin-left: .5rem; padding-left: .625rem; margin-bottom: .75rem; }
#admin-sidebar .sidebar-nav .nav-submenu > .nav-item::before { left: -.625rem; width: .4rem; }
#admin-sidebar .sidebar-nav .nav-submenu .nav-link { padding-block: .5rem !important; }
#admin-sidebar .sidebar-nav .nav-submenu .nav-link.active,
#admin-sidebar .sidebar-nav .nav-submenu .nav-link.active:hover,
#admin-sidebar .sidebar-nav .nav-submenu .nav-link.active:focus-visible {
    background: rgba(var(--bs-primary-rgb), .08) !important;
    color: var(--bs-primary);
    box-shadow: none;
}
#admin-sidebar .sidebar-nav .nav-submenu .nav-link.active > i {
    color: var(--bs-primary);
    background: rgba(var(--bs-primary-rgb), .15) !important;
}
@media (max-width: 991.98px) {
    #admin-sidebar .sidebar-nav .nav-link { min-height: 44px; }
}
</style>
