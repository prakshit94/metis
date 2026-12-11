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
    cache: 'no-store',
    headers: fetchHeaders,
    ...otherOptions,
  });

  const text = await res.text();
  let data;
  try { data = text ? JSON.parse(text) : {}; }
  catch {
    const error = new Error(res.status === 419 ? 'Your session has expired. Refresh the page and try again.' : 'Unable to read the server response. Please try again.');
    error.status = res.status;
    throw error;
  }

  if (!res.ok) {
    const validation = data?.errors ? Object.values(data.errors).flat().join(' ') : '';
    const message = validation || data?.message || data?.error || 'Request failed';
    const error = new Error(message);
    error.status = res.status;
    throw error;
  }

  return data;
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

function csvEscape(value) {
  return `"${String(value ?? '').replace(/^[\t\r ]*([=+@-])/, "'$1").replace(/"/g, '""')}"`;
}

function parseCsv(text) {
  const rows = [];
  let row = [], value = '', quoted = false;
  for (let i = 0; i < text.length; i++) {
    const char = text[i];
    if (char === '"') {
      if (quoted && text[i + 1] === '"') { value += '"'; i++; }
      else quoted = !quoted;
    } else if (char === ',' && !quoted) {
      row.push(value.trim()); value = '';
    } else if ((char === '\n' || char === '\r') && !quoted) {
      if (char === '\r' && text[i + 1] === '\n') i++;
      row.push(value.trim());
      if (row.some(cell => cell !== '')) rows.push(row);
      row = []; value = '';
    } else value += char;
  }
  if (quoted) throw new Error('CSV contains an unclosed quoted field.');
  row.push(value.trim());
  if (row.some(cell => cell !== '')) rows.push(row);
  return rows;
}

function formatRoleName(role) {
  if (!role) return 'User';
  return role
    .split(/\s+/)
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1).toLowerCase())
    .join(' ');
}

function splitFullName(name) {
  const parts = String(name ?? '')
    .trim()
    .split(/\s+/)
    .filter(Boolean);
  return {
    first_name: parts[0] ?? '',
    middle_name: parts.length > 2 ? parts.slice(1, -1).join(' ') : '',
    last_name: parts.length > 1 ? parts[parts.length - 1] : '',
  };
}

function buildFullName(firstName, middleName, lastName) {
  return [firstName, middleName, lastName]
    .map((value) => String(value ?? '').trim())
    .filter(Boolean)
    .join(' ');
}

function formatDate(value) {
  return value ? new Date(value).toLocaleDateString() : 'N/A';
}

function formatDateTime(value) {
  if (!value) return 'N/A';

  return new Date(value).toLocaleString(undefined, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  });
}

function formatActivityTimestamp(value) {
  return `Date & time: ${formatDateTime(value)}`;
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
    background: 'var(--bs-body-bg)',
    color: 'var(--bs-body-color)',
    reverseButtons: true,
    focusCancel: true,
    customClass: {
      popup: 'bg-body text-body border shadow-sm',
      title: 'text-body',
      htmlContainer: 'text-body',
      cancelButton: 'btn btn-outline-secondary',
      confirmButton: 'btn btn-danger',
    },
    buttonsStyling: false,
  });

  return result.isConfirmed;
}

// ─── Alpine components ────────────────────────────────────────────────────────
// ─── Permission Helpers ─────────────────────────────────────────────────────────────
function permissionActionLabel(name) {
  if (name === 'view_all_order') return 'Bulk View';

  const parts = String(name ?? '').split(/[-.]/);
  if (parts.length <= 1) return String(name ?? '');

  return parts
    .slice(1)
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1).replace(/_/g, ' '))
    .join(' ');
}

const permissionGroupMeta = {
  catalog_products: { label: 'Catalog & Products', icon: 'collection', order: 10 },
  inventory_warehousing: { label: 'Inventory & Warehousing', icon: 'boxes', order: 20 },
  sales_orders: { label: 'Sales & Orders', icon: 'cart', order: 30 },
  customers: { label: 'Customers', icon: 'people', order: 40 },
  marketing: { label: 'Marketing', icon: 'megaphone', order: 50 },
  core_system: { label: 'Core & System', icon: 'gear', order: 60 },
  utilities_tools: { label: 'Utilities & Tools', icon: 'tools', order: 70 },
  other: { label: 'Other', icon: 'grid', order: 99 },
};

function permissionGroupFor(name) {
  let prefix = String(name ?? '').split(/[-.]/)[0] || 'other';
  if (name === 'view_all_order') prefix = 'orders';
  if (prefix === 'bulkuser') prefix = 'user';
  if (prefix === 'audit-log') prefix = 'audit';

  const groups = {
    catalog_products: [
      'brand',
      'catalog',
      'category',
      'productattribute',
      'hsncode',
      'taxrate',
      'unitofmeasure',
      'product',
    ],
    inventory_warehousing: ['warehouse', 'inventoryadjustment', 'stockmanagement', 'stocktransfer'],
    sales_orders: ['orders', 'invoices', 'payments', 'refunds', 'returns'],
    customers: ['customer', 'customeraddress'],
    marketing: ['coupon', 'promotions'],
    utilities_tools: ['chat', 'messages', 'calendar', 'files', 'forms', 'security', 'help'],
    core_system: [
      'village',
      'shipping',
      'role',
      'permission',
      'user',
      'dashboard',
      'analytics',
      'reports',
      'settings',
      'audit',
    ],
  };

  let groupKey = 'other';
  for (const [key, prefixes] of Object.entries(groups)) {
    if (prefixes.includes(prefix)) {
      groupKey = key;
      break;
    }
  }

  const defaultLabel = prefix.charAt(0).toUpperCase() + prefix.slice(1);
  const meta = permissionGroupMeta[groupKey] ?? { label: defaultLabel, icon: 'grid', order: 999 };

  return { key: groupKey, ...meta };
}

function getEntityLabel(name) {
  let prefix = String(name ?? '').split(/[-.]/)[0] || 'other';
  if (name === 'view_all_order') prefix = 'orders';
  if (prefix === 'bulkuser') prefix = 'user';
  if (prefix === 'audit-log') prefix = 'audit';

  const labels = {
    brand: 'Brands',
    catalog: 'Catalogs',
    category: 'Categories',
    productattribute: 'Product Attributes',
    hsncode: 'HSN Codes',
    taxrate: 'Tax Rates',
    unitofmeasure: 'Units of Measure',
    product: 'Products',
    warehouse: 'Warehouses',
    inventoryadjustment: 'Inventory Adjustments',
    stockmanagement: 'Stock Management',
    stocktransfer: 'Stock Transfers',
    orders: 'Orders',
    invoices: 'Invoices',
    payments: 'Payments',
    refunds: 'Refunds',
    returns: 'Returns',
    customer: 'Customers',
    customeraddress: 'Customer Addresses',
    coupon: 'Coupons',
    promotions: 'Promotions',
    village: 'Villages',
    shipping: 'Shipping',
    role: 'Roles',
    permission: 'Permissions',
    user: 'Users',
    audit: 'Audit Logs',
    dashboard: 'Dashboard',
    view_all_data: 'Global Data Visibility',
    chat: 'Team Chat',
    messages: 'Messages',
    calendar: 'Calendar',
    files: 'Files',
    forms: 'Forms',
    security: 'Security',
    help: 'Help & Support',
    analytics: 'Analytics',
    reports: 'Reports',
    settings: 'Settings',
  };
  return labels[prefix] || prefix.charAt(0).toUpperCase() + prefix.slice(1);
}

