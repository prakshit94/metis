import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import { Modal } from 'bootstrap';
import Swal from 'sweetalert2';
import { createUserActionMenu } from '../utils/user-action-menu.js';

// ─── CSRF helper ─────────────────────────────────────────────────────────────
function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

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
    const validation = data?.errors ? Object.values(data.errors).flat().join(' ') : '';
    const message = validation || data?.message || data?.error || 'Request failed';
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

function downloadBlob(filename, content, contentType) {
  const blob = new Blob([content], { type: contentType });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  URL.revokeObjectURL(link.href);
  document.body.removeChild(link);
}

function csvEscape(value) {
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

document.addEventListener('alpine:init', () => {
  Alpine.data('customerActionMenu', createUserActionMenu);
  // ─── Customer Table Controller ─────────────────────────────────────────────
  Alpine.data('customerTable', () => ({
    customers: [],
    isLoading: false,
    currentPage: 1,
    totalPages: 1,
    totalCustomers: 0,
    itemsPerPage: 15,

    // Filters
    searchQuery: '',
    statusFilter: '',
    categoryFilter: '',
    sortField: 'updated_at',
    sortDirection: 'desc',

    // Selection
    selectedCustomers: [],

    get selectedRows() {
      return this.customers.filter((c) => this.selectedCustomers.includes(c.id));
    },

    get hasSelectedDeletedCustomers() {
      return this.selectedRows.some((c) => c.isDeleted);
    },

    get hasSelectedActiveCustomers() {
      return this.selectedRows.some((c) => !c.isDeleted);
    },

    // Charts & Trends
    growthPeriod: 7,
    charts: {},

    init() {
      this.loadCustomers();
      // Listen for customer changes to refresh stats/charts
      window.addEventListener('customer-updated', () => this.loadCustomers());
    },

    async loadCustomers() {
      this.isLoading = true;
      try {
        const params = new URLSearchParams({
          page: this.currentPage,
          per_page: this.itemsPerPage,
          sort_by: this.sortField,
          sort_dir: this.sortDirection,
        });

        if (this.searchQuery) params.set('search', this.searchQuery);
        if (this.statusFilter) {
          if (this.statusFilter === 'deleted') {
            params.set('deleted', 'only');
          } else {
            params.set('status', this.statusFilter);
          }
        }
        if (this.categoryFilter) params.set('category', this.categoryFilter);

        const data = await apiFetch(`/api/customers?${params.toString()}`);

        this.customers = (data.data.data ?? []).map((c) => this._mapCustomer(c));
        this.currentPage = data.data.current_page ?? 1;
        this.totalPages = data.data.last_page ?? 1;
        this.totalCustomers = data.data.total ?? 0;
        
        if (data.stats) {
            this.serverStats = {
                total: data.stats.total || 0,
                active: data.stats.active || 0,
                blacklisted: data.stats.blacklisted || 0,
                kycPercentage: data.stats.total > 0 ? Math.round((data.stats.kyc_completed / data.stats.total) * 100) : 0,
            };
        }

        this.$nextTick(() => {
          this.initCharts();
        });
      } catch (err) {
        showToast('Failed to load customers: ' + err.message, 'danger');
      } finally {
        this.isLoading = false;
      }
    },

    _mapCustomer(c) {
      const first = c.firstname ?? '';
      const last = c.lastname ?? '';
      const initials = ((first[0] ?? '') + (last[0] ?? '')).toUpperCase();
      const cropsList = Array.isArray(c.crops)
        ? c.crops
        : typeof c.crops === 'string'
          ? JSON.parse(c.crops || '[]')
          : [];
      const irrigationList = Array.isArray(c.irrigation_type)
        ? c.irrigation_type
        : typeof c.irrigation_type === 'string'
          ? JSON.parse(c.irrigation_type || '[]')
          : [];

      return {
        ...c,
        name: [c.firstname, c.middlename, c.lastname].filter(Boolean).join(' '),
        initials: initials || 'C',
        isDeleted: !!c.deleted_at,
        cropsList,
        irrigationList,
        formattedOutstanding:
          '₹ ' +
          Number(c.outstanding_balance || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
          }),
        joinDate: c.created_at ? new Date(c.created_at).toLocaleDateString() : '—',
      };
    },

    // Pagination
    goToPage(page) {
      if (page < 1 || page > this.totalPages) return;
      this.currentPage = page;
      this.loadCustomers();
    },

    get visiblePages() {
      const pages = [];
      const delta = 2;
      for (
        let i = Math.max(1, this.currentPage - delta);
        i <= Math.min(this.totalPages, this.currentPage + delta);
        i++
      ) {
        pages.push(i);
      }
      return pages;
    },

    get pageFrom() {
      if (this.totalCustomers === 0) return 0;
      return (this.currentPage - 1) * this.itemsPerPage + 1;
    },

    get pageTo() {
      return Math.min(this.currentPage * this.itemsPerPage, this.totalCustomers);
    },

    // Sorting
    sort(field) {
      if (this.sortField === field) {
        this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
      } else {
        this.sortField = field;
        this.sortDirection = 'asc';
      }
      this.currentPage = 1;
      this.loadCustomers();
    },

    searchCustomers() {
      this.currentPage = 1;
      this.loadCustomers();
    },

    filterCustomers() {
      this.currentPage = 1;
      this.loadCustomers();
    },

    getSortIcon(field) {
      if (this.sortField !== field) return 'bi-arrow-down-up text-muted small';
      return this.sortDirection === 'asc'
        ? 'bi-arrow-up text-primary'
        : 'bi-arrow-down text-primary';
    },

    resetFilters() {
      this.searchQuery = '';
      this.statusFilter = '';
      this.categoryFilter = '';
      this.currentPage = 1;
      this.loadCustomers();
    },

    // Selection
    toggleAll(checked) {
      if (checked) {
        this.customers.forEach((item) => {
          if (!this.selectedCustomers.includes(item.id)) {
            this.selectedCustomers.push(item.id);
          }
        });
      } else {
        const currentIds = this.customers.map((item) => item.id);
        this.selectedCustomers = this.selectedCustomers.filter((id) => !currentIds.includes(id));
      }
    },

    toggleCustomer(id) {
      if (this.selectedCustomers.includes(id)) {
        this.selectedCustomers = this.selectedCustomers.filter((i) => i !== id);
      } else {
        this.selectedCustomers = [...this.selectedCustomers, id];
      }
    },

    // Actions
    editCustomer(c) {
      window.dispatchEvent(new CustomEvent('open-add-customer-modal', { detail: { customer: c } }));
    },

    openCreateCustomer() {
      window.dispatchEvent(new CustomEvent('open-add-customer-modal'));
    },

    viewCustomer(c) {
      const profile = Alpine.$data(document.querySelector('[x-data="customerProfile"]'));
      if (profile) profile.loadProfile(c.id);
      getModal('#viewCustomerModal')?.show();
    },

    async deleteCustomer(c) {
      const confirmed = await confirmDelete({
        title: 'Temporarily delete customer?',
        text: `Move ${c.name} to deleted. Outstanding balances will be preserved.`,
        confirmButtonText: 'Yes, delete',
      });
      if (!confirmed) return;

      try {
        const res = await apiFetch(`/api/customers/${c.id}`, { method: 'DELETE' });
        showToast(res.message, 'success');
        this.loadCustomers();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async restoreCustomer(c) {
      try {
        const res = await apiFetch(`/api/customers/${c.id}/restore`, { method: 'PATCH' });
        showToast(res.message, 'success');
        this.loadCustomers();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async forceDeleteCustomer(c) {
      const confirmed = await confirmDelete({
        title: 'Permanently delete customer?',
        text: `This will permanently delete ${c.name} and all associated addresses. This cannot be undone.`,
        confirmButtonText: 'Permanently Delete',
      });
      if (!confirmed) return;

      try {
        const res = await apiFetch(`/api/customers/${c.id}/force`, { method: 'DELETE' });
        showToast(res.message, 'success');
        this.loadCustomers();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async bulkAction(action) {
      if (this.selectedCustomers.length === 0) {
        showToast('Please select customers first.', 'warning');
        return;
      }

      if (action === 'delete') {
        const confirmed = await confirmDelete({
          title: 'Temporarily delete selected customers?',
          text: `Do you want to move ${this.selectedCustomers.length} selected customer(s) to deleted customers? You can restore them later.`,
          confirmButtonText: 'Yes, delete customers',
        });
        if (!confirmed) return;
      }
      if (action === 'force-delete') {
        const confirmed = await confirmDelete({
          title: 'Permanently delete selected customers?',
          text: `This will permanently delete ${this.selectedCustomers.length} selected customer(s). This action cannot be undone.`,
          confirmButtonText: 'Yes, permanently delete',
        });
        if (!confirmed) return;
      }
      if (action === 'restore') {
        const confirmed = await confirmDelete({
          title: 'Restore selected customers?',
          text: `Are you sure you want to restore ${this.selectedCustomers.length} selected customer(s)?`,
          confirmButtonText: 'Yes, restore customers',
        });
        if (!confirmed) return;
      }

      try {
        const res = await apiFetch('/api/customers/bulk-action', {
          method: 'POST',
          body: JSON.stringify({ action, ids: this.selectedCustomers }),
        });
        showToast(res.message, 'success');
        this.selectedCustomers = [];
        this.loadCustomers();
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    // Stats calculations
    serverStats: { total: 0, active: 0, blacklisted: 0, kycPercentage: 0 },
    get stats() {
      return this.serverStats;
    },

    get cropStats() {
      const counts = {};
      this.customers.forEach((c) => {
        c.cropsList.forEach((crop) => {
          counts[crop] = (counts[crop] || 0) + 1;
        });
      });
      const colors = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'];
      return Object.entries(counts)
        .map(([name, count], i) => ({
          name,
          count,
          percentage:
            this.customers.length > 0 ? Math.round((count / this.customers.length) * 100) : 0,
          color: colors[i % colors.length],
        }))
        .sort((a, b) => b.count - a.count)
        .slice(0, 5);
    },

    // Charts
    initCharts() {
      this._initSparkline();
      this._initGrowthChart();
      this._initCategoryChart();
    },

    setGrowthPeriod(days) {
      this.growthPeriod = Number(days);
      this.$nextTick(() => {
        if (this.charts.customerGrowth) {
          this.charts.customerGrowth.destroy();
          delete this.charts.customerGrowth;
        }
        document.querySelector('#customerGrowthChart')?.removeAttribute('data-chart-initialized');
        this._initGrowthChart();
      });
    },

    _initSparkline() {
      const el = document.querySelector('#activeCustomerChart');
      if (!el || el.hasAttribute('data-chart-initialized')) return;
      el.setAttribute('data-chart-initialized', 'true');
      this.charts.activeCustomers = new ApexCharts(el, {
        series: [{ name: 'KYC Verified', data: [40, 45, 52, 58, 65, 72, 78] }],
        chart: { type: 'line', height: 50, sparkline: { enabled: true } },
        stroke: { curve: 'smooth', width: 2 },
        colors: ['#10b981'],
      });
      this.charts.activeCustomers.render();
    },

    _initGrowthChart() {
      const el = document.querySelector('#customerGrowthChart');
      if (!el || el.hasAttribute('data-chart-initialized')) return;
      el.setAttribute('data-chart-initialized', 'true');

      const period = Number(this.growthPeriod) || 7;
      const dayCounts = new Array(period).fill(0);
      const dayLabels = [];
      const now = new Date();
      for (let i = period - 1; i >= 0; i--) {
        const d = new Date(now);
        d.setDate(d.getDate() - i);
        dayLabels.push(
          d.toLocaleDateString(
            'en',
            period <= 7 ? { weekday: 'short' } : { month: 'short', day: 'numeric' }
          )
        );
        dayCounts[period - 1 - i] = this.customers.filter((c) => {
          const j = new Date(c.created_at);
          return j.toDateString() === d.toDateString();
        }).length;
      }

      this.charts.customerGrowth = new ApexCharts(el, {
        series: [{ name: 'New Registrations', data: dayCounts }],
        chart: { type: 'bar', height: 250, width: '100%', toolbar: { show: false } },
        colors: ['#6366f1'],
        plotOptions: { bar: { borderRadius: 4, columnWidth: '50%' } },
        xaxis: {
          categories: dayLabels,
          labels: { style: { colors: '#64748b', fontSize: '12px' } },
        },
        yaxis: { show: false },
        grid: { show: false },
        dataLabels: { enabled: false },
      });
      this.charts.customerGrowth.render();
    },

    _initCategoryChart() {
      const el = document.querySelector('#categoryDistributionChart');
      if (!el || el.hasAttribute('data-chart-initialized')) return;
      el.setAttribute('data-chart-initialized', 'true');

      const catCounts = this.customers.reduce(
        (acc, c) => {
          const cat = c.category || 'individual';
          acc[cat] = (acc[cat] || 0) + 1;
          return acc;
        },
        { individual: 0, business: 0 }
      );

      this.charts.categoryChart = new ApexCharts(el, {
        series: [catCounts.individual, catCounts.business],
        chart: { type: 'donut', height: 160 },
        labels: ['Individual/Farmer', 'Business/Dealer'],
        colors: ['#6366f1', '#06b6d4'],
        legend: { position: 'bottom', labels: { colors: '#64748b' } },
        dataLabels: { enabled: false },
      });
      this.charts.categoryChart.render();
    },

    async fetchAllFilteredCustomers() {
      // Build the same filter params as the table view
      const buildParams = (page) => {
        const p = new URLSearchParams({
          page,
          per_page: 100,
          sort_by: this.sortField,
          sort_dir: this.sortDirection,
        });
        if (this.searchQuery) p.set('search', this.searchQuery);
        if (this.statusFilter) {
          if (this.statusFilter === 'deleted') p.set('deleted', 'only');
          else p.set('status', this.statusFilter);
        }
        if (this.categoryFilter) p.set('category', this.categoryFilter);
        return p.toString();
      };

      const first = await apiFetch(`/api/customers?${buildParams(1)}`);
      const mapped = (first.data?.data ?? []).map((c) => this._mapCustomer(c));
      const lastPage = first.data?.last_page ?? 1;

      for (let page = 2; page <= lastPage; page++) {
        const data = await apiFetch(`/api/customers?${buildParams(page)}`);
        mapped.push(...(data.data?.data ?? []).map((c) => this._mapCustomer(c)));
      }
      return mapped;
    },

    async exportCustomers() {
      try {
        let list = await this.fetchAllFilteredCustomers();

        if (this.selectedCustomers && this.selectedCustomers.length > 0) {
          list = list.filter((c) => this.selectedCustomers.includes(c.id));
        }

        // ── All columns from parties migration + party_addresses migration ──
        const headers = [
          // Identity
          'Party Code',
          'UUID',
          'Referral Code',
          'Referred By (Party Code)',
          // Name
          'First Name',
          'Middle Name',
          'Last Name',
          // Contact
          'Email',
          'Phone',
          'Alternate Mobile',
          'Relative Name',
          'Relative Phone',
          // Classification
          'Source',
          'Category',
          // Business
          'Company Name',
          'GST No',
          'PAN No',
          'Tax No',
          // Agriculture
          'Land Area',
          'Land Unit',
          'Crops',
          'Irrigation Type',
          // Financial
          'Credit Limit',
          'Credit Days',
          'Outstanding Balance',
          'Wallet Balance',
          'Credit Valid Till',
          // KYC
          'Aadhaar Last 4',
          'KYC Completed',
          'KYC Verified At',
          // Engagement
          'First Purchase At',
          'Last Purchase At',
          'Orders Count',
          // Status
          'Status',
          'Is Active',
          'Is Blacklisted',
          'Internal Notes',
          'Tags',
          // Address columns (party_addresses)
          'Addr Label',
          'Addr Line 1',
          'Addr Line 2',
          'Village Name',
          'Post Office',
          'Taluka',
          'District',
          'City',
          'State',
          'Pincode',
          'Addr Is Default',
          'Addr Status',
        ];

        const rows = [];

        const safeParseArray = (val) => {
          if (Array.isArray(val)) return val;
          if (!val) return [];
          try {
            const parsed = JSON.parse(val);
            return Array.isArray(parsed) ? parsed : [String(parsed)];
          } catch (e) {
            return String(val).split(',').map(s => s.trim());
          }
        };

        list.forEach((c) => {
          const source = safeParseArray(c.source);
          const tags = safeParseArray(c.tags);
          const crops = safeParseArray(c.crops);
          const irrig = safeParseArray(c.irrigation_type);

          const fmt = (v) => (v ? String(v).split('T')[0] : '');

          const baseRow = [
            // Identity
            c.party_code || '',
            c.uuid || '',
            c.referral_code || '',
            c.referrer?.party_code || '',
            // Name
            c.firstname || '',
            c.middlename || '',
            c.lastname || '',
            // Contact
            c.email || '',
            c.phone || '',
            c.alternatemobile || '',
            c.relative_name || '',
            c.relative_phone || '',
            // Classification
            source.join(';'),
            c.category || 'individual',
            // Business
            c.company_name || '',
            c.gst_no || '',
            c.pan_no || '',
            c.tax_no || '',
            // Agriculture
            c.land_area || '',
            c.land_unit || '',
            crops.join(';'),
            irrig.join(';'),
            // Financial
            c.credit_limit || '0',
            c.credit_days || '0',
            c.outstanding_balance || '0',
            c.wallet_balance || '0',
            fmt(c.credit_valid_till),
            // KYC
            c.aadhaar_last4 || '',
            c.kyc_completed ? 'true' : 'false',
            fmt(c.kyc_verified_at),
            // Engagement
            fmt(c.first_purchase_at),
            fmt(c.last_purchase_at),
            c.orders_count ?? '',
            // Status
            c.status || 'active',
            c.is_active ? 'true' : 'false',
            c.is_blacklisted ? 'true' : 'false',
            c.internal_notes || '',
            tags.join(';'),
          ];

          const addresses = c.addresses && c.addresses.length > 0 ? c.addresses : [null];

          addresses.forEach((addr) => {
            const addrRow = addr
              ? [
                  addr.label || '',
                  addr.address_line_1 || '',
                  addr.address_line_2 || '',
                  addr.village_name || addr.village?.village_name || '',
                  addr.post_office || addr.village?.post_so_name || '',
                  addr.taluka || addr.village?.taluka_name || '',
                  addr.district || addr.village?.district_name || '',
                  addr.city || '',
                  addr.state || '',
                  addr.pincode || '',
                  addr.is_default ? 'true' : 'false',
                  addr.status || 'active',
                ]
              : ['', '', '', '', '', '', '', '', '', '', '', ''];

            rows.push([...baseRow, ...addrRow]);
          });
        });

        const csv = [headers, ...rows].map((r) => r.map(csvEscape).join(',')).join('\n');
        downloadBlob('customers-export.csv', csv, 'text/csv;charset=utf-8;');
        showToast(`Exported ${list.length} customer(s) with full details.`);
      } catch (err) {
        showToast('Export failed: ' + err.message, 'danger');
      }
    },
  }));

  // ─── Customer Profile & Address Manager Controller ──────────────────────────
  Alpine.data('customerProfile', () => ({
    customer: null,
    loading: false,
    savingAddress: false,

    // Address Form
    showAddressForm: false,
    editingAddressId: null,
    addressForm: {
      label: 'Primary',
      address_line_1: '',
      address_line_2: '',
      village_id: '',
      village_name: '',
      city: '',
      state: '',
      pincode: '',
      is_default: false,
    },

    // Village Autocomplete Search
    villageSearchQuery: '',
    villageResults: [],

    async loadProfile(id) {
      this.loading = true;
      this.showAddressForm = false;
      try {
        const data = await apiFetch(`/api/customers/${id}`);
        this.customer = this._mapProfileCustomer(data.data ?? data);
      } catch (err) {
        showToast('Failed to load profile: ' + err.message, 'danger');
      } finally {
        this.loading = false;
      }
    },

    _mapProfileCustomer(c) {
      const first = c.firstname ?? '';
      const last = c.lastname ?? '';
      const initials = ((first[0] ?? '') + (last[0] ?? '')).toUpperCase();
      const cropsList = Array.isArray(c.crops)
        ? c.crops
        : typeof c.crops === 'string'
          ? JSON.parse(c.crops || '[]')
          : [];
      const irrigationList = Array.isArray(c.irrigation_type)
        ? c.irrigation_type
        : typeof c.irrigation_type === 'string'
          ? JSON.parse(c.irrigation_type || '[]')
          : [];

      return {
        ...c,
        name: [c.firstname, c.middlename, c.lastname].filter(Boolean).join(' '),
        initials: initials || 'C',
        isDeleted: !!c.deleted_at,
        cropsList,
        irrigationList,
        formattedOutstanding:
          '₹ ' +
          Number(c.outstanding_balance || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
          }),
      };
    },

    editFromProfile() {
      getModal('#viewCustomerModal')?.hide();
      const table = Alpine.$data(document.querySelector('[x-data="customerTable"]'));
      if (table) table.editCustomer(this.customer);
    },

    async toggleActiveStatus() {
      try {
        const res = await apiFetch(`/api/customers/${this.customer.id}/toggle-active`, {
          method: 'PATCH',
        });
        showToast(res.message);
        this.customer.is_active = res.is_active;
        this.customer.status = res.is_active ? 'active' : 'inactive';
        window.dispatchEvent(new CustomEvent('customer-updated'));
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    // Addresses CRUD
    startAddAddress() {
      // Hide View Profile Modal
      getModal('#viewCustomerModal')?.hide();

      this.editingAddressId = null;
      this.villageSearchQuery = '';
      this.villageResults = [];
      this.addressForm = {
        label: 'Home',
        address_line_1: '',
        address_line_2: '',
        village_id: '',
        village_name: '',
        city: '',
        state: '',
        pincode: '',
        post_so_name: '',
        taluka_name: '',
        district_name: '',
        state_name: '',
        is_default: this.customer?.addresses?.length === 0,
      };

      // Show Address Modal
      getModal('#addressModal')?.show();
    },

    startEditAddress(addr) {
      // Hide View Profile Modal
      getModal('#viewCustomerModal')?.hide();

      this.editingAddressId = addr.id;
      this.villageSearchQuery = addr.village?.village_name ?? '';
      this.villageResults = [];
      this.addressForm = {
        label: addr.label ?? 'Primary',
        address_line_1: addr.address_line_1 ?? '',
        address_line_2: addr.address_line_2 ?? '',
        village_id: addr.village_id ?? '',
        village_name: addr.village?.village_name ?? '',
        city: addr.city ?? '',
        state: addr.state ?? '',
        pincode: addr.pincode ?? '',
        post_so_name: addr.village?.post_so_name ?? '',
        taluka_name: addr.village?.taluka_name ?? '',
        district_name: addr.village?.district_name ?? '',
        state_name: addr.village?.state_name ?? addr.state ?? '',
        is_default: !!addr.is_default,
      };

      // Show Address Modal
      getModal('#addressModal')?.show();
    },

    cancelAddressForm() {
      getModal('#addressModal')?.hide();
      getModal('#viewCustomerModal')?.show();
    },

    async searchVillages() {
      if (this.villageSearchQuery.trim().length === 0) {
        this.addressForm.village_id = '';
        this.addressForm.village_name = '';
        this.addressForm.city = '';
        this.addressForm.state = '';
        this.addressForm.pincode = '';
        this.addressForm.post_so_name = '';
        this.addressForm.taluka_name = '';
        this.addressForm.district_name = '';
        this.addressForm.state_name = '';
      }
      if (this.villageSearchQuery.length < 3) {
        this.villageResults = [];
        return;
      }
      try {
        const data = await apiFetch(
          `/api/villages/search?q=${encodeURIComponent(this.villageSearchQuery)}`
        );
        this.villageResults = data.data ?? [];
      } catch (err) {
        console.error(err);
      }
    },

    selectVillage(v) {
      this.addressForm.village_id = v.id;
      this.addressForm.village_name = v.village_name;
      this.addressForm.city = v.taluka_name || v.district_name || '';
      this.addressForm.state = v.state_name || '';
      this.addressForm.pincode = v.pincode || '';
      this.addressForm.post_so_name = v.post_so_name || '';
      this.addressForm.taluka_name = v.taluka_name || '';
      this.addressForm.district_name = v.district_name || '';
      this.addressForm.state_name = v.state_name || '';
      this.villageSearchQuery = v.village_name;
      this.villageResults = [];
    },

    async saveAddress() {
      this.savingAddress = true;
      try {
        const f = this.addressForm;

        // Always include status; derive city/state/pincode from village when available
        const payload = {
          label: f.label,
          status: 'active',
          address_line_1: f.address_line_1,
          address_line_2: f.address_line_2 || '',
          village_id: f.village_id || null,
          city: f.city || f.taluka_name || f.district_name || '',
          state: f.state || f.state_name || '',
          pincode: f.pincode || '',
          is_default: f.is_default,
        };

        const url = this.editingAddressId
          ? `/api/customers/${this.customer.id}/addresses/${this.editingAddressId}`
          : `/api/customers/${this.customer.id}/addresses`;
        const method = this.editingAddressId ? 'PATCH' : 'POST';

        const res = await apiFetch(url, {
          method,
          body: JSON.stringify(payload),
        });

        showToast(res.message || 'Address saved successfully.', 'success');

        // Hide Address Modal
        getModal('#addressModal')?.hide();

        // Reload customer profile to refresh addresses list
        await this.loadProfile(this.customer.id);

        // Reopen View Profile Modal
        getModal('#viewCustomerModal')?.show();
      } catch (err) {
        showToast(err.message, 'danger');
      } finally {
        this.savingAddress = false;
      }
    },

    async deleteAddress(addr) {
      const confirmed = await confirmDelete({
        title: 'Delete Address?',
        text: `Are you sure you want to delete the address labeled "${addr.label}"?`,
      });
      if (!confirmed) return;

      try {
        const res = await apiFetch(`/api/customers/${this.customer.id}/addresses/${addr.id}`, {
          method: 'DELETE',
        });
        showToast(res.message, 'success');
        this.loadProfile(this.customer.id);
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },
  }));

  // ─── importForm ─────────────────────────────────────────────────────────────
  Alpine.data('importForm', () => ({
    file: null,
    importing: false,
    result: null,
    previewHeaders: [],
    previewData: [],

    async importCustomers() {
      if (!this.file) {
        showToast('Please select a CSV file.', 'warning');
        return;
      }
      this.importing = true;
      this.result = null;

      const text = await this.file.text();
      const lines = text
        .trim()
        .split('\n')
        .filter((l) => l.trim());
      if (lines.length < 2) {
        showToast('CSV file is empty or has no data rows.', 'warning');
        this.importing = false;
        return;
      }

      let created = 0;
      let errors = [];

      const customerMap = {};

      for (let i = 1; i < lines.length; i++) {
        const values = parseCsvLine(lines[i]);
        const [
          // Identity
          party_code,
          _uuid,
          _referral_code,
          _referred_by_code,
          // Name
          firstname,
          middlename,
          lastname,
          // Contact
          email,
          phone,
          alternatemobile,
          relative_name,
          relative_phone,
          // Classification
          source,
          category,
          // Business
          company_name,
          gst_no,
          pan_no,
          tax_no,
          // Agriculture
          land_area,
          land_unit,
          crops,
          irrigation_type,
          // Financial
          credit_limit,
          credit_days,
          outstanding_balance,
          wallet_balance,
          credit_valid_till,
          // KYC
          aadhaar_last4,
          kyc_completed,
          _kyc_verified_at,
          // Engagement (read-only, ignored on import)
          _first_purchase_at,
          _last_purchase_at,
          _orders_count,
          // Status
          statusRaw,
          is_active,
          is_blacklisted,
          internal_notes,
          tags,
          // Address (party_addresses)
          address_label,
          address_line_1,
          address_line_2,
          village_name,
          post_office,
          taluka,
          district,
          city,
          state,
          pincode,
          addr_is_default,
          _addr_status,
        ] = values;

        if (!firstname || !lastname) {
          errors.push(`Row ${i + 1}: missing first or last name`);
          continue;
        }

        const uniqueKey = phone || email || `${firstname} ${lastname}`;

        if (!customerMap[uniqueKey]) {
          const status = ['active', 'inactive', 'suspended'].includes(statusRaw?.toLowerCase())
            ? statusRaw.toLowerCase()
            : 'active';

          customerMap[uniqueKey] = {
            rowIndex: i + 1,
            payload: {
              party_code: party_code || null,
              firstname,
              middlename: middlename || null,
              lastname,
              email: email || null,
              phone: phone || null,
              alternatemobile: alternatemobile || null,
              relative_name: relative_name || null,
              relative_phone: relative_phone || null,
              source: source
                ? source
                    .split(';')
                    .map((s) => s.trim())
                    .filter(Boolean)
                : [],
              category: ['individual', 'business'].includes(category?.toLowerCase())
                ? category.toLowerCase()
                : 'individual',
              company_name: company_name || null,
              gst_no: gst_no || null,
              pan_no: pan_no || null,
              tax_no: tax_no || null,
              land_area: land_area ? parseFloat(land_area) : null,
              land_unit: land_unit || null,
              crops: crops
                ? crops
                    .split(';')
                    .map((s) => s.trim())
                    .filter(Boolean)
                : [],
              irrigation_type: irrigation_type
                ? irrigation_type
                    .split(';')
                    .map((s) => s.trim())
                    .filter(Boolean)
                : [],
              credit_limit: credit_limit ? parseFloat(credit_limit) : null,
              credit_days: credit_days ? parseInt(credit_days) : null,
              outstanding_balance: outstanding_balance ? parseFloat(outstanding_balance) : null,
              wallet_balance: wallet_balance ? parseFloat(wallet_balance) : null,
              credit_valid_till: credit_valid_till || null,
              aadhaar_last4: aadhaar_last4 || null,
              kyc_completed: kyc_completed?.toLowerCase() === 'true' || kyc_completed === '1',
              status,
              is_active: is_active?.toLowerCase() !== 'false' && is_active !== '0',
              is_blacklisted: is_blacklisted?.toLowerCase() === 'true' || is_blacklisted === '1',
              internal_notes: internal_notes || null,
              tags: tags
                ? tags
                    .split(';')
                    .map((s) => s.trim())
                    .filter(Boolean)
                : [],
            },
            addresses: [],
          };
        }

        if (address_line_1 || village_name || city || state || pincode) {
          const addrCount = customerMap[uniqueKey].addresses.length;
          customerMap[uniqueKey].addresses.push({
            label: address_label || (addrCount === 0 ? 'Primary' : 'Secondary'),
            address_line_1: address_line_1 || '',
            address_line_2: address_line_2 || '',
            village_name: village_name || '',
            post_office: post_office || '',
            taluka: taluka || '',
            district: district || '',
            city: city || '',
            state: state || '',
            pincode: pincode || '',
            is_default: addr_is_default?.toLowerCase() === 'true' || addrCount === 0,
            status: 'active',
          });
        }
      }

      for (const key of Object.keys(customerMap)) {
        const cust = customerMap[key];
        try {
          const res = await apiFetch('/api/customers', {
            method: 'POST',
            body: JSON.stringify(cust.payload),
          });

          const customerId = res.data?.id;
          if (customerId) {
            for (const addr of cust.addresses) {
              await apiFetch(`/api/customers/${customerId}/addresses`, {
                method: 'POST',
                body: JSON.stringify(addr),
              });
            }
          }
          created++;
        } catch (err) {
          errors.push(
            `Row ${cust.rowIndex} (${cust.payload.firstname} ${cust.payload.lastname}): ${err.message}`
          );
        }
      }

      this.result = { created, errors };
      this.importing = false;

      if (created > 0) {
        showToast(`Imported ${created} customer(s) successfully.`);
        const table = Alpine.$data(document.querySelector('[x-data="customerTable"]'));
        if (table) await table.loadCustomers();
      }
      if (errors.length > 0) {
        showToast(`${errors.length} row(s) failed. See import result.`, 'warning');
      }
    },

    expectedHeaders: [
      // Identity
      'Party Code',
      'UUID',
      'Referral Code',
      'Referred By (Party Code)',
      // Name
      'First Name',
      'Middle Name',
      'Last Name',
      // Contact
      'Email',
      'Phone',
      'Alternate Mobile',
      'Relative Name',
      'Relative Phone',
      // Classification
      'Source',
      'Category',
      // Business
      'Company Name',
      'GST No',
      'PAN No',
      'Tax No',
      // Agriculture
      'Land Area',
      'Land Unit',
      'Crops',
      'Irrigation Type',
      // Financial
      'Credit Limit',
      'Credit Days',
      'Outstanding Balance',
      'Wallet Balance',
      'Credit Valid Till',
      // KYC
      'Aadhaar Last 4',
      'KYC Completed',
      'KYC Verified At',
      // Engagement
      'First Purchase At',
      'Last Purchase At',
      'Orders Count',
      // Status
      'Status',
      'Is Active',
      'Is Blacklisted',
      'Internal Notes',
      'Tags',
      // Address columns (party_addresses)
      'Addr Label',
      'Addr Line 1',
      'Addr Line 2',
      'Village Name',
      'Post Office',
      'Taluka',
      'District',
      'City',
      'State',
      'Pincode',
      'Addr Is Default',
      'Addr Status',
    ],

    async handleFile(event) {
      this.file = event.target.files[0] ?? null;
      this.result = null;
      this.previewHeaders = [];
      this.previewData = [];

      if (this.file) {
        try {
          const text = await this.file.text();
          const lines = text
            .trim()
            .split('\n')
            .filter((l) => l.trim());
          if (lines.length > 0) {
            const parsedHeaders = parseCsvLine(lines[0]);

            // Validate headers
            if (parsedHeaders.join(',') !== this.expectedHeaders.join(',')) {
              showToast('Invalid Format! Please use the provided template exactly as is.', 'error');
              event.target.value = '';
              this.file = null;
              return;
            }
            this.previewHeaders = parsedHeaders;
          }
          if (lines.length > 1) {
            const previewLines = lines.slice(1);
            this.previewData = previewLines.map((line) => parseCsvLine(line));
          }
        } catch (e) {
          console.error('Preview failed', e);
          showToast('Failed to parse file. Ensure it is a valid CSV.', 'error');
          event.target.value = '';
          this.file = null;
        }
      }
    },

    downloadTemplate() {
      const exampleRow = [
        // Identity (leave UUID/referral_code blank — auto-generated on import)
        'CUST-EXAMPLE',
        '',
        '',
        '',
        // Name
        'John',
        'Marie',
        'Doe',
        // Contact
        'john@example.com',
        '9876543210',
        '9876543211',
        'Jane Doe',
        '9876543212',
        // Classification
        'Walk-in',
        'individual',
        // Business
        'Acme Corp',
        '22AAAAA0000A1Z5',
        'ABCDE1234F',
        '',
        // Agriculture
        '10',
        'acres',
        'Wheat;Rice',
        'Drip;Sprinkler',
        // Financial
        '50000',
        '30',
        '0',
        '0',
        '2026-12-31',
        // KYC
        '1234',
        'true',
        '',
        // Engagement (informational — not written on import)
        '',
        '',
        '',
        // Status
        'active',
        'true',
        'false',
        'Good customer',
        'VIP;Bulk',
        // Address
        'Office',
        '123 Main St',
        'Suite 100',
        'Springfield',
        'Main Post Office',
        'Springfield Taluka',
        'Springfield District',
        'Mumbai',
        'Maharashtra',
        '400001',
        'true',
        'active',
      ];
      const csv = [this.expectedHeaders, exampleRow]
        .map((r) => r.map(csvEscape).join(','))
        .join('\n');
      downloadBlob('customers-import-template.csv', csv, 'text/csv;charset=utf-8;');
      showToast('Template downloaded successfully.');
    },
  }));
});
