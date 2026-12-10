import Alpine from 'alpinejs';
import { Modal } from 'bootstrap';
import Swal from 'sweetalert2';
import { createSearchComponent } from '../utils/search-component.js';

// Keep browser-native objects outside Alpine's reactive proxy. Some native
// methods (for example AbortController.abort and Promise.then) require their
// original receiver and fail when called through a Proxy.
const orderLoadControllers = new WeakMap();
const orderThemeObservers = new WeakMap();
let orderApexChartsPromise;
let OrderApexCharts;
const DEFAULT_ORDER_FILTER_STATUSES = [
  'pending',
  'unfulfillable',
  'pending_confirmation',
  'confirmed',
  'processing',
  'ready_to_ship',
];
const NO_STATUS_FILTER_SENTINEL = '__no_status_selected__';

// ─── CSRF helper ─────────────────────────────────────────────────────────────
function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

// ─── API fetch helper ────────────────────────────────────────────────────────
async function apiFetch(url, options = {}) {
  const { headers, ...otherOptions } = options;
  const res = await fetch(url, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': getCsrfToken(),
      ...(headers || {}),
    },
    ...otherOptions,
  });

  const text = await res.text();
  const data = text ? JSON.parse(text) : {};

  if (!res.ok) {
    const validation = data?.errors ? Object.values(data.errors).flat().join('\n') : '';
    let message = validation || data?.error || data?.message || 'Request failed';
    if (
      res.status === 403 ||
      message.toLowerCase().includes('authoriz') ||
      message.toLowerCase().includes('forbidden')
    ) {
      window.location.href = '/admin';
      return;
    }
    throw new Error(message);
  }

  return data;
}

// ─── Modal helper ────────────────────────────────────────────────────────────
function getModal(elementOrSelector) {
  const element =
    typeof elementOrSelector === 'string'
      ? document.querySelector(elementOrSelector)
      : elementOrSelector;

  return element ? Modal.getOrCreateInstance(element) : null;
}

// ─── Toast helper ─────────────────────────────────────────────────────────────
function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const id = 'toast-' + Date.now();
  const iconMap = {
    success: 'bi-check-circle-fill',
    danger: 'bi-x-circle-fill',
    warning: 'bi-exclamation-triangle-fill',
    info: 'bi-info-circle-fill',
  };

  const el = document.createElement('div');
  el.id = id;
  el.className = `toast align-items-center text-bg-${type} border-0 show mb-2`;
  el.setAttribute('role', 'alert');
  // allow wider toasts for detailed logs
  el.style.width = 'auto';
  el.style.maxWidth = '600px';

  let displayMessage = message;
  if (typeof message === 'object') {
    if (message.message) {
      displayMessage = message.message;
    } else if (message.error) {
      displayMessage = message.error;
    } else {
      try { displayMessage = JSON.stringify(message, null, 2); } catch (e) {}
    }
  }

  el.innerHTML = `
    <div class="d-flex">
      <div class="toast-body">
        <i class="bi ${iconMap[type] ?? 'bi-info-circle-fill'} me-2"></i><span style="white-space: pre-wrap; word-break: break-all;"></span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>`;
  el.querySelector('.toast-body span').textContent = displayMessage;

  container.appendChild(el);
  setTimeout(() => el.remove(), 10000);
}