function groupPermissions(permissions) {
  const groups = new Map();

  [...permissions]
    .sort((a, b) => String(a.name).localeCompare(String(b.name)))
    .forEach((permission) => {
      const group = permissionGroupFor(permission.name);
      if (!groups.has(group.key)) {
        groups.set(group.key, {
          ...group,
          items: [],
          subGroups: [],
        });
      }

      const permObj = {
        ...permission,
        actionLabel: permissionActionLabel(permission.name),
      };

      const groupData = groups.get(group.key);
      groupData.items.push(permObj);

      const subLabel = getEntityLabel(permission.name);
      let subGroup = groupData.subGroups.find((s) => s.label === subLabel);
      if (!subGroup) {
        subGroup = { label: subLabel, items: [] };
        groupData.subGroups.push(subGroup);
      }
      subGroup.items.push(permObj);
    });

  return [...groups.values()].sort((a, b) => a.order - b.order || a.label.localeCompare(b.label));
}

document.addEventListener('alpine:init', () => {
  Alpine.data('userActionMenu', createUserActionMenu);
  // ─── userTable ──────────────────────────────────────────────────────────────
  Alpine.data('userTable', () => ({
    photoUrl(user) { return window.ProfileImages.userPhotoUrl(user); },
    handlePhotoError(event, user) { window.ProfileImages.handlePhotoError(event, user); },
    users: [],
    selectedUsers: [],
    searchQuery: '',
    statusFilter: 'active',
    securityFilter: '',
    officeFilter: new URLSearchParams(window.location.search || '').get('office_id') || '',
    roleFilter: '',
    teamFilter: '',
    sortField: 'name',
    sortDirection: 'asc',
    isLoading: false,
    availableRoles: [],
    growthPeriod: 7,
    realActivities: [],
    _activityInterval: null,
    _activityLoading: false,
    _presenceInterval: null,
    _presenceLoading: false,
    _presenceRefreshHandler: null,

    // Server-side pagination meta
    currentPage: 1,
    totalPages: 1,
    totalUsers: 0,
    summary: null,
    summaryUnavailable: false,
    summaryUpdatedAt: '',
    itemsPerPage: 10,

    // Chart instances
    charts: {},
    _resizeHandler: null,
    _themeObserver: null,

    // ── Lifecycle ────────────────────────────────────────────────────────────
    async init() {
      await this.loadRoles();
      await this.loadUsers();
      this.$nextTick(() => {
        this.initCharts();
        this.initResizeHandler();
      });
      this.fetchRealActivities();
      this._activityInterval = setInterval(() => {
        if (!document.hidden) this.fetchRealActivities();
      }, 15000);
      this._presenceRefreshHandler = async () => {
        if (document.hidden || this.isLoading || this._presenceLoading) return;
        this._presenceLoading = true;
        try {
          await this.loadUsers({ background: true });
        } finally {
          this._presenceLoading = false;
        }
      };
      this._presenceInterval = setInterval(this._presenceRefreshHandler, 30000);
      window.addEventListener('focus', this._presenceRefreshHandler);
      document.addEventListener('visibilitychange', this._presenceRefreshHandler);
      window.addEventListener('pagehide', () => this.destroy(), { once: true });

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
    },

    destroy() {
      this._usersRequestId = (this._usersRequestId || 0) + 1;
      if (this._presenceInterval) {
        clearInterval(this._presenceInterval);
        this._presenceInterval = null;
      }
      if (this._presenceRefreshHandler) {
        window.removeEventListener('focus', this._presenceRefreshHandler);
        document.removeEventListener('visibilitychange', this._presenceRefreshHandler);
        this._presenceRefreshHandler = null;
      }
      if (this._resizeHandler) {
        window.removeEventListener('resize', this._resizeHandler);
        this._resizeHandler = null;
      }
      if (this._themeObserver) {
        this._themeObserver.disconnect();
        this._themeObserver = null;
      }
      if (this._activityInterval) {
        clearInterval(this._activityInterval);
        this._activityInterval = null;
      }
      this.clearExistingCharts();
    },

    clearExistingCharts() {
      Object.values(this.charts).forEach((chart) => {
        if (chart && typeof chart.destroy === 'function') chart.destroy();
      });
      this.charts = {};
      document.querySelectorAll('[data-chart-initialized]').forEach(el => el.removeAttribute('data-chart-initialized'));
    },

    async loadRoles() {
      try {
        this.availableRoles = await apiFetch(`/api/roles/options?_t=${Date.now()}`);
        this.availableRoles = this.availableRoles.data ?? this.availableRoles;
      } catch {
        this.availableRoles = [];
      }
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

    // ── API: Load users (server-side filtering / sorting / pagination) ────────
    async loadUsers({ background = false } = {}) {
      const requestId = this._usersRequestId = (this._usersRequestId || 0) + 1;
      if (!background) this.isLoading = true;
      try {
        const params = new URLSearchParams({
          page: this.currentPage,
          per_page: this.itemsPerPage,
          sort_by: this.sortField,
          sort_dir: this.sortDirection,
          include_summary: '1',
        });
        if (this.searchQuery) params.set('search', this.searchQuery);
        if (this.statusFilter === 'active') params.set('is_active', '1');
        if (this.statusFilter === 'inactive') params.set('is_active', '0');
        if (this.statusFilter === 'deleted') params.set('deleted', 'only');
        if (this.roleFilter) params.set('role', this.roleFilter);
        if (this.teamFilter) params.set('team_id', this.teamFilter);
        if (this.securityFilter) params.set('two_factor', this.securityFilter);
        if (this.officeFilter) params.set('office_id', this.officeFilter);

        const data = await apiFetch(`/api/users?${params}`);

        if (requestId !== this._usersRequestId) return;

        if ((data.current_page ?? 1) > (data.last_page ?? 1)) {
          this.currentPage = data.last_page || 1;
          await this.loadUsers({ background });
          return;
        }

        // Map API response to the shape the template expects
        this.users = (data.data ?? []).map((u) => this._mapUser(u));
        // Selections belong to the visible page; never act on hidden stale IDs.
        const visibleIds = new Set(this.users.map(user => String(user.id)));
        this.selectedUsers = this.selectedUsers.filter(id => visibleIds.has(String(id)));
        this.summary = data.summary ?? null;
        this.summaryUnavailable = !this.summary;
        this.summaryUpdatedAt = this.summary ? new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
        this.totalUsers = data.total ?? this.users.length;
        this.totalPages = data.last_page ?? 1;
        this.currentPage = data.current_page ?? 1;

        // Rebuild charts with fresh data
        this.$nextTick(() => {
          this.clearExistingCharts();
          this.initCharts();
        });
      } catch (err) {
        if (requestId !== this._usersRequestId) return;
        if (err.status === 401 || err.status === 419) {
          window.location.href = '/admin/login';
          return;
        }
        // A failed background refresh must not clear the visible directory.
        if (background) return;
        this.users = []; this.selectedUsers = [];
        this.totalUsers = 0; this.totalPages = 1;
        this.summary = null;
        this.summaryUnavailable = true;
        this.summaryUpdatedAt = '';
        const msg = err.message.toLowerCase();
        if (
          msg.includes('right permissions') ||
          msg.includes('authoriz') ||
          msg.includes('unauthorized') ||
          msg.includes('forbidden')
        ) {
          window.location.href = '/admin';
          return;
        }
        showToast('Failed to load users: ' + err.message, 'danger');
      } finally {
        if (requestId === this._usersRequestId) this.isLoading = false;
      }
    },

    // Normalise an API user object → template-friendly shape
    _mapUser(u) {
      const roleLabel = u.roles?.[0]?.name ?? 'User';
      const roleName = roleLabel.toLowerCase();
      const fallbackNameParts = splitFullName(u.name);
      const firstName = u.first_name ?? fallbackNameParts.first_name;
      const middleName = u.middle_name ?? fallbackNameParts.middle_name;
      const lastName = u.last_name ?? fallbackNameParts.last_name;
      const displayName = buildFullName(firstName, middleName, lastName) || u.name;
      const isCurrentUser = Boolean(u.is_current_user);
      const isOnline = isCurrentUser || Boolean(u.is_online);
      const device = u.last_login_at ? String(u.device_type ?? '').trim().toLowerCase() : '';
      const loginSource = device === 'mobile' ? 'Mobile' : device === 'web' ? 'Web' : 'Unknown';
      const activeLoginSources = [
        { label: 'Web', icon: 'bi-laptop', count: Number(u.active_web_sessions || 0), tone: 'primary' },
        { label: 'Mobile', icon: 'bi-phone', count: Number(u.active_mobile_sessions || 0), tone: 'info' },
      ].filter(source => source.count > 0);
      return {
        activeLoginSources,
        presenceLabel: activeLoginSources.length ? 'Active on ' + activeLoginSources.map(source => source.label + ' (' + source.count + ')').join(' and ') : (isOnline ? 'Online' : 'Offline'),
        presenceSourceIcon: activeLoginSources.length > 1 ? 'bi-pc-display' : (activeLoginSources[0]?.icon || (isOnline ? 'bi-person-check' : 'bi-wifi-off')),
        employeeIdLabel: String(u.employee_id ?? '').trim() ? 'Emp ID: ' + String(u.employee_id).trim() : 'Sys ID: ' + u.id,
        loginSource,
        loginSourceIcon: loginSource === 'Mobile' ? 'bi-phone' : loginSource === 'Web' ? 'bi-laptop' : 'bi-question-circle',
        id: u.id,
        name: displayName,
        first_name: firstName,
        middle_name: middleName,
        last_name: lastName,
        email: u.email,
        phone: u.phone ?? '',
        department: u.department ? u.department.name : '',
        department_id: u.department_id ?? '',
        office_id: u.office_id ?? '',
        office: u.office ?? null,
        manager_id: u.manager_id ?? '',
        manager: u.manager ? u.manager.name : '',
        employment_type: u.employment_type ?? 'Full-time',
        employee_id: u.employee_id ?? '',
        photo: u.photo ?? null,
        joining_date: u.joining_date ?? '',
        role: roleName,
        roleLabel,
        roleClass: this.roleBadgeClass(roleName),
        roles: u.roles ?? [],
        permissions: u.permissions ?? [],
        two_factor_required: Boolean(u.two_factor_required),
        two_factor_enabled: Boolean(u.two_factor_enabled),
        two_factor_method: u.two_factor_method ?? null,
        status: u.deleted_at ? 'deleted' : u.is_active ? 'active' : 'inactive',
        is_active: u.is_active,
        is_suspended: Boolean(u.is_suspended),
        suspended_until: u.suspended_until ?? null,
        suspendedUntilDateTime: u.suspended_until ? formatDateTime(u.suspended_until) : '',
        isDeleted: Boolean(u.deleted_at),
        deleted_at: u.deleted_at ?? null,
        lastActive: formatDate(u.updated_at),
        lastActiveDateTime: formatDateTime(u.updated_at),
        joinDate: formatDate(u.created_at),
        created_at: u.created_at,
        is_current_user: isCurrentUser,
        is_online: isOnline,
        last_login_at: u.last_login_at ? new Date(u.last_login_at).toLocaleString() : 'Never',
        device_type: u.device_type || 'Unknown',
        address_line_1: u.address_line_1,
        address_line_2: u.address_line_2,
        village_id: u.village_id,
        village_name: u.village_name,
        post_office: u.post_office,
        taluka: u.taluka,
        district: u.district,
        city: u.city,
        state: u.state,
        lob_state_name: u.lob_state_name ?? '',
        lob_team_name: u.lob_team_name ?? '',
        pincode: u.pincode,
        date_of_birth: u.date_of_birth,
        gender: u.gender,
        blood_group: u.blood_group,
        designation: u.designation,
        emergency_contact_name: u.emergency_contact_name,
        emergency_contact_phone: u.emergency_contact_phone,
        avatar: u.avatar || null,
      };
    },

    roleBadgeClass(role) {
      const normalized = String(role ?? '').toLowerCase();
      if (normalized === 'super admin') return 'bg-danger';
      if (normalized === 'admin') return 'bg-dark';
      if (normalized === 'manager') return 'bg-warning text-dark';
      return 'bg-primary';
    },

    // ── Filtering helpers (trigger server reload) ────────────────────────────
    filterUsers() {
      this.currentPage = 1;

      this.loadUsers();
    },

    sortBy(field) {
      if (this.sortField === field) {
        this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
      } else {
        this.sortField = field;
        this.sortDirection = 'asc';
      }
      this.loadUsers();
    },

    // ── Pagination ────────────────────────────────────────────────────────────
    get paginatedUsers() {
      return this.users; // already a single page from the server
    },

    get filteredUsers() {
      return this.users; // alias for compatibility with template bindings
    },

    get selectedRows() {
      return this.users.filter((user) => this.selectedUsers.includes(String(user.id)));
    },

    get hasSelectedDeletedUsers() {
      return this.selectedRows.some((user) => user.isDeleted);
    },

    get hasSelectedActiveUsers() {
      return this.selectedRows.some((user) => !user.isDeleted);
    },

    get canBulkActivate() {
      return this.selectedRows.some((user) => !user.isDeleted && !user.is_active);
    },

    get canBulkDeactivate() {
      return this.selectedRows.some((user) => !user.isDeleted && user.is_active);
    },

    get visiblePages() {
      const delta = 2;
      const range = [];
      for (
        let i = Math.max(2, this.currentPage - delta);
        i <= Math.min(this.totalPages - 1, this.currentPage + delta);
        i++
      ) {
        range.push(i);
      }
      const result = [];
      if (this.currentPage - delta > 2) result.push(1, '...');
      else result.push(1);
      result.push(...range);
      if (this.currentPage + delta < this.totalPages - 1) result.push('...', this.totalPages);
      else if (this.totalPages > 1) result.push(this.totalPages);
      return result.filter(
        (v, i, a) => a.indexOf(v) === i && (typeof v === 'string' || v <= this.totalPages)
      );
    },

    goToPage(page) {
      if (page >= 1 && page <= this.totalPages) {
        this.currentPage = page;
        this.loadUsers();
      }
    },

    // ── Pagination display text ───────────────────────────────────────────────
    get pageFrom() {
      if (this.totalUsers === 0) return 0;
      return (this.currentPage - 1) * this.itemsPerPage + 1;
    },
    get pageTo() {
      return Math.min(this.currentPage * this.itemsPerPage, this.totalUsers);
    },

    // ── Selection management ──────────────────────────────────────────────────
    toggleAll(checked) {
      if (checked) {
        this.users.forEach((item) => {
          if (!this.selectedUsers.includes(String(item.id))) {
            this.selectedUsers.push(String(item.id));
          }
        });
      } else {
        const currentIds = this.users.map((item) => String(item.id));
        this.selectedUsers = this.selectedUsers.filter((id) => !currentIds.includes(id));
      }
    },

    toggleUser(userId) {
      if (this.selectedUsers.includes(userId)) {
        this.selectedUsers = this.selectedUsers.filter((id) => id !== userId);
      } else {
        this.selectedUsers = [...this.selectedUsers, userId];
      }
    },

    // ── CRUD Operations ───────────────────────────────────────────────────────
    editUser(user, isView = false) {
      if (user.isDeleted && !isView) {
        showToast('Restore this user before editing.', 'warning');
        return;
      }

      const formEl = document.querySelector('[x-data="userForm"]');
      const form = formEl ? Alpine.$data(formEl) : null;
      if (!form) return;
      form.loadActorSecurity();
      form.isViewMode = isView;
      form.editingUserId = user.id;
      form.villageSearchQuery = user.village_name ?? '';
      form.form.first_name = user.first_name ?? '';
      form.form.middle_name = user.middle_name ?? '';
      form.form.last_name = user.last_name ?? '';
      form.form.email = user.email;
      form.form.phone = user.phone ?? '';
      form.form.department_id = user.department_id ?? '';
      form.form.manager_id = user.manager_id ?? '';
      form.form.employment_type = user.employment_type ?? 'Full-time';
      form.form.employee_id = user.employee_id ?? '';
      form.clearPhotoPreview();
      form.form.photoFile = null;
      form.form.photo = user.photo ?? '';
      form.form.joining_date = user.joining_date ? String(user.joining_date).split('T')[0] : '';
      // Find the first role that is explicitly scoped to a team (LOB/State).
      // Prefer a role with pivot.team_id set over global (null) roles.
      const lobRole = (user.roles ?? []).find((r) => r.pivot && r.pivot.team_id != null);
      const primaryRole = lobRole || (user.roles && user.roles.length ? user.roles[0] : null);
      form.form.role = primaryRole ? primaryRole.name : 'User';
      form.form.team_id =
        lobRole && lobRole.pivot && lobRole.pivot.team_id != null
          ? String(lobRole.pivot.team_id)
          : '';
      form.form.office_id = user.office_id ?? '';
      form.originalOffice = form.form.office_id;
      form.currentOffice = user.office ?? null;
      form.loadOfficeOptions();
      form.form.permissions = (user.permissions ?? []).map((p) => p.name);
      form.originalRole = form.form.role;
      form.originalTeam = form.form.team_id;
      form.originalRoles = (user.roles ?? []).map(role => role.name);
      form.originalActive = user.is_active ?? true;
      form.twoFactorRequired = Boolean(user.two_factor_required);
      form.originalTwoFactorRequired = form.twoFactorRequired;
      form.twoFactorEnabled = Boolean(user.two_factor_enabled);
      form.twoFactorMethod = user.two_factor_method ?? null;
      form.form.is_active = user.is_active ?? true;
      form.form.address_line_1 = user.address_line_1 ?? '';
      form.form.address_line_2 = user.address_line_2 ?? '';
      form.form.village_id = user.village_id ?? '';
      form.form.village_name = user.village_name ?? '';
      form.form.post_office = user.post_office ?? '';
      form.form.taluka = user.taluka ?? '';
      form.form.district = user.district ?? '';
      form.form.city = user.city ?? '';
      form.form.state = user.state ?? '';
      form.form.pincode = user.pincode ?? '';
      form.form.date_of_birth = user.date_of_birth ? String(user.date_of_birth).split('T')[0] : '';
      form.form.gender = user.gender ?? '';
      form.form.blood_group = user.blood_group ?? '';
      form.form.designation = user.designation ?? '';
      form.form.emergency_contact_name = user.emergency_contact_name ?? '';
      form.form.emergency_contact_phone = user.emergency_contact_phone ?? '';
      form.form.password = '';
      form.form.password_confirmation = '';


      getModal('#userModal')?.show();
    },

    openCreateUser() {
      const formEl = document.querySelector('[x-data="userForm"]');
      const form = formEl ? Alpine.$data(formEl) : null;
      if (form) { form.resetForm(); form.loadActorSecurity(); form.loadOfficeOptions(); }
      getModal('#userModal')?.show();
    },

    async viewUser(user) {
      const formEl = document.querySelector('[x-data="userForm"]');
      const form = formEl ? Alpine.$data(formEl) : null;
      if (!form) return;

      form.isViewMode = true;
      form.editingUserId = user.id;

      try {
        const response = await apiFetch(`/api/users/${user.id}`);
        const fullUser = response.data ?? response;

        // Merge fullUser with mapped user to get all fields
        const completeUser = { ...user, ...fullUser };

        // Call editUser but flag as view mode
        this.editUser(completeUser, true);

        // Ensure the modal is shown
        getModal('#userModal')?.show();
      } catch (error) {
        showToast('Could not load user profile details.', 'danger');
        form.isViewMode = false;
      }
    },

    async toggleActive(user) {
      if (user.isDeleted) {
        showToast('Restore this user before changing account status.', 'warning');
        return;
      }

      try {
        const res = await apiFetch(`/api/users/${user.id}/toggle-active`, { method: 'PATCH' });
        const toastType = res.is_active ? 'success' : 'warning';
        showToast(res.message, toastType);
        await this.loadUsers();

        const profileEl = document.querySelector('[x-data="userProfile"]');
        const profile = profileEl ? Alpine.$data(profileEl) : null;
        if (profile?.user?.id === user.id) {
          const refreshed = this.users.find((u) => u.id === user.id);
          if (refreshed) profile.user = refreshed;
        }
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async liftSuspension(user) {
      if (user.isDeleted) {
        showToast('Restore this user before changing account status.', 'warning');
        return;
      }

      try {
        const res = await apiFetch(`/api/users/${user.id}/unsuspend`, { method: 'PATCH' });
        showToast(res.message || 'Suspension lifted.', 'success');
        await this.loadUsers();

        const profileEl = document.querySelector('[x-data="userProfile"]');
        const profile = profileEl ? Alpine.$data(profileEl) : null;
        if (profile?.user?.id === user.id) {
          const refreshed = this.users.find((u) => u.id === user.id);
          if (refreshed) profile.user = refreshed;
        }
      } catch (err) {
        showToast(err.message, 'danger');
      }
    },

    async deleteUser(user) {
      const confirmed = await confirmDelete({
        title: 'Temporarily delete user?',
        text: `Do you want to move ${user.name} to deleted users? You can restore this user later.`,
        confirmButtonText: 'Yes, delete user',
      });
      if (!confirmed) return;

      try {
        const res = await apiFetch(`/api/users/${user.id}`, { method: 'DELETE' });
        showToast(res.message || `${user.name} deleted successfully.`, 'success');
        await this.loadUsers();
      } catch (err) {
        showToast(`Failed to delete ${user.name}: ${err.message}`, 'danger');
      }
    },

    async restoreUser(user) {
      try {
        const res = await apiFetch(`/api/users/${user.id}/restore`, { method: 'PATCH' });
        showToast(res.message || `${user.name} restored successfully.`, 'success');
        await this.loadUsers();
      } catch (err) {
        showToast(`Failed to restore ${user.name}: ${err.message}`, 'danger');
      }
    },

    async forceDeleteUser(user) {
      const confirmed = await confirmDelete({
        title: 'Permanently delete user?',
        text: `This will permanently delete ${user.name}. This action cannot be undone.`,
        confirmButtonText: 'Yes, permanently delete',
      });
      if (!confirmed) return;

      try {
        const res = await apiFetch(`/api/users/${user.id}/force`, { method: 'DELETE' });
        showToast(res.message || `${user.name} permanently deleted successfully.`, 'success');
        await this.loadUsers();
      } catch (err) {
        showToast(`Failed to permanently delete ${user.name}: ${err.message}`, 'danger');
      }
    },

    impersonating: false,
    async impersonateUser(user) {
      if (this.impersonating) return;
      if (user.isDeleted) {
        showToast('Restore this user before impersonating.', 'warning');
        return;
      }

      this.impersonating = true;
      try {
        const confirmed = await confirmDelete({
          title: 'Impersonate User?',
          text: `Are you sure you want to log in as ${user.name}? All actions you take will be logged as them.`,
          confirmButtonText: 'Yes, impersonate',
        });
        if (!confirmed) return;

        try {
          const res = await apiFetch(`/api/security/impersonate/${user.id}`, { method: 'POST' });
          showToast(res.message, 'success');
          if (res.redirect) {
            window.location.href = res.redirect;
          }
        } catch (err) {
          showToast(`Failed to impersonate ${user.name}: ${err.message}`, 'danger');
        }
      } finally {
        this.impersonating = false;
      }
    },

    // ── Bulk Operations ───────────────────────────────────────────────────────
    bulkBusy: false,
    async bulkAction(action) {
      if (this.bulkBusy) return;
      if (this.selectedUsers.length === 0) {
        showToast('Please select users first.', 'warning');
        return;
      }
      if (action === 'delete') {
        const confirmed = await confirmDelete({
          title: 'Temporarily delete selected users?',
          text: `Do you want to move ${this.selectedUsers.length} selected user(s) to deleted users? You can restore them later.`,
          confirmButtonText: 'Yes, delete users',
        });
        if (!confirmed) return;
      }
      if (action === 'force-delete') {
        const confirmed = await confirmDelete({
          title: 'Permanently delete selected users?',
          text: `This will permanently delete ${this.selectedUsers.length} selected user(s). This action cannot be undone.`,
          confirmButtonText: 'Yes, permanently delete',
        });
        if (!confirmed) return;
      }

      this.bulkBusy = true;
      try {
        const res = await apiFetch('/api/users/bulk-action', {
          method: 'POST',
          body: JSON.stringify({ action, ids: this.selectedUsers }),
        });
        // Use 'warning' for deactivate, 'success' for everything else
        const toastType = res.status === 'deactivated' ? 'warning' : 'success';
        showToast(res.message, toastType);
        this.selectedUsers = [];
        await this.loadUsers();
      } catch (err) {
        showToast(`Bulk action failed: ${err.message}`, 'danger');
      } finally { this.bulkBusy = false; }
    },

    _queryParams(overrides = {}) {
      const params = new URLSearchParams({
        page: overrides.page ?? this.currentPage,
        per_page: overrides.per_page ?? this.itemsPerPage,
        sort_by: this.sortField,
        sort_dir: this.sortDirection,
      });
      if (this.searchQuery) params.set('search', this.searchQuery);
      if (this.statusFilter === 'active') params.set('is_active', '1');
      if (this.statusFilter === 'inactive') params.set('is_active', '0');
      if (this.statusFilter === 'deleted') params.set('deleted', 'only');
      if (this.roleFilter) params.set('role', this.roleFilter);
      if (this.teamFilter) params.set('team_id', this.teamFilter);
      if (this.securityFilter) params.set('two_factor', this.securityFilter);
        if (this.officeFilter) params.set('office_id', this.officeFilter);
      return params;
    },

    async fetchAllFilteredUsers() {
      // Freeze filters for the entire export even if the directory changes while fetching.
      const params = this._queryParams({ page: 1, per_page: 100 });
      const first = await apiFetch(`/api/users?${params}`);
      const mapped = (first.data ?? []).map((u) => this._mapUser(u));
      const lastPage = first.last_page ?? 1;
      for (let page = 2; page <= lastPage; page++) {
        params.set('page', page);
        const data = await apiFetch(`/api/users?${params}`);
        mapped.push(...(data.data ?? []).map((u) => this._mapUser(u)));
      }
      return mapped;
    },

    // ── Export ────────────────────────────────────────────────────────────────
    async exportUsers() {
      try {
        const users = await this.fetchAllFilteredUsers();
        const headers = [
          'ID',
          'First Name',
          'Middle Name',
          'Last Name',
          'Email',
          'Phone',
          'Employee ID',
          'Employment Type',
          'Designation',
          'Department',
          'Manager',
          'Role',
          'Status',
          'Date of Birth',
          'Gender',
          'Blood Group',
          'Emergency Contact Name',
          'Emergency Contact Phone',
          'Address Line 1',
          'Address Line 2',
          'Village Name',
          'Post Office',
          'Taluka',
          'District',
          'City',
          'State',
          'Pincode',
        ];
        const rows = users.map((u) => [
          u.id,
          u.first_name,
          u.middle_name,
          u.last_name,
          u.email,
          u.phone,
          u.employee_id,
          u.employment_type,
          u.designation,
          u.department,
          u.manager,
          u.roleLabel,
          u.status,
          u.date_of_birth,
          u.gender,
          u.blood_group,
          u.emergency_contact_name,
          u.emergency_contact_phone,
          u.address_line_1,
          u.address_line_2,
          u.village_name,
          u.post_office,
          u.taluka,
          u.district,
          u.city,
          u.state,
          u.pincode,
        ]);
        const csv = [headers, ...rows].map((r) => r.map(csvEscape).join(',')).join('\n');
        downloadBlob('users-export.csv', csv, 'text/csv;charset=utf-8;');
        showToast(`Exported ${users.length} user(s).`);
      } catch (err) {
        showToast('Export failed: ' + err.message, 'danger');
      }
    },

    sendBulkInvites() {
      if (this.selectedUsers.length === 0) {
        showToast('Please select users to send invites to.', 'warning');
        return;
      }
      const selected = this.users.filter((user) => this.selectedUsers.includes(String(user.id)));
      const emails = selected.map((user) => user.email).filter(Boolean);
      if (emails.length === 0) {
        showToast('Selected users do not have email addresses.', 'warning');
        return;
      }
      const subject = encodeURIComponent('Invitation to Metis Admin');
      const body = encodeURIComponent('Hi,\n\nYou are invited to access Metis Admin.\n\nThanks.');
      window.location.href = `mailto:${emails.join(',')}?subject=${subject}&body=${body}`;
      showToast(`Prepared invite email for ${emails.length} user(s).`);
      this.selectedUsers = [];
    },

    async generateReport() {
      try {
        const users = await this.fetchAllFilteredUsers();
        const report = {
          generatedAt: new Date().toISOString(),
          filters: {
            search: this.searchQuery,
            status: this.statusFilter || 'all',
            role: this.roleFilter || 'all',
            team: this.teamFilter || 'all',
            two_factor: this.securityFilter || 'all',
          },
          totalUsers: users.length,
          stats: this.stats,
          users,
        };
        downloadBlob('user-report.json', JSON.stringify(report, null, 2), 'application/json');
        showToast(`Generated report for ${users.length} user(s).`);
      } catch (err) {
        showToast('Report failed: ' + err.message, 'danger');
      }
    },

    // Summary values come from the complete server-side directory scope.
    get stats() {
      if (!this.summary) return {};
      const liveUsers = this.summary.active + this.summary.inactive;
      return {
        ...this.summary,
        activePercentage: liveUsers > 0 ? Math.round((this.summary.active / liveUsers) * 100) : 0,
      };
    },

    get summaryCards() {
      return [
        { key: 'total', label: 'Total users', icon: 'bi-people-fill', color: 'primary', detail: 'Includes deleted users' },
        { key: 'active', label: 'Active users', icon: 'bi-person-check-fill', color: 'success', detail: 'Enabled accounts · excludes deleted' },
        { key: 'inactive', label: 'Inactive users', icon: 'bi-person-dash-fill', color: 'secondary', detail: 'Disabled accounts · excludes deleted' },
        { key: 'deleted', label: 'Deleted users', icon: 'bi-trash3', color: 'danger', detail: 'Soft-deleted accounts' },
        { key: 'online', label: 'Online users', icon: 'bi-wifi', color: 'success', detail: 'Session or token activity within 15 min' },
        { key: 'offline', label: 'Offline users', icon: 'bi-wifi-off', color: 'secondary', detail: 'No recent session or token activity' },
        { key: 'suspended', label: 'Suspended users', icon: 'bi-lock-fill', color: 'warning', detail: 'Temporary suspension · excludes deleted' },
        { key: 'newThisMonth', label: 'New this month', icon: 'bi-person-plus-fill', color: 'info', detail: 'Created this month · excludes deleted' },
      ];
    },

    formatSummaryCount(key) {
      const value = this.stats[key];
      return value == null ? '—' : Number(value).toLocaleString();
    },

    get departmentStats() {
      const counts = this.users.reduce((acc, u) => {
        const dept = u.department || 'Unknown';
        acc[dept] = (acc[dept] || 0) + 1;
        return acc;
      }, {});
      const colors = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'];
      return Object.entries(counts).map(([name, count], i) => ({
        name,
        count,
        percentage: this.users.length > 0 ? Math.round((count / this.users.length) * 100) : 0,
        color: colors[i % colors.length],
      }));
    },

    async fetchRealActivities() {
      if (this._activityLoading) return;
      this._activityLoading = true;
      try {
        const res = await apiFetch('/api/activities/recent');
        if (res && res.activities) {
          this.realActivities = res.activities;
        }
      } catch (err) {
        console.error('Failed to fetch activities', err);
      } finally {
        this._activityLoading = false;
      }
    },

    get recentActivities() {
      if (!this.realActivities) return [];
      return this.realActivities.slice(0, 10).map((a, i) => ({
        id: a.id || i,
        user: a.causer_name || 'System',
        action: `${a.description} a ${a.subject_type}`,
        time: a.time_ago || '',
        type: 'info',
        icon: 'info-circle',
        details: 'Activity logged',
      }));
    },

    get systemAlerts() {
      const alerts = [];
      if (this.totalUsers === 0) {
        alerts.push({
          id: 2,
          title: 'No Users',
          message: 'No users found in the system. Add your first user.',
          type: 'info',
          time: 'Just now',
        });
      }
      return alerts;
    },

    // ── Charts ────────────────────────────────────────────────────────────────
    initCharts() {
      this._initGrowthChart();
      this._initRoleChart();
    },

    setGrowthPeriod(days) {
      this.growthPeriod = Number(days);
      this.$nextTick(() => {
        if (this.charts.userGrowth) {
          this.charts.userGrowth.destroy();
          delete this.charts.userGrowth;
        }
        document.querySelector('#userGrowthChart')?.removeAttribute('data-chart-initialized');
        this._initGrowthChart();
      });
    },

    _initGrowthChart() {
      const el = document.querySelector('#userGrowthChart');
      if (!el || el.offsetParent === null || el.hasAttribute('data-chart-initialized')) return;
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
        dayCounts[period - 1 - i] = this.users.filter((u) => {
          const j = new Date(u.created_at || new Date());
          return j.toDateString() === d.toDateString();
        }).length;
      }

      this.charts.userGrowth = new ApexCharts(el, {
        series: [{ name: 'New Users', data: dayCounts }],
        chart: {
          type: 'bar',
          height: 250,
          width: '100%',
          toolbar: { show: false },
          zoom: { enabled: false },
        },
        colors: ['#6366f1'],
        plotOptions: { bar: { borderRadius: 4, columnWidth: '50%' } },
        xaxis: {
          categories: dayLabels,
          axisBorder: { show: false },
          axisTicks: { show: false },
          labels: { style: { fontSize: '12px', colors: '#64748b' } },
        },
        yaxis: { show: false },
        grid: { show: false },
        dataLabels: { enabled: false },
        tooltip: {
          theme:
            document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light',
        },
      });
      this.charts.userGrowth.render();
    },

    _initRoleChart() {
      const el = document.querySelector('#roleDistributionChart');
      if (!el || el.offsetParent === null || el.hasAttribute('data-chart-initialized')) return;
      el.setAttribute('data-chart-initialized', 'true');

      const roleCounts = this.users.reduce((acc, u) => {
        acc[u.roleLabel] = (acc[u.roleLabel] || 0) + 1;
        return acc;
      }, {});

      if (Object.keys(roleCounts).length === 0) return;

      this.charts.roleDistribution = new ApexCharts(el, {
        series: Object.values(roleCounts),
        chart: { type: 'donut', height: 140 },
        labels: Object.keys(roleCounts),
        colors: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
        legend: { show: false },
        plotOptions: { pie: { donut: { size: '70%' } } },
        dataLabels: { enabled: false },
        tooltip: {
          theme:
            document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light',
        },
      });
      this.charts.roleDistribution.render();
    },
  }));

  // ─── userForm ───────────────────────────────────────────────────────────────
  Alpine.data('userForm', () => ({
    photoUrl(user) { return window.ProfileImages.userPhotoUrl(user); },
    handlePhotoError(event, user) { window.ProfileImages.handlePhotoError(event, user); },
    form: {
      first_name: '',
      middle_name: '',
      last_name: '',
      email: '',
      phone: '',
      department_id: '',
      manager_id: '',
      employment_type: 'Full-time',
      employee_id: '',
      photo: '',
      photoFile: null,
      joining_date: '',
      role: '',
      is_active: true,
      address_line_1: '',
      address_line_2: '',
      village_id: '',
      village_name: '',
      post_office: '',
      taluka: '',
      district: '',
      city: '',
      state: '',
      pincode: '',
      date_of_birth: '',
      gender: 'Male',
      blood_group: '',
      designation: '',
      emergency_contact_name: '',
      emergency_contact_phone: '',
      password: '',
      password_confirmation: '',
      permissions: [],
      team_id: '',
    },
    offices: [], officesLoading: false, officesError: '', originalOffice: '', currentOffice: null,
    async loadOfficeOptions() {
      const id = this._officeRequestId = (this._officeRequestId || 0) + 1;
      this.offices = []; this.officesError = '';
      if (!this.canSyncRoles || !this.form.team_id) { this.officesLoading = false; return; }
      this.officesLoading = true;
      try {
        let page = 1, lastPage = 1, offices = [];
        do {
          const data = await apiFetch('/api/offices?' + new URLSearchParams({team_id: this.form.team_id, per_page: 1000, page}));
          if (id !== this._officeRequestId) return;
          offices.push(...data.data); lastPage = data.last_page || 1; page++;
        } while (page <= lastPage);
        this.offices = offices;
      } catch { if (id === this._officeRequestId) this.officesError = 'Could not load offices. Retry before changing the office assignment.'; }
      finally { if (id === this._officeRequestId) this.officesLoading = false; }
    },
    originalRole: '',
    originalTeam: '',
    originalRoles: [],
    originalActive: true,
    twoFactorRequired: false,
    originalTwoFactorRequired: false,
    securityCurrentPassword: '', securityCode: '', securityProofBusy: false,
    actorTwoFactorEnabled: false, actorTwoFactorMethod: null, actorEmailAvailable: false,
    securityStatusLoaded: false, securityStatusLoading: false, securityStatusError: '',
    get enrollmentStatusLabel() {
      if (this.twoFactorEnabled) return this.twoFactorMethod === 'email' ? 'Enabled · Email OTP' : 'Enabled · Authenticator app';
      return this.twoFactorRequired ? 'Setup required at next login' : 'Not enrolled';
    },
    get adminCodeHelp() {
      if (!this.securityStatusLoaded) return 'Refresh security status before changing the requirement.';
      if (!this.actorTwoFactorEnabled) return 'Your account does not use two-step login. Only your administrator password is needed.';
      return this.actorTwoFactorMethod === 'email'
        ? 'Request a code sent to your own verified email, or use an unused recovery code.'
        : 'Enter the current code from your own authenticator app, or an unused recovery code.';
    },
    get canManageSecurity() { return document.getElementById('userModal')?.dataset.canManageSecurity === '1'; },
    get securityRequirementChanged() { return this.canManageSecurity && this.twoFactorRequired !== this.originalTwoFactorRequired; },
    twoFactorEnabled: false,
    twoFactorMethod: null,
    get canSyncRoles() { return document.getElementById('userModal')?.dataset.canSyncRoles === '1'; },
    get canActivate() { return document.getElementById('userModal')?.dataset.canActivate === '1'; },
    availablePermissions: [],
    departments: [],
    managers: [],
    designations: [],
    employmentTypes: [],

    get groupedAvailablePermissions() {
      return groupPermissions(this.availablePermissions);
    },

    villageSearchQuery: '',
    villageResults: [],
    editingUserId: null,
    saving: false,
    roles: [],
    rolesLoading: false,
    rolesError: '',
    isViewMode: false,

    async searchVillages() {
      const requestId = this._villageRequestId = (this._villageRequestId || 0) + 1;
      this.villageResults = [];
      if (!this.villageSearchQuery || this.villageSearchQuery.length < 3) {
        this.villageResults = [];
        return;
      }
      try {
        const res = await fetch(
          `/api/villages/search?q=${encodeURIComponent(this.villageSearchQuery)}`,
          {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          }
        );
        if (!res.ok) throw new Error('Village search failed');
        const data = await res.json();
        if (requestId === this._villageRequestId) this.villageResults = data.data || [];
      } catch (e) {
        console.error('Village search failed:', e);
      }
    },

    selectVillage(v) {
      this._villageRequestId = (this._villageRequestId || 0) + 1;
      this.form.village_id = v.id;
      this.form.village_name = v.village_name || v.name || '';
      this.form.post_office = v.post_so_name || v.post_office || '';
      this.form.taluka = v.taluka_name || v.taluka || '';
      this.form.district = v.district_name || v.district || '';
      this.form.city = v.district_name || v.district || v.city || '';
      this.form.state = v.state_name || v.state || '';
      this.form.pincode = v.pincode || '';

      this.villageSearchQuery = '';
      this.villageResults = [];
    },

    async init() {
      this.resetForm();
      this.loadActorSecurity();
      await this.loadRoles();

      // Reset form when modal is hidden
      document.getElementById('userModal')?.addEventListener('hidden.bs.modal', () => {
        this.resetForm();
      });

      this.loadHrData();
    },

    async loadActorSecurity() {
      if (this.securityStatusLoading) return;
      this.securityStatusLoading = true;
      this.securityStatusLoaded = false;
      this.securityStatusError = '';
      try {
        const data = await apiFetch('/api/security/two-factor');
        this.actorTwoFactorEnabled = Boolean(data.enabled);
        this.actorTwoFactorMethod = data.method;
        this.actorEmailAvailable = Boolean(data.email_available);
        this.securityStatusLoaded = true;
      } catch {
        this.actorTwoFactorEnabled = true; this.actorTwoFactorMethod = null;
        this.actorEmailAvailable = false;
        this.securityStatusError = 'Could not load security status. Retry to check shared email delivery and your verification method.';
      } finally { this.securityStatusLoading = false; }
    },

    async sendSecurityPolicyCode() {
      if (this.securityProofBusy || !this.securityCurrentPassword || !this.securityStatusLoaded || this.actorTwoFactorMethod !== 'email' || !this.actorEmailAvailable) return;
      this.securityProofBusy = true;
      try {
        const data = await apiFetch('/api/security/two-factor/email', {method: 'POST', body: JSON.stringify({action: 'user_security', current_password: this.securityCurrentPassword})});
        showToast(data.message || 'Verification email sent.', 'success');
      } catch (error) { showToast(error.message, 'danger'); }
      finally { this.securityCurrentPassword = ''; this.securityCode = ''; this.securityProofBusy = false; }
    },

    async loadHrData() {
      try {
        const dData = await apiFetch('/api/departments?per_page=1000');
        this.departments = dData.data ?? dData;
      } catch (e) {
        this.departments = [];
      }
      try {
        const data = await apiFetch('/api/users/options');
        this.managers = data.data ?? [];
      } catch (e) {
        this.managers = [];
      }
      try {
        const desData = await apiFetch('/api/hr-settings/designations');
        this.designations = desData.data ?? desData;
      } catch (e) {
        this.designations = [];
      }
      try {
        const empData = await apiFetch('/api/hr-settings/employment_types');
        this.employmentTypes = (empData.data ?? empData).filter(type => ['Full-time', 'Part-time', 'Contract', 'Intern'].includes(type.name));
      } catch (e) {
        this.employmentTypes = [];
      }
    },

    async loadRoles() {
      this.rolesLoading = true;
      this.rolesError = '';
      try {
        const data = await apiFetch(`/api/roles/options?_t=${Date.now()}`);
        this.roles = data.data ?? data;
      } catch (err) {
        try {
          const data = await apiFetch(
            '/api/roles?per_page=100&deleted=without&sort_by=name&sort_dir=asc'
          );
          this.roles = data.data ?? data;
        } catch (fallbackErr) {
          this.roles = [];
          this.rolesError = fallbackErr.message || err.message;
        }
      } finally {
        this.rolesLoading = false;
      }

      try {
        const pData = await apiFetch(`/api/permissions/options?_t=${Date.now()}`);
        this.availablePermissions = pData.data ?? pData;
      } catch (err) {
        this.availablePermissions = [];
      }
    },

    photoPreviewUrl: null,

    clearPhotoPreview() {
      if (this.photoPreviewUrl) URL.revokeObjectURL(this.photoPreviewUrl);
      this.photoPreviewUrl = null;
    },

    destroy() { this.clearPhotoPreview(); },

    resetForm() {
      this.clearPhotoPreview();
      this._villageRequestId = (this._villageRequestId || 0) + 1;
      const defaultTeam = document.getElementById('userModal')?.dataset.defaultTeam || '';
      this.form = {
        first_name: '',
        middle_name: '',
        last_name: '',
        email: '',
        phone: '',
        department_id: '',
        manager_id: '',
        employment_type: 'Full-time',
        employee_id: '',
        photoFile: null,
        joining_date: new Date().toISOString().split('T')[0],
        role: '',
        permissions: [],
        photo: '',
        is_active: true,
        address_line_1: '',
        address_line_2: '',
        village_id: '',
        village_name: '',
        post_office: '',
        taluka: '',
        district: '',
        city: '',
        state: '',
        pincode: '',
        date_of_birth: '',
        gender: 'Male',
        blood_group: '',
        designation: '',
        emergency_contact_name: '',
        emergency_contact_phone: '',
        password: '',
        password_confirmation: '',
        team_id: defaultTeam,
      };
      this.villageSearchQuery = '';
      this.villageResults = [];
      this.editingUserId = null;
      this.originalRole = ''; this.originalTeam = ''; this.originalRoles = []; this.originalActive = true;
      this._officeRequestId = (this._officeRequestId || 0) + 1;
      this.offices = []; this.officesLoading = false; this.officesError = ''; this.originalOffice = ''; this.currentOffice = null;
      this.form.office_id = '';
      this.twoFactorEnabled = false; this.twoFactorMethod = null;
      this.twoFactorRequired = false; this.originalTwoFactorRequired = false;
      this.securityCurrentPassword = ''; this.securityCode = '';
      this.saving = false;
      this.isViewMode = false;
    },

    handlePhotoUpload(event) {
      const file = event?.target?.files?.[0];
      if (!file) return;

      if (file.size > 2 * 1024 * 1024) {
        showToast('The selected image exceeds the maximum size limit of 2MB.', 'warning');
        event.target.value = '';
        return;
      }

      if (file.type && !file.type.startsWith('image/')) {
        showToast('Please select an image file.', 'warning');
        event.target.value = '';
        return;
      }
      this.clearPhotoPreview();
      this.photoPreviewUrl = URL.createObjectURL(file);
      this.form.photo = this.photoPreviewUrl;
      this.form.photoFile = file;
    },

    async saveUser() {
      if (this.saving || this.securityProofBusy) return;
      if (this.securityRequirementChanged && !this.securityStatusLoaded) {
        showToast('Refresh security status before changing the two-step login requirement.', 'warning');
        return;
      }
      if (!this.form.first_name || !this.form.email) {
        showToast('First name and email are required.', 'warning');
        return;
      }
      if (!this.editingUserId && this.canSyncRoles && !this.form.role) {
        showToast('Please select a role for the new user.', 'warning');
        document.querySelector('#userModal select[x-model="form.role"]')?.focus();
        return;
      }
      if (!this.editingUserId && !this.form.password) {
        showToast('Password is required when creating a user.', 'warning');
        return;
      }

      this.saving = true;
      try {
        const name = buildFullName(
          this.form.first_name,
          this.form.middle_name,
          this.form.last_name
        );

        let formattedPhone = null;
        if (this.form.phone) {
          formattedPhone = String(this.form.phone).replace(/\D/g, '');
          if (formattedPhone.length !== 10) {
            showToast('Phone number must be exactly 10 digits.', 'warning');
            this.saving = false;
            return;
          }
        }

        const formData = new FormData();
        formData.append('name', name);
        formData.append('first_name', this.form.first_name);
        formData.append('middle_name', this.form.middle_name ?? '');
        formData.append('last_name', this.form.last_name ?? '');
        formData.append('email', this.form.email);
        formData.append('phone', formattedPhone ?? '');
        formData.append('department_id', this.form.department_id ?? '');
        formData.append('manager_id', this.form.manager_id ?? '');
        formData.append('employment_type', this.form.employment_type ?? '');
        formData.append('employee_id', this.form.employee_id ?? '');
        formData.append('joining_date', this.form.joining_date ?? '');
        if (!this.editingUserId || (this.canActivate && this.form.is_active !== this.originalActive)) {
          formData.append('is_active', this.form.is_active ? '1' : '0');
        }
        if (this.canSyncRoles && String(this.form.office_id || '') !== String(this.originalOffice || '')) {
          formData.append('office_id', this.form.office_id || '');
        }
        const assignmentChanged = !this.editingUserId || this.form.role !== this.originalRole || String(this.form.team_id) !== String(this.originalTeam);
        if (this.canSyncRoles && assignmentChanged && this.form.role) {
          const roles = this.editingUserId
            ? this.originalRoles.map(role => role === this.originalRole ? this.form.role : role)
            : [];
          if (!roles.includes(this.form.role)) roles.push(this.form.role);
          [...new Set(roles)].forEach(role => formData.append('roles[]', role));
          formData.append('team_id', this.form.team_id || '');
        }
        if (this.securityRequirementChanged) {
          formData.append('two_factor_required', this.twoFactorRequired ? '1' : '0');
          formData.append('security_current_password', this.securityCurrentPassword);
          formData.append('security_code', this.securityCode);
        }
        // Direct permissions are managed separately; profile edits must not replace them.

        const addressFields = [
          'address_line_1',
          'address_line_2',
          'village_id',
          'village_name',
          'post_office',
          'taluka',
          'district',
          'city',
          'state',
          'pincode',
        ];
        for (const field of addressFields) {
          formData.append(field, this.form[field] ?? '');
        }

        const advancedFields = [
          'date_of_birth',
          'gender',
          'blood_group',
          'designation',
          'emergency_contact_name',
          'emergency_contact_phone',
        ];
        for (const field of advancedFields) {
          formData.append(field, this.form[field] ?? '');
        }

        if (this.form.password) {
          formData.append('password', this.form.password);
          formData.append('password_confirmation', this.form.password_confirmation);
        }

        if (this.form.photoFile) {
          formData.append('photo_file', this.form.photoFile);
        }

        if (this.editingUserId) {
          formData.append('_method', 'PUT');
          const res = await apiFetch(`/api/users/${this.editingUserId}`, {
            method: 'POST', // Laravel uses POST + _method=PUT for FormData
            body: formData,
          });
          window.ProfileImages.updateUserPhoto(res.data);
          showToast(res.message || 'User updated successfully.', 'success');
          if (res.reauthentication_required) { window.location.href = '/admin/login'; return; }
        } else {
          const res = await apiFetch('/api/users', {
            method: 'POST',
            body: formData,
          });
          showToast(res.message || 'User created successfully.', 'success');
        }

        // Close modal
        getModal('#userModal')?.hide();

        // Reload table
        const tableEl = document.querySelector('[x-data="userTable"]');
        const table = tableEl ? Alpine.$data(tableEl) : null;
        if (table) await table.loadUsers();
      } catch (err) {
        showToast(
          `${this.editingUserId ? 'Failed to update user' : 'Failed to create user'}: ${err.message}`,
          'danger'
        );
      } finally {
        this.securityCurrentPassword = ''; this.securityCode = '';
        this.saving = false;
      }
    },
  }));

  // ─── importForm ─────────────────────────────────────────────────────────────
  Alpine.data('importForm', () => ({
    file: null,
    importing: false,
    result: null,
    parsedHeaders: [],
    parsedRows: [],
    previewRows: [],
    headers: ['First Name', 'Middle Name', 'Last Name', 'Email', 'Phone', 'password'],

    init() {
      // Reset form when modal is hidden
      document.getElementById('importModal')?.addEventListener('hidden.bs.modal', () => {
        this.reset();
      });
    },

    reset() {
      this.file = null;
      const fileInput = document.getElementById('importFileInput');
      if (fileInput) fileInput.value = '';
      this.result = null;
      this.parsedHeaders = [];
      this.parsedRows = [];
      this.previewRows = [];
    },

    downloadTemplate() {
      const csv = this.headers.map(csvEscape).join(',');
      downloadBlob(`users-import-template.csv`, csv, 'text/csv;charset=utf-8;');
      showToast(`Downloaded template.`);
    },

    async handleFile(event) {
      this.file = event.target.files[0] ?? null;
      this.result = null;
      this.parsedHeaders = [];
      this.parsedRows = [];
      this.previewRows = [];

      if (!this.file) return;

      const file = this.file;
      try {
        const text = await file.text();
        if (this.file !== file) return;
        const rows = parseCsv(text.replace(/^\uFEFF/, ''));
        if (rows.length < 2) throw new Error('CSV file is empty or has no data rows.');
        this.parsedHeaders = rows[0];
        this.parsedRows = rows.slice(1);
        this.previewRows = this.parsedRows.slice(0, 3);
      } catch (error) {
        if (this.file === file) showToast(error.message || 'Unable to read CSV file.', 'warning');
      }
    },

    async importUsers() {
      if (this.importing) return;
      if (!this.file || this.parsedRows.length === 0) {
        showToast('Please select a valid CSV file with data.', 'warning');
        return;
      }
      this.importing = true;
      this.result = null;

      let created = 0;
      let errors = [];

      // We need to resolve departments and managers to IDs
      const formCompEl = document.querySelector('[x-data="userForm"]');
      const formComp = formCompEl ? Alpine.$data(formCompEl) : null;
      const deps = formComp ? formComp.departments : [];
      const mgrs = formComp ? formComp.managers : [];

      for (let i = 0; i < this.parsedRows.length; i++) {
        const row = this.parsedRows[i];

        let [firstName, middleName, lastName, email, phone, password] = row;

        if (!firstName || !email || !password) {
          errors.push(`Row ${i + 2}: first name, email and an individual password are required`);
          continue;
        }

        const name = buildFullName(firstName, middleName, lastName);

        try {
          await apiFetch('/api/users', {
            method: 'POST',
            body: JSON.stringify({
              name,
              first_name: firstName,
              middle_name: middleName || null,
              last_name: lastName || null,
              email,
              phone: phone || null,
              password,
              password_confirmation: password,
              is_active: true,
              roles: ['User'],
            }),
          });
          created++;
        } catch (err) {
          errors.push(`Row ${i + 2} (${email}): ${err.message}`);
        }
      }

      this.result = { created, errors };
      this.importing = false;

      if (created > 0) {
        showToast(`Imported ${created} user(s) successfully.`);
        const tableEl = document.querySelector('[x-data="userTable"]');
        const table = tableEl ? Alpine.$data(tableEl) : null;
        if (table) await table.loadUsers();
      }
      if (errors.length > 0) {
        showToast(`${errors.length} row(s) failed. See import result.`, 'warning');
      }
    },
  }));

});
