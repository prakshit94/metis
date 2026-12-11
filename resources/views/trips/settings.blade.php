@extends('layouts.app')
@section('title', request('kind') === 'vehicle' ? 'Vehicle Types' : 'Trip Purposes')
@section('page', 'trips')
@section('content')
<div id="trip-settings" class="user-admin-page">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4 pb-3 border-bottom">
        <div><h1 id="option-heading" class="h3 mb-0">{{ request('kind') === 'vehicle' ? 'Vehicle Types' : 'Trip Purposes' }}</h1><p class="text-muted mb-0">Manage trip catalog entries and their availability.</p></div>
        <div class="d-flex flex-wrap align-items-center gap-2"><a href="{{ route('trips.index') }}" class="btn btn-outline-secondary">Back to trips</a><button id="option-import" class="btn btn-outline-secondary">Import CSV</button><button id="option-export" class="btn btn-outline-secondary">Export</button><button id="option-new" class="btn btn-primary">Add entry</button></div>
    </div>
    <div id="option-message" class="alert d-none" role="status"></div>
    <section class="mb-4" aria-label="Catalog overview"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Overview</h2><button id="option-refresh" class="btn btn-sm btn-outline-secondary">Refresh</button></div><div class="row g-3">
        @foreach(['total'=>'Total','active'=>'Active','inactive'=>'Inactive','deleted'=>'Deleted'] as $key=>$label)
        <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body"><h3 class="small fw-semibold text-body-secondary mb-2">{{ $label }}</h3><strong id="option-count-{{ $key }}" class="h3 mb-0">…</strong></div></div></div>
        @endforeach
    </div><p class="small text-body-secondary mt-2 mb-0">Counts match search and date filters across all statuses. Active + inactive + deleted = total.</p></section>
    <div class="card"><div class="card-header">
        <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center mb-3"><div class="btn-group" role="group" aria-label="Trip catalog"><button id="option-purpose" class="btn btn-primary">Trip purposes</button><button id="option-vehicle" class="btn btn-outline-primary">Vehicle types</button></div><h2 id="option-table-heading" class="h6 mb-0">Catalog directory</h2></div>
        <form id="option-filters" class="d-flex flex-wrap gap-2 align-items-end">
            <label class="small" style="flex:1 1 200px">Search<input id="option-search" type="search" placeholder="Search name or description…" class="form-control form-control-sm rounded-pill"></label>
            <label class="small">Status<select id="option-status" class="form-select form-select-sm rounded-pill"><option value="">Active &amp; inactive</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="deleted">Deleted</option></select></label>
            <label class="small">Created date<select id="option-date" class="form-select form-select-sm rounded-pill"><option value="all">All dates</option><option value="today">Today</option><option value="yesterday">Yesterday</option><option value="week">This week</option><option value="month">This month</option><option value="custom">Custom</option></select></label>
            <label id="option-from-label" class="small d-none">From<input id="option-from" type="date" class="form-control form-control-sm" disabled></label><label id="option-to-label" class="small d-none">To<input id="option-to" type="date" class="form-control form-control-sm" disabled></label>
            <label class="small">Page size<select id="option-size" class="form-select form-select-sm rounded-pill">@foreach([10,15,20,25,50] as $size)<option value="{{ $size }}">{{ $size }} / page</option>@endforeach</select></label>
            <button class="btn btn-sm btn-outline-primary">Apply</button><button id="option-reset" type="button" class="btn btn-sm btn-outline-secondary">Reset</button>
        </form>
    </div>
    <div id="option-scope" class="px-3 py-2 border-bottom small text-body-secondary" aria-live="polite"></div>
    <div id="option-bulk" class="p-3 bg-primary bg-opacity-10 border-bottom d-none"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><strong id="option-selected-count" class="text-primary"></strong><div class="d-flex flex-wrap gap-2"><button data-bulk="activate" class="btn btn-sm btn-success">Activate</button><button data-bulk="deactivate" class="btn btn-sm btn-warning">Deactivate</button><button data-bulk="delete" class="btn btn-sm btn-danger">Delete</button><button data-bulk="restore" class="btn btn-sm btn-success">Restore</button>@can('trips-permanent-delete')<button data-bulk="force-delete" class="btn btn-sm btn-danger">Permanent delete</button>@endcan<button id="option-clear-selection" class="btn btn-sm btn-outline-secondary">Clear selection</button></div></div></div>
    <p class="small text-body-secondary px-3 py-2 mb-0 border-bottom">Select rows for bulk actions. Scroll horizontally to view all details and actions.</p>
    <div class="table-responsive directory-table-region" role="region" aria-label="Trip catalog directory" tabindex="0" style="min-height:320px"><table class="table table-hover align-middle mb-0"><thead class="table-active"><tr><th class="ps-3"><input id="option-select-all" type="checkbox" class="form-check-input" aria-label="Select all entries on this page"></th><th aria-sort="ascending"><button type="button" class="option-sort" data-sort="name">Name <span></span></button></th><th>Description</th><th><button type="button" class="option-sort" data-sort="sort_order">Sort order <span></span></button></th><th><button type="button" class="option-sort" data-sort="is_active">Status <span></span></button></th><th><button type="button" class="option-sort" data-sort="created_at">Created <span></span></button></th><th><button type="button" class="option-sort" data-sort="updated_at">Updated <span></span></button></th><th class="text-end pe-3">Actions</th></tr></thead><tbody id="option-list"></tbody></table></div>
    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center p-3"><div id="option-pagination-info" class="text-muted small"></div><nav aria-label="Catalog pagination"><ul id="option-pages" class="pagination pagination-sm flex-wrap mb-0"></ul></nav></div></div>
    <dialog id="option-dialog" aria-labelledby="option-title" class="trip-catalog-dialog"><form id="option-form"><h2 id="option-title" class="h5"></h2><div id="option-error" role="alert" class="small text-danger mb-2"></div><label class="w-100 mb-3">Name<input name="name" required maxlength="100" class="form-control"></label><label class="w-100 mb-3">Description<textarea name="description" maxlength="255" rows="3" class="form-control"></textarea></label><label class="w-100 mb-3">Sort order<input name="sort_order" type="number" min="0" max="9999" value="0" required class="form-control"></label><label class="form-check mb-3"><input name="is_active" type="checkbox" checked class="form-check-input">Active</label><div id="option-record-meta" class="small text-body-secondary mb-3"></div><div class="d-flex justify-content-end gap-2"><button type="button" id="option-cancel" class="btn btn-outline-secondary">Close</button><button id="option-save" class="btn btn-primary">Save</button></div></form></dialog>
    <dialog id="option-confirm-dialog" aria-labelledby="option-confirm-title" class="trip-catalog-dialog"><form id="option-confirm-form"><h2 id="option-confirm-title" class="h5"></h2><p id="option-confirm-copy"></p><div id="option-confirm-error" class="small text-danger mb-3" role="alert"></div><div class="d-flex justify-content-end gap-2"><button id="option-confirm-cancel" type="button" class="btn btn-outline-secondary">Cancel</button><button id="option-confirm-save" class="btn btn-primary">Confirm</button></div></form></dialog>
    <dialog id="option-import-dialog" aria-labelledby="option-import-title" class="trip-catalog-dialog"><form id="option-import-form"><h2 id="option-import-title" class="h5">Import catalog CSV</h2><p class="small text-body-secondary">Create up to 500 entries. Names must be new, including deleted entries. The whole import is validated before it is saved.</p><button type="button" id="option-template" class="btn btn-sm btn-outline-secondary mb-3">Download CSV template</button><label class="w-100 mb-3">CSV file<input id="option-import-file" type="file" accept=".csv,text/csv" required class="form-control"></label><div id="option-import-preview" class="small text-body-secondary mb-3"></div><div id="option-import-error" class="small text-danger mb-3" role="alert"></div><div class="d-flex justify-content-end gap-2"><button id="option-import-cancel" type="button" class="btn btn-outline-secondary">Cancel</button><button id="option-import-save" class="btn btn-primary">Process import</button></div></form></dialog>