document.addEventListener('alpine:init', () => {
  Alpine.data('orderTable', () => ({
    orders: [],
    selectedOrders: [],
    currentPage: 1,
    totalPages: 1,
    totalOrders: 0,
    itemsPerPage: 25,
    currentBulkImportType: null,

    // Filters state
    searchQuery: '',
    filterError: '',
    statusFilter: [],
    paymentStatusFilter: [],
    paymentStatusOptions: [
      { value: 'paid', label: 'Paid', theme: 'success' },
      { value: 'unpaid', label: 'Unpaid', theme: 'warning' },
      { value: 'partially_paid', label: 'Partially Paid', theme: 'info' },
      { value: 'refunded', label: 'Refunded', theme: 'secondary' },
      { value: 'partially_refunded', label: 'Partially Refunded', theme: 'info' },
      { value: 'cancelled', label: 'Invoice Cancelled', theme: 'danger' },
      { value: 'no_invoice', label: 'No Invoice', theme: 'secondary' },
    ],
    dateFilter: '',
    productFilter: [],
    fulfillmentFilter: '',
    stateFilter: [],
    districtFilter: [],
    talukaFilter: [],
    villageFilter: [],
    carrierFilter: [],
    warehouseFilter: [],
    fromDate: '',
    toDate: '',
    dispatchFromDate: '',
    dispatchToDate: '',
    sortField: 'id',
    sortDirection: 'desc',
    isLoading: false,
    _loadRequestId: 0,
    _initialized: false,
    _themeHandler: null,
    _searchDebounce: null,
    _normalizeInitialFullStatusSelection: false,

    // ApexCharts settings
    charts: {},
    _resizeHandler: null,
    chartsInitialized: false,

    // Statistics
    stats: {
      total: 0,
      future_order: 0,
      future_order_amount: 0,
      pending: 0,
      pending_amount: 0,
      pending_confirmation: 0,
      pending_confirmation_amount: 0,
      unfulfillable: 0,
      unfulfillable_amount: 0,
      confirmed: 0,
      confirmed_amount: 0,
      processing: 0,
      processing_amount: 0,
      ready_to_ship: 0,
      ready_to_ship_amount: 0,
      dispatched: 0,
      dispatched_amount: 0,
      delivery_attempted: 0,
      delivery_attempted_amount: 0,
      delivered: 0,
      delivered_amount: 0,
      return_requested: 0,
      return_requested_amount: 0,
      returned: 0,
      returned_amount: 0,
      cancelled: 0,
      cancelled_amount: 0,
      revenue: 0,
    },

    statusStats: [],
    warehouseStats: [],
    showWarehouseStats: false,
    visibleWarehouseStat: '',
    trendsData: [],

    // Dropdown lists
    productsList: [],
    statesList: [],
    districtsList: [],
    talukasList: [],
    villagesList: [],
    carriersList: [],
    carrierProvidersMap: {},
    warehousesList: [],
    allowedFilterStatuses: [],
    allFilterStatuses: [
      'future_order',
      'pending',
      'pending_confirmation',
      'confirmed',
      'processing',
      'ready_to_ship',
      'dispatched',
      'delivered',
      'return_requested',
      'returned',
      'cancelled',
    ],

    // Modal data state
    selectedOrder: null,
    shipOrderId: '',
    shipOrderNo: '',
    shipCarrierName: '',
    shipCarrierOptions: [],
    shipServiceProviderId: '',
    get currentServiceProviders() {
      return this.carrierProvidersMap[this.shipCarrierName] || [];
    },
    shipTrackingNo: '',
    importRows: [],
    importing: false,

    // Items Modal state
    selectedItemsOrder: null,

    // Return Modal state
    returnModalOrder: null,
    returnReason: '',
    returnNotes: '',
    returnItems: [],

    // Confirm Modal state
    confirmModalOrder: null,
    confirmAction: 'now', // 'now' or 'schedule'
    scheduledConfirmDate: '',
    scheduleReason: '',
    confirmNotes: '',

    // Delivery Modal state must exist before Alpine evaluates the hidden modal.
    deliverModalOrder: null,
    deliverAction: 'now',
    scheduledDeliveryDate: '',
    scheduleDeliveryReason: '',
    deliveredBy: '',
    deliverNotes: '',

    // Cancel Modal state
    cancelModalOrder: null,
    cancelReason: '',
    cancelNotes: '',

    showStatusDropdown: false,

    // Multi-select dropdown states
    showStateDropdown: false,
    stateSearch: '',
    showDistrictDropdown: false,
    districtSearch: '',
    showTalukaDropdown: false,
    talukaSearch: '',
    showVillageDropdown: false,
    villageSearch: '',
    showProductDropdown: false,
    productSearch: '',
    showCarrierDropdown: false,
    carrierSearch: '',
    showWarehouseDropdown: false,
    warehouseSearch: '',

    get filteredProducts() {
      let list = this.productsList || [];
      if (!this.productSearch) return list;
      return list.filter(
        (p) => p && p.name && p.name.toLowerCase().includes(this.productSearch.toLowerCase())
      );
    },
    get filteredCarriers() {
      let list = this.carriersList || [];
      if (!this.carrierSearch) return list;
      return list.filter((c) => c && c.toLowerCase().includes(this.carrierSearch.toLowerCase()));
    },
    get filteredWarehouses() {
      let list = this.warehousesList || [];
      if (!this.warehouseSearch) return list;
      return list.filter(
        (w) => w && w.name && w.name.toLowerCase().includes(this.warehouseSearch.toLowerCase())
      );
    },

    get filteredStates() {
      let list = Object.values(this.statesList || {});
      if (!this.stateSearch) return list;
      return list.filter((s) => s && s.toLowerCase().includes(this.stateSearch.toLowerCase()));
    },

    get filteredDistricts() {
      let list = Object.values(this.districtsList || {});
      if (!this.districtSearch) return list;
      return list.filter((d) => d && d.toLowerCase().includes(this.districtSearch.toLowerCase()));
    },

    get filteredTalukas() {
      let list = Object.values(this.talukasList || {});
      if (!this.talukaSearch) return list;
      return list.filter((t) => t && t.toLowerCase().includes(this.talukaSearch.toLowerCase()));
    },

    get filteredVillages() {
      let list = Object.values(this.villagesList || {});
      if (!this.villageSearch) return list;
      return list.filter((v) => v && v.toLowerCase().includes(this.villageSearch.toLowerCase()));
    },

    toggleFilter(type, value) {
      if (type === 'status') {
        if (this.statusFilter.includes(value))
          this.statusFilter = this.statusFilter.filter((v) => v !== value);
        else this.statusFilter.push(value);
      } else if (type === 'state') {
        if (this.stateFilter.includes(value))
          this.stateFilter = this.stateFilter.filter((v) => v !== value);
        else this.stateFilter.push(value);
        this.districtFilter = [];
        this.talukaFilter = [];
        this.villageFilter = [];
      } else if (type === 'district') {
        if (this.districtFilter.includes(value))
          this.districtFilter = this.districtFilter.filter((v) => v !== value);
        else this.districtFilter.push(value);
        this.talukaFilter = [];
        this.villageFilter = [];
      } else if (type === 'taluka') {
        if (this.talukaFilter.includes(value))
          this.talukaFilter = this.talukaFilter.filter((v) => v !== value);
        else this.talukaFilter.push(value);
        this.villageFilter = [];
      } else if (type === 'village') {
        if (this.villageFilter.includes(value))
          this.villageFilter = this.villageFilter.filter((v) => v !== value);
        else this.villageFilter.push(value);
      } else if (type === 'product') {
        // value is the product ID (number)
        if (this.productFilter.includes(value))
          this.productFilter = this.productFilter.filter((v) => v !== value);
        else this.productFilter.push(value);
      } else if (type === 'carrier') {
        if (this.carrierFilter.includes(value))
          this.carrierFilter = this.carrierFilter.filter((v) => v !== value);
        else this.carrierFilter.push(value);
      } else if (type === 'warehouse') {
        // value is the warehouse ID (number)
        if (this.warehouseFilter.includes(value))
          this.warehouseFilter = this.warehouseFilter.filter((v) => v !== value);
        else this.warehouseFilter.push(value);
      }
      this.filterOrders();
    },

    toggleAllFilter(type) {
      if (type === 'status') {
        let list = this.allowedFilterStatuses || [];
        if (this.statusFilter.length === list.length) this.statusFilter = [];
        else this.statusFilter = [...list];
      } else if (type === 'state') {
        let list = Object.values(this.statesList || {});
        if (this.stateFilter.length === list.length) this.stateFilter = [];
        else this.stateFilter = [...list];
        this.districtFilter = [];
        this.talukaFilter = [];
        this.villageFilter = [];
      } else if (type === 'district') {
        let list = Object.values(this.districtsList || {});
        if (this.districtFilter.length === list.length) this.districtFilter = [];
        else this.districtFilter = [...list];
        this.talukaFilter = [];
        this.villageFilter = [];
      } else if (type === 'taluka') {
        let list = Object.values(this.talukasList || {});
        if (this.talukaFilter.length === list.length) this.talukaFilter = [];
        else this.talukaFilter = [...list];
        this.villageFilter = [];
      } else if (type === 'village') {
        let list = Object.values(this.villagesList || {});
        if (this.villageFilter.length === list.length) this.villageFilter = [];
        else this.villageFilter = [...list];
      } else if (type === 'product') {
        let list = (this.productsList || []).map((p) => p.id);
        if (this.productFilter.length === list.length) this.productFilter = [];
        else this.productFilter = [...list];
      } else if (type === 'carrier') {
        let list = this.carriersList || [];
        if (this.carrierFilter.length === list.length) this.carrierFilter = [];
        else this.carrierFilter = [...list];
      } else if (type === 'warehouse') {
        let list = (this.warehousesList || []).map((w) => w.id);
        if (this.warehouseFilter.length === list.length) this.warehouseFilter = [];
        else this.warehouseFilter = [...list];
      }
      this.filterOrders();
    },

    init() {
      if (this._initialized) return;
      this._initialized = true;
      // Alpine invokes init before x-init supplies the server-rendered lists.
      this.$nextTick(() => this.initializeOrders());
    },

    initializeOrders() {
      const params = new URLSearchParams(window.location.search);
      const csv = (key) => [
        ...new Set(
          (params.get(key) || '')
            .split(',')
            .map((value) => value.trim())
            .filter(Boolean)
        ),
      ];
      const ids = (key) =>
        csv(key)
          .filter((value) => /^[1-9]\d*$/.test(value))
          .map(Number)
          .filter(Number.isSafeInteger);

      this.paymentStatusFilter = csv('payment_status').filter((status) =>
        this.paymentStatusOptions.some((option) => option.value === status)
      );

      if (params.has('search')) this.searchQuery = params.get('search');
      if (params.has('status')) {
        const requestedStatuses = csv('status');
        this._normalizeInitialFullStatusSelection = !(
          requestedStatuses.length === 1 && requestedStatuses[0] === NO_STATUS_FILTER_SENTINEL
        );
        this.statusFilter =
          requestedStatuses.length === 1 && requestedStatuses[0] === NO_STATUS_FILTER_SENTINEL
            ? []
            : this.isFullStatusSelection(requestedStatuses)
              ? this.defaultStatusFilters()
              : requestedStatuses;
      } else this.statusFilter = this.defaultStatusFilters();

      if (params.has('date')) this.dateFilter = params.get('date');
      else if (!params.has('from_date') && !params.has('to_date')) this.dateFilter = '30d';
      if (params.has('fulfillment')) this.fulfillmentFilter = params.get('fulfillment');
      if (params.has('state')) this.stateFilter = csv('state');
      if (params.has('district')) this.districtFilter = csv('district');
      if (params.has('taluka')) this.talukaFilter = csv('taluka');
      if (params.has('village')) this.villageFilter = csv('village');
      if (params.has('from_date')) this.fromDate = params.get('from_date');
      if (params.has('to_date')) this.toDate = params.get('to_date');
      if (params.has('dispatch_from_date')) this.dispatchFromDate = params.get('dispatch_from_date');
      if (params.has('dispatch_to_date')) this.dispatchToDate = params.get('dispatch_to_date');
      if (params.has('limit')) {
        const requestedLimit = parseInt(params.get('limit'), 10);
        this.itemsPerPage = [25, 50, 100, 200].includes(requestedLimit) ? requestedLimit : 25;
      }
      if (params.has('page')) this.currentPage = Math.max(1, parseInt(params.get('page'), 10) || 1);
      if (params.has('sort_field')) this.sortField = params.get('sort_field');
      if (params.has('sort_direction'))
        this.sortDirection = params.get('sort_direction') === 'asc' ? 'asc' : 'desc';

      this.productFilter = ids('product');
      this.carrierFilter = csv('carrier');
      this.warehouseFilter = ids('warehouse');

      if (window.location.pathname.startsWith('/admin/orders')) {
        this.loadOrders();
      }

      this.$watch('visibleWarehouseStat', (value) => {
        // Multiple table selections intentionally show the combined warehouse view.
        if (!value && this.warehouseFilter.length !== 1) return;
        const warehouse = Object.values(this.warehousesList || {}).find((w) => w.name === value);
        const next = warehouse ? [Number(warehouse.id)] : [];
        if (JSON.stringify(this.warehouseFilter) !== JSON.stringify(next)) {
          this.warehouseFilter = next;
          this.filterOrders();
        }
      });

      this.$watch('warehouseFilter', (ids) => {
        const warehouse = ids.length === 1
          ? Object.values(this.warehousesList || {}).find((w) => Number(w.id) === Number(ids[0]))
          : null;
        const name = warehouse?.name || '';
        if (this.visibleWarehouseStat !== name) this.visibleWarehouseStat = name;
      });

      // URL filters are assigned before watchers are registered during initialization.
      if (this.warehouseFilter.length === 1) {
        const initialWarehouse = Object.values(this.warehousesList || {}).find(
          (warehouse) => Number(warehouse.id) === Number(this.warehouseFilter[0])
        );
        this.visibleWarehouseStat = initialWarehouse?.name || '';
      }

      this._themeHandler = () => {
        Object.values(this.charts).forEach((chart) => chart?.updateOptions(this.chartThemeOptions()));
      };
      // The header and system preference manager both update this attribute.
      const themeObserver = new MutationObserver(this._themeHandler);
      themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-bs-theme'],
      });
      orderThemeObservers.set(this, themeObserver);

      if (params.has('success')) {
        showToast(params.get('success'));
        params.delete('success');
        const newUrl =
          window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        window.history.replaceState({}, document.title, newUrl);
      }

      // Delay chart initialization to ensure DOM is fully ready
      setTimeout(() => {
        if (window.location.pathname.startsWith('/admin/orders')) {
          this.initCharts();
          this.initResizeHandler();
        }
      }, 500);

      const onHide = () => this.destroy();
      window.addEventListener('pagehide', onHide, { once: true });
    },

    async fetchAndShowOrder(orderId) {
      try {
        const details = await apiFetch(`/admin/orders/${orderId}`);
        if (details && details.order) {
          this.selectedOrder = this.mapOrder(details.order);
          getModal('#orderDetailModal')?.show();
        }
      } catch (err) {
        showToast(err.message || 'Failed to load order details', 'danger');
      }
    },

    destroy() {
      ++this._loadRequestId;
      orderThemeObservers.get(this)?.disconnect();
      orderThemeObservers.delete(this);
      orderLoadControllers.get(this)?.abort();
      orderLoadControllers.delete(this);
      if (this._searchDebounce) {
        clearTimeout(this._searchDebounce);
        this._searchDebounce = null;
      }

      if (this._resizeHandler) {
        window.removeEventListener('resize', this._resizeHandler);
        this._resizeHandler = null;
      }
      this.clearExistingCharts();
    },

    clearExistingCharts() {
      Object.values(this.charts).forEach((chart) => {
        if (chart && typeof chart.destroy === 'function') {
          chart.destroy();
        }
      });
      this.charts = {};
      this.chartsInitialized = false;
    },

    initResizeHandler() {
      if (this._resizeHandler) return;
      this._resizeHandler = () => {
        Object.values(this.charts).forEach((chart) => {
          if (chart && typeof chart.updateOptions === 'function') {
            chart.updateOptions({ chart: { width: '100%' } }, false, true);
          }
        });
      };
      window.addEventListener('resize', this._resizeHandler);
    },

    loadOrders() {
      if (this._searchDebounce) {
        clearTimeout(this._searchDebounce);
        this._searchDebounce = null;
      }
      const requestId = ++this._loadRequestId;
      orderLoadControllers.get(this)?.abort();
      this.filterError = '';
      if (this.fromDate && this.toDate && this.fromDate > this.toDate) {
        this.filterError = 'Order To Date must be on or after From Date.';
      } else if (
        this.dispatchFromDate &&
        this.dispatchToDate &&
        this.dispatchFromDate > this.dispatchToDate
      ) {
        this.filterError = 'Dispatch To must be on or after Dispatch From.';
      }
      if (this.filterError) {
        orderLoadControllers.delete(this);
        this.isLoading = false;
        return;
      }
      const controller = new AbortController();
      orderLoadControllers.set(this, controller);
      this.isLoading = true;
      const params = new URLSearchParams();

      if (this.paymentStatusFilter.length) params.append('payment_status', this.paymentStatusFilter.join(','));
      if (this.searchQuery) params.append('search', this.searchQuery);
      params.append(
        'status',
        this.statusFilter.length ? this.statusFilter.join(',') : NO_STATUS_FILTER_SENTINEL
      );
      if (this.productFilter && this.productFilter.length)
        params.append('product', this.productFilter.join(','));
      if (this.fulfillmentFilter) params.append('fulfillment', this.fulfillmentFilter);
      if (this.stateFilter.length) params.append('state', this.stateFilter.join(','));
      if (this.districtFilter.length) params.append('district', this.districtFilter.join(','));
      if (this.talukaFilter.length) params.append('taluka', this.talukaFilter.join(','));
      if (this.villageFilter.length) params.append('village', this.villageFilter.join(','));
      if (this.carrierFilter && this.carrierFilter.length)
        params.append('carrier', this.carrierFilter.join(','));
      if (this.warehouseFilter && this.warehouseFilter.length)
        params.append('warehouse', this.warehouseFilter.join(','));

      // Handle Date selection
      let activeFromDate = this.fromDate;
      let activeToDate = this.toDate;

      if (this.dateFilter) {
        params.append('date', this.dateFilter);
        const today = new Date();
        const formatDate = (date) => {
          const y = date.getFullYear();
          const m = String(date.getMonth() + 1).padStart(2, '0');
          const d = String(date.getDate()).padStart(2, '0');
          return `${y}-${m}-${d}`;
        };

        if (this.dateFilter === 'today') {
          activeFromDate = formatDate(today);
          activeToDate = formatDate(today);
        } else if (this.dateFilter === 'yesterday') {
          const yesterday = new Date(today.getTime() - 24 * 60 * 60 * 1000);
          activeFromDate = formatDate(yesterday);
          activeToDate = formatDate(yesterday);
        } else if (this.dateFilter === 'week' || this.dateFilter === '7d') {
          const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
          activeFromDate = formatDate(weekAgo);
          activeToDate = formatDate(today);
        } else if (this.dateFilter === 'month' || this.dateFilter === '30d') {
          const monthAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);
          activeFromDate = formatDate(monthAgo);
          activeToDate = formatDate(today);
        } else if (this.dateFilter === 'this_month') {
          const firstDay = new Date(today.getFullYear(), today.getMonth(), 1, 12, 0, 0);
          activeFromDate = formatDate(firstDay);
          activeToDate = formatDate(today);
        } else if (this.dateFilter === 'prev_month' || this.dateFilter === 'last_month') {
          const firstDay = new Date(today.getFullYear(), today.getMonth() - 1, 1, 12, 0, 0);
          const lastDay = new Date(today.getFullYear(), today.getMonth(), 0, 12, 0, 0);
          activeFromDate = formatDate(firstDay);
          activeToDate = formatDate(lastDay);
        } else if (this.dateFilter === 'this_year') {
          const firstDay = new Date(today.getFullYear(), 0, 1, 12, 0, 0);
          activeFromDate = formatDate(firstDay);
          activeToDate = formatDate(today);
        }
      }

      if (activeFromDate) params.append('from_date', activeFromDate);
      if (activeToDate) params.append('to_date', activeToDate);
      if (this.dispatchFromDate) params.append('dispatch_from_date', this.dispatchFromDate);
      if (this.dispatchToDate) params.append('dispatch_to_date', this.dispatchToDate);

      params.append('limit', this.itemsPerPage);
      params.append('page', this.currentPage);
      params.append('sort_field', this.sortField);
      params.append('sort_direction', this.sortDirection);

      const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
      window.history.replaceState({}, '', newUrl);

      apiFetch(`/admin/orders?${params.toString()}`, { signal: controller.signal })
        .then((data) => {
          if (requestId !== this._loadRequestId) return;
          this.orders = (data.orders.data || []).map((o) => this.mapOrder(o));
          this.currentPage = data.orders.current_page || 1;
          this.totalPages = data.orders.last_page || 1;
          this.totalOrders = data.orders.total || 0;

          if (data.stats) {
            this.stats = {
              total: data.stats.total,
              future_order: data.stats.future_order,
              future_order_amount: data.stats.future_order_amount,
              pending: data.stats.pending,
              pending_amount: data.stats.pending_amount,
              unfulfillable: data.stats.unfulfillable,
              unfulfillable_amount: data.stats.unfulfillable_amount,
              pending_confirmation: data.stats.pending_confirmation,
              pending_confirmation_amount: data.stats.pending_confirmation_amount,
              confirmed: data.stats.confirmed,
              confirmed_amount: data.stats.confirmed_amount,
              processing: data.stats.processing,
              processing_amount: data.stats.processing_amount,
              ready_to_ship: data.stats.ready_to_ship,
              ready_to_ship_amount: data.stats.ready_to_ship_amount,
              dispatched: data.stats.dispatched,
              dispatched_amount: data.stats.dispatched_amount,
              delivery_attempted: data.stats.delivery_attempted,
              delivery_attempted_amount: data.stats.delivery_attempted_amount,
              delivered: data.stats.delivered,
              delivered_amount: data.stats.delivered_amount,
              cancelled: data.stats.cancelled,
              cancelled_amount: data.stats.cancelled_amount,
              returned: data.stats.returned,
              returned_amount: data.stats.returned_amount,
              return_requested: data.stats.return_requested,
              return_requested_amount: data.stats.return_requested_amount,
              revenue: data.stats.total_amount,
            };

            this.statusStats = [
              {
                name: 'Future',
                count: this.stats.future_order,
                percentage: this.stats.total
                  ? Math.round((this.stats.future_order / this.stats.total) * 100)
                  : 0,
                color: '#a855f7',
              },
              {
                name: 'Pending',
                count: this.stats.pending,
                percentage: this.stats.total
                  ? Math.round((this.stats.pending / this.stats.total) * 100)
                  : 0,
                color: '#f97316',
              },
              {
                name: 'Unfulfillable',
                count: this.stats.unfulfillable,
                percentage: this.stats.total
                  ? Math.round((this.stats.unfulfillable / this.stats.total) * 100)
                  : 0,
                color: '#ef4444',
              },
              {
                name: 'Pending Confirmation',
                count: this.stats.pending_confirmation,
                percentage: this.stats.total
                  ? Math.round((this.stats.pending_confirmation / this.stats.total) * 100)
                  : 0,
                color: '#f97316',
              },
              {
                name: 'Confirmed',
                count: this.stats.confirmed,
                percentage: this.stats.total
                  ? Math.round((this.stats.confirmed / this.stats.total) * 100)
                  : 0,
                color: '#0ea5e9',
              },
              {
                name: 'Processing',
                count: this.stats.processing,
                percentage: this.stats.total
                  ? Math.round((this.stats.processing / this.stats.total) * 100)
                  : 0,
                color: '#3b82f6',
              },
              {
                name: 'Ready to Ship',
                count: this.stats.ready_to_ship,
                percentage: this.stats.total
                  ? Math.round((this.stats.ready_to_ship / this.stats.total) * 100)
                  : 0,
                color: '#6366f1',
              },
              {
                name: 'Dispatched',
                count: this.stats.dispatched,
                percentage: this.stats.total
                  ? Math.round((this.stats.dispatched / this.stats.total) * 100)
                  : 0,
                color: '#14b8a6',
              },
              {
                name: 'Delivered',
                count: this.stats.delivered,
                percentage: this.stats.total
                  ? Math.round((this.stats.delivered / this.stats.total) * 100)
                  : 0,
                color: '#10b981',
              },
              {
                name: 'Cancelled',
                count: this.stats.cancelled,
                percentage: this.stats.total
                  ? Math.round((this.stats.cancelled / this.stats.total) * 100)
                  : 0,
                color: '#ef4444',
              },
              {
                name: 'Return Requested',
                count: this.stats.return_requested,
                percentage: this.stats.total
                  ? Math.round((this.stats.return_requested / this.stats.total) * 100)
                  : 0,
                color: '#f59e0b',
              },
              {
                name: 'Returned',
                count: this.stats.returned,
                percentage: this.stats.total
                  ? Math.round((this.stats.returned / this.stats.total) * 100)
                  : 0,
                color: '#6b7280',
              },
            ].filter((stat) => stat.count > 0);

            if (data.trends) {
              this.trendsData = data.trends;
            }
            if (data.warehouseStats) {
              this.warehouseStats = Object.values(data.warehouseStats);
            }

            this.initCharts();
          }

          if (data.states) this.statesList = data.states;
          if (data.districts) this.districtsList = data.districts;
          if (data.talukas) this.talukasList = data.talukas;
          if (data.villages) this.villagesList = data.villages;
          if (data.allowed_filter_statuses) {
            this.allowedFilterStatuses = data.allowed_filter_statuses;
            if (this._normalizeInitialFullStatusSelection) {
              this._normalizeInitialFullStatusSelection = false;
              if (this.isFullStatusSelection(this.statusFilter)) {
                const defaultStatuses = this.defaultStatusFilters();
                if (JSON.stringify(this.statusFilter) !== JSON.stringify(defaultStatuses)) {
                  this.statusFilter = defaultStatuses;
                  this.filterOrders();
                }
              }
            }
          }
          if (data.carrierProvidersMap) {
            this.carrierProvidersMap = data.carrierProvidersMap;
          }

          if (Array.isArray(data.carriers)) this.carriersList = data.carriers;
          if (Array.isArray(data.warehousesList)) this.warehousesList = data.warehousesList;
        })
        .catch((err) => {
          if (requestId === this._loadRequestId && err.name !== 'AbortError') {
            this.filterError = err.message || 'Could not load orders. Please try again.';
            showToast(this.filterError, 'danger');
          }
        })
        .finally(() => {
          if (requestId === this._loadRequestId) {
            this.isLoading = false;
            orderLoadControllers.delete(this);
          }
        });
    },

    mapOrder(o) {
      const formatAddress = (orderObj, prefix) => {
        const addressObj =
          prefix === 'shipping'
            ? orderObj.shipping_address
            : prefix === 'billing'
              ? orderObj.billing_address
              : null;

        if (addressObj) {
          const villageName = addressObj.village
            ? addressObj.village.village_name
            : addressObj.village_name;
          const taluka = addressObj.village ? addressObj.village.taluka_name : addressObj.taluka;
          const district = addressObj.village
            ? addressObj.village.district_name
            : addressObj.district;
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
          village: orderObj[`${prefix}_village_name`]
            ? {
                name: orderObj[`${prefix}_village_name`] || '',
                taluka: orderObj[`${prefix}_taluka`] || '',
                district: orderObj[`${prefix}_district`] || '',
                state: orderObj[`${prefix}_state`] || '',
                postOffice: orderObj[`${prefix}_post_office`] || '',
              }
            : null,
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
        ? shipment.events.map((event) => ({
            ...event,
            status: event.status || event.event_name || '',
            created_at: event.created_at || event.occurred_at || null,
          }))
        : [];
      const availableServices = (o.shipping_address?.village?.services || [])
        .filter((service) => {
          const pivot = service.pivot || {};
          return (
            service.is_active &&
            (pivot.is_available === true || pivot.is_available === 1 || pivot.is_available === '1')
          );
        })
        .sort((a, b) => {
          const priorityA = Number.isFinite(Number(a.pivot?.priority))
            ? Number(a.pivot.priority)
            : 0;
          const priorityB = Number.isFinite(Number(b.pivot?.priority))
            ? Number(b.pivot.priority)
            : 0;
          return priorityA - priorityB || String(a.name).localeCompare(String(b.name));
        })
        .map((service) => ({
          name: service.name || 'N/A',
          code: service.code || '',
          description: service.description || '',
          priority: Number.isFinite(Number(service.pivot?.priority))
            ? Number(service.pivot.priority)
            : 0,
          providers: (service.providers || []).map((provider) => ({
            id: provider.id,
            name: provider.name || 'N/A',
            phone: provider.phone || '',
          })),
        }));
      const availableCarrierOptions = availableServices.map((service) => ({
        name: service.name,
        priority: service.priority,
      }));
      const assignedService = shipment
        ? availableServices.find(
            (service) =>
              service.name.trim().toLowerCase() ===
              String(shipment.carrier_name || '')
                .trim()
                .toLowerCase()
          ) || null
        : null;
      const invoice = o.invoice || null;
      const invoicePayments = invoice && Array.isArray(invoice.payments) ? invoice.payments : [];
      const paidAmount = invoicePayments
        .filter((payment) => payment.status === 'completed')
        .reduce((sum, payment) => sum + formatMoney(payment.amount || 0), 0);
      const netAmount = formatMoney(invoice ? (invoice.net_amount ?? 0) : 0);
      const payments = Array.isArray(o.payments) ? o.payments : [];
      const latestPaymentWithMethod =
        [...payments, ...invoicePayments]
          .filter((payment) => String(payment.payment_method || '').trim())
          .sort((a, b) => new Date(b.payment_date || 0) - new Date(a.payment_date || 0))[0] || null;
      const formattedPaymentMethod = latestPaymentWithMethod
        ? latestPaymentWithMethod.payment_method.toUpperCase().replace(/_/g, ' ')
        : invoice
          ? 'PENDING PAYMENT'
          : 'NOT RECORDED';

      return {
        id: o.id,
        partyId: o.party_id || null,
        warehouseId: o.warehouse_id || null,
        shippingAddressId: o.shipping_address_id || null,
        billingAddressId: o.billing_address_id || null,
        orderNumber: o.order_no,
        officeName: o.office?.name || '',
        officeCode: o.office?.code || '',
        type: o.type || 'sale',
        orderDate: o.order_date,
        paymentStatus: invoice ? (invoice.payment_status ?? invoice.status) : 'no_invoice',
        rawStatus: o.status,
        status: o.lifecycle_status || o.status,
        scheduledConfirmDate: o.scheduled_confirmation_date,
        confirmAttempts: o.confirmation_attempts || 0,
        statusLabel:
          o.status_label ||
          (o.lifecycle_status || o.status || '').charAt(0).toUpperCase() +
            (o.lifecycle_status || o.status || '').slice(1).replace(/_/g, ' '),
        customer: {
          name: o.party
            ? [o.party.firstname, o.party.middlename, o.party.lastname]
                .map((part) => String(part ?? '').trim())
                .filter(Boolean)
                .join(' ') || 'N/A'
            : 'N/A',
          email: o.party ? o.party.email : 'N/A',
          avatar: o.party && o.party.avatar ? o.party.avatar : '/assets/images/default_avatar.jpeg',
          phone: o.party ? o.party.phone : '',
          secondaryPhone: o.party ? o.party.alternatemobile : '',
          relativeName: o.party ? o.party.relative_name || o.party.relative_name : '',
          relativePhone: o.party ? o.party.relative_phone : '',
          company: o.party ? o.party.company_name : '',
          pan: o.party ? o.party.pan_no : '',
          gstin: o.party ? o.party.gst_no : '',
        },
        warehouse: o.warehouse
          ? {
              name: o.warehouse.name || o.warehouse.company_name || 'N/A',
              phone: o.warehouse.phone || 'N/A',
              gstin: o.warehouse.gstin || 'N/A',
              address:
                [
                  o.warehouse.address_line_1,
                  o.warehouse.address_line_2,
                  o.warehouse.city,
                  o.warehouse.state,
                  o.warehouse.pincode,
                ]
                  .filter(Boolean)
                  .join(', ') || 'N/A',
            }
          : null,
        shippingAddress: formatAddress(o, 'shipping'),
        availableCarrierOptions,
        assignedService,
        billingAddress: formatAddress(o, 'billing'),
        invoice: invoice
          ? {
              number: invoice.invoice_no || 'N/A',
              date: invoice.invoice_date || null,
              status: invoice.status || 'N/A',
              total: formatMoney(invoice.total_amount ?? invoice.total_amount),
              tax: formatMoney(invoice.tax_amount ?? 0),
              net: netAmount,
              paid: paidAmount,
              due: Math.max(0, netAmount - paidAmount),
              paymentCount: invoicePayments.length,
            }
          : null,
        shipment: shipment
          ? {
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
            }
          : null,
        orderReturn:
          o.order_returns && o.order_returns.length
            ? {
                reason: o.order_returns[o.order_returns.length - 1].reason || 'N/A',
                notes: o.order_returns[o.order_returns.length - 1].notes || '',
              }
            : o.orderReturns && o.orderReturns.length
              ? {
                  reason: o.orderReturns[o.orderReturns.length - 1].reason || 'N/A',
                  notes: o.orderReturns[o.orderReturns.length - 1].notes || '',
                }
              : null,
        payments: payments.map((payment) => ({
          id: payment.id,
          no: payment.payment_no || 'N/A',
          amount: formatMoney(payment.amount || 0),
          method: payment.payment_method || 'N/A',
          status: payment.status || 'N/A',
          statusLabel: payment.status || 'N/A',
          date: payment.payment_date || null,
          transactionId: payment.transaction_id || 'N/A',
        })),
        items: (o.items || []).map((item) => {
          const qty = formatMoney(item.quantity) || 1;
          const uPrice = formatMoney(item.unit_price);
          const discAmt = formatMoney(item.discount_amount);
          const type = item.product ? item.product.default_discount_type || 'percent' : 'percent';
          const baseAmount = uPrice * qty;
          const val =
            item.product && formatMoney(item.product.default_discount) > 0
              ? formatMoney(item.product.default_discount)
              : discAmt > 0
                ? ['flat', 'fixed', 'amount'].includes(type.toLowerCase())
                  ? qty > 0
                    ? discAmt / qty
                    : 0
                  : baseAmount > 0
                    ? (discAmt / baseAmount) * 100
                    : 0
                : 0;

          const isFlat = ['flat', 'fixed', 'amount'].includes(type.toLowerCase());
          const displayVal = Number.isFinite(val) ? val : 0;
          const formattedVal = displayVal % 1 === 0 ? displayVal.toFixed(0) : displayVal.toFixed(2);
          const badgeLabel =
            displayVal > 0 ? (isFlat ? `₹ ${formattedVal} off` : `${formattedVal}% off`) : '';

          return {
            product_id: item.product_id || (item.product ? item.product.id : null),
            name: item.product ? item.product.name : 'Unknown Product',
            sku: item.product ? item.product.sku || '' : '',
            image:
              item.product && item.product.image_path
                ? `/storage/${item.product.image_path}`
                : null,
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
            availableStock: item.available_stock || 0,
          };
        }),
        itemCount: o.items_count || (o.items ? o.items.length : 0),
        total: formatMoney(o.net_amount),
        subtotal: (o.items || []).reduce(
          (sum, item) => sum + formatMoney(item.unit_price) * formatMoney(item.quantity),
          0
        ),
        taxTotal: formatMoney(o.tax_amount),
        discountTotal: Math.max(
          0,
          (o.items || []).reduce(
            (sum, item) => sum + formatMoney(item.unit_price) * formatMoney(item.quantity),
            0
          ) +
            formatMoney(o.tax_amount) -
            formatMoney(o.net_amount)
        ),
        cashbackEarned: formatMoney(o.cashback_earned ?? 0),
        paymentMethod: formattedPaymentMethod,
        couponCode: o.coupon_code || '',
        appliedOfferName: o.applied_offer ? o.applied_offer.name : '',
        isDraft: o.status === 'future_order',
        futureOrderDate: o.future_order_date || null,
        createdBy: {
          name: o.placed_by?.name || (o.creator ? (o.creator.name || '').trim() : 'Not recorded'),
          email: o.placed_by?.email ?? (o.creator ? o.creator.email || '' : ''),
          avatar: this.creatorPhotoUrl(o.placed_by?.photo || o.creator?.photo || o.creator?.avatar),
          source: o.placed_by?.source || '',
        },
        updatedBy: o.updater ? `${o.updater.name || ''}`.trim() : 'N/A',
        isUnfulfillable: o.is_unfulfillable || false,
        original: o,
      };
    },

    creatorPhotoUrl(photo) {
      const fallback = '/assets/images/default_avatar.jpeg';
      if (typeof photo !== 'string' || !photo.trim()) return fallback;
      let path = photo.trim().replaceAll('\\', '/');
      if (/^https?:\/\//i.test(path)) {
        try {
          const url = new URL(path);
          // Uploaded profile URLs can retain the host used during development.
          if (['localhost', '127.0.0.1', window.location.hostname].includes(url.hostname)) {
            return url.pathname + url.search;
          }
        } catch (_) {
          return fallback;
        }
        return path;
      }
      path = path.replace(/^\/?public\//, '').replace(/^\/+/, '');
      return /^(storage|assets)\//.test(path) ? '/' + path : '/storage/' + path;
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

    formatDate(value) {
      if (!value) return 'N/A';
      const date = new Date(value);
      return Number.isNaN(date.getTime()) ? 'N/A' : date.toLocaleDateString();
    },

    paymentStatusInfo(status) {
      return (
        this.paymentStatusOptions.find((option) => option.value === status) || {
          label: 'Unknown',
          theme: 'secondary',
        }
      );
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
        returned: 'danger',
      };
      return themes[status] || 'secondary';
    },

    filterOrders() {
      this.currentPage = 1;
      this.loadOrders();
    },

    onDatePresetChange() {
      // Preset ranges and explicit dates are mutually exclusive. Clear the
      // previous custom range so it cannot silently override "All Dates" or
      // remain visible while a preset is active.
      this.fromDate = '';
      this.toDate = '';
      this.filterOrders();
    },

    onCustomDateChange() {
      // Manual dates must take precedence over the default 30-day preset.
      this.dateFilter = '';
      this.filterOrders();
    },

    onDispatchDateChange() {
      this.filterOrders();
    },

    filterOrdersDebounced() {
      this.currentPage = 1;
      if (this._searchDebounce) clearTimeout(this._searchDebounce);
      this._searchDebounce = setTimeout(() => {
        this._searchDebounce = null;
        this.loadOrders();
      }, 250);
    },

    clearFilters() {
      this.searchQuery = '';
      this.paymentStatusFilter = [];
      this.statusFilter = this.defaultStatusFilters();
      this.dateFilter = '30d';
      this.productFilter = [];
      this.fulfillmentFilter = '';
      this.stateFilter = [];
      this.districtFilter = [];
      this.talukaFilter = [];
      this.villageFilter = [];
      this.carrierFilter = [];
      this.warehouseFilter = [];
      this.fromDate = '';
      this.toDate = '';
      this.dispatchFromDate = '';
      this.dispatchToDate = '';
      this.stateSearch = '';
      this.districtSearch = '';
      this.talukaSearch = '';
      this.villageSearch = '';
      this.productSearch = '';
      this.carrierSearch = '';
      this.warehouseSearch = '';
      this.showStatusDropdown = false;
      this.showStateDropdown = false;
      this.showDistrictDropdown = false;
      this.showTalukaDropdown = false;
      this.showVillageDropdown = false;
      this.showProductDropdown = false;
      this.showCarrierDropdown = false;
      this.showWarehouseDropdown = false;
      this.visibleWarehouseStat = '';
      this.itemsPerPage = 25;
      this.sortField = 'id';
      this.sortDirection = 'desc';
      this.currentPage = 1;
      this.loadOrders();
    },

    defaultStatusFilters() {
      const allowedStatuses = this.allowedFilterStatuses || [];
      if (!allowedStatuses.length) return [...DEFAULT_ORDER_FILTER_STATUSES];
      return DEFAULT_ORDER_FILTER_STATUSES.filter((status) => allowedStatuses.includes(status));
    },

    isFullStatusSelection(statuses) {
      const allowedStatuses = this.allowedFilterStatuses || [];
      if (!allowedStatuses.length) return false;
      const requested = new Set(statuses);
      return allowedStatuses.every((status) => requested.has(status));
    },

    hasActiveAdvancedFilters() {
      return Boolean(
        this.paymentStatusFilter.length > 0 ||
        (this.productFilter && this.productFilter.length > 0) ||
        this.fulfillmentFilter ||
        (this.carrierFilter && this.carrierFilter.length > 0) ||
        (this.warehouseFilter && this.warehouseFilter.length > 0) ||
        this.fromDate ||
        this.toDate ||
        this.dispatchFromDate ||
        this.dispatchToDate ||
        this.stateFilter.length > 0 ||
        this.districtFilter.length > 0 ||
        this.talukaFilter.length > 0 ||
        this.villageFilter.length > 0
      );
    },

    sortBy(field) {
      if (this.sortField === field) {
        this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
      } else {
        this.sortField = field;
        this.sortDirection = 'desc';
      }
      this.currentPage = 1;
      this.loadOrders();
    },

    toggleAll(checked) {
      if (checked) {
        this.selectedOrders = this.orders.map((o) => String(o.id));
      } else {
        this.selectedOrders = [];
      }
    },

    // ─── Bulk Actions Lifecycle Visibility ──────────────────────────────────

    /**
     * Returns an object of flags indicating which bulk action buttons should
     * be shown based on the lifecycle statuses of the currently selected orders.
     * Only shows the next valid transition for each status present in selection.
     */
    get bulkAvailableActions() {
      if (this.selectedOrders.length === 0) {
        return {
          canConfirm: false,
          canProcess: false,
          canReadyToShip: false,
          canDispatch: false,
          canDeliver: false,
          canCancel: false,
        };
      }

      // Build a Set of statuses for all selected orders
      const selectedOrderObjs = this.orders.filter((o) =>
        this.selectedOrders.includes(String(o.id))
      );
      const statuses = new Set(selectedOrderObjs.map((o) => o.status));

      // Cancellable statuses
      const cancellableStatuses = [
        'pending',
        'pending_confirmation',
        'confirmed',
        'processing',
        'ready_to_ship',
      ];

      return {
        // Pending → Confirmed
        canConfirm: statuses.has('pending') || statuses.has('pending_confirmation'),
        // Confirmed → Processing
        canProcess: statuses.has('confirmed'),
        // Processing → Ready to Ship
        canReadyToShip: statuses.has('processing'),
        // Ready to Ship → Dispatched
        canDispatch: statuses.has('ready_to_ship'),
        // Dispatched → Delivered
        canDeliver: statuses.has('dispatched'),
        // Bulk return is only available for dispatched orders.
        canReturn: statuses.has('dispatched') && !statuses.has('delivered'),
        // Cancel (any order that is still active)
        canCancel: [...statuses].some((s) => cancellableStatuses.includes(s)),
      };
    },

    get bulkDocumentActions() {
      const selectedOrderObjs = this.orders.filter((o) =>
        this.selectedOrders.includes(String(o.id))
      );

      const allowedStatuses = ['processing', 'ready_to_ship', 'dispatched', 'delivered'];
      const canPrint =
        selectedOrderObjs.length > 0 &&
        selectedOrderObjs.some((o) => {
          const status = String(o.lifecycle_status || o.status || '').toLowerCase();
          return allowedStatuses.includes(status);
        });

      return {
        canPrint: canPrint,
        canGenerateInvoices: false,
      };
    },

    // ─── Lifecycle Actions ───────────────────────────────────────────────────

    confirmOrder(order) {
      if (!order) return;
      if (order.isUnfulfillable) {
        showToast(
          'Cannot confirm: Order contains items with insufficient stock in the assigned warehouse.',
          'danger'
        );
        return;
      }
      const query = new URLSearchParams();
      query.set('order_id', order.id);
      if (order.partyId || order.original?.party_id) {
        query.set('customer_id', order.partyId || order.original?.party_id);
      }
      query.set('step', 'confirm');
      window.location.href = `/admin/orders/create?${query.toString()}`;
    },

    async submitConfirmOrder() {
      if (!this.confirmModalOrder) return;
      if (this.confirmAction === 'schedule' && !this.scheduledConfirmDate) {
        showToast('Please select a scheduled date.', 'warning');
        return;
      }
      if (this.confirmAction === 'schedule' && !this.scheduleReason) {
        showToast('Please select a reason for rescheduling.', 'warning');
        return;
      }

      try {
        const payload = {
          action: this.confirmAction,
          scheduled_date: this.confirmAction === 'schedule' ? this.scheduledConfirmDate : null,
          reason: this.confirmAction === 'schedule' ? this.scheduleReason : null,
          notes: this.confirmNotes,
        };

        const res = await apiFetch(`/admin/orders/${this.confirmModalOrder.id}/confirm`, {
          method: 'POST',
          body: JSON.stringify(payload),
        });

        showToast(res || 'Order updated successfully.');
        const modal = getModal('#confirmOrderModal');
        if (modal) modal.hide();
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async processOrder(order) {
      getModal('#orderDetailModal')?.hide();
      const confirmed = await Swal.fire({
        title: 'Process Order?',
        text: `Are you sure you want to mark order ${order.orderNumber} as processing?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, process',
        cancelButtonText: 'Cancel',
        customClass: {
          confirmButton: 'btn btn-primary me-2',
          cancelButton: 'btn btn-secondary',
          popup: 'rounded-4 shadow-lg border-0 bg-body',
          title: 'fs-4 fw-bold text-body-emphasis',
          htmlContainer: 'text-body text-start',
        },
        buttonsStyling: false,
      });
      if (!confirmed.isConfirmed) return;

      try {
        const res = await apiFetch(`/admin/orders/${order.id}/processing`, { method: 'POST' });
        showToast(res || 'Order moved to processing.');
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async editShipmentDetails(order) {
      if (!order || !order.shipment || !order.original?.shipments?.[0]?.id) return;

      getModal('#orderDetailModal')?.hide();

      const shipment = order.original.shipments[0];
      const shipmentId = shipment.id;

      const result = await Swal.fire({
        title: 'Edit Shipping Details',
        html: `
          <div class="text-start">
            <label class="form-label fw-bold">Carrier Name <span class="text-danger">*</span></label>
            <select id="swal-edit-carrier" class="form-select mb-3" onchange="
              const map = ${JSON.stringify(this.carrierProvidersMap || {}).replace(/"/g, '&quot;')};
              const val = this.value;
              const spSelect = document.getElementById('swal-edit-service-provider');
              const spContainer = document.getElementById('swal-edit-sp-container');
              const providers = map[val] || [];
              spSelect.innerHTML = '<option value=\\'\\'>Select provider...</option>';
              if (providers.length > 0) {
                spContainer.style.display = 'block';
                providers.forEach(p => {
                  const opt = document.createElement('option');
                  opt.value = p.id;
                  opt.text = p.name + ' (Priority: ' + p.priority + ')';
                  spSelect.appendChild(opt);
                });
                // Try to select existing provider, else fallback to first
                spSelect.value = '${shipment.service_provider_id || ''}' || providers[0].id;
              } else {
                spContainer.style.display = 'none';
              }
              const i = document.getElementById('swal-edit-tracking-info');
              if (val === 'India Post') {
                i.style.display = 'block';
              } else {
                i.style.display = 'none';
              }
            ">
              <option value="" disabled>Select Carrier</option>
              ${(this.carriersList || []).map((c) => `<option value="${c}" ${c === order.shipment.carrier ? 'selected' : ''}>${c}</option>`).join('')}
            </select>
            
            <div id="swal-edit-sp-container" class="mb-3" style="display: none;">
                <label class="form-label fw-bold">Service Provider</label>
                <select id="swal-edit-service-provider" class="form-select"></select>
            </div>

            <label class="form-label fw-bold">Tracking Number <span class="text-muted fw-normal">(Optional)</span></label>
            <input type="text" id="swal-edit-tracking" class="form-control" value="${order.shipment.trackingNo !== 'N/A' ? order.shipment.trackingNo : ''}" placeholder="Enter tracking details">
            <div id="swal-edit-tracking-info" class="form-text mt-2 text-info" style="display: none;">
              <i class="bi bi-info-circle-fill me-1"></i> Leave blank to automatically generate Tracking IDs via India Post API.
            </div>
          </div>
        `,
        didOpen: () => {
          // trigger change manually to initialize the providers list
          const el = document.getElementById('swal-edit-carrier');
          if (el && el.value) {
            el.dispatchEvent(new Event('change'));
          }
        },
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Save Details',
        cancelButtonText: 'Cancel',
        customClass: {
          confirmButton: 'btn btn-primary me-2',
          cancelButton: 'btn btn-secondary',
          popup: 'rounded-4 shadow-lg border-0 bg-body',
          title: 'fs-4 fw-bold text-body-emphasis',
          htmlContainer: 'text-body text-start',
        },
        buttonsStyling: false,
        preConfirm: () => {
          const cName = document.getElementById('swal-edit-carrier').value;
          const tNo = document.getElementById('swal-edit-tracking').value;
          const spId = document.getElementById('swal-edit-service-provider').value;
          if (!cName) {
            Swal.showValidationMessage('Please select a carrier');
            return false;
          }
          return { carrierName: cName, trackingNo: tNo, serviceProviderId: spId };
        },
      });

      if (!result.isConfirmed) return;
      const { carrierName, trackingNo, serviceProviderId } = result.value;

      try {
        const res = await apiFetch(`/api/shipping/shipments/${shipmentId}`, {
          method: 'PATCH',
          body: JSON.stringify({
            carrier_name: carrierName,
            tracking_no: trackingNo,
            ...(typeof serviceProviderId !== 'undefined' && serviceProviderId
              ? { service_provider_id: serviceProviderId }
              : {}),
          }),
        });
        showToast(res || 'Shipping details updated.');

        // Reload details in modal
        const details = await apiFetch(`/admin/orders/${order.id}`);
        if (details && details.order) {
          this.selectedOrder = this.mapOrder(details.order);
          // Also update it in the main list
          const index = this.orders.findIndex((o) => o.id === order.id);
          if (index !== -1) {
            this.orders[index] = this.selectedOrder;
          }
        }
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    updateDefaultServiceProvider() {
      const providers = this.currentServiceProviders;
      if (providers && providers.length > 0) {
        this.shipServiceProviderId = String(providers[0].id);
      } else {
        this.shipServiceProviderId = '';
      }
    },

    openShipModal(order) {
      getModal('#orderDetailModal')?.hide();
      this.shipOrderId = order.id;
      this.shipOrderNo = order.orderNumber;
      const availableCarriers = order?.availableCarrierOptions || [];
      // When this address has mapped services, show only those options in priority order.
      // If there are no mapped services, do not fallback to all carriers.
      let options = availableCarriers;

      this.shipCarrierOptions = options;

      // Available carriers are already sorted by priority, so always default
      // to the highest-priority (lowest number) option.
      const defaultCarrier = options[0]?.name || '';
      this.shipTrackingNo = '';

      setTimeout(() => {
        this.shipCarrierName = defaultCarrier;
        this.updateDefaultServiceProvider();
      }, 50);

      getModal('#createShipmentModal')?.show();
    },

    async shipOrder() {
      if (!this.shipCarrierName) {
        showToast('Please select a Carrier name.', 'warning');
        return;
      }
      try {
        const res = await apiFetch(`/admin/orders/${this.shipOrderId}/ship`, {
          method: 'POST',
          body: JSON.stringify({
            carrier_name: this.shipCarrierName,
            service_provider_id: this.shipServiceProviderId || null,
            tracking_no: this.shipTrackingNo,
          }),
        });
        showToast(res || 'Order marked as ready to ship.');
        getModal('#createShipmentModal')?.hide();
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async dispatchOrder(order) {
      getModal('#orderDetailModal')?.hide();
      const confirmed = await Swal.fire({
        title: 'Dispatch Order?',
        text: `Mark order ${order.orderNumber} as dispatched?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, dispatch',
        cancelButtonText: 'Cancel',
        customClass: {
          confirmButton: 'btn btn-primary me-2',
          cancelButton: 'btn btn-secondary',
          popup: 'rounded-4 shadow-lg border-0 bg-body',
          title: 'fs-4 fw-bold text-body-emphasis',
          htmlContainer: 'text-body text-start',
        },
        buttonsStyling: false,
      });
      if (!confirmed.isConfirmed) return;

      try {
        const res = await apiFetch(`/admin/orders/${order.id}/dispatch`, { method: 'POST' });
        showToast(res || 'Order marked as dispatched.');
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    deliverOrder(order) {
      getModal('#orderDetailModal')?.hide();
      const userNameMeta = document.querySelector('meta[name="user-name"]');
      const userName = userNameMeta ? userNameMeta.content : '';

      this.deliverModalOrder = order;
      this.deliverAction = 'now';
      this.scheduledDeliveryDate = '';
      this.scheduleDeliveryReason = '';
      this.deliveredBy = userName;
      this.deliverNotes = '';
      const modal = getModal('#deliverOrderModal');
      if (modal) modal.show();
    },

    async submitDeliverOrder() {
      if (!this.deliverModalOrder) return;
      if (this.deliverAction === 'schedule' && !this.scheduledDeliveryDate) {
        showToast('Please select a scheduled date.', 'warning');
        return;
      }
      if (this.deliverAction === 'schedule' && !this.scheduleDeliveryReason) {
        showToast('Please select a reason for rescheduling.', 'warning');
        return;
      }

      try {
        const payload = {
          action: this.deliverAction,
          scheduled_date: this.deliverAction === 'schedule' ? this.scheduledDeliveryDate : null,
          reason: this.deliverAction === 'schedule' ? this.scheduleDeliveryReason : null,
          delivered_by: this.deliverAction === 'now' ? this.deliveredBy : null,
          notes: this.deliverNotes,
        };

        const res = await apiFetch(`/admin/orders/${this.deliverModalOrder.id}/deliver`, {
          method: 'POST',
          body: JSON.stringify(payload),
        });

        showToast(res || 'Order updated successfully.');
        const modal = getModal('#deliverOrderModal');
        if (modal) modal.hide();
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async returnOrder(order) {
      getModal('#orderDetailModal')?.hide();
      this.returnModalOrder = order;
      this.returnReason = '';
      this.returnNotes = '';
      this.returnItems = (order.items || []).map((item) => ({
        product_id: item.product_id,
        name: item.name,
        requested_qty: item.quantity,
        max_qty: item.quantity,
      }));
      getModal('#initiateReturnModal')?.show();
    },

    async submitReturn() {
      if (!this.returnReason) {
        showToast('Please select a return reason.', 'warning');
        return;
      }

      const itemsToReturn = this.returnItems.filter((i) => i.requested_qty > 0);
      if (itemsToReturn.length === 0) {
        showToast(
          'Please select at least one item to return with a quantity greater than 0.',
          'warning'
        );
        return;
      }

      try {
        const res = await apiFetch(`/admin/orders/${this.returnModalOrder.id}/returns`, {
          method: 'POST',
          body: JSON.stringify({
            reason: this.returnReason,
            notes: this.returnNotes,
            items: itemsToReturn,
          }),
        });
        showToast(res || 'Return request initiated.');
        getModal('#initiateReturnModal')?.hide();
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async cancelOrder(order) {
      getModal('#orderDetailModal')?.hide();
      this.cancelModalOrder = order;
      this.cancelReason = '';
      this.cancelNotes = '';
      getModal('#cancelOrderModal')?.show();
    },

    async submitCancelOrder() {
      if (!this.cancelReason) {
        showToast('Please select a cancellation reason.', 'warning');
        return;
      }

      try {
        const payload = {
          reason: this.cancelReason,
          notes: this.cancelNotes,
        };

        const res = await apiFetch(`/admin/orders/${this.cancelModalOrder.id}/cancel`, {
          method: 'POST',
          body: JSON.stringify(payload),
        });

        showToast(res || 'Order cancelled successfully.');
        getModal('#cancelOrderModal')?.hide();
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async revertStatus(order) {
      getModal('#orderDetailModal')?.hide();
      let options;
      switch (order.status) {
        case 'confirmed':
          options = { pending: 'Pending' };
          break;
        case 'processing':
          options = { confirmed: 'Confirmed' };
          break;
        case 'ready_to_ship':
          options = { processing: 'Processing' };
          break;
        case 'dispatched':
          options = { ready_to_ship: 'Ready to Ship' };
          break;
        case 'delivered':
          options = { dispatched: 'Dispatched' };
          break;
        case 'cancelled':
          options = { pending: 'Pending' };
          break;
        case 'return_requested':
          const logs = order.original.status_logs || [];
          const prevLog = logs.find((l) => ['delivered', 'dispatched'].includes(l.status));
          const prevStatus = prevLog ? prevLog.status : 'delivered';
          const statusName =
            prevStatus.charAt(0).toUpperCase() + prevStatus.slice(1).replace(/_/g, ' ');
          options = { [prevStatus]: statusName };
          break;
        default:
          showToast('Cannot revert from this status.', 'warning');
          return;
      }

      const { value: status } = await Swal.fire({
        title: 'Revert Order Status',
        html: `<p class="text-muted small mb-4">You are about to move this order one step back in the lifecycle. Please confirm the previous status.</p>`,
        icon: 'question',
        input: 'select',
        inputOptions: options,
        inputPlaceholder: 'Select status...',
        showCancelButton: true,
        confirmButtonText: '<i class="bi bi-arrow-counterclockwise me-1"></i> Revert Status',
        cancelButtonText: 'Cancel',
        customClass: {
          confirmButton: 'btn btn-primary shadow-sm rounded-pill px-4 fw-semibold me-2',
          cancelButton:
            'btn btn-light shadow-sm rounded-pill px-4 fw-semibold border-secondary border-opacity-25',
          popup: 'rounded-4 shadow-lg border-0 bg-body',
          title: 'fs-5 fw-bolder text-body-emphasis mt-2',
          input:
            'form-select form-select-lg mx-auto w-75 shadow-sm border-secondary border-opacity-25 rounded-3 mb-3',
          icon: 'text-primary border-primary',
        },
        buttonsStyling: false,
        inputValidator: (value) => {
          return new Promise((resolve) => {
            if (value) {
              resolve();
            } else {
              resolve('You need to select a status.');
            }
          });
        },
      });

      if (!status) return;

      try {
        const res = await apiFetch(`/admin/orders/${order.id}/revert-status`, {
          method: 'POST',
          body: JSON.stringify({ status }),
        });
        showToast(res || 'Order status reverted.');
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    viewOrder(order) {
      this.selectedOrder = order;
      getModal('#orderDetailModal')?.show();
    },

    viewItems(order) {
      this.selectedItemsOrder = order;
      getModal('#orderItemsModal')?.show();
    },

    editOrder(order) {
      const customerId = order.partyId || order.original?.party_id || '';
      const query = new URLSearchParams();
      if (customerId) query.set('customer_id', customerId);
      query.set('order_id', order.id);
      query.set('step', 'review');
      window.location.href = `/admin/orders/create?${query.toString()}`;
    },

    printInvoice(order) {
      window.open(`/admin/orders/${order.id}/invoice-pdf`, '_blank');
    },

    printCOD(order) {
      window.open(`/admin/orders/${order.id}/cod-pdf`, '_blank');
    },

    async generateAndPrintInvoice(order) {
      try {
        const res = await apiFetch(`/admin/orders/${order.id}/generate-invoice`, { method: 'POST' });
        showToast(res || 'Invoice generated successfully.');

        // Open/Print the PDF invoice in a new tab
        this.printInvoice(order);

        // Reload list of orders
        this.loadOrders();

        // If the detail modal is currently showing the selected order, update it too
        if (this.selectedOrder && this.selectedOrder.id === order.id) {
          const details = await apiFetch(`/admin/orders/${order.id}`);
          if (details && details.order) {
            this.selectedOrder = this.mapOrder(details.order);
          }
        }
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    // ─── Verification Logs ───────────────────────────────────────────────────

    // ─── Bulk Actions ────────────────────────────────────────────────────────

    async bulkInitiateReturn() {
      if (this.selectedOrders.length === 0) return;

      const { value: formValues } = await Swal.fire({
        title: 'Bulk Initiate Return',
        html: `
          <div class="text-start">
            <p>Initiating return for ${this.selectedOrders.length} order(s). All items in these orders will be returned.</p>
            <div class="mb-3">
              <label class="form-label fw-medium">Reason <span class="text-danger">*</span></label>
              <select id="swal-return-reason" class="form-select">
                <option value="">Select Reason</option>
                <option value="defective">Defective / Damaged</option>
                <option value="wrong_item">Wrong Item Sent</option>
                <option value="not_needed">No Longer Needed</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label fw-medium">Notes</label>
              <textarea id="swal-return-notes" class="form-control" rows="2"></textarea>
            </div>
          </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonText: 'Initiate Return',
        cancelButtonText: 'Cancel',
        customClass: {
          confirmButton: 'btn btn-warning me-2',
          cancelButton: 'btn btn-secondary',
          popup: 'rounded-4 shadow-lg border-0 bg-body',
        },
        buttonsStyling: false,
        preConfirm: () => {
          const reason = document.getElementById('swal-return-reason').value;
          if (!reason) {
            Swal.showValidationMessage('Please select a reason.');
            return false;
          }
          return {
            reason: reason,
            notes: document.getElementById('swal-return-notes').value,
          };
        },
      });

      if (!formValues) return;

      try {
        const res = await apiFetch('/admin/orders/bulk-return', {
          method: 'POST',
          body: JSON.stringify({
            order_ids: this.selectedOrders,
            reason: formValues.reason,
            notes: formValues.notes,
          }),
        });
        showToast(res || 'Bulk return initiated successfully.');
        this.selectedOrders = [];
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async bulkUpdateStatus(status) {
      if (this.selectedOrders.length === 0) return;

      if (status === 'confirmed') {
        const unfulfillableSelected = this.orders.filter(
          (o) => this.selectedOrders.includes(String(o.id)) && o.isUnfulfillable
        );
        if (unfulfillableSelected.length > 0) {
          showToast(
            `Skipped ${unfulfillableSelected.length} unfulfillable order(s) due to insufficient stock.`,
            'warning'
          );
          this.selectedOrders = this.selectedOrders.filter(
            (id) => !unfulfillableSelected.find((u) => String(u.id) === id)
          );
          if (this.selectedOrders.length === 0) return;
        }
      }

      let carrierName = null;
      let trackingNo = null;
      let serviceProviderId = null;

      if (status === 'ready_to_ship') {
        const noServiceOrders = this.orders.filter((o) => {
          if (!this.selectedOrders.includes(String(o.id))) return false;
          const carriers = o.availableCarrierOptions || [];
          return carriers.length === 0;
        });

        if (noServiceOrders.length > 0) {
          showToast(
            `Skipped ${noServiceOrders.length} order(s) because no service is mapped.`,
            'warning'
          );
          this.selectedOrders = this.selectedOrders.filter(
            (id) => !noServiceOrders.find((u) => String(u.id) === id)
          );
          if (this.selectedOrders.length === 0) return;
        }

        const confirmed = await Swal.fire({
          title: 'Bulk Ready to Ship',
          text: `Automatically assign top priority services and mark ${this.selectedOrders.length} order(s) as Ready to Ship?`,
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Yes, update',
          cancelButtonText: 'Cancel',
          customClass: {
            confirmButton: 'btn btn-primary me-2',
            cancelButton: 'btn btn-secondary',
            popup: 'rounded-4 shadow-lg border-0 bg-body',
            title: 'fs-4 fw-bold text-body-emphasis',
            htmlContainer: 'text-body text-start',
          },
          buttonsStyling: false,
        });
        if (!confirmed.isConfirmed) return;
      } else {
        const confirmed = await Swal.fire({
          title: 'Bulk Update Status',
          text: `Update status of ${this.selectedOrders.length} order(s) to "${status.replace(/_/g, ' ')}"?`,
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Yes, update',
          cancelButtonText: 'Cancel',
          customClass: {
            confirmButton: 'btn btn-primary me-2',
            cancelButton: 'btn btn-secondary',
            popup: 'rounded-4 shadow-lg border-0 bg-body',
            title: 'fs-4 fw-bold text-body-emphasis',
            htmlContainer: 'text-body text-start',
          },
          buttonsStyling: false,
        });
        if (!confirmed.isConfirmed) return;
      }

      try {
        const res = await apiFetch('/admin/orders/bulk-status', {
          method: 'POST',
          body: JSON.stringify({
            order_ids: this.selectedOrders,
            status: status,
            ...(carrierName ? { carrier_name: carrierName } : {}),
            ...(trackingNo ? { tracking_no: trackingNo } : {}),
            ...(typeof serviceProviderId !== 'undefined' && serviceProviderId
              ? { service_provider_id: serviceProviderId }
              : {}),
          }),
        });
        showToast(res || 'Bulk status update completed.');
        this.selectedOrders = [];
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async bulkPrint(type) {
      if (this.selectedOrders.length === 0) return;
      const allowedStatuses = ['processing', 'ready_to_ship', 'dispatched', 'delivered'];
      const validIds = this.orders
        .filter((o) => this.selectedOrders.includes(String(o.id)))
        .filter((o) => {
          const status = String(o.lifecycle_status || o.status || '').toLowerCase();
          return allowedStatuses.includes(status);
        })
        .map((o) => String(o.id));

      if (validIds.length === 0) {
        showToast(
          'No eligible orders selected for printing. Orders must be processing or above.',
          'warning'
        );
        return;
      }

      const params = new URLSearchParams();
      validIds.forEach((id) => params.append('order_ids[]', id));
      params.append('type', type);

      try {
        const response = await fetch(`/admin/orders/bulk-print?${params.toString()}`, {
          headers: {
            Accept: 'application/json, application/pdf',
          },
        });

        if (!response.ok) {
          const data = await response.json();
          showToast(data.message || 'Failed to generate bulk print.', 'danger');
          return;
        }

        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `bulk-${type}-${new Date().getTime()}.pdf`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);

        showToast(`Bulk ${type} generated successfully.`, 'success');
      } catch (err) {
        showToast('Network error or download failed.', 'danger');
      }
    },

    async generateBulkInvoices() {
      if (this.selectedOrders.length === 0) return;

      const confirmed = await Swal.fire({
        title: 'Generate Bulk Invoices?',
        text: `Generate invoices for ${this.selectedOrders.length} selected order(s)? Invoices will be created only for orders that do not already have one.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, generate',
        cancelButtonText: 'Cancel',
        customClass: {
          confirmButton: 'btn btn-primary me-2',
          cancelButton: 'btn btn-secondary',
          popup: 'rounded-4 shadow-lg border-0 bg-body',
          title: 'fs-4 fw-bold text-body-emphasis',
          htmlContainer: 'text-body text-start',
        },
        buttonsStyling: false,
      });
      if (!confirmed.isConfirmed) return;

      try {
        const res = await apiFetch('/admin/orders/bulk-generate-invoices', {
          method: 'POST',
          body: JSON.stringify({ order_ids: this.selectedOrders }),
        });
        showToast(res || 'Bulk invoices generated successfully.');
        this.selectedOrders = [];
        this.loadOrders();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    exportOrders() {
      window.open(
        `/admin/orders/export?${new URLSearchParams({
          search: this.searchQuery,
          status: this.statusFilter.length ? this.statusFilter.join(',') : '__no_status_selected__',
          payment_status: this.paymentStatusFilter.join(','),
          date: this.dateFilter,
          dispatch_from_date: this.dispatchFromDate,
          dispatch_to_date: this.dispatchToDate,
          product: this.productFilter ? this.productFilter.join(',') : '',
          fulfillment: this.fulfillmentFilter,
          state: this.stateFilter.join(','),
          district: this.districtFilter.join(','),
          taluka: this.talukaFilter.join(','),
          village: this.villageFilter.join(','),
          carrier: this.carrierFilter ? this.carrierFilter.join(',') : '',
          warehouse: this.warehouseFilter ? this.warehouseFilter.join(',') : '',
          from_date: this.fromDate,
          to_date: this.toDate,
          sort_field: this.sortField,
          sort_direction: this.sortDirection,
        }).toString()}`,
        '_blank'
      );
    },

    async exportSelectedOrders() {
      if (!this.selectedOrders.length) return;
      try {
        const res = await fetch('/admin/orders/export-selected', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
          },
          body: JSON.stringify({ ids: this.selectedOrders }),
        });

        if (!res.ok) {
          let errData = {};
          try {
            const text = await res.text();
            errData = text ? JSON.parse(text) : {};
          } catch (e) {}
          let errStr = 'Export failed';
          if (errData && errData.message) errStr = errData.message;
          else if (errData && errData.error) errStr = errData.error;
          throw new Error(errStr);
        }

        const blob = await res.blob();
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `orders-export-selected-${new Date().getTime()}.csv`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async handleImportDeliverSelect(event) {
      const file = event.target.files[0];
      if (!file) return;

      this.importing = true;
      const formData = new FormData();
      formData.append('file', file);
      formData.append('preview', '1');
      this.currentBulkImportType = 'deliver';

      try {
        const res = await fetch('/admin/orders/import-deliver', {
          method: 'POST',
          body: formData,
          headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
          },
        });

        const data = await res.json();
        if (data.preview) {
          this.importRows = data.preview;
          getModal('#importPreviewModal')?.show();
        } else if (data.error || !res.ok) {
          showToast(data.error || data.message || (data.errors && data.errors.file ? data.errors.file[0] : null) || 'Error occurred.', 'danger');
        }
      } catch (err) {
        showToast(err.message || 'Error uploading CSV preview.', 'danger');
      } finally {
        this.importing = false;
      }
    },

    async handleImportReturnSelect(event) {
      const file = event.target.files[0];
      if (!file) return;

      this.importing = true;
      const formData = new FormData();
      formData.append('file', file);
      formData.append('preview', '1');
      this.currentBulkImportType = 'return';

      try {
        const res = await fetch('/admin/orders/import-return', {
          method: 'POST',
          body: formData,
          headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
          },
        });

        const data = await res.json();
        if (data.preview) {
          this.importRows = data.preview;
          getModal('#importPreviewModal')?.show();
        } else if (data.error || !res.ok) {
          showToast(data.error || data.message || (data.errors && data.errors.file ? data.errors.file[0] : null) || 'Error occurred.', 'danger');
        }
      } catch (err) {
        showToast(err.message || 'Error uploading CSV preview.', 'danger');
      } finally {
        this.importing = false;
      }
    },

    async confirmImport() {
      let fileInput;
      let endpoint = '';
      if (this.currentBulkImportType === 'deliver') {
        fileInput = document.getElementById('import-deliver-file');
        endpoint = '/admin/orders/import-deliver';
      } else if (this.currentBulkImportType === 'return') {
        fileInput = document.getElementById('import-return-file');
        endpoint = '/admin/orders/import-return';
      } else {
        return;
      }

      if (!fileInput || !fileInput.files.length) return;

      this.importing = true;
      const formData = new FormData();
      formData.append('file', fileInput.files[0]);

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          body: formData,
          headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
          },
        });

        const data = await res.json();
        if (data.error || !res.ok) {
          showToast(data.error || data.message || (data.errors && data.errors.file ? data.errors.file[0] : null) || 'Error occurred.', 'danger');
        } else {
          showToast(data.message || 'Import successful.', 'success');
          this.cancelImport();
          this.loadOrders();
        }
      } catch (err) {
        showToast(err.message || 'Error finalizing import.', 'danger');
      } finally {
        this.importing = false;
      }
    },

    cancelImport() {
      if (this.currentBulkImportType === 'deliver') {
        const fileInput = document.getElementById('import-deliver-file');
        if (fileInput) fileInput.value = '';
      } else if (this.currentBulkImportType === 'return') {
        const fileInput = document.getElementById('import-return-file');
        if (fileInput) fileInput.value = '';
      }
      this.currentBulkImportType = null;
      this.importRows = [];
      getModal('#importPreviewModal')?.hide();
    },

    chartThemeOptions() {
      const styles = getComputedStyle(document.documentElement);
      const mode = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
      return {
        theme: { mode },
        chart: {
          background: 'transparent',
          foreColor: styles.getPropertyValue('--bs-body-color').trim(),
        },
        grid: { borderColor: styles.getPropertyValue('--bs-border-color').trim() },
        tooltip: { theme: mode },
      };
    },

    themedChartOptions(options) {
      const theme = this.chartThemeOptions();
      return { ...options, ...theme,
        chart: { ...options.chart, ...theme.chart },
        tooltip: { ...options.tooltip, ...theme.tooltip },
        grid: { ...options.grid, ...theme.grid },
      };
    },

    async initCharts() {
      const analyticsToggle = document.getElementById('ordersAnalyticsToggle');
      const chartElements = ['orderTrendsChart', 'statusChart']
        .map((id) => document.getElementById(id))
        .filter(Boolean);
      if (!chartElements.length || (analyticsToggle && analyticsToggle.getAttribute('aria-expanded') !== 'true')) return;

      try {
        if (!OrderApexCharts) {
          orderApexChartsPromise ||= import('apexcharts').then((module) => module.default);
          OrderApexCharts = await orderApexChartsPromise;
        }

        if (analyticsToggle && analyticsToggle.getAttribute('aria-expanded') !== 'true') return;
        if (this.chartsInitialized) {
          if (this.charts.status) {
            this.charts.status.updateSeries(this.statusStats.map((stat) => stat.count));
            this.charts.status.updateOptions({
              labels: this.statusStats.map((stat) => stat.name),
              colors: this.statusStats.map((stat) => stat.color),
            });
          }
          if (this.charts.orderTrends && this.trendsData && this.trendsData.length) {
            this.charts.orderTrends.updateSeries([
              {
                name: 'Orders',
                data: this.trendsData.map((t) => t.orders),
              },
              {
                name: 'Revenue',
                data: this.trendsData.map((t) => t.revenue),
              },
            ]);
            this.charts.orderTrends.updateOptions({
              xaxis: {
                categories: this.trendsData.map((t) => t.date),
              },
            });
          }
          return;
        }

        this.initOrderTrendsChart();
        this.initStatusChart();
        this.chartsInitialized = true;
      } catch (error) {
        console.error('Failed to load order analytics charts:', error);
      }
    },

    initOrderTrendsChart() {
      const chartElement = document.getElementById('orderTrendsChart');
      if (!chartElement) return;

      chartElement.innerHTML = '';

      try {
        const trendsData = {
          series: [
            {
              name: 'Orders',
              data:
                this.trendsData && this.trendsData.length
                  ? this.trendsData.map((t) => t.orders)
                  : [0, 0, 0, 0, 0, 0, 0],
            },
            {
              name: 'Revenue',
              data:
                this.trendsData && this.trendsData.length
                  ? this.trendsData.map((t) => t.revenue)
                  : [0, 0, 0, 0, 0, 0, 0],
            },
          ],
          chart: {
            type: 'area',
            height: 300,
            toolbar: { show: false },
          },
          colors: ['#6366f1', '#10b981'],
          fill: {
            type: 'gradient',
            gradient: {
              shadeIntensity: 1,
              opacityFrom: 0.7,
              opacityTo: 0.3,
            },
          },
          stroke: {
            curve: 'smooth',
            width: 2,
          },
          xaxis: {
            categories:
              this.trendsData && this.trendsData.length
                ? this.trendsData.map((t) => t.date)
                : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
          },
          yaxis: [
            {
              title: { text: 'Orders' },
            },
            {
              opposite: true,
              title: { text: 'Revenue (₹)' },
            },
          ],
          tooltip: {
            y: [
              {
                formatter: (val) => val + ' orders',
              },
              {
                formatter: (val) => '₹ ' + val,
              },
            ],
          },
        };

        this.charts.orderTrends = new OrderApexCharts(chartElement, this.themedChartOptions(trendsData));
        this.charts.orderTrends.render();
      } catch (error) {
        console.error('Error rendering order trends chart:', error);
      }
    },

    initStatusChart() {
      const chartElement = document.getElementById('statusChart');
      if (!chartElement) return;

      chartElement.innerHTML = '';

      try {
        const chartData = {
          series: this.statusStats.map((stat) => stat.count),
          chart: {
            type: 'donut',
            height: 200,
          },
          labels: this.statusStats.map((stat) => stat.name),
          colors: this.statusStats.map((stat) => stat.color),
          plotOptions: {
            pie: {
              donut: { size: '70%' },
            },
          },
          legend: { show: false },
          tooltip: {
            y: {
              formatter: (val) => val + ' orders',
            },
          },
        };

        this.charts.status = new OrderApexCharts(chartElement, this.themedChartOptions(chartData));
        this.charts.status.render();
      } catch (error) {
        console.error('Error rendering status chart:', error);
      }
    },

    get visiblePages() {
      if (this.totalPages <= 1) return [1];

      const pages = [];
      pages.push(1);

      if (this.totalPages <= 7) {
        for (let i = 2; i <= this.totalPages; i++) {
          pages.push(i);
        }
      } else {
        if (this.currentPage <= 4) {
          for (let i = 2; i <= 5; i++) {
            pages.push(i);
          }
          pages.push('...');
          pages.push(this.totalPages);
        } else if (this.currentPage >= this.totalPages - 3) {
          pages.push('...');
          for (let i = this.totalPages - 4; i <= this.totalPages; i++) {
            pages.push(i);
          }
        } else {
          pages.push('...');
          for (let i = this.currentPage - 1; i <= this.currentPage + 1; i++) {
            pages.push(i);
          }
          pages.push('...');
          pages.push(this.totalPages);
        }
      }
      return pages;
    },

    goToPage(page) {
      if (page >= 1 && page <= this.totalPages) {
        this.currentPage = page;
        this.loadOrders();
      }
    },
  }));

  // Shared navbar search
  Alpine.data('searchComponent', createSearchComponent({ getResults: () => [] }));
});
