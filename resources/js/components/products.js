import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import { Modal } from 'bootstrap';
import Swal from 'sweetalert2';
import { createSearchComponent } from '../utils/search-component.js';

function getModal(elementOrSelector) {
  const element =
    typeof elementOrSelector === 'string'
      ? document.querySelector(elementOrSelector)
      : elementOrSelector;

  return element ? Modal.getOrCreateInstance(element) : null;
}

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function downloadBlob(filename, content, type) {
  const blob = new Blob([content], { type });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  URL.revokeObjectURL(link.href);
  document.body.removeChild(link);
}

function escapeCsv(value) {
  return `"${String(value ?? '').replace(/"/g, '""')}"`;
}

function parseCsvLine(line) {
  const values = [];
  let current = '';
  let inQuotes = false;

  for (let i = 0; i < line.length; i++) {
    const char = line[i];
    const next = line[i + 1];

    if (char === '"' && inQuotes && next === '"') {
      current += '"';
      i++;
    } else if (char === '"') {
      inQuotes = !inQuotes;
    } else if (char === ',' && !inQuotes) {
      values.push(current.trim());
      current = '';
    } else {
      current += char;
    }
  }

  values.push(current.trim());
  return values;
}

function normalizeStatus(status) {
  const value = String(status ?? '')
    .trim()
    .toLowerCase();
  if (['published', 'publish', 'active'].includes(value)) return 'published';
  return 'draft';
}

function normalizeCategory(category) {
  const value = String(category ?? '')
    .trim()
    .toLowerCase();
  if (value.includes('electronic')) return 'electronics';
  if (value.includes('cloth')) return 'clothing';
  if (value.includes('book')) return 'books';
  if (value.includes('home') || value.includes('garden')) return 'home';
  return value || 'home';
}

function formatDate(value) {
  return value ? new Date(value).toLocaleDateString() : 'N/A';
}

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
  el.innerHTML = `
    <div class="d-flex">
      <div class="toast-body">
        <i class="bi ${iconMap[type] ?? 'bi-info-circle-fill'} me-2"></i><span></span>
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>`;
  el.querySelector('.toast-body span').textContent = message;

  container.appendChild(el);
  setTimeout(() => el.remove(), 4000);
}

async function apiFetch(url, options = {}) {
  const { headers, ...otherOptions } = options;
  const fetchHeaders = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    'X-CSRF-TOKEN': getCsrfToken(),
    ...(headers || {}),
  };

  if (otherOptions.body instanceof FormData) {
    delete fetchHeaders['Content-Type'];
  }

  const res = await fetch(url, {
    credentials: 'same-origin',
    headers: fetchHeaders,
    ...otherOptions,
  });

  if (res.redirected || res.status === 401 || res.status === 419) throw new Error('Your session expired. Refresh the page and sign in again.');
  if (res.status === 413) throw new Error('The upload exceeds the server request limit. Select fewer images and retry.');
  const text = await res.text();
  let data = {};
  try { data = text ? JSON.parse(text) : {}; }
  catch { throw new Error(res.status === 419 ? 'Your session expired. Refresh the page and try again.' : 'The server returned an unexpected response. Please try again.'); }

  if (!res.ok) {
    const validation = data?.errors ? Object.values(data.errors).flat().join(' ') : '';
    const message = validation || data?.message || data?.error || 'Request failed';
    const error = new Error(message);
    error.errors = data?.errors || {};
    throw error;
  }

  return data;
}

async function confirmDelete({ title, text, confirmButtonText = 'Yes, delete it' }) {
  const result = await Swal.fire({
    title,
    text,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText,
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#dc3545',
    reverseButtons: true,
    focusCancel: true,
  });

  return result.isConfirmed;
}