</div>
<style>
.trip-catalog-dialog{width:min(580px,calc(100vw - 32px));max-height:calc(100vh - 32px);overflow:auto;border:1px solid var(--bs-border-color);border-radius:14px;padding:24px;background:var(--bs-body-bg);color:var(--bs-body-color)}.trip-catalog-dialog::backdrop{background:#0f172a80}#trip-settings td{overflow-wrap:anywhere;max-width:320px}#trip-settings th{white-space:nowrap}#trip-settings .option-sort{border:0;background:none;color:inherit;font:inherit;font-weight:inherit;padding:0;text-align:left}.trip-catalog-menu{position:fixed;z-index:1080;min-width:200px;max-width:calc(100vw - 16px);overflow:auto}.trip-catalog-menu .dropdown-item{white-space:normal}#trip-settings .form-check-input{cursor:pointer}
</style>
@endsection
@push('scripts')
<script>
(() => {
  const base = @json(url('/admin/trip-data/options'));
  const timezone = @json(config('app.timezone'));
  const canPermanentlyDelete = @json(auth()->user()->can('trips-permanent-delete'));
  const el = (id) => document.getElementById(id);
  let kind = @json(request('kind') === 'vehicle' ? 'vehicle' : 'purpose');
  let rows = [],
    page = 1,
    size = 10,
    sort = "name",
    direction = 1,
    selected = new Set(),
    editing = null,
    mode = "create",
    sequence = 0,
    busy = false,
    confirmTarget = null,
    menu = null,
    menuTrigger = null,
    searchTimer = null;
  const collator = new Intl.Collator(undefined, {
    numeric: true,
    sensitivity: "base",
  });
  const node = (tag, text = "", classes = "") => {
    const n = document.createElement(tag);
    n.textContent = text;
    n.className = classes;
    return n;
  };
  function message(text, error = false) {
    el("option-message").textContent = text;
    el("option-message").className =
      "alert " + (error ? "alert-danger" : "alert-success");
  }
  async function api(path = "", options = {}) {
    const response = await fetch(base + path, {
      ...options,
      credentials: "same-origin",
      cache: "no-store",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
          .content,
      },
      body: options.body ? JSON.stringify(options.body) : undefined,
    });
    const text = await response.text();
    let data;
    try {
      data = text ? JSON.parse(text) : {};
    } catch {
      throw new Error(
        response.status === 419
          ? "Your session expired. Refresh the page and try again."
          : "Unable to read the server response.",
      );
    }
    if (!response.ok)
      throw new Error(
        Object.values(data.errors || {})
          .flat()
          .join(" ") ||
          data.message ||
          "Request failed",
      );
    return data;
  }
  function dateOnly(value = new Date()) {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return "";
    const parts = new Intl.DateTimeFormat("en-CA", {
      timeZone: timezone,
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
    }).formatToParts(date);
    const get = (t) => parts.find((p) => p.type === t).value;
    return get("year") + "-" + get("month") + "-" + get("day");
  }
  const displayDate = (value) =>
    value
      ? new Date(value).toLocaleString(undefined, {
          timeZone: timezone,
          year: "numeric",
          month: "short",
          day: "numeric",
          hour: "2-digit",
          minute: "2-digit",
        })
      : "—";
  function catalogRange(preset, today) {
    if (!["today", "yesterday", "week", "month"].includes(preset)) return null;
    const end = new Date(today + "T00:00:00Z"),
      start = new Date(end);
    if (preset === "yesterday") {
      start.setUTCDate(start.getUTCDate() - 1);
      end.setUTCDate(end.getUTCDate() - 1);
    }
    if (preset === "week")
      start.setUTCDate(start.getUTCDate() - ((start.getUTCDay() + 6) % 7));
    if (preset === "month") start.setUTCDate(1);
    return {
      from: start.toISOString().slice(0, 10),
      to: end.toISOString().slice(0, 10),
    };
  }
  function filtered(status = true) {
    const search = el("option-search").value.trim().toLocaleLowerCase();
    const preset = el("option-date").value;
    const range =
      preset === "custom"
        ? { from: el("option-from").value, to: el("option-to").value }
        : catalogRange(preset, dateOnly());
    return rows
      .filter((o) => o.kind === kind)
      .filter(
        (o) =>
          !search ||
          [o.name, o.description].some((v) =>
            String(v ?? "")
              .toLocaleLowerCase()
              .includes(search),
          ),
      )
      .filter(
        (o) =>
          !range ||
          ((!range.from || dateOnly(o.created_at) >= range.from) &&
            (!range.to || dateOnly(o.created_at) <= range.to)),
      )
      .filter(
        (o) =>
          !status ||
          (el("option-status").value === "deleted"
            ? !!o.deleted_at
            : !o.deleted_at &&
              (el("option-status").value === "" ||
                o.is_active === (el("option-status").value === "active"))),
      )
      .sort((a, b) => {
        let result =
          sort === "sort_order"
            ? Number(a[sort]) - Number(b[sort])
            : sort === "is_active"
              ? Number(a.is_active) - Number(b.is_active)
              : collator.compare(String(a[sort] ?? ""), String(b[sort] ?? ""));
        return result * direction || a.id - b.id;
      });
  }
  function pageRows() {
    const data = filtered();
    return data.slice((page - 1) * size, page * size);
  }
  function renderSelection() {
    const current = pageRows();
    const count = current.filter((o) => selected.has(o.id)).length;
    el("option-select-all").checked =
      current.length > 0 && count === current.length;
    el("option-select-all").indeterminate = count > 0 && count < current.length;
    el("option-bulk").classList.toggle("d-none", selected.size === 0);
    el("option-selected-count").textContent =
      selected.size + " entries selected";
    const deleted = el("option-status").value === "deleted";
    document.querySelectorAll("#option-bulk [data-bulk]").forEach((b) => {
      b.hidden =
        ["restore", "force-delete"].includes(b.dataset.bulk) !== deleted;
      b.disabled = busy;
    });
  }
  function render() {
    closeMenu();
    const scope = filtered(false);
    const counts = {
      total: scope.length,
      active: scope.filter((o) => !o.deleted_at && o.is_active).length,
      inactive: scope.filter((o) => !o.deleted_at && !o.is_active).length,
      deleted: scope.filter((o) => o.deleted_at).length,
    };
    Object.entries(counts).forEach(
      ([key, count]) =>
        (el("option-count-" + key).textContent = count.toLocaleString()),
    );
    const data = filtered(),
      pages = Math.max(1, Math.ceil(data.length / size));
    page = Math.min(Math.max(1, page), pages);
    el("option-scope").textContent =
      data.length + " entries match the table filters.";
    el("option-list").replaceChildren();
    pageRows().forEach((o) => {
      const tr = document.createElement("tr");
      if (selected.has(o.id)) tr.classList.add("table-primary");
      const cell = () => {
        const td = document.createElement("td");
        tr.append(td);
        return td;
      };
      const select = document.createElement("input");
      select.type = "checkbox";
      select.className = "form-check-input";
      select.checked = selected.has(o.id);
      select.setAttribute("aria-label", "Select " + o.name);
      select.onchange = () => {
        select.checked ? selected.add(o.id) : selected.delete(o.id);
        tr.classList.toggle("table-primary", select.checked);
        renderSelection();
      };
      const checkCell = cell();
      checkCell.className = "ps-3";
      checkCell.append(select);
      const name = node(
        "button",
        o.name,
        "btn btn-link p-0 text-start fw-semibold text-decoration-none",
      );
      name.onclick = () => open(o, "view");
      cell().append(name);
      cell().textContent = o.description || "—";
      cell().textContent = o.sort_order;
      cell().append(
        node(
          "span",
          o.deleted_at ? "Deleted" : o.is_active ? "Active" : "Inactive",
          "badge " +
            (o.deleted_at
              ? "text-bg-danger"
              : o.is_active
                ? "text-bg-success"
                : "text-bg-secondary"),
        ),
      );
      cell().textContent = displayDate(o.created_at);
      cell().textContent = displayDate(o.updated_at);
      const trigger = node(
        "button",
        "Actions ▾",
        "btn btn-sm btn-outline-secondary",
      );
      trigger.type = "button";
      trigger.setAttribute("aria-label", "Actions for " + o.name);
      trigger.setAttribute("aria-haspopup", "menu");
      trigger.setAttribute("aria-expanded", "false");
      trigger.onclick = () =>
        menuTrigger === trigger ? closeMenu() : showMenu(o, trigger);
      trigger.onkeydown = (e) => {
        if (["ArrowDown", "ArrowUp"].includes(e.key)) {
          e.preventDefault();
          showMenu(o, trigger, e.key === "ArrowUp");
        }
      };
      const actions = cell();
      actions.className = "text-end pe-3";
      actions.append(trigger);
      el("option-list").append(tr);
    });
    if (!data.length) {
      const tr = document.createElement("tr"),
        td = node(
          "td",
          "No entries found matching your criteria.",
          "text-center py-5 text-body-secondary",
        );
      td.colSpan = 8;
      tr.append(td);
      el("option-list").append(tr);
    }
    document.querySelectorAll("#trip-settings .option-sort").forEach((b) => {
      const active = b.dataset.sort === sort;
      b.querySelector("span").textContent = active
        ? direction === 1
          ? " ↑"
          : " ↓"
        : "";
      b.closest("th").setAttribute(
        "aria-sort",
        active ? (direction === 1 ? "ascending" : "descending") : "none",
      );
    });
    el("option-pagination-info").textContent =
      `Showing ${data.length ? (page - 1) * size + 1 : 0} to ${Math.min(page * size, data.length)} of ${data.length} results`;
    el("option-pages").replaceChildren();
    function pageButton(label, target, disabled = false) {
      const li = document.createElement("li");
      li.className =
        "page-item" +
        (disabled ? " disabled" : "") +
        (label === String(page) ? " active" : "");
      const b = node("button", label, "page-link");
      b.disabled = disabled;
      b.type = "button";
      if (label === String(page)) b.setAttribute("aria-current", "page");
      b.onclick = () => {
        page = target;
        render();
      };
      li.append(b);
      el("option-pages").append(li);
    }
    pageButton("Previous", page - 1, page === 1);
    const visible = [
      ...new Set([
        1,
        ...Array.from({ length: 5 }, (_, i) => page - 2 + i).filter(
          (n) => n > 0 && n <= pages,
        ),
        pages,
      ]),
    ].sort((a, b) => a - b);
    let previous = 0;
    visible.forEach((n) => {
      if (n > previous + 1) {
        const li = node("li", "…", "page-item px-2 align-self-center");
        el("option-pages").append(li);
      }
      pageButton(String(n), n);
      previous = n;
    });
    pageButton("Next", page + 1, page === pages);
    renderSelection();
  }
  async function list() {
    const id = ++sequence;
    closeMenu();
    el("option-refresh").disabled = true;
    el("option-refresh").textContent = "Refreshing…";
    el("trip-settings").setAttribute("aria-busy", "true");
    if (!rows.length) {
      const tr = document.createElement("tr"),
        td = node(
          "td",
          "Loading entries…",
          "text-center py-5 text-body-secondary",
        );
      td.colSpan = 8;
      tr.append(td);
      el("option-list").replaceChildren(tr);
    }
    try {
      const [live, archived] = await Promise.all([
        api("?include_inactive=1&kind=" + kind),
        api("/archived"),
      ]);
      if (id !== sequence) return;
      rows = [...live.data, ...archived.data.filter((o) => o.kind === kind)];
      selected.clear();
      render();
      return true;
    } catch (error) {
      if (id === sequence) {
        message(error.message, true);
        if (!rows.length) {
          const td = node(
            "td",
            "Unable to load entries. Refresh to try again.",
            "text-center py-5 text-danger",
          );
          td.colSpan = 8;
          const tr = document.createElement("tr");
          tr.append(td);
          el("option-list").replaceChildren(tr);
        }
      }
      return false;
    } finally {
      if (id === sequence) {
        el("option-refresh").disabled = false;
        el("option-refresh").textContent = "Refresh";
        el("trip-settings").setAttribute("aria-busy", "false");
      }
    }
  }
  function closeMenu(focus = false) {
    if (menu) menu.remove();
    menu = null;
    if (menuTrigger) {
      menuTrigger.setAttribute("aria-expanded", "false");
      if (focus) menuTrigger.focus();
    }
    menuTrigger = null;
  }
  function showMenu(o, trigger, last = false) {
    closeMenu();
    menuTrigger = trigger;
    menu = node("div", "", "dropdown-menu show shadow trip-catalog-menu");
    menu.setAttribute("role", "menu");
    menu.setAttribute("aria-label", "Actions for " + o.name);
    trigger.setAttribute("aria-expanded", "true");
    const add = (label, fn, danger = false) => {
      const b = node(
        "button",
        label,
        "dropdown-item" + (danger ? " text-danger" : ""),
      );
      b.type = "button";
      b.role = "menuitem";
      b.tabIndex = -1;
      b.onclick = () => {
        closeMenu();
        fn();
      };
      menu.append(b);
    };
    add("View details", () => open(o, "view"));
    if (!o.deleted_at) {
      add("Edit", () => open(o, "edit"));
      add(o.is_active ? "Deactivate" : "Activate", () =>
        confirmAction(o.is_active ? "deactivate" : "activate", [o.id]),
      );
      add("Delete", () => confirmAction("delete", [o.id]), true);
    } else {
      add("Restore", () => confirmAction("restore", [o.id]));
      if (canPermanentlyDelete)
        add(
          "Permanent delete",
          () => confirmAction("force-delete", [o.id]),
          true,
        );
    }
    document.body.append(menu);
    const r = trigger.getBoundingClientRect(),
      m = menu.getBoundingClientRect();
    menu.style.maxHeight = innerHeight - 16 + "px";
    menu.style.left =
      Math.max(8, Math.min(r.right - m.width, innerWidth - m.width - 8)) + "px";
    menu.style.top =
      Math.max(
        8,
        r.bottom + 6 + Math.min(m.height, innerHeight - 16) > innerHeight
          ? r.top - Math.min(m.height, innerHeight - 16) - 6
          : r.bottom + 6,
      ) + "px";
    const items = [...menu.querySelectorAll("button")];
    (last ? items.at(-1) : items[0]).focus();
    menu.onkeydown = (e) => {
      if (e.key === "Escape") {
        e.preventDefault();
        closeMenu(true);
      } else if (e.key === "Tab") closeMenu();
      else if (["ArrowDown", "ArrowUp", "Home", "End"].includes(e.key)) {
        e.preventDefault();
        let index = items.indexOf(document.activeElement);
        index =
          e.key === "Home"
            ? 0
            : e.key === "End"
              ? items.length - 1
              : (index + (e.key === "ArrowDown" ? 1 : -1) + items.length) %
                items.length;
        items[index].focus();
      }
    };
  }
  document.addEventListener("pointerdown", (e) => {
    if (menu && !menu.contains(e.target) && !menuTrigger.contains(e.target))
      closeMenu();
  });
  document.addEventListener(
    "scroll",
    (e) => {
      if (menu && !menu.contains(e.target)) closeMenu();
    },
    true,
  );
  window.addEventListener("resize", () => closeMenu());
  function open(option = null, action = "create") {
    closeMenu();
    editing = option;
    mode = action;
    const form = el("option-form");
    form.reset();
    el("option-error").textContent = "";
    const noun = kind === "purpose" ? "trip purpose" : "vehicle type";
    el("option-title").textContent =
      (action === "view" ? "View " : action === "edit" ? "Edit " : "Add ") +
      noun;
    form
      .querySelectorAll("input,textarea")
      .forEach((e) => (e.disabled = action === "view"));
    el("option-save").hidden = action === "view";
    el("option-record-meta").textContent = option
      ? `Created ${displayDate(option.created_at)} · Updated ${displayDate(option.updated_at)}${option.deleted_at ? " · Deleted " + displayDate(option.deleted_at) : ""}`
      : "";
    if (option) {
      form.elements.name.value = option.name;
      form.elements.description.value = option.description || "";
      form.elements.sort_order.value = option.sort_order;
      form.elements.is_active.checked = option.is_active;
    }
    el("option-dialog").showModal();
  }
  el("option-form").onsubmit = async (e) => {
    e.preventDefault();
    if (mode === "view") return;
    el("option-save").disabled = true;
    try {
      const f = new FormData(e.target);
      await api(mode === "edit" ? "/" + editing.id : "", {
        method: mode === "edit" ? "PATCH" : "POST",
        body: {
          kind,
          name: f.get("name"),
          description: f.get("description"),
          sort_order: Number(f.get("sort_order")),
          is_active: e.target.elements.is_active.checked,
        },
      });
      el("option-dialog").close();
      if (await list()) message("Entry saved.");
    } catch (error) {
      el("option-error").textContent = error.message;
    } finally {
      el("option-save").disabled = false;
    }
  };
  function confirmAction(action, ids) {
    if (!ids.length) return;
    closeMenu();
    confirmTarget = { action, ids: [...ids], kind };
    const labels = {
      activate: "Activate",
      deactivate: "Deactivate",
      delete: "Delete",
      restore: "Restore",
      "force-delete": "Permanently delete",
    };
    el("option-confirm-title").textContent =
      labels[action] +
      " " +
      ids.length +
      " " +
      (kind === "purpose" ? "trip purpose" : "vehicle type") +
      (ids.length === 1 ? "" : "s");
    el("option-confirm-copy").textContent =
      action === "force-delete"
        ? "This permanently removes the selected deleted entries and cannot be undone. Entries referenced by trips are protected."
        : action === "delete"
          ? "Deleted entries stop appearing in trip selections. Existing trip labels are retained. You can restore these entries from the Deleted status filter."
          : action === "deactivate"
            ? "Inactive entries cannot be selected for new trips. Existing trips remain unchanged."
            : "Apply this change to the selected entries?";
    el("option-confirm-error").textContent = "";
    el("option-confirm-dialog").showModal();
  }
  el("option-confirm-form").onsubmit = async (e) => {
    e.preventDefault();
    if (busy) return;
    busy = true;
    el("option-confirm-save").disabled = true;
    try {
      const result = await api("/bulk", {
        method: "POST",
        body: confirmTarget,
      });
      el("option-confirm-dialog").close();
      if (await list()) message(result.message);
    } catch (error) {
      el("option-confirm-error").textContent = error.message;
    } finally {
      busy = false;
      el("option-confirm-save").disabled = false;
      renderSelection();
    }
  };
  function csvEscape(value) {
    return (
      '"' +
      String(value ?? "")
        .replace(/^[\t\r ]*([=+@-])/g, "'$1")
        .replace(/"/g, '""') +
      '"'
    );
  }
  function download(filename, content) {
    const url = URL.createObjectURL(
      new Blob(["\ufeff" + content], { type: "text/csv;charset=utf-8;" }),
    );
    const a = document.createElement("a");
    a.href = url;
    a.download = filename;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
  function exportRows() {
    const data = selected.size
      ? rows.filter((o) => selected.has(o.id))
      : filtered();
    const headers = [
      "name",
      "description",
      "sort_order",
      "is_active",
      "created_at",
      "updated_at",
      "deleted_at",
    ];
    download(
      "trip-" + kind + "-" + dateOnly() + ".csv",
      [
        headers.join(","),
        ...data.map((o) =>
          headers
            .map((k) =>
              csvEscape(k === "is_active" ? (o.is_active ? "1" : "0") : o[k]),
            )
            .join(","),
        ),
      ].join("\r\n"),
    );
    message(
      "Exported " +
        data.length +
        " " +
        (selected.size ? "selected" : "filtered") +
        " entries.",
    );
  }
  function parseCsv(text) {
    const result = [];
    let row = [],
      value = "",
      quoted = false;
    text = text.replace(/^\ufeff/, "");
    for (let i = 0; i < text.length; i++) {
      const char = text[i];
      if (char === '"') {
        if (quoted && text[i + 1] === '"') {
          value += '"';
          i++;
        } else quoted = !quoted;
      } else if (char === "," && !quoted) {
        row.push(value.trim());
        value = "";
      } else if ((char === "\n" || char === "\r") && !quoted) {
        if (char === "\r" && text[i + 1] === "\n") i++;
        row.push(value.trim());
        if (row.some((v) => v !== "")) result.push(row);
        row = [];
        value = "";
      } else value += char;
    }
    if (quoted) throw new Error("CSV has an unclosed quoted field.");
    row.push(value.trim());
    if (row.some((v) => v !== "")) result.push(row);
    return result;
  }
  function importRows(text) {
    const csv = parseCsv(text);
    if (csv.length < 2)
      throw new Error("CSV must contain a header and at least one row.");
    const headers = csv.shift().map((h) => h.toLowerCase());
    if (!headers.includes("name"))
      throw new Error("CSV requires the name column.");
    if (new Set(headers).size !== headers.length)
      throw new Error("CSV has duplicate column headers.");
    if (csv.length > 500)
      throw new Error("Import at most 500 entries at a time.");
    return csv.map((values, index) => {
      if (values.length !== headers.length)
        throw new Error(
          "CSV row " + (index + 2) + " has an unexpected number of columns.",
        );
      const row = Object.fromEntries(headers.map((h, i) => [h, values[i]]));
      const active = (row.is_active || "1").toLowerCase();
      if (!["1", "0", "true", "false", "active", "inactive"].includes(active))
        throw new Error("Invalid status at row " + (index + 2));
      if (!row.name || row.name.length > 100)
        throw new Error(
          "Name is required and must be at most 100 characters at row " +
            (index + 2),
        );
      const order =
        row.sort_order === "" || row.sort_order === undefined
          ? 0
          : Number(row.sort_order);
      if (!Number.isInteger(order) || order < 0 || order > 9999)
        throw new Error("Invalid sort order at row " + (index + 2));
      return {
        name: row.name,
        description: row.description || null,
        sort_order: order,
        is_active: ["1", "true", "active"].includes(active),
      };
    });
  }
  el("option-import").onclick = () => {
    el("option-import-form").reset();
    el("option-import-error").textContent = "";
    el("option-import-preview").textContent = "";
    el("option-import-dialog").showModal();
  };
  el("option-import-file").onchange = async (e) => {
    el("option-import-error").textContent = "";
    try {
      const file = e.target.files[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024)
        throw new Error("CSV must be 2 MB or smaller.");
      const data = importRows(await file.text());
      el("option-import-preview").textContent =
        data.length +
        " entries ready: " +
        data
          .slice(0, 5)
          .map((o) => o.name)
          .join(", ") +
        (data.length > 5 ? "…" : "");
    } catch (error) {
      el("option-import-preview").textContent = "";
      el("option-import-error").textContent = error.message;
    }
  };
  el("option-import-form").onsubmit = async (e) => {
    e.preventDefault();
    el("option-import-save").disabled = true;
    try {
      const file = el("option-import-file").files[0];
      if (!file || file.size > 2 * 1024 * 1024)
        throw new Error("Choose a CSV file up to 2 MB.");
      const data = importRows(await file.text());
      const result = await api("/import", {
        method: "POST",
        body: { kind, rows: data },
      });
      el("option-import-dialog").close();
      if (await list()) message(result.message);
    } catch (error) {
      el("option-import-error").textContent = error.message;
    } finally {
      el("option-import-save").disabled = false;
    }
  };
  el("option-template").onclick = () =>
    download(
      "trip-" + kind + "-template.csv",
      'name,description,sort_order,is_active\r\n"Example ' +
        (kind === "purpose" ? "purpose" : "vehicle") +
        '","Description",0,1\r\n',
    );
  el("option-export").onclick = exportRows;
  el("option-import-cancel").onclick = () => el("option-import-dialog").close();
  el("option-cancel").onclick = () => el("option-dialog").close();
  el("option-confirm-cancel").onclick = () =>
    el("option-confirm-dialog").close();
  el("option-new").onclick = () => open();
  el("option-refresh").onclick = list;
  const apply = () => {
    if (!el("option-filters").checkValidity()) return;
    page = 1;
    selected.clear();
    render();
  };
  el("option-search").oninput = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(apply, 300);
  };
  el("option-status").onchange = apply;
  el("option-size").onchange = (e) => {
    size = Number(e.target.value);
    apply();
  };
  el("option-date").onchange = () => {
    const custom = el("option-date").value === "custom";
    ["from", "to"].forEach((k) => {
      el("option-" + k + "-label").classList.toggle("d-none", !custom);
      el("option-" + k).disabled = !custom;
      el("option-" + k).required = custom;
    });
    if (!custom) apply();
  };
  el("option-from").onchange = () => {
    el("option-to").min = el("option-from").value;
  };
  el("option-to").onchange = () => {
    el("option-from").max = el("option-to").value;
  };
  el("option-filters").onsubmit = (e) => {
    e.preventDefault();
    apply();
  };
  el("option-reset").onclick = () => {
    el("option-filters").reset();
    size = 10;
    ["from", "to"].forEach((k) => {
      el("option-" + k + "-label").classList.add("d-none");
      el("option-" + k).disabled = true;
      el("option-" + k).required = false;
      el("option-" + k).removeAttribute("min");
      el("option-" + k).removeAttribute("max");
    });
    apply();
  };
  el("option-select-all").onchange = (e) => {
    pageRows().forEach((o) =>
      e.target.checked ? selected.add(o.id) : selected.delete(o.id),
    );
    render();
  };
  el("option-clear-selection").onclick = () => {
    selected.clear();
    render();
  };
  document
    .querySelectorAll("#option-bulk [data-bulk]")
    .forEach(
      (b) => (b.onclick = () => confirmAction(b.dataset.bulk, [...selected])),
    );
  document.querySelectorAll("#trip-settings .option-sort").forEach(
    (b) =>
      (b.onclick = () => {
        direction = sort === b.dataset.sort ? -direction : 1;
        sort = b.dataset.sort;
        page = 1;
        render();
      }),
  );
  function setKind(k) {
    kind = k;
    rows = [];
    page = 1;
    selected.clear();
    sort = "name";
    direction = 1;
    ["purpose", "vehicle"].forEach(
      (x) =>
        (el("option-" + x).className =
          "btn " + (x === k ? "btn-primary" : "btn-outline-primary")),
    );
    el("option-heading").textContent =
      k === "purpose" ? "Trip Purposes" : "Vehicle Types";
    el("option-new").textContent =
      k === "purpose" ? "Add purpose" : "Add vehicle type";
    el("option-table-heading").textContent =
      k === "purpose" ? "Trip purposes directory" : "Vehicle types directory";
    document.title = el("option-heading").textContent + " - Ecommerce Admin";
    const url = new URL(location.href);
    url.searchParams.set("kind", k);
    history.replaceState({}, "", url);
    document.querySelectorAll("#employeeTripsSubmenu a[href]").forEach((a) => {
      const target = new URL(a.href, location.href);
      if (
        target.pathname === location.pathname &&
        target.searchParams.has("kind")
      )
        a.classList.toggle("active", target.searchParams.get("kind") === k);
    });
    el("option-reset").click();
    list();
  }
  ["purpose", "vehicle"].forEach(
    (k) => (el("option-" + k).onclick = () => setKind(k)),
  );
  setKind(kind);
})();
</script>
@endpush