document.addEventListener('alpine:init', () => {
  Alpine.data('productTable', () => ({
    products: [],
    filteredProducts: [],
    selectedProducts: [],
    bulkActionLoading: false,
    showDeletedProducts: false,
    editingProductId: null,
    previewProduct: null,
    importing: false,
    importMode: 'overwrite',
    importErrors: [],
    options: {
      categories: [],
      brands: [],
      uoms: [],
      taxRates: [],
      hsnCodes: [],
      warehouses: [],
      attributes: [],
      statusList: [],
    },
    currentPage: 1,
    itemsPerPage: 10,
    searchQuery: '',
    categoryFilter: '',
    stockFilter: 'in-stock',
    storefrontFilter: '',
    skuFilter: 'sku-on',   // Default to SKU-enabled products; users can still choose another SKU filter.
    warehouseFilter: window.userContext?.warehouseId
      ? String(window.userContext.warehouseId)
      : '',
    sortField: 'name',
    sortDirection: 'asc',
    isLoading: false,
    showKpis: false,
    apiBase: '/api/products',
    charts: {},
    _resizeHandler: null,
    _themeObserver: null,
    _loadAbortController: null,
    _optionsLoaded: false,
    _detailVersion: 0,
    chartsInitialized: false,

    // Statistics
    stats: {
      total: 0,
      active: 0,
      inStock: 0,
      lowStock: 0,
      outOfStock: 0,
      totalValue: 0,
    },

    categoryStats: [],

    async init() {
      Alpine.store('productTable', this);
      await this.loadProductsFromApi();
      this.filterProducts();
      this.calculateStats();

      // Delay chart initialization to ensure DOM is fully ready
      setTimeout(() => {
        this.initCharts();
        this.initResizeHandler();
      }, 500);

      this._themeObserver = new MutationObserver(() => {
        this.$nextTick(() => {
          this.clearExistingCharts();
          this.initCharts();
        });
      });
      this._themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-bs-theme'],
      });

      const onHide = () => this.destroy();
      window.addEventListener('pagehide', onHide, { once: true });
    },

    destroy() {
      if (this._resizeHandler) {
        window.removeEventListener('resize', this._resizeHandler);
        this._resizeHandler = null;
      }
      if (this._themeObserver) {
        this._themeObserver.disconnect();
        this._themeObserver = null;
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
      this._resizeHandler = () => {
        Object.values(this.charts).forEach((chart) => {
          if (chart && typeof chart.updateOptions === 'function') {
            chart.updateOptions({ chart: { width: '100%' } }, false, true);
          }
        });
      };
      window.addEventListener('resize', this._resizeHandler);
    },

    get nextProductId() {
      return this.products.length
        ? Math.max(...this.products.map((product) => Number(product.id) || 0)) + 1
        : 1;
    },

    get pageFrom() {
      if (this.filteredProducts.length === 0) return 0;
      return (this.currentPage - 1) * this.itemsPerPage + 1;
    },

    get pageTo() {
      return Math.min(this.currentPage * this.itemsPerPage, this.filteredProducts.length);
    },

    async loadProductsFromApi() {
      this.isLoading = true;

      // Cancel any previous in-flight load to prevent race conditions on rapid reloads
      if (this._loadAbortController) {
        this._loadAbortController.abort();
      }
      this._loadAbortController = new AbortController();
      const signal = this._loadAbortController.signal;

      try {
        const params = new URLSearchParams();
        params.set('summary', '1');
        if (this._optionsLoaded) params.set('without_options', '1');
        if (this.warehouseFilter) params.set('warehouse_id', this.warehouseFilter);
        if (this.showDeletedProducts) params.set('trashed', '1');
        const query = params.toString();
        const url = query ? `${this.apiBase}?${query}` : this.apiBase;
        const payload = await apiFetch(url, { signal });
        if (signal.aborted) return; // Superseded by a newer call — discard

        this.products = Array.isArray(payload.data) ? payload.data : [];

        if (payload.stats) {
          this.stats = payload.stats;
        }

        if (payload.options) {
          this._optionsLoaded = true;
          this.options = {
            ...this.options,
            ...payload.options,
          };
          try {
            const form = this._getProductForm();
            if (
              form &&
              !form.editingProductId &&
              !form.form.default_warehouse_id &&
              this.options.warehouses &&
              this.options.warehouses.length > 0
            ) {
              form.form.default_warehouse_id = String(this.options.warehouses[0].id);
            }
          } catch (e) {
            /* ignore */
          }
        }
      } catch (error) {
        if (error?.name === 'AbortError') return; // Intentionally cancelled — no error needed
        console.error('Failed to load products from API:', error);
        this.products = [];
        showToast(error.message || 'Failed to load products. Please refresh the page.', 'danger');
      } finally {
        if (!signal.aborted) this.isLoading = false;
      }
    },

    loadSampleData() {
      this.products = [];
    },

    isOversellingAllowed(product) {
      if (!product) return false;
      if (this.warehouseFilter) {
        const ws = product.warehouse_stocks?.find(
          (s) => String(s.warehouse_id) === String(this.warehouseFilter)
        );
        if (ws && ws.allow_overselling !== null) {
          return ws.allow_overselling;
        }
      }
      if (product.warehouse_stocks?.length) {
        return product.warehouse_stocks.some((stock) => stock.allow_overselling ?? product.allow_overselling);
      }
      return Boolean(product.allow_overselling);
    },

    getOversellingLimit(product) {
      if (!product) return 0;
      const globalLimit = parseInt(product.overselling_qty) || 999;
      if (this.warehouseFilter) {
        const stock = product.warehouse_stocks?.find(
          (s) => String(s.warehouse_id) === String(this.warehouseFilter)
        );
        return stock?.overselling_qty !== null && stock?.overselling_qty !== undefined
          ? Number(stock.overselling_qty) : globalLimit;
      }
      if (product.warehouse_stocks?.length) {
        return product.warehouse_stocks.reduce((sum, stock) => {
          if (!(stock.allow_overselling ?? product.allow_overselling)) return sum;
          return sum + (stock.overselling_qty ?? globalLimit);
        }, 0);
      }
      return globalLimit;
    },

    getRemainingOversell(product) {
      if (!product) return 0;

      if (this.warehouseFilter) {
        const ws = product.warehouse_stocks?.find(
          (s) => String(s.warehouse_id) === String(this.warehouseFilter)
        );
        if (ws) {
          let allow =
            ws.allow_overselling !== null ? ws.allow_overselling : product.allow_overselling;
          let limit =
            ws.overselling_qty !== null
              ? Number(ws.overselling_qty)
              : parseInt(product.overselling_qty) || 999;
          if (!allow) return 0;
          const rawStock = (ws.quantity || 0) - (ws.reserved_qty || 0) - (ws.pending_qty || 0);
          return rawStock < 0 ? Math.max(0, limit + rawStock) : limit;
        }
        return 0;
      }

      if (product.warehouse_stocks && product.warehouse_stocks.length > 0) {
        let totalRemaining = 0;
        for (const ws of product.warehouse_stocks) {
          let allow =
            ws.allow_overselling !== null ? ws.allow_overselling : product.allow_overselling;
          let limit =
            ws.overselling_qty !== null
              ? Number(ws.overselling_qty)
              : parseInt(product.overselling_qty) || 999;
          if (allow) {
            const rawStock = (ws.quantity || 0) - (ws.reserved_qty || 0) - (ws.pending_qty || 0);
            totalRemaining += rawStock < 0 ? Math.max(0, limit + rawStock) : limit;
          }
        }
        return totalRemaining;
      }

      let allow = product.allow_overselling;
      if (!allow) return 0;
      let limit = parseInt(product.overselling_qty) || 999;
      let rawStock =
        (product.stock_qty || 0) - (product.reserved_qty || 0) - (product.pending_qty || 0);
      return rawStock < 0 ? Math.max(0, limit + rawStock) : limit;
    },

    getEffectiveStock(product) {
      if (!product) return 0;

      if (this.warehouseFilter) {
        const ws = product.warehouse_stocks?.find(
          (s) => String(s.warehouse_id) === String(this.warehouseFilter)
        );
        if (ws) {
          let allow =
            ws.allow_overselling !== null ? ws.allow_overselling : product.allow_overselling;
          let limit =
            ws.overselling_qty !== null
              ? Number(ws.overselling_qty)
              : parseInt(product.overselling_qty) || 999;
          const rawStock = (ws.quantity || 0) - (ws.reserved_qty || 0) - (ws.pending_qty || 0);
          return allow ? Math.max(0, rawStock + limit) : Math.max(0, rawStock);
        }
        return 0;
      }

      if (product.warehouse_stocks && product.warehouse_stocks.length > 0) {
        let total = 0;
        for (const ws of product.warehouse_stocks) {
          let allow =
            ws.allow_overselling !== null ? ws.allow_overselling : product.allow_overselling;
          let limit =
            ws.overselling_qty !== null
              ? Number(ws.overselling_qty)
              : parseInt(product.overselling_qty) || 999;
          const rawStock = (ws.quantity || 0) - (ws.reserved_qty || 0) - (ws.pending_qty || 0);
          total += allow ? Math.max(0, rawStock + limit) : Math.max(0, rawStock);
        }
        return total;
      }

      let allow = product.allow_overselling;
      let limit = parseInt(product.overselling_qty) || 999;
      const globalRawStock =
        (product.stock_qty || 0) - (product.reserved_qty || 0) - (product.pending_qty || 0);
      return allow ? Math.max(0, globalRawStock + limit) : Math.max(0, globalRawStock);
    },

    getPhysicalStock(product) {
      if (!product) return 0;

      if (this.warehouseFilter) {
        const ws = product.warehouse_stocks?.find(
          (s) => String(s.warehouse_id) === String(this.warehouseFilter)
        );
        return ws ? (ws.quantity || 0) - (ws.reserved_qty || 0) - (ws.pending_qty || 0) : 0;
      }
      return (product.stock_qty || 0) - (product.reserved_qty || 0) - (product.pending_qty || 0);
    },

    isSkuEnabled(product) {
      if (!product) return false;

      if (this.warehouseFilter) {
        const ws = product.warehouse_stocks?.find(
          (s) => String(s.warehouse_id) === String(this.warehouseFilter)
        );
        if (ws && ws.is_sku_enabled !== null && ws.is_sku_enabled !== undefined) {
          return ws.is_sku_enabled;
        }
      }
      return Boolean(product.is_sku_enabled);
    },

    calculateStats() {
      // Calculate stats based on base filters (search, category, warehouse) but ignoring stock filter
      const baseProducts = this.products.filter((product) => {
        const matchesSearch =
          !this.searchQuery ||
          String(product.name ?? '').toLowerCase().includes(this.searchQuery.toLowerCase()) ||
          String(product.sku ?? '').toLowerCase().includes(this.searchQuery.toLowerCase());

        const matchesCategory = !this.categoryFilter || product.category === this.categoryFilter;

        const matchesWarehouse = this.showDeletedProducts ||
          !this.warehouseFilter ||
          (product.warehouse_stocks &&
            product.warehouse_stocks.some(
              (s) => String(s.warehouse_id) === String(this.warehouseFilter)
            ));

        return matchesSearch && matchesCategory && matchesWarehouse && this.matchesStorefront(product);
      });

      this.stats.total = baseProducts.length;
      this.stats.active = baseProducts.filter((p) =>
        ['published', 'active'].includes(String(p.status || '').toLowerCase())
      ).length;
      this.stats.inStock = baseProducts.filter(
        (p) => this.getEffectiveStock(p) > 0
      ).length;
      this.stats.lowStock = baseProducts.filter(
        (p) =>
          this.getEffectiveStock(p) > 0 && this.getEffectiveStock(p) <= (p.min_stock_level ?? 10)
      ).length;
      this.stats.outOfStock = baseProducts.filter((p) => this.getEffectiveStock(p) <= 0).length;
      this.stats.totalValue = baseProducts.reduce(
        (sum, p) => sum + (p.price || 0) * Math.max(0, this.getPhysicalStock(p)),
        0
      );

      // Calculate category distribution
      const categories = {};
      baseProducts.forEach((product) => {
        const key = product.category || product.category_label || 'uncategorized';
        categories[key] = (categories[key] || 0) + 1;
      });

      const total = baseProducts.length || 1;
      this.categoryStats = Object.entries(categories).map(([name, count]) => ({
        name: name.charAt(0).toUpperCase() + name.slice(1),
        count,
        percentage: Math.round((count / total) * 100),
        color: this.getCategoryColor(name),
      }));

      this.updateCategoryChart();
    },

    updateCategoryChart() {
      if (this.charts.category && typeof this.charts.category.updateSeries === 'function') {
        this.charts.category.updateSeries(this.categoryStats.map((cat) => cat.count));
        this.charts.category.updateOptions({
          labels: this.categoryStats.map((cat) => cat.name),
          colors: this.categoryStats.map((cat) => cat.color),
        });
      }
    },

    getCategoryColor(category) {
      const colors = {
        electronics: '#6366f1',
        clothing: '#8b5cf6',
        books: '#06b6d4',
        home: '#10b981',
        uncategorized: '#6b7280',
      };
      return colors[category] || '#6b7280';
    },

    matchesStorefront(product) {
      if (!this.storefrontFilter) return true;
      if (this.storefrontFilter === 'listed') return Boolean(product.storefront_available);
      if (this.storefrontFilter === 'hidden') return !product.storefront_visible;
      return Boolean(product.storefront_visible) && !product.storefront_available;
    },

    filterProducts() {
      this.filteredProducts = this.products.filter((product) => {
        const matchesSearch =
          !this.searchQuery ||
          String(product.name ?? '').toLowerCase().includes(this.searchQuery.toLowerCase()) ||
          String(product.sku ?? '').toLowerCase().includes(this.searchQuery.toLowerCase());

        const matchesCategory = !this.categoryFilter || product.category === this.categoryFilter;

        const matchesWarehouse = this.showDeletedProducts ||
          !this.warehouseFilter ||
          (product.warehouse_stocks &&
            product.warehouse_stocks.some(
              (s) => String(s.warehouse_id) === String(this.warehouseFilter)
            ));

        const effStock = this.getEffectiveStock(product);

        const matchesStock = this.showDeletedProducts ||
          !this.stockFilter ||
          (this.stockFilter === 'in-stock' && effStock > 0) ||
          (this.stockFilter === 'low-stock' &&
            effStock > 0 &&
            effStock <= (product.min_stock_level ?? 10)) ||
          (this.stockFilter === 'out-of-stock' && effStock <= 0);

        const skuEnabled = this.isSkuEnabled(product);
        const matchesSku = this.showDeletedProducts ||
          !this.skuFilter ||
          (this.skuFilter === 'sku-on' && skuEnabled) ||
          (this.skuFilter === 'sku-off' && !skuEnabled);

        return matchesSearch && matchesCategory && matchesWarehouse && matchesStock && matchesSku && this.matchesStorefront(product);
      });

      const visibleIds = new Set(this.filteredProducts.map((product) => product.id));
      this.selectedProducts = this.selectedProducts.filter((id) => visibleIds.has(id));

      this.sortProducts();
      this.currentPage = 1;
      this.calculateStats();
    },

    async resetFilters() {
      const previousWarehouse = this.warehouseFilter;
      this.searchQuery = '';
      this.categoryFilter = '';
      this.stockFilter = '';
      this.storefrontFilter = '';
      this.skuFilter = 'sku-on';
      this.warehouseFilter = window.userContext?.warehouseId
        ? String(window.userContext.warehouseId)
        : (this.options.warehouses?.length > 0 ? String(this.options.warehouses[0].id) : '');
      if (String(previousWarehouse || '') !== String(this.warehouseFilter || '')) {
        this.selectedProducts = [];
        await this.loadProductsFromApi();
      }
      this.filterProducts();
    },

    async changeWarehouse() {
      this.selectedProducts = [];
      await this.loadProductsFromApi();
      this.filterProducts();
    },

    async toggleDeletedProducts() {
      this.showDeletedProducts = !this.showDeletedProducts;
      this.selectedProducts = [];
      await this.loadProductsFromApi();
      this.filterProducts();
    },

    sortProducts() {
      this.filteredProducts.sort((a, b) => {
        let aVal = a[this.sortField];
        let bVal = b[this.sortField];

        if (this.sortField === 'price' || this.sortField === 'stock') {
          aVal = parseFloat(aVal) || 0;
          bVal = parseFloat(bVal) || 0;
        } else if (this.sortField === 'created') {
          aVal = aVal ? new Date(aVal) : new Date(0);
          bVal = bVal ? new Date(bVal) : new Date(0);
        } else {
          // Null-guard: undefined/null fields sort to the end
          aVal = (aVal ?? '').toString().toLowerCase();
          bVal = (bVal ?? '').toString().toLowerCase();
        }

        if (this.sortDirection === 'asc') {
          return aVal < bVal ? -1 : aVal > bVal ? 1 : 0;
        } else {
          return aVal > bVal ? -1 : aVal < bVal ? 1 : 0;
        }
      });
    },

    sortBy(field) {
      if (this.sortField === field) {
        this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
      } else {
        this.sortField = field;
        this.sortDirection = 'asc';
      }
      this.filterProducts();
    },

    toggleAll(checked) {
      if (checked) {
        this.selectedProducts = this.filteredProducts.map((p) => p.id);
      } else {
        this.selectedProducts = [];
      }
    },

    toggleProduct(productId) {
      if (this.selectedProducts.includes(productId)) {
        this.selectedProducts = this.selectedProducts.filter((id) => id !== productId);
      } else {
        this.selectedProducts = [...this.selectedProducts, productId];
      }
    },

    resetProductForm() {
      const form = Alpine.$data(document.querySelector('[x-data="productForm"]'));
      if (!form) return;

      form.resetForm();

      const title = document.querySelector('#productModal .modal-title');
      if (title) title.textContent = 'Add New Product';
    },

    openCreateProduct() {
      ++this._detailVersion;
      this.resetProductForm();
      const form = this._getProductForm();
      if (form && this.warehouseFilter) {
        form.form.default_warehouse_id = String(this.warehouseFilter);
        form.form.warehouse_config_id = String(this.warehouseFilter);
      }
      getModal('#productModal')?.show();
    },

    _mapProductForForm(product) {
      let mapped = {
        name: product.name ?? '',
        sku: product.sku ?? '',
        category_id: String(product.category_id ?? ''),
        brand_id: String(product.brand_id ?? ''),
        supplier_id: String(product.supplier_id ?? ''),
        uom_id: String(product.uom_id ?? ''),
        tax_rate_id: String(product.tax_rate_id ?? ''),
        hsn_code_id: String(product.hsn_code_id ?? ''),
        default_warehouse_id: String(product.warehouse_id ?? ''),
        warehouse_config_id: String(product.warehouse_id ?? ''),
        barcode: product.barcode ?? '',
        weight_g: product.weight_g ?? '',
        length_cm: product.length_cm ?? '',
        width_cm: product.width_cm ?? '',
        height_cm: product.height_cm ?? '',
        purchase_price: product.purchase_price !== null && product.purchase_price !== undefined
          ? String(product.purchase_price)
          : '',
        mrp: product.mrp !== null && product.mrp !== undefined ? String(product.mrp) : '',
        selling_price_inc_gst: (() => {
          if (product.selling_price_including_tax !== null && product.selling_price_including_tax !== undefined) return Number(product.selling_price_including_tax).toFixed(2);
          let basePrice = parseFloat(product.selling_price ?? product.price ?? 0);
          let rateId = String(product.tax_rate_id ?? '');
          let rate = 0;
          if (rateId && Alpine.store('productTable')?.options?.taxRates) {
            let taxObj = Alpine.store('productTable').options.taxRates.find(
              (r) => String(r.id) === rateId
            );
            if (taxObj) rate = parseFloat(taxObj.rate) || 0;
          }
          return (basePrice + (basePrice * rate) / 100).toFixed(2);
        })(),
        selling_price: String(product.selling_price ?? product.price ?? ''),
        stock: String(product.stock_quantity ?? product.stock ?? ''),
        min_stock_level: String(product.min_stock_level ?? 0),
        overselling_qty: String(product.overselling_qty ?? 0),
        default_discount: String(product.default_discount ?? 0),
        default_discount_type: ['fixed', 'amount'].includes(product.default_discount_type) ? 'flat' : (product.default_discount_type === 'percentage' ? 'percent' : (product.default_discount_type ?? 'percent')),
        allow_overselling: Boolean(product.allow_overselling),
        manage_stock: product.manage_stock !== undefined ? Boolean(product.manage_stock) : true,
        batch_tracking: Boolean(product.batch_tracking),
        expiry_tracking: Boolean(product.expiry_tracking),
        storefront_visible: Boolean(product.storefront_visible),
        is_featured: Boolean(product.is_featured),
        min_order_qty: Number(product.min_order_qty ?? 1),
        max_order_qty: Number(product.max_order_qty ?? 1000),
        is_sku_enabled:
          product.is_sku_enabled !== undefined ? Boolean(product.is_sku_enabled) : true,
        description: product.description ?? '',
        status: normalizeStatus(product.status),
        image: product.image ?? '/assets/images/product-placeholder.svg',
        application_instructions: product.application_instructions ?? '',
        grade: product.grade ?? '',
        attributes: Array.isArray(product.attributes)
          ? product.attributes.map((attribute) => String(attribute.id))
          : [],
      };

      const whId = mapped.default_warehouse_id;
      if (whId && product.warehouse_stocks) {
        const ws = product.warehouse_stocks.find((s) => String(s.warehouse_id) === whId);
        if (ws && ws.allow_overselling !== null && ws.allow_overselling !== undefined) {
          mapped.warehouse_allow_overselling = ws.allow_overselling;
          mapped.warehouse_overselling_qty = ws.overselling_qty;
        } else {
          mapped.warehouse_allow_overselling = null;
          mapped.warehouse_overselling_qty = ws?.overselling_qty ?? null;
        }
        if (ws && ws.is_sku_enabled !== null && ws.is_sku_enabled !== undefined) {
          mapped.warehouse_is_sku_enabled = ws.is_sku_enabled;
        } else {
          mapped.warehouse_is_sku_enabled = null;
        }
      } else {
        mapped.warehouse_allow_overselling = null;
        mapped.warehouse_overselling_qty = null;
        mapped.warehouse_is_sku_enabled = null;
      }

      return mapped;
    },

    _findProductIndex(productId) {
      return this.products.findIndex((product) => product.id === productId);
    },

    _getProductForm() {
      return Alpine.$data(document.querySelector('[x-data="productForm"]'));
    },

    handleImageUpload(event) {
      this._getProductForm()?.handleImageUpload(event);
    },

    async fetchProductDetails(product, scoped = true) {
      const params = new URLSearchParams();
      params.set('without_options', '1');
      if (scoped && this.warehouseFilter) {
        params.set('warehouse_id', this.warehouseFilter);
      }
      const query = params.toString();
      const queryString = query ? `?${query}` : '';
      const response = await apiFetch(`${this.apiBase}/${product.id}${queryString}`);
      return response?.data || product;
    },

    async editProduct(product) {
      const version = ++this._detailVersion;
      const form = this._getProductForm();
      if (!form) return;

      try {
        product = await this.fetchProductDetails(product, false);
        if (version !== this._detailVersion) return;

        form.editingProductId = product.id;

        const mapped = this._mapProductForForm(product);

        if (this.warehouseFilter) {
          mapped.warehouse_config_id = String(this.warehouseFilter);
          const ws = product.warehouse_stocks?.find(
            (s) => String(s.warehouse_id) === String(this.warehouseFilter)
          );
          mapped.stock = String(ws ? ws.quantity || 0 : 0);
          if (ws && ws.allow_overselling !== null && ws.allow_overselling !== undefined) {
            mapped.warehouse_allow_overselling = ws.allow_overselling;
            mapped.warehouse_overselling_qty = ws.overselling_qty;
          } else {
            mapped.warehouse_allow_overselling = null;
            mapped.warehouse_overselling_qty = ws?.overselling_qty ?? null;
          }
          if (ws && ws.is_sku_enabled !== null && ws.is_sku_enabled !== undefined) {
            mapped.warehouse_is_sku_enabled = ws.is_sku_enabled;
          } else {
            mapped.warehouse_is_sku_enabled = null;
          }
        }

        form.setImages(product.images || []);
        form.form = mapped;
        form.originalProduct = product;

        const title = document.querySelector('#productModal .modal-title');
        if (title) title.textContent = `Edit ${product.name}`;

        getModal('#productModal')?.show();
      } catch (error) {
        showToast(error.message || 'Unable to load product details.', 'danger');
      }
    },

    async cloneProduct(product) {
      const version = ++this._detailVersion;
      const form = this._getProductForm();
      if (!form) return;

      try {
        product = await this.fetchProductDetails(product);
        if (version !== this._detailVersion) return;

        form.editingProductId = null;

        const mapped = this._mapProductForForm(product);

        mapped.name = mapped.name + ' (Copy)';
        mapped.sku = mapped.sku + '-COPY'; // User will likely change this

        mapped.stock = '0';
        mapped.storefront_visible = false;
        mapped.is_featured = false;
        mapped.status = 'draft';
        mapped.image = '/assets/images/product-placeholder.svg';
        mapped.warehouse_allow_overselling = null;
        mapped.warehouse_overselling_qty = null;
        mapped.warehouse_is_sku_enabled = null;

        form.setImages([]);
        form.form = mapped;
        form.originalProduct = null;

        const title = document.querySelector('#productModal .modal-title');
        if (title) title.textContent = `Clone ${product.name} (Select Warehouse)`;

        getModal('#productModal')?.show();
      } catch (error) {
        showToast(error.message || 'Unable to load product details.', 'danger');
      }
    },

    async viewProduct(product) {
      this.previewProduct = { ...product };
      getModal('#productViewModal')?.show();
      try {
        const details = await this.fetchProductDetails(product);
        if (this.previewProduct?.id === details.id) this.previewProduct = details;
      } catch (error) {
        showToast(error.message || 'Unable to load product details.', 'danger');
      }
    },

    async bulkAction(action) {
      if (this.bulkActionLoading) return;
      const ids = [...new Set(this.selectedProducts)];
      if (ids.length === 0) return;

      if (!this.showDeletedProducts && action === 'delete') {
        await this.deleteProductsByIds(ids);
        return;
      }
      if (this.showDeletedProducts && !['restore', 'force_delete'].includes(action)) return;
      if (!this.showDeletedProducts && ['restore', 'force_delete'].includes(action)) return;

      if (action === 'force_delete') {
        const confirmed = await confirmDelete({
          title: `Permanently delete ${ids.length} product(s)?`,
          text: 'This cannot be undone. Products with transaction history or nonzero stock will be kept.',
          confirmButtonText: 'Permanently Delete',
        });
        if (!confirmed) return;
      }

      const actions = {
        show_shop: {url: `${this.apiBase}/bulk-storefront`, body: {ids, storefront_visible:true}, success:'Shop visibility enabled.', failure:'Unable to update shop visibility.'},
        hide_shop: {url: `${this.apiBase}/bulk-storefront`, body: {ids, storefront_visible:false}, success:'Shop visibility disabled.', failure:'Unable to update shop visibility.'},
        disable_sku: {
          url: `${this.apiBase}/bulk-disable-sku`,
          body: { ids, warehouse_id: this.warehouseFilter || null },
          success: 'SKUs disabled successfully!',
          failure: 'Failed to disable SKUs.',
        },
        enable_sku: {
          url: `${this.apiBase}/bulk-enable-sku`,
          body: { ids, warehouse_id: this.warehouseFilter || null },
          success: 'SKUs enabled successfully!',
          failure: 'Failed to enable SKUs.',
        },
        publish: {
          url: `${this.apiBase}/bulk-status`,
          body: { ids, status: 'published' },
          success: 'Selected products published successfully!',
          failure: 'Failed to publish products.',
        },
        unpublish: {
          url: `${this.apiBase}/bulk-status`,
          body: { ids, status: 'draft' },
          success: 'Selected products unpublished successfully!',
          failure: 'Failed to unpublish products.',
        },
        restore: {
          url: `${this.apiBase}/bulk-restore`,
          body: { ids },
          failure: 'Failed to restore products.',
        },
        force_delete: {
          url: `${this.apiBase}/bulk-force-delete`,
          body: { ids },
          failure: 'Failed to permanently delete products.',
        },
      };
      const selectedAction = actions[action];
      if (!selectedAction) return;

      this.bulkActionLoading = true;
      try {
        const result = await apiFetch(selectedAction.url, {
          method: 'POST',
          body: JSON.stringify(selectedAction.body),
        });
        await this.loadProductsFromApi();
        this.selectedProducts = [];
        this.filterProducts();
        if (result?.failed?.length) {
          const reasons = result.failed.slice(0, 3)
            .map((item) => `#${item.id}: ${item.reason}`)
            .join(' ');
          const remaining = result.failed.length > 3 ? ` ${result.failed.length - 3} more failure(s).` : '';
          showToast(`${result.message || 'Some selected products could not be processed.'} ${reasons}${remaining}`, 'warning');
        } else {
          showToast(result?.message || selectedAction.success, 'success');
        }
      } catch (error) {
        showToast(error.message || selectedAction.failure, 'danger');
      } finally {
        this.bulkActionLoading = false;
      }
    },

    async deleteProductsByIds(productIds) {
      const ids = [...new Set(productIds)];
      if (ids.length === 0) return;

      const confirmed = await confirmDelete({
        title: 'Are you sure?',
        text: `You are about to delete ${ids.length} product(s). This action can be undone from trash.`,
        confirmButtonText: 'Yes, delete!',
      });

      if (confirmed) await this.executeDelete(ids);
    },

    async executeDelete(ids) {
      if (this.bulkActionLoading) return;
      this.bulkActionLoading = true;
      try {
        await apiFetch(`${this.apiBase}/bulk-delete`, {
          method: 'POST',
          body: JSON.stringify({ ids }),
        });
        await this.loadProductsFromApi();
        this.selectedProducts = [];
        this.filterProducts();
        showToast('Products moved to deleted products.', 'success');
      } catch (error) {
        showToast(error.message || 'Failed to delete products.', 'danger');
      } finally {
        this.bulkActionLoading = false;
      }
    },

    deleteProduct(product) {
      this.deleteProductsByIds([product.id]);
    },

    async restoreProduct(product) {
      try {
        await apiFetch(`${this.apiBase}/${product.id}/restore`, { method: 'POST' });
        await this.loadProductsFromApi();
        this.filterProducts();
        showToast('Product restored successfully.', 'success');
      } catch (error) {
        showToast(error.message || 'Unable to restore this product.', 'danger');
      }
    },

    async permanentlyDeleteProduct(product) {
      const confirmed = await confirmDelete({
        title: 'Permanently delete this product?',
        text: 'This cannot be undone. Products with order, procurement, or inventory history are protected from permanent deletion.',
        confirmButtonText: 'Permanently Delete',
      });
      if (!confirmed) return;

      try {
        await apiFetch(`${this.apiBase}/${product.id}/force-delete`, { method: 'DELETE' });
        await this.loadProductsFromApi();
        this.filterProducts();
        this.selectedProducts = this.selectedProducts.filter((id) => id !== product.id);
        showToast('Product permanently deleted.', 'success');
      } catch (error) {
        showToast(error.message || 'Unable to permanently delete this product.', 'danger');
      }
    },

    exportProducts() {
      const csvContent = [
        ['Name', 'SKU', 'Category', 'Price', 'Stock', 'Status', 'Created', 'Description', 'storefront_visible', 'is_featured', 'min_order_qty', 'max_order_qty'],
        ...this.filteredProducts.map((product) => [
          escapeCsv(product.name),
          escapeCsv(product.sku),
          escapeCsv(product.category),
          escapeCsv(product.price),
          escapeCsv(product.stock),
          escapeCsv(product.status),
          escapeCsv(product.created),
          escapeCsv(product.description),
          escapeCsv(product.storefront_visible ? 1 : 0),
          escapeCsv(product.is_featured ? 1 : 0),
          escapeCsv(product.min_order_qty ?? 1),
          escapeCsv(product.max_order_qty ?? 1000),
        ]),
      ]
        .map((row) => row.join(','))
        .join('\n');

      downloadBlob('products.csv', csvContent, 'text/csv;charset=utf-8');

      showToast('Products exported successfully!', 'success');
    },

    async importProducts() {
      const fileInput = document.getElementById('productImportFile');
      const file = fileInput?.files?.[0];
      if (!file) {
        showToast('Choose a CSV file to import first.', 'warning');
        return;
      }

      this.importing = true;
      this.importErrors = [];

      try {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('import_mode', this.importMode);

        const resData = await apiFetch(`${this.apiBase}/import`, {
          method: 'POST',
          body: formData,
        });

        await this.loadProductsFromApi();
        this.filterProducts();
        this.calculateStats();
        this.selectedProducts = [];

        if (resData.errors && resData.errors.length > 0) {
          this.importErrors = resData.errors;
          showToast(
            `Imported ${resData.imported || 0} products, but encountered errors.`,
            'warning'
          );
        } else {
          fileInput.value = '';
          getModal('#importModal')?.hide();
          showToast(resData.message || 'Products imported successfully.', 'success');
        }
      } catch (error) {
        showToast(error.message || 'Failed to import products.', 'danger');
      } finally {
        this.importing = false;
      }
    },

    initCharts() {
      // Prevent multiple chart initializations
      if (this.chartsInitialized) return;

      this.initSalesChart();
      this.initCategoryChart();
      this.chartsInitialized = true;
    },

    initSalesChart() {
      const salesChart = document.getElementById('salesChart');
      if (!salesChart) {
        console.warn('Sales chart element not found');
        return;
      }

      // Clear any existing chart content
      salesChart.innerHTML = '';

      try {
        // Sample sales data
        const salesData = {
          series: [
            {
              name: 'Sales',
              data: [65, 78, 85, 92, 88, 95, 102],
            },
          ],
          chart: {
            type: 'area',
            height: 300,
            toolbar: { show: false },
          },
          colors: ['#6366f1'],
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
            categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
          },
          yaxis: {
            title: {
              text: 'Sales (₹1000s)',
            },
          },
          tooltip: {
            y: {
              formatter: function (val) {
                return '₹' + val + 'k';
              },
            },
          },
        };

        this.charts.sales = new ApexCharts(salesChart, salesData);
        this.charts.sales.render();
      } catch (error) {
        console.error('Error rendering sales chart:', error);
      }
    },

    initCategoryChart() {
      const categoryChart = document.getElementById('categoryChart');
      if (!categoryChart) {
        console.warn('Category chart element not found');
        return;
      }

      // Clear any existing chart content
      categoryChart.innerHTML = '';

      try {
        const chartData = {
          series: this.categoryStats.map((cat) => cat.count),
          chart: {
            type: 'donut',
            height: 200,
          },
          labels: this.categoryStats.map((cat) => cat.name),
          colors: this.categoryStats.map((cat) => cat.color),
          plotOptions: {
            pie: {
              donut: {
                size: '70%',
              },
            },
          },
          legend: {
            show: false,
          },
          tooltip: {
            y: {
              formatter: function (val) {
                return val + ' products';
              },
            },
          },
        };

        this.charts.category = new ApexCharts(categoryChart, chartData);
        this.charts.category.render();
      } catch (error) {
        console.error('Error rendering category chart:', error);
      }
    },

    get paginatedProducts() {
      const start = (this.currentPage - 1) * this.itemsPerPage;
      const end = start + this.itemsPerPage;
      return this.filteredProducts.slice(start, end);
    },

    get totalPages() {
      return Math.ceil(this.filteredProducts.length / this.itemsPerPage);
    },

    get visiblePages() {
      if (this.totalPages <= 1) return [1];

      const pages = [];

      // Always show first page
      pages.push(1);

      if (this.totalPages <= 7) {
        // If total pages is small, show all
        for (let i = 2; i <= this.totalPages; i++) {
          pages.push(i);
        }
      } else {
        // Complex pagination logic
        if (this.currentPage <= 4) {
          // Near the beginning
          for (let i = 2; i <= 5; i++) {
            pages.push(i);
          }
          pages.push('...');
          pages.push(this.totalPages);
        } else if (this.currentPage >= this.totalPages - 3) {
          // Near the end
          pages.push('...');
          for (let i = this.totalPages - 4; i <= this.totalPages; i++) {
            pages.push(i);
          }
        } else {
          // In the middle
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
      }
    },
  }));

  // Product form component for modals
  Alpine.data('productForm', () => ({
    editingProductId: null,
    originalProduct: null,
    images: [],
    removedImageIds: [],
    primaryImageId: '',
    mediaError: '',
    saveError: '',
    _onModalHidden: null,
    _imageSequence: 0,
    get options() {
      return (
        Alpine.store('productTable')?.options || {
          categories: [],
          brands: [],
          uoms: [],
          taxRates: [],
          hsnCodes: [],
          warehouses: [],
          attributes: [],
          statusList: [],
        }
      );
    },
    get baseSellingPriceExcludingTax() {
      let priceIncGst = parseFloat(this.form.selling_price_inc_gst) || 0;
      if (!this.form.tax_rate_id) return priceIncGst;
      let taxRate = this.options.taxRates.find(
        (r) => String(r.id) === String(this.form.tax_rate_id)
      );
      if (!taxRate) return priceIncGst;
      let rate = parseFloat(taxRate.rate) || 0;
      return priceIncGst / (1 + rate / 100);
    },
    form: {
      name: '',
      sku: '',
      category_id: '',
      brand_id: '',
      supplier_id: '',
      uom_id: '',
      tax_rate_id: '',
      hsn_code_id: '',
      default_warehouse_id: '',
      warehouse_config_id: '',
      barcode: '',
      weight_g: '',
      length_cm: '',
      width_cm: '',
      height_cm: '',
      purchase_price: '',
      mrp: '',
      selling_price_inc_gst: '',
      selling_price: '',
      stock: '',
      min_stock_level: 0,
      overselling_qty: 0,
      default_discount: 0,
      default_discount_type: 'percent',
      allow_overselling: false,
      manage_stock: true,
      batch_tracking: false,
      expiry_tracking: false,
      storefront_visible: false, is_featured: false, min_order_qty: 1, max_order_qty: 1000,
      is_sku_enabled: true,
      auto_generate_sku: false,
      description: '',
      application_instructions: '',
      status: 'published',
      grade: '',
      image: '/assets/images/product-placeholder.svg',
      attributes: [],
      warehouse_allow_overselling: null,
      warehouse_overselling_qty: null,
      warehouse_is_sku_enabled: null,
    },
    activeTab: 'general',
    get isAutomaticSku() {
      // New-product code generation must not change availability.
      // Preserve the existing edit flow and its saved settings.
      return this.editingProductId === null ? Boolean(this.form.auto_generate_sku) : !this.form.is_sku_enabled;
    },
    setAutomaticSku(enabled) {
      if (this.editingProductId === null) this.form.auto_generate_sku = enabled;
      else this.form.is_sku_enabled = !enabled;
    },
    saving: false,

    resetForm() {
      this.setImages([]);
      this.saveError = '';
      this.activeTab = 'general';
      this.editingProductId = null;
      this.originalProduct = null;
      this.form = {
        name: '',
        sku: '',
        category_id: '',
        brand_id: '',
        supplier_id: '',
        uom_id: '',
        tax_rate_id: '',
        hsn_code_id: '',
        default_warehouse_id: '',
        warehouse_config_id: '',
        barcode: '',
        weight_g: '',
        length_cm: '',
        width_cm: '',
        height_cm: '',
        purchase_price: '',
        mrp: '',
        selling_price_inc_gst: '',
        selling_price: '',
        stock: '',
        min_stock_level: 0,
        overselling_qty: 0,
        default_discount: 0,
        default_discount_type: 'percent',
        allow_overselling: false,
        manage_stock: true,
        batch_tracking: false,
        expiry_tracking: false,
        storefront_visible: false, is_featured: false, min_order_qty: 1, max_order_qty: 1000,
      is_sku_enabled: true,
        auto_generate_sku: false,
        description: '',
        application_instructions: '',
        status: 'published',
        grade: '',
        image: '/assets/images/product-placeholder.svg',
          attributes: [],
        warehouse_allow_overselling: null,
        warehouse_overselling_qty: null,
        warehouse_is_sku_enabled: null,
      };

      const table = Alpine.store('productTable');
      if (table && table.options.warehouses && table.options.warehouses.length > 0) {
        this.form.default_warehouse_id = String(table.options.warehouses[0].id);
        this.form.warehouse_config_id = this.form.default_warehouse_id;
      }
    },

    init() {
      this._onModalHidden = () => this.setImages([]);
      document.querySelector('#productModal')?.addEventListener('hidden.bs.modal', this._onModalHidden);
      this.$watch('form.default_warehouse_id', (newVal) => {
        if (!this.editingProductId) this.form.warehouse_config_id = newVal;
      });
      this.$watch('form.warehouse_config_id', (newVal) => {
        this.form.warehouse_allow_overselling = null;
        this.form.warehouse_overselling_qty = null;
        this.form.warehouse_is_sku_enabled = null;
        if (this.editingProductId && this.originalProduct) {
          const ws = this.originalProduct.warehouse_stocks?.find(
            (s) => String(s.warehouse_id) === String(newVal)
          );
          this.form.stock = String(ws ? ws.quantity || 0 : 0);
          this.form.warehouse_overselling_qty = ws?.overselling_qty ?? null;
          if (ws && ws.allow_overselling !== null && ws.allow_overselling !== undefined) {
            this.form.warehouse_allow_overselling = ws.allow_overselling;
            this.form.warehouse_overselling_qty = ws.overselling_qty;
          }
          if (ws && ws.is_sku_enabled !== null && ws.is_sku_enabled !== undefined) {
            this.form.warehouse_is_sku_enabled = ws.is_sku_enabled;
          }
        }
      });
    },

    setImages(images) {
      this.saveError = '';
      this.images.forEach(image => { if (image.file) URL.revokeObjectURL(image.url); });
      this.images = images.map(image => ({id: image.id, url: image.url, file: null}));
      this.removedImageIds = [];
      this.primaryImageId = images.find(image => image.is_primary)?.id || images[0]?.id || '';
      this.mediaError = '';
    },

    destroy() {
      document.querySelector('#productModal')?.removeEventListener('hidden.bs.modal', this._onModalHidden);
      this.images.forEach(image => { if (image.file) URL.revokeObjectURL(image.url); });
    },

    handleImageUpload(event) {
      const files = Array.from(event?.target?.files || []);
      if (event?.target) event.target.value = '';
      if (this.saving || !files.length) return;
      this.mediaError = '';
      if (this.images.length + files.length > 10) {
        this.mediaError = 'A product can have up to 10 images. Remove an image before adding more.';
        return;
      }
      if (files.some(file => !['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type) || file.size > 5 * 1024 * 1024)) {
        this.mediaError = 'Choose JPG, PNG, WebP or GIF images, each no larger than 5 MB.';
        return;
      }
      const pendingBytes = this.images.reduce((sum, image) => sum + (image.file?.size || 0), 0);
      if (pendingBytes + files.reduce((sum, file) => sum + file.size, 0) > 25 * 1024 * 1024) {
        this.mediaError = 'Upload no more than 25 MB of images per save.';
        return;
      }
      for (const file of files) {
        this.images.push({id: 'new:' + ++this._imageSequence, url: URL.createObjectURL(file), file});
      }
      if (!this.primaryImageId) this.primaryImageId = this.images[0].id;
    },

    removeImage(id) {
      if (this.saving) return;
      const image = this.images.find(image => image.id === id);
      if (!image) return;
      if (image.file) URL.revokeObjectURL(image.url);
      else this.removedImageIds.push(image.id);
      this.images = this.images.filter(image => image.id !== id);
      if (this.primaryImageId === id) this.primaryImageId = this.images[0]?.id || '';
      this.mediaError = '';
    },

    appendImages(formData) {
      let uploadIndex = 0;
      for (const image of this.images) {
        const reference = image.file ? 'upload:' + uploadIndex++ : image.id;
        if (image.file) formData.append('images[]', image.file);
        if (image.id === this.primaryImageId) formData.append('primary_image_id', reference);
      }
      this.removedImageIds.forEach(id => formData.append('remove_image_ids[]', id));
    },

    async saveProduct(event) {
      if (this.saving) return;
      const table = Alpine.store('productTable');
      if (!table) return;
      this.saveError = '';

      if (event && event.target && typeof event.target.reportValidity === 'function') {
        const firstInvalid = event.target.querySelector(':invalid');
        if (firstInvalid) {
          const tabPane = firstInvalid.closest('[x-show^="activeTab ==="]');
          if (tabPane) {
            const showAttr = tabPane.getAttribute('x-show');
            const tabMatch = showAttr ? showAttr.match(/activeTab === '([^']+)'/) : null;
            if (tabMatch && tabMatch[1] && this.activeTab !== tabMatch[1]) {
              this.activeTab = tabMatch[1];
              setTimeout(() => {
                event.target.reportValidity();
                event.target.classList.add('was-validated');
              }, 100);
              return;
            }
          }
          if (!event.target.reportValidity()) {
            event.target.classList.add('was-validated');
            return;
          }
        }
      }
      if (event && event.target) {
          event.target.classList.remove('was-validated');
      }

      const shopMin = Number(this.form.min_order_qty), shopMax = Number(this.form.max_order_qty);
      if (!Number.isInteger(shopMin) || !Number.isInteger(shopMax) || shopMin < 1 || shopMax < shopMin || shopMax > 1000) {
        showToast('Shop quantity limits must be whole numbers between 1 and 1000, with maximum at least minimum.', 'warning');
        this.activeTab = 'general';
        return;
      }

      const spGst = parseFloat(this.form.selling_price_inc_gst) || 0;
      const mrpVal = parseFloat(this.form.mrp) || 0;
      if (mrpVal > 0 && spGst > mrpVal) {
        showToast('Selling Price (Inc. GST) cannot be greater than MRP.', 'warning');
        this.activeTab = 'pricing';
        return;
      }

      const defaultDiscount = parseFloat(this.form.default_discount) || 0;
      if (this.form.default_discount_type === 'percent' && defaultDiscount > 100) {
        showToast('Percentage discount cannot exceed 100%.', 'warning');
        this.activeTab = 'pricing';
        return;
      }

      if (this.isAutomaticSku && !this.form.sku) {
        const prefix = this.form.name
          ? String(this.form.name)
              .substring(0, 3)
              .toUpperCase()
              .replace(/[^A-Z]/g, '') || 'PROD'
          : 'PROD';
        const timestamp = Date.now().toString().slice(-6);
        this.form.sku = `${prefix}-${timestamp}`;
      }

      if (
        !this.form.name ||
        !this.form.sku ||
        !this.form.category_id ||
        this.form.selling_price_inc_gst === '' ||
        this.form.purchase_price === '' ||
        this.form.mrp === '' ||
        this.form.mrp === null ||
        !this.form.status ||
        !this.form.default_warehouse_id ||
        !this.form.tax_rate_id ||
        !this.form.hsn_code_id ||
        !this.form.uom_id ||
        this.form.weight_g === '' ||
        this.form.weight_g === null ||
        this.form.min_stock_level === '' ||
        this.form.min_stock_level === null ||
        this.form.length_cm === '' ||
        this.form.length_cm === null ||
        this.form.width_cm === '' ||
        this.form.width_cm === null ||
        this.form.height_cm === '' ||
        this.form.height_cm === null
      ) {
        showToast(
          'Please fill in all required fields (Name, SKU, Category, Prices, Tax, HSN, UOM, Warehouse, Dimensions, Min Stock, Status).',
          'warning'
        );
        return;
      }

      const formData = new FormData();
      formData.append('name', String(this.form.name).trim());
      formData.append('sku', String(this.form.sku).trim());
      formData.append('category_id', String(this.form.category_id || ''));
      if (this.form.brand_id) formData.append('brand_id', String(this.form.brand_id));
      if (this.form.supplier_id) formData.append('supplier_id', String(this.form.supplier_id));
      if (this.form.uom_id) formData.append('uom_id', String(this.form.uom_id));
      if (this.form.tax_rate_id) formData.append('tax_rate_id', String(this.form.tax_rate_id));
      if (this.form.hsn_code_id) formData.append('hsn_code_id', String(this.form.hsn_code_id));
      if (this.form.default_warehouse_id)
        formData.append('default_warehouse_id', String(this.form.default_warehouse_id));
      if (this.form.barcode) formData.append('barcode', String(this.form.barcode).trim());
      if (this.form.weight_g !== '' && this.form.weight_g !== null)
        formData.append('weight_g', String(this.form.weight_g).trim());
      if (this.form.length_cm !== '' && this.form.length_cm !== null)
        formData.append('length_cm', String(this.form.length_cm).trim());
      if (this.form.width_cm !== '' && this.form.width_cm !== null)
        formData.append('width_cm', String(this.form.width_cm).trim());
      if (this.form.height_cm !== '' && this.form.height_cm !== null)
        formData.append('height_cm', String(this.form.height_cm).trim());
      formData.append('purchase_price', String(Number(this.form.purchase_price || 0)));
      if (this.form.mrp !== '' && this.form.mrp !== null && this.form.mrp !== undefined) {
        formData.append('mrp', String(Number(this.form.mrp)));
      }
      formData.append('selling_price_including_tax', Number(this.form.selling_price_inc_gst).toFixed(2));
      formData.append(
        'selling_price',
        String(Number(this.baseSellingPriceExcludingTax.toFixed(2)))
      );
      if (this.form.warehouse_config_id) {
        formData.append('warehouse_config_id', String(this.form.warehouse_config_id));
      }
      formData.append('stock', String(Number(this.form.stock || 0)));
      formData.append('min_stock_level', String(Number(this.form.min_stock_level || 0)));
      formData.append('overselling_qty', String(Number(this.form.overselling_qty || 0)));
      formData.append('default_discount', String(Number(this.form.default_discount || 0)));
      formData.append('default_discount_type', this.form.default_discount_type || 'percent');
      formData.append('description', String(this.form.description ?? '').trim());
      formData.append('status', normalizeStatus(this.form.status));
      formData.append('storefront_visible', this.form.storefront_visible ? '1' : '0');
      formData.append('is_featured', this.form.is_featured ? '1' : '0');
      formData.append('min_order_qty', String(this.form.min_order_qty));
      formData.append('max_order_qty', String(this.form.max_order_qty));
      formData.append('allow_overselling', this.form.allow_overselling ? '1' : '0');
      formData.append('manage_stock', this.form.manage_stock ? '1' : '0');
      formData.append('batch_tracking', this.form.batch_tracking ? '1' : '0');
      formData.append('expiry_tracking', this.form.expiry_tracking ? '1' : '0');
      formData.append('is_sku_enabled', this.form.is_sku_enabled ? '1' : '0');
      for (const field of ['warehouse_allow_overselling', 'warehouse_is_sku_enabled']) {
        const value = this.form[field];
        formData.append(field, value === null || value === undefined ? '' : (value ? '1' : '0'));
      }
      formData.append(
        'warehouse_overselling_qty',
        this.form.warehouse_overselling_qty === null || this.form.warehouse_overselling_qty === undefined
          ? '' : String(Number(this.form.warehouse_overselling_qty || 0))
      );
      if (this.form.application_instructions) {
        formData.append(
          'application_instructions',
          String(this.form.application_instructions).trim()
        );
      }
      formData.append('grade', String(this.form.grade ?? ''));

      this.form.attributes.forEach((attributeId) => {
        formData.append('attributes[]', String(attributeId));
      });

      this.appendImages(formData);

      this.saving = true;
      try {
        if (this.editingProductId !== null) {
          formData.append('_method', 'PATCH');
          await apiFetch(`${table.apiBase}/${this.editingProductId}`, {
            method: 'POST',
            body: formData,
            headers: {},
          });
          showToast(`Updated ${String(this.form.name).trim()} successfully.`, 'success');
        } else {
          await apiFetch(table.apiBase, {
            method: 'POST',
            body: formData,
            headers: {},
          });
          showToast(`Created ${String(this.form.name).trim()} successfully.`, 'success');
        }

        try {
          await table.loadProductsFromApi();
          table.filterProducts();
          table.calculateStats();
        } catch { showToast('Product saved. Refresh the product list to see the latest changes.', 'warning'); }
        this.resetForm();
        getModal('#productModal')?.hide();
      } catch (error) {
        this.saveError = error.message || 'Failed to save product.';
        if (Object.keys(error.errors || {}).some(key => /^(images?|remove_image_ids|primary_image_id)(\.|$)/.test(key))) this.activeTab = 'media';
        showToast(this.saveError, 'danger');
      } finally {
        this.saving = false;
      }
    },
  }));

  // Search component for header
  Alpine.data('searchComponent', createSearchComponent({ getResults: () => [] }));

  // Theme switch component
  Alpine.data('themeSwitch', () => ({
    currentTheme: 'light',

    init() {
      this.currentTheme = localStorage.getItem('theme') || 'light';
      document.documentElement.setAttribute('data-bs-theme', this.currentTheme);
    },

    toggle() {
      this.currentTheme = this.currentTheme === 'light' ? 'dark' : 'light';
      document.documentElement.setAttribute('data-bs-theme', this.currentTheme);
      localStorage.setItem('theme', this.currentTheme);
    },
  }));
});
 
