@extends('layouts.app')
@section('title', 'Employee Trips')
@section('page', 'trips')
@section('content')
<div id="trip-workspace">
    <div class="trip-index-heading d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div><h1 class="h3 mb-1">Employee Trips</h1><span class="text-body-secondary">Trip register, customer visits and approvals</span></div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-outline-primary" id="trip-refresh"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
            <button class="btn {{ !empty($activeTripId) ? 'btn-outline-primary' : 'btn-primary' }}" id="trip-new" @disabled(!auth()->user()->can('trips-use'))><i class="bi {{ !empty($activeTripId) ? 'bi-stop-circle' : 'bi-plus-lg' }} me-1" aria-hidden="true"></i>{{ !empty($activeTripId) ? 'End trip' : 'Start trip' }}</button>
        </div>
    </div>
    <div id="trip-message" class="alert d-none" role="status"></div>
    <dialog id="trip-start-panel" class="trip-start-modal trip-start-premium" aria-labelledby="trip-start-title">
        <header class="card-header d-flex justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3"><span class="trip-start-heading-icon" aria-hidden="true"><i class="bi bi-map"></i></span><div><h2 id="trip-start-title" class="h5 mb-0">Start a trip</h2></div></div>
            <button type="button" id="trip-start-cancel" class="btn btn-sm btn-outline-secondary trip-start-close" aria-label="Close start trip" title="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </header>
        <div class="card-body"><div id="trip-start-error" class="text-danger small mb-3" role="alert"></div>
        <form id="trip-start" class="trip-start-form">
            <section class="trip-start-section" aria-labelledby="trip-start-journey-heading"><h3 id="trip-start-journey-heading" class="h6"><i class="bi bi-map me-2" aria-hidden="true"></i>Trip &amp; vehicle</h3><div class="row g-3">
            <div class="col-md-4"><label class="w-100">Trip purpose <span class="text-danger">*</span><select name="purpose_id" id="trip-purpose" class="form-select" required><option value="">Select purpose</option></select></label></div>
            <div class="col-md-4"><label class="w-100">Vehicle type <span class="text-danger">*</span><select name="vehicle_type_id" id="trip-vehicle" class="form-select" required><option value="">Select vehicle type</option></select></label></div>
            <div class="col-md-4"><label class="w-100">Vehicle registration<input name="vehicle_registration" class="form-control" maxlength="30" placeholder="Optional"></label></div>
            </div></section>
            <section class="trip-start-section" aria-labelledby="trip-start-odometer-heading"><h3 id="trip-start-odometer-heading" class="h6"><i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Starting odometer</h3><div class="row g-3">
            <div class="col-md-6"><label class="w-100">Starting reading (km) <span class="text-danger">*</span><input name="start_odometer_km" required type="number" min="0" step="0.01" class="form-control"></label></div>
            <div class="col-md-6"><label class="w-100">Odometer photo <span class="text-danger">*</span><input name="photo" required type="file" accept="image/jpeg,image/png,image/webp" capture="environment" class="form-control"></label></div>
            </div></section>
            <section class="trip-start-section" aria-labelledby="trip-start-customers-heading"><h3 id="trip-start-customers-heading" class="h6"><i class="bi bi-people me-2" aria-hidden="true"></i>Customers &amp; businesses</h3><div class="row g-3">
            <div class="col-12" id="trip-customer-picker">
                <label class="form-label">Select customers <span class="text-body-secondary fw-normal">(optional)</span></label>
                <button type="button" id="trip-customer-toggle" class="form-control d-flex justify-content-between align-items-center text-start gap-2" aria-expanded="false" aria-controls="trip-customer-dropdown"><span id="trip-customer-summary" class="text-truncate">Select customers or businesses</span><span aria-hidden="true">▾</span></button>
                <div id="trip-customer-dropdown" class="border rounded shadow-sm mt-1 bg-body p-2 d-none" role="group" aria-label="Customer and business selection">
                    <div class="d-flex flex-wrap gap-2 mb-2"><input id="trip-customer-search" class="form-control form-control-sm" style="flex:1 1 220px" placeholder="Search full name, mobile, business or customer code" aria-label="Search customers or businesses"><select id="trip-customer-type" class="form-select form-select-sm" style="flex:0 1 160px" aria-label="Customer type"><option value="">All customers</option><option value="individual">Individuals</option><option value="business">Businesses</option></select><button type="button" id="trip-customer-find" class="btn btn-sm btn-outline-secondary">Search</button></div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-2 mb-2"><label class="d-flex align-items-center gap-2 small fw-semibold"><input id="trip-customer-select-visible" type="checkbox" class="form-check-input mt-0">Select visible results</label><div class="d-flex gap-2"><button type="button" id="trip-customer-clear" class="btn btn-sm btn-link">Clear all</button><button type="button" id="trip-customer-done" class="btn btn-sm btn-outline-secondary">Done</button></div></div>
                    <div id="trip-customer-selected" class="d-flex flex-wrap gap-2 mb-2"></div>
                    <div id="trip-customer-results" class="list-group" style="max-height:220px;overflow:auto"></div>
                    <button type="button" id="trip-customer-more" class="btn btn-sm btn-link d-none">Load more customers</button>
                </div>
                <div id="trip-customer-help" class="small text-body-secondary mt-1"></div>
            </div>
            </div></section>
            <section class="trip-start-section trip-start-notes"><div class="row g-3">
            <div class="col-12"><label class="w-100">Notes<textarea name="notes" rows="2" maxlength="5000" class="form-control"></textarea></label></div>
            </div></section>
            <footer class="trip-start-footer"><button type="submit" class="btn btn-primary"><i class="bi bi-play-circle me-2" aria-hidden="true"></i>Start trip</button></footer>
        </form></div>
    </dialog>
    <section class="card trip-register-card">
        <div class="card-header"><form id="trip-filter" class="trip-index-filters">
            <div class="col-md-4 col-xl-3"><label class="w-100 small">Search<input name="search" class="form-control" placeholder="Search employee, purpose, customer or vehicle"></label></div>
            <div class="col-6 col-md-4 col-xl-2"><label class="w-100 small">Trip status<select name="status" class="form-select"><option value="">All trips</option><option value="active">Active</option><option value="completed">Completed</option></select></label></div>
            <div class="col-6 col-md-4 col-xl-2"><label class="w-100 small">Approval<select name="approval_status" class="form-select"><option value="">All approvals</option><option value="draft">Not submitted</option><option value="pending">Pending review</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select></label></div>
            <div class="col-md-4 col-xl-2"><label class="w-100 small">Date range<select id="trip-date-range" class="form-select"><option value="today" selected>Today</option><option value="yesterday">Yesterday</option><option value="week">This week</option><option value="month">This month</option><option value="custom">Custom</option></select></label></div>
            <div id="trip-from-field" class="col-6 col-md-4 col-xl-2 d-none"><label class="w-100 small">From date<input name="from" id="trip-from" type="date" class="form-control" disabled></label></div>
            <div id="trip-to-field" class="col-6 col-md-4 col-xl-2 d-none"><label class="w-100 small">To date<input name="to" id="trip-to" type="date" class="form-control" disabled></label></div>
            <div class="col-md-auto d-flex gap-2 align-items-center flex-wrap"><button class="btn btn-sm btn-outline-primary">Apply</button><button id="trip-reset" type="button" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset</button></div>
        </form></div>
        @canany(['trips-approve', 'trips-review-direct-reports'])
        <div id="trip-bulk-bar" class="bulk-actions-bar p-3 bg-primary bg-opacity-10 border-bottom border-primary border-opacity-25 d-none">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center text-primary"><i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i><span id="trip-selected-count" class="fw-medium" role="status">0 trips selected</span></div>
                <div class="d-flex flex-wrap gap-2">
                    <button id="trip-bulk-approve" type="button" class="btn btn-sm btn-success" disabled><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Approve</button>
                    <button id="trip-bulk-deny" type="button" class="btn btn-sm btn-danger" disabled><i class="bi bi-x-circle me-1" aria-hidden="true"></i>Deny</button>
                    <button id="trip-bulk-clear" type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center px-2" title="Clear selection" aria-label="Clear selection" disabled><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>
        @endcanany
        <div class="table-responsive directory-table-region trip-index-table" role="region" aria-label="Trips table" tabindex="0"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th class="trip-select-cell">@canany(['trips-approve', 'trips-review-direct-reports'])<input id="trip-select-all" type="checkbox" class="user-select-checkbox" aria-label="Select all eligible trips on this page">@endcanany</th><th>Trip / employee</th><th>Start / end</th><th>Purpose</th><th>Vehicle</th><th>Customers / businesses</th><th>Odometer km</th><th>Status</th><th>Approval</th><th class="text-end">Actions</th></tr></thead><tbody id="trip-list"><tr><td colspan="10" class="text-center p-4 text-body-secondary">Loading trips…</td></tr></tbody></table></div>
        <div class="card-footer trip-index-footer d-flex justify-content-between align-items-center gap-3 flex-wrap"><div class="d-flex align-items-center flex-wrap gap-3"><span id="trip-total" class="small text-body-secondary"></span><select id="trip-limit" class="form-select form-select-sm w-auto" aria-label="Trips per page"><option value="10">10 / page</option><option value="15" selected>15 / page</option><option value="20">20 / page</option><option value="25">25 / page</option><option value="50">50 / page</option></select></div><div class="d-flex align-items-center gap-3"><button id="trip-prev" class="btn btn-sm btn-outline-secondary">Previous</button><span id="trip-page" class="small"></span><button id="trip-next" class="btn btn-sm btn-outline-secondary">Next</button></div></div>
    </section>
<dialog id="trip-detail" class="trip-view-modal" aria-labelledby="trip-title">
    <header class="trip-modal-header"><div><span class="trip-eyebrow">TRIP WORKSPACE</span><h2 class="h5 mb-0" id="trip-title">Update trip details</h2></div><button id="trip-close" type="button" class="btn btn-sm btn-outline-secondary">Close</button></header>
    <div class="trip-modal-body"><div id="trip-detail-meta" class="small text-body-secondary mb-3"></div><div id="trip-detail-actions" class="d-flex flex-wrap gap-2 mb-3"></div><div id="trip-review-note" class="alert alert-light border d-none"></div><div id="trip-stats" class="row g-2 mb-4"></div><div id="trip-visits" class="mb-3"></div>
                <form id="trip-photo" class="row g-2 border-top pt-3 mt-3 d-none">
                    <div class="col-sm-3"><label class="w-100">Photo type<select name="kind" class="form-select"><option value="trip">Trip</option><option value="start">Start odometer</option><option value="end">End odometer</option></select></label></div>
                    <div class="col-sm-5"><label class="w-100">Image<input name="photo" type="file" accept="image/jpeg,image/png,image/webp" required class="form-control"></label></div>
                    <div class="col-sm-4"><label class="w-100">Caption<input name="caption" maxlength="255" class="form-control"></label></div>
                    <div><button class="btn btn-outline-primary">Upload photo</button></div>
                </form>
                <div id="trip-photos" class="d-flex flex-wrap gap-2 mt-3"></div>
                <h3 class="h6 mt-4">Approval history</h3><div id="trip-review-history" class="small mb-4"></div>

    </div>
</dialog>
<dialog id="trip-route-dialog" class="trip-view-modal trip-view-modal-wide trip-route-premium" aria-labelledby="trip-route-title">
    <header class="trip-modal-header">
        <div class="trip-route-heading"><span class="trip-route-heading-icon" aria-hidden="true"><i class="bi bi-map"></i></span><div><h2 id="trip-route-title" class="h5 mb-1">Trip route</h2><div id="trip-route-meta" class="small text-body-secondary"></div></div></div>
        <div class="trip-route-header-actions"><div id="trip-route-review"></div><button data-trip-close="trip-route-dialog" class="btn btn-sm btn-outline-secondary trip-route-close" type="button" aria-label="Close trip map" title="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
    </header>
    <div class="trip-modal-body">
        <div id="trip-route-review-note" class="small text-body-secondary mb-3 d-none"></div>
        <div id="trip-route-stats" aria-label="Trip distance summary"></div>
        <div class="trip-route-layout">
            <section class="trip-route-map-panel" aria-label="Recorded trip route">
                <div class="trip-route-panel-heading"><h3 class="h6 mb-0">Route</h3><button id="trip-map-fit" type="button" class="btn btn-sm btn-outline-secondary" disabled><i class="bi bi-arrows-fullscreen me-1" aria-hidden="true"></i>Full route</button></div>
                <div id="trip-map" class="trip-route-map" aria-label="Complete recorded trip route"></div>
                <div class="trip-route-map-footer">
                    <div class="trip-route-time-legend" aria-label="Route time legend in India Standard Time"><span class="text-body-secondary">IST</span><span><b style="background:#2563eb"></b>00–06</span><span><b style="background:#16a34a"></b>06–12</span><span><b style="background:#f59e0b"></b>12–18</span><span><b style="background:#9333ea"></b>18–24</span></div>
                    <div class="trip-route-marker-legend"><span class="text-success-emphasis">▶ Start</span><span class="text-danger-emphasis">⚑ End</span><span>◎ Live</span><span>➤ Direction</span></div>
                    <p id="trip-map-status" class="small text-body-secondary mb-0" role="status"></p>
                </div>
            </section>
            <aside class="trip-route-sidebar" aria-label="Trip information and odometer evidence">
                <section class="trip-route-evidence-panel"><h3 class="h6 mb-3">Odometer readings</h3><div id="trip-route-odometer" aria-label="Start and end odometer evidence"></div></section>
                <section id="trip-route-details" aria-label="Complete trip details"></section>
            </aside>
        </div>
        <div id="trip-route-context" hidden></div>
        <div hidden aria-hidden="true"><button id="trip-track" disabled>Start browser tracking</button><button id="trip-stop" disabled>Stop browser tracking</button><a id="trip-export" download="trip-route.geojson">Download route</a><button id="trip-route-logs">View logs</button></div>
    </div>
</dialog>
<dialog id="trip-logs-dialog" class="trip-view-modal trip-view-modal-wide" aria-labelledby="trip-logs-title">
    <header class="trip-modal-header"><div><span class="trip-eyebrow">LOCATION &amp; DEVICE TIMELINE</span><h2 id="trip-logs-title" class="h5 mb-1">Trip logs</h2><div id="trip-logs-meta" class="small text-body-secondary"></div></div><button data-trip-close="trip-logs-dialog" class="btn btn-sm btn-outline-secondary" type="button">Close</button></header>
    <div class="trip-modal-body"><div id="trip-device" class="trip-device-summary small mb-3"></div><div class="d-flex justify-content-between flex-wrap gap-2 small text-body-secondary mb-2"><span id="trip-log-count">Loading logs…</span><span>Times: {{ config('app.timezone') }} · Recorded at device / received by server</span></div><div class="table-responsive trip-log-table"><table class="table table-hover table-sm align-middle small mb-0"><thead><tr><th scope="col" aria-label="Serial number"></th><th>Recorded at</th><th>Received at</th><th>Event</th><th>Latitude / longitude</th><th>Accuracy</th><th>Speed</th><th>Heading / altitude</th><th>Battery / charging</th><th>Internet / network</th><th>GPS / mock</th><th>Device / app</th></tr></thead><tbody id="trip-logs"></tbody></table></div><div class="d-flex justify-content-between align-items-center gap-2 mt-3"><button id="trip-logs-route" class="btn btn-outline-primary">View route</button><div class="d-flex gap-2"><button id="trip-refresh-logs" class="btn btn-outline-secondary">Refresh logs</button><button id="trip-more-logs" class="btn btn-primary d-none">Load more logs</button></div></div></div>
</dialog>
<dialog id="trip-end-dialog" class="trip-view-modal trip-end-modal" aria-labelledby="trip-end-title">
    <header class="trip-modal-header"><div><span class="trip-eyebrow">COMPLETE JOURNEY</span><h2 id="trip-end-title" class="h5 mb-0">End trip</h2></div><button data-trip-close="trip-end-dialog" class="btn btn-sm btn-outline-secondary" type="button">Cancel</button></header>
    <div class="trip-modal-body"><div id="trip-end-context" class="trip-device-summary small mb-3"></div><div id="trip-end-error" class="small text-danger mb-3" role="alert"></div><div id="trip-owner-actions"><form id="trip-end" class="row g-3">
        <div class="col-12"><label class="w-100">End date &amp; time<input name="ended_at" id="trip-ended-at" type="datetime-local" step="1" required class="form-control"></label><div class="form-text">Defaults to the time you submit. Change it to record an earlier end time. Shown in your local timezone.</div></div>
        <div class="col-sm-6"><label class="w-100">Ending odometer (km)<input name="end_odometer_km" type="number" min="0" step="0.01" class="form-control"></label></div>
        <div class="col-sm-6"><label class="w-100">Ending odometer photo<input name="photo" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" class="form-control"></label></div>
        <div class="col-12"><p class="small text-body-secondary mb-3">Review the reading before ending. Completed-trip readings are retained for review.</p><button class="btn btn-primary w-100">End trip</button></div>
    </form></div></div>
</dialog>
</div>
<dialog id="trip-review-dialog" style="width:min(520px,calc(100vw - 32px));border:1px solid var(--bs-border-color);border-radius:14px;padding:24px;background:var(--bs-body-bg);color:var(--bs-body-color)">
<form id="trip-review-form"><h2 id="trip-review-title" class="h5"></h2><p id="trip-review-info" class="small text-body-secondary"></p><div id="trip-review-error" class="text-danger small mb-2" role="alert"></div>
<label id="trip-decision-field" class="w-100 mb-3">Decision<select id="trip-review-decision" name="decision" class="form-select"><option value="approved">Approve</option><option value="rejected">Reject</option></select></label>
<label class="w-100 mb-3">Note / reason<textarea name="note" id="trip-review-note-input" class="form-control" maxlength="3000" rows="3"></textarea></label><div class="d-flex justify-content-end gap-2"><button type="button" id="trip-review-cancel" class="btn btn-outline-secondary">Cancel</button><button id="trip-review-save" class="btn btn-primary">Save</button></div></form>
</dialog>
<style>.trip-start-modal{width:min(1000px,calc(100vw - 32px));max-height:calc(100dvh - 32px);overflow:auto;padding:0;border:1px solid var(--bs-border-color);border-radius:14px;background:var(--bs-body-bg);color:var(--bs-body-color)}.trip-start-modal .card-header{padding:16px;border-bottom:1px solid var(--bs-border-color)}.trip-start-modal .card-body{padding:20px}.trip-start-modal::backdrop{background:#0f172a80}#trip-review-dialog::backdrop{background:#0f172a80}#trip-detail{scroll-margin-top:100px}#trip-workspace th{white-space:nowrap}#trip-workspace #trip-list td{max-width:280px;overflow-wrap:anywhere}#trip-customer-selected .btn{max-width:100%;white-space:normal;overflow-wrap:anywhere;text-align:left}

#trip-workspace > section.card{border:1px solid var(--bs-border-color);border-radius:16px;overflow:hidden;box-shadow:0 8px 28px rgba(15,23,42,.04)}
#trip-workspace .card-header{padding:18px;background:var(--bs-body-bg)}#trip-workspace #trip-list td{padding:15px 12px}#trip-workspace .badge{font-weight:600;border-radius:999px}#trip-workspace #trip-list .trip-view-trigger{white-space:nowrap;border-radius:9px}
.trip-view-modal{width:min(920px,calc(100vw - 32px));max-height:calc(100dvh - 32px);padding:0;border:1px solid var(--bs-border-color);border-radius:18px;background:var(--bs-body-bg);color:var(--bs-body-color);box-shadow:0 24px 90px #0f172a38}
.trip-view-modal[open]{display:flex;flex-direction:column}.trip-view-modal::backdrop{background:#0f172a80;backdrop-filter:blur(3px)}.trip-view-modal-wide{width:min(1280px,calc(100vw - 32px))}.trip-end-modal{width:min(720px,calc(100vw - 32px))}.trip-modal-header{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 24px;border-bottom:1px solid var(--bs-border-color);flex-shrink:0}.trip-modal-body{padding:24px;overflow:auto;min-height:0}.trip-eyebrow{display:block;color:var(--bs-secondary-color);font-size:10px;letter-spacing:.12em;font-weight:700;margin-bottom:6px}.trip-route-map{height: min(58dvh,620px);min-height:300px;border:1px solid var(--bs-border-color);border-radius:12px;background:var(--bs-tertiary-bg)}.trip-device-summary{padding:12px 14px;border:1px solid var(--bs-border-color);border-radius:10px;background:var(--bs-tertiary-bg)}.trip-log-table{max-height:54dvh;border:1px solid var(--bs-border-color);border-radius:10px}.trip-log-table th{white-space:nowrap;position:sticky;top:0;background:var(--bs-tertiary-bg);z-index:1}.trip-log-table td{min-width:100px;padding:10px}.trip-log-table td:first-child{min-width:48px;font-variant-numeric:tabular-nums}.trip-log-table td:nth-child(2),.trip-log-table td:nth-child(3){min-width:185px;white-space:nowrap}.trip-log-table td:nth-child(5){min-width:210px;white-space:nowrap}.trip-action-menu{position:fixed;min-width:200px;z-index:1080;max-height:calc(100dvh - 16px);overflow:auto}#trip-route-stats>div,#trip-stats>div{padding:12px 16px;background:var(--bs-tertiary-bg);border-radius:10px;background-clip:padding-box;border:4px solid var(--bs-body-bg)}
#trip-workspace .trip-index-table{max-height:65dvh;overflow:auto;overscroll-behavior:contain;scrollbar-gutter:stable}#trip-workspace .trip-index-table table{min-width:1450px}#trip-workspace .trip-index-table thead th{position:sticky;top:0;z-index:2;background:var(--bs-tertiary-bg);white-space:nowrap}#trip-workspace .trip-index-table td{padding:14px 12px;vertical-align:middle;min-width:120px}#trip-workspace .trip-index-table td:nth-child(2){min-width:200px}#trip-workspace .trip-index-table td:nth-child(3){min-width:225px}#trip-workspace .trip-index-table td:nth-child(4),#trip-workspace .trip-index-table td:nth-child(6){min-width:200px;max-width:280px;overflow-wrap:anywhere}#trip-workspace .trip-index-table .trip-select-cell{min-width:44px;width:44px}#trip-workspace #trip-list .trip-row-selected{--bs-table-bg:var(--bs-primary-bg-subtle);--bs-table-hover-bg:var(--bs-primary-bg-subtle)}
#trip-list .trip-row-active{--bs-table-bg:rgba(var(--bs-primary-rgb),.045);--bs-table-hover-bg:rgba(var(--bs-primary-rgb),.09)}#trip-list .trip-row-active>td:nth-child(2){border-inline-start:3px solid var(--bs-primary)}#trip-list .trip-row-ended>td:nth-child(2){border-inline-start:3px solid var(--bs-success)}#trip-list .trip-state-badge{display:inline-flex;align-items:center;gap:5px;white-space:nowrap;border:1px solid;border-radius:999px;padding:6px 10px;font-size:12px;font-weight:700;line-height:1.2}#trip-list .trip-state-active{color:var(--bs-primary-text-emphasis);background:var(--bs-primary-bg-subtle);border-color:var(--bs-primary-border-subtle)}#trip-list .trip-state-ended{color:var(--bs-success-text-emphasis);background:var(--bs-success-bg-subtle);border-color:var(--bs-success-border-subtle)}#trip-list .trip-state-icon{font-size:11px}
#trip-workspace .user-select-checkbox{appearance:none;width:16px;height:16px;border:2px solid var(--bs-border-color);border-radius:3px;background-color:var(--bs-body-bg);cursor:pointer;vertical-align:middle}#trip-workspace .user-select-checkbox:checked{appearance:auto;accent-color:var(--bs-primary)}#trip-workspace .user-select-checkbox:disabled{opacity:.4;cursor:not-allowed}#trip-workspace{min-width:0;max-width:100%}#trip-workspace .trip-index-table{width:100%;isolation:isolate}#trip-workspace .trip-index-table table{min-width:1510px;table-layout:fixed}#trip-workspace .trip-index-table th:first-child{width:44px}#trip-workspace .trip-index-table th:nth-child(2){width:175px}#trip-workspace .trip-index-table th:nth-child(3){width:185px}#trip-workspace .trip-index-table th:nth-child(4){width:185px}#trip-workspace .trip-index-table th:nth-child(5){width:135px}#trip-workspace .trip-index-table th:nth-child(6){width:210px}#trip-workspace .trip-index-table th:nth-child(7){width:110px}#trip-workspace .trip-index-table th:nth-child(8){width:140px}#trip-workspace .trip-index-table th:nth-child(9){width:140px}#trip-workspace .trip-index-table th:last-child{width:190px}#trip-workspace .trip-index-table td{min-width:0!important;max-width:none!important}#trip-workspace .trip-time-value>span{display:block}#trip-workspace .trip-time-value{white-space:nowrap;font-variant-numeric:tabular-nums;line-height:1.5}#trip-workspace .trip-row-actions .btn{white-space:nowrap;padding:6px 9px}#trip-workspace .trip-index-table:focus-visible{outline:2px solid var(--bs-primary);outline-offset:-2px}@media(max-width:575.98px){#trip-bulk-bar .btn{flex:1 1 auto}}
#trip-route-dialog .trip-modal-header{padding:16px 20px}#trip-route-dialog .trip-modal-body{padding:20px}#trip-route-review{border:0!important;padding:0!important;margin-bottom:16px!important}#trip-route-details{margin-top:20px!important;padding-top:0!important;border-top:0!important}.trip-map-detail-section{border:1px solid var(--bs-border-color);border-radius:10px;padding:12px 14px;margin-bottom:10px}.trip-map-detail-section summary{cursor:pointer}.trip-map-detail-section[open] summary{margin-bottom:4px}#trip-route-dialog .trip-route-map{min-height:300px;height:52dvh}
@media(max-width:575.98px){.trip-modal-header,.trip-modal-body{padding:16px}.trip-view-modal{width:calc(100vw - 16px);max-height:calc(100dvh - 16px)}.trip-route-map{min-height:260px}}

/* Trip map workspace — presentation only. */
#trip-route-dialog.trip-route-premium{width:min(1440px,calc(100vw - 40px));max-height:94dvh;border-radius:20px;box-shadow:0 28px 90px #0f172a45}
#trip-route-dialog .trip-modal-header{padding:20px 24px;background:var(--bs-body-bg);gap:20px}
#trip-route-dialog .trip-route-heading{display:flex;align-items:center;gap:12px;min-width:0}
#trip-route-dialog .trip-route-heading-icon{display:grid;place-items:center;width:44px;height:44px;border-radius:13px;background:var(--bs-primary-bg-subtle);color:var(--bs-primary-text-emphasis);font-size:20px;flex-shrink:0}
#trip-route-dialog .trip-route-header-actions{display:flex;align-items:center;gap:16px;flex-shrink:0}
#trip-route-dialog #trip-route-review{display:flex;align-items:center;gap:16px;margin:0!important;padding:0!important;border:0!important}
#trip-route-dialog .trip-route-close{width:34px;height:34px;display:grid;place-items:center;border-radius:50%;padding:0}
#trip-route-dialog .trip-modal-body{background:var(--bs-tertiary-bg);padding:20px 24px 24px}
#trip-route-dialog #trip-route-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:0 0 20px}
#trip-route-dialog #trip-route-stats>div{width:auto;padding:16px 18px;background:var(--bs-body-bg);border:1px solid var(--bs-border-color);border-radius:13px;min-width:0}
#trip-route-dialog #trip-route-stats strong{font-size:22px!important;font-weight:700;letter-spacing:-.5px;margin-top:6px}
#trip-route-dialog #trip-route-stats>div>span:last-child{font-size:11px;line-height:1.5}
#trip-route-dialog .trip-route-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:20px;align-items:start}
#trip-route-dialog .trip-route-map-panel,#trip-route-dialog .trip-route-evidence-panel{background:var(--bs-body-bg);border:1px solid var(--bs-border-color);border-radius:14px;overflow:hidden}
#trip-route-dialog .trip-route-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;border-bottom:1px solid var(--bs-border-color)}
#trip-route-dialog .trip-route-map{height:55dvh;min-height:380px;border:0;border-radius:0}
#trip-route-dialog .trip-route-map-footer{padding:14px 18px;display:flex;flex-wrap:wrap;gap:10px 20px;border-top:1px solid var(--bs-border-color);font-size:11px}
#trip-route-dialog .trip-route-time-legend,#trip-route-dialog .trip-route-marker-legend{display:flex;flex-wrap:wrap;gap:12px;align-items:center}
#trip-route-dialog .trip-route-time-legend span{display:inline-flex;gap:5px;align-items:center;white-space:nowrap}
#trip-route-dialog .trip-route-time-legend b{width:7px;height:7px;border-radius:50%;display:inline-block}
#trip-route-dialog #trip-map-status{flex-basis:100%;font-size:11px}
#trip-route-dialog .trip-route-sidebar{min-width:0}
#trip-route-dialog .trip-route-evidence-panel{padding:18px;margin-bottom:14px}
#trip-route-dialog #trip-route-odometer{display:grid;gap:10px;margin:0}
#trip-route-dialog #trip-route-odometer>div{padding:0;width:100%}
#trip-route-dialog #trip-route-odometer>div>div{background:var(--bs-tertiary-bg);border:0!important;padding:12px!important;border-radius:10px!important}
#trip-route-dialog #trip-route-odometer strong{font-size:17px;margin-top:3px}
#trip-route-dialog #trip-route-details{margin:0!important;padding:0!important;border:0!important}
#trip-route-dialog .trip-map-detail-section{background:var(--bs-body-bg);border-radius:12px;padding:14px 16px;margin-bottom:10px}
#trip-route-dialog .trip-map-detail-section summary{font-size:13px;list-style-position:outside;margin-left:14px;padding-left:3px}
#trip-route-dialog .trip-map-detail-section .col-lg-3{width:50%}
#trip-route-dialog .trip-map-detail-section dl{margin-bottom:0!important}
#trip-route-dialog #trip-route-review-note{background:var(--bs-body-bg);border-left:3px solid var(--bs-primary);padding:10px 14px;border-radius:8px}
@media(max-width:991.98px){#trip-route-dialog .trip-route-layout{grid-template-columns:minmax(0,1fr)}#trip-route-dialog .trip-route-map{min-height:320px;height:48dvh}#trip-route-dialog #trip-route-odometer{grid-template-columns:repeat(2,minmax(0,1fr))}#trip-route-dialog .trip-route-sidebar{display:block}}
@media(max-width:575.98px){#trip-route-dialog.trip-route-premium{width:calc(100vw - 16px);max-height:96dvh;border-radius:15px}#trip-route-dialog .trip-modal-header{padding:16px;align-items:flex-start;gap:12px;flex-wrap:wrap}#trip-route-dialog .trip-modal-body{padding:14px}#trip-route-dialog .trip-route-header-actions{width:100%;justify-content:space-between}#trip-route-dialog #trip-route-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:14px}#trip-route-dialog #trip-route-stats>div{padding:12px}#trip-route-dialog #trip-route-stats strong{font-size:19px!important}#trip-route-dialog #trip-route-odometer{grid-template-columns:minmax(0,1fr)}#trip-route-dialog .trip-route-map{min-height:300px}#trip-route-dialog .trip-route-layout{gap:14px}}

/* Trips register: use the shared admin palette and consistent control sizing. */
#trip-workspace .trip-index-heading h1{font-weight:700;letter-spacing:-.5px}#trip-workspace .trip-index-heading>div>span{font-size:13px}#trip-workspace .trip-index-heading .btn{min-height:40px;border-radius:9px;padding:9px 15px;font-size:13px}
#trip-workspace>.trip-register-card{border-radius:14px;box-shadow:0 4px 18px #0f172a04;background:var(--bs-body-bg)}
#trip-workspace>.trip-register-card>.card-header{padding:20px;border-bottom:1px solid var(--bs-border-color);background:var(--bs-body-bg)}
#trip-workspace .trip-index-filters{display:grid;grid-template-columns:minmax(220px,2fr) repeat(3,minmax(135px,1fr));gap:16px 12px;align-items:end;margin:0}
#trip-workspace .trip-index-filters>div{width:auto;max-width:none;padding:0;min-width:0}
#trip-workspace .trip-index-filters label{display:flex;flex-direction:column;gap:7px;font-size:12px;font-weight:600;color:var(--bs-secondary-color)}
#trip-workspace .trip-index-filters .form-control,#trip-workspace .trip-index-filters .form-select{min-height:40px;height:40px;border-radius:8px;font-size:13px;font-weight:400;background-color:var(--bs-body-bg);color:var(--bs-body-color);box-shadow:none}
#trip-workspace .trip-index-filters .form-control:focus,#trip-workspace .trip-index-filters .form-select:focus{border-color:var(--bs-primary);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb),.1)}
#trip-workspace .trip-index-filters>div:last-child{grid-column:1/-1;justify-content:flex-end;padding-top:0}
#trip-workspace .trip-index-filters .btn{min-height:36px;padding:7px 14px;border-radius:8px;font-size:12px}
#trip-workspace .trip-index-table{max-height:62dvh;scrollbar-width:thin;scrollbar-color:var(--bs-border-color) transparent}
#trip-workspace .trip-index-table thead th{padding:13px 12px;font-size:11px;font-weight:700;letter-spacing:.035em;border-bottom:1px solid var(--bs-border-color);color:var(--bs-secondary-color)}
#trip-workspace #trip-list td{padding:14px 12px;font-size:13px;border-bottom-color:var(--bs-border-color-translucent)}
#trip-workspace #trip-list td:nth-child(2)>strong{font-size:13px;font-weight:600}#trip-workspace #trip-list td:nth-child(2) .small{font-size:11px;line-height:1.5}
#trip-workspace #trip-list td[colspan]{text-align:left!important;padding:28px 20px!important}#trip-workspace .trip-index-table .trip-select-cell{padding-left:20px}#trip-workspace .trip-index-table th:last-child,#trip-workspace .trip-index-table td:last-child{padding-right:20px}
#trip-workspace #trip-list .trip-state-badge{padding:5px 9px;font-size:11px}#trip-workspace .trip-row-actions .btn{border-radius:7px;font-size:12px;min-height:32px}
#trip-workspace .trip-index-footer{padding:14px 20px;background:var(--bs-body-bg);border-top:1px solid var(--bs-border-color)}#trip-workspace .trip-index-footer .btn{border-radius:7px;font-size:12px;min-height:32px}#trip-workspace #trip-limit{min-height:32px;font-size:12px;border-radius:7px}#trip-workspace #trip-page{min-width:36px;text-align:center;font-variant-numeric:tabular-nums}
@media(max-width:1199.98px){#trip-workspace .trip-index-filters{grid-template-columns:repeat(3,minmax(0,1fr))}#trip-workspace .trip-index-filters>div:first-child{grid-column:1/-1}}
@media(max-width:575.98px){#trip-workspace .trip-index-filters{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}#trip-workspace>.trip-register-card>.card-header{padding:16px}#trip-workspace .trip-index-filters>div:nth-child(4){grid-column:1/-1}#trip-workspace .trip-index-filters>div:last-child .btn{flex:1}#trip-workspace .trip-index-heading{gap:12px!important}#trip-workspace .trip-index-heading>div:last-child{width:100%}#trip-workspace .trip-index-heading>div:last-child .btn{flex:1}#trip-workspace .trip-index-footer{padding:12px 16px}#trip-workspace .trip-index-footer>div{width:100%;justify-content:space-between}}

/* Keep dropdown labels readable within compact controls. */
#trip-workspace .trip-index-filters .form-select{height:auto;min-height:40px;padding:9px 32px 9px 12px;line-height:1.5;color:var(--bs-body-color);text-overflow:ellipsis;background-position:right 12px center}
#trip-workspace #trip-limit{height:auto;min-height:34px;padding:7px 30px 7px 10px;line-height:1.5;color:var(--bs-body-color);background-position:right 10px center}
#trip-workspace select option{color:var(--bs-body-color);background:var(--bs-body-bg);font-weight:400}
.trip-action-menu{padding:6px;min-width:220px;max-width:calc(100vw - 16px);background:var(--bs-body-bg);color:var(--bs-body-color);border:1px solid var(--bs-border-color);border-radius:10px}
.trip-action-menu .dropdown-item{display:block;width:100%;white-space:normal;overflow-wrap:anywhere;text-align:left;font-size:13px;font-weight:400;line-height:1.5;padding:9px 12px;border:0;border-radius:6px;color:var(--bs-body-color);background:transparent;height:auto;min-height:36px}
.trip-action-menu .dropdown-item:hover,.trip-action-menu .dropdown-item:focus-visible{color:var(--bs-primary-text-emphasis);background:var(--bs-primary-bg-subtle);outline:0}

/* Start trip dialog: scoped theme presentation, existing form contract preserved. */
#trip-start-panel.trip-start-premium{width:min(940px,calc(100vw - 32px));max-height:94dvh;border-radius:20px;box-shadow:0 28px 90px #0f172a45;overflow:auto}
#trip-start-panel>.card-header{position:sticky;top:0;z-index:3;background:var(--bs-body-bg);padding:20px 24px;border-bottom:1px solid var(--bs-border-color)}
#trip-start-panel .trip-start-heading-icon{width:44px;height:44px;border-radius:13px;background:var(--bs-primary-bg-subtle);color:var(--bs-primary-text-emphasis);display:grid;place-items:center;font-size:21px;flex-shrink:0}
#trip-start-panel .trip-start-close{width:34px;height:34px;border-radius:50%;padding:0;display:grid;place-items:center}
#trip-start-panel>.card-body{background:var(--bs-tertiary-bg);padding:20px 24px 0}
#trip-start-panel .trip-start-section{background:var(--bs-body-bg);border:1px solid var(--bs-border-color);border-radius:13px;padding:18px 20px;margin-bottom:14px}
#trip-start-panel .trip-start-section h3{font-size:13px;font-weight:700;margin-bottom:18px;display:flex;align-items:center;color:var(--bs-body-color)}
#trip-start-panel .trip-start-section h3 i{color:var(--bs-primary-text-emphasis);font-size:16px}
#trip-start-panel .trip-start-section label:not(.d-flex){font-size:12px;font-weight:600;color:var(--bs-secondary-color)}
#trip-start-panel .trip-start-section label:not(.d-flex)>.form-control,#trip-start-panel .trip-start-section label>.form-select{margin-top:7px}
#trip-start-panel .form-control,#trip-start-panel .form-select{min-height:42px;height:auto;padding:10px 12px;border-radius:8px;font-size:13px;font-weight:400;line-height:1.5;background-color:var(--bs-body-bg);color:var(--bs-body-color);box-shadow:none}
#trip-start-panel .form-select{padding-right:34px;background-position:right 12px center}#trip-start-panel select option{background:var(--bs-body-bg);color:var(--bs-body-color)}
#trip-start-panel input[type=file]{padding:8px 12px}#trip-start-panel input[type=file]::file-selector-button{margin:-8px 12px -8px -12px;padding:10px 12px;background:var(--bs-tertiary-bg);color:var(--bs-body-color)}
#trip-start-panel .form-control:focus,#trip-start-panel .form-select:focus{border-color:var(--bs-primary);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb),.1)}
#trip-start-panel textarea{resize:vertical;min-height:78px}#trip-start-panel .form-label{margin-bottom:8px}
#trip-start-panel #trip-customer-dropdown{border-radius:10px!important;box-shadow:0 5px 18px #0f172a08!important;padding:12px!important}
#trip-start-panel #trip-customer-results .list-group-item{font-size:13px;padding:10px 12px}#trip-start-panel #trip-customer-help:empty,#trip-start-panel #trip-start-error:empty{display:none}
#trip-start-panel .trip-start-footer{position:sticky;bottom:0;z-index:2;display:flex;justify-content:flex-end;background:var(--bs-tertiary-bg);padding:16px 0 20px;border-top:1px solid var(--bs-border-color)}
#trip-start-panel .trip-start-footer .btn{min-height:42px;padding:10px 24px;border-radius:9px;font-size:13px;font-weight:600}
@media(max-width:575.98px){#trip-start-panel.trip-start-premium{width:calc(100vw - 16px);max-height:96dvh;border-radius:15px}#trip-start-panel>.card-header{padding:16px}#trip-start-panel>.card-body{padding:14px 14px 0}#trip-start-panel .trip-start-section{padding:16px;margin-bottom:12px}#trip-start-panel .trip-start-footer{padding:12px 0 16px}#trip-start-panel .trip-start-footer .btn{width:100%}}
</style>
@endsection
@push('scripts')
<script>
(() => {
  const base = @json(url('/admin/trip-data')),
    userId = @json(auth()->id()),
    key = @json($tripMaps['api_key'] ?? config('trips.google_maps_key')),
    mapId = @json($tripMaps['map_id'] ?? config('trips.google_map_id')),
    mapsEnabled = @json($tripMaps['enabled'] ?? true);
  const el = (id) => document.getElementById(id);
  let selected = null,
    page = 1,
    lastPage = 1,
    map = null,
    overlays = [],
    watch = null,
    trackingTrip = null,
    logsPage = 1,
    exportUrl = null,
    mapPromise = null,
    fittedTrip = null,
    loadSequence = 0,
    listSequence = 0;
  const message = (text, error = false) => {
    const box = el("trip-message");
    box.textContent = text;
    el("trip-start-error").textContent =
      error && el("trip-start-panel").open ? text : "";
    el("trip-end-error").textContent =
      error && el("trip-end-dialog").open ? text : "";
    box.className = "alert " + (error ? "alert-danger" : "alert-success");
  };
  async function api(path = "", options = {}) {
    const headers = {
      Accept: "application/json",
      "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
      ...options.headers,
    };
    if (options.body && !(options.body instanceof FormData)) {
      headers["Content-Type"] = "application/json";
      options.body = JSON.stringify(options.body);
    }
    const response = await fetch(base + path, { ...options, cache: "no-store", headers });
    let data;
    try {
      data = await response.json();
    } catch {
      throw new Error(response.status === 401 || response.redirected
        ? "Your session has expired. Refresh the page and sign in again."
        : "The server returned an unreadable response. Please try again.");
    }
    if (!response.ok) {
      if (response.status === 422 && path.endsWith("/end")) endRequest = null;
      throw new Error(
        Object.values(data.errors || {})
          .flat()
          .join(" ") ||
          data.message ||
          "Request failed",
      );
    }
    return data;
  }
  function busy(form, work) {
    const buttons = [...form.querySelectorAll("button")];
    buttons.forEach((b) => (b.disabled = true));
    return work()
      .catch((e) => message(e.message, true))
      .finally(() => buttons.forEach((b) => (b.disabled = false)));
  }
  function textNode(tag, text, className = "") {
    const n = document.createElement(tag);
    n.textContent = text;
    n.className = className;
    return n;
  }
  const date = (value) => new Date(value).toLocaleString();
  const canApprove = @json(auth()->user()->canAny(['trips-approve', 'trips-review-direct-reports']));
  const approvalLabels = {
    draft: "Not submitted",
    pending: "Pending review",
    approved: "Approved",
    rejected: "Rejected",
  };
  function badge(value) {
    const colors = {
      active: "primary",
      completed: "secondary",
      draft: "secondary",
      pending: "warning",
      approved: "success",
      rejected: "danger",
    };
    return textNode(
      "span",
      approvalLabels[value] || value,
      "badge text-bg-" + (colors[value] || "secondary"),
    );
  }
  function action(label, fn, style = "outline-primary") {
    const b = textNode("button", label, "btn btn-sm btn-" + style);
    b.type = "button";
    b.onclick = (e) => {
      e.stopPropagation();
      Promise.resolve()
        .then(fn)
        .catch((e) => message(e.message, true));
    };
    return b;
  }
  function reviewButtons(t) {
    const box = document.createElement("div");
    box.className = "d-flex flex-wrap gap-1";
    const own = Number(t.user_id) === Number(userId);
    if (
      own &&
      t.status === "completed" &&
      ["draft", "rejected"].includes(t.approval_status)
    )
      box.append(
        action(
          t.approval_status === "rejected" ? "Resubmit" : "Submit for review",
          () => reviewDialog(t, "submit"),
        ),
      );
    if (t.can_review === true && t.status === "completed" && t.approval_status === "pending")
      box.append(
        action("Review", () => reviewDialog(t, "review"), "outline-success"),
      );
    return box;
  }
  const bulkTrips = new Map();
  let pageTrips = [];
  const bulkEligible = t => t.can_review === true && t.status === "completed" && t.approval_status === "pending";
  function updateBulkSelection() {
    if (!canApprove) return;
    const eligible = pageTrips.filter(bulkEligible);
    el("trip-selected-count").textContent = bulkTrips.size + (bulkTrips.size === 1 ? " trip selected" : " trips selected");
    el("trip-bulk-bar").classList.toggle("d-none", !bulkTrips.size);
    ["trip-bulk-approve", "trip-bulk-deny", "trip-bulk-clear"].forEach(id => el(id).disabled = !bulkTrips.size);
    const all = el("trip-select-all");
    all.disabled = !eligible.length;
    all.checked = eligible.length > 0 && eligible.every(t => bulkTrips.has(t.id));
    all.indeterminate = bulkTrips.size > 0 && !all.checked;
    el("trip-list").querySelectorAll("[data-trip-select]").forEach(box => {
      box.checked = bulkTrips.has(Number(box.dataset.tripSelect));
      box.closest("tr").classList.toggle("trip-row-selected", box.checked);
    });
  }
  if (canApprove) {
    el("trip-select-all").onchange = e => {
      pageTrips.filter(bulkEligible).forEach(t => e.target.checked ? bulkTrips.set(t.id, t) : bulkTrips.delete(t.id));
      updateBulkSelection();
    };
    el("trip-bulk-clear").onclick = () => {bulkTrips.clear(); updateBulkSelection();};
    const openBulkReview = decision => {
      if (!bulkTrips.size) return;
      reviewDialog({id: "", approval_version: 0}, "review");
      reviewTarget = {mode: "bulk", targets: Array.from(bulkTrips.values()).map(t => ({id:t.id, version:t.approval_version}))};
      el("trip-review-title").textContent = (decision === "approved" ? "Approve " : "Deny ") + bulkTrips.size + " selected trips";
      el("trip-review-info").textContent = "Each decision is checked and recorded separately. Trips changed since selection will be skipped and reported.";
      el("trip-review-decision").value = decision;
      el("trip-review-note-input").required = decision === "rejected";
    };
    el("trip-bulk-approve").onclick = () => openBulkReview("approved");
    el("trip-bulk-deny").onclick = () => openBulkReview("rejected");
  }
  let reviewTarget = null;
  function reviewDialog(t, mode) {
    reviewTarget = { id: t.id, mode, version: t.approval_version };
    el("trip-review-form").reset();
    el("trip-review-note-input").required = false;
    el("trip-review-title").textContent =
      mode === "submit"
        ? "Submit trip #" + t.id + " for review"
        : "Review trip #" + t.id;
    el("trip-review-info").textContent =
      mode === "submit"
        ? "Finish uploading all offline logs and photos before submitting. Evidence is locked while pending or approved."
        : "Approve this completed trip or reject it with a reason. Your decision is recorded in its history.";
    el("trip-decision-field").hidden = mode === "submit";
    el("trip-review-decision").disabled = mode === "submit";
    el("trip-review-save").textContent =
      mode === "submit" ? "Submit for review" : "Save decision";
    el("trip-review-error").textContent = "";
    el("trip-review-dialog").showModal();
  }
  el("trip-review-cancel").onclick = () => el("trip-review-dialog").close();
  el("trip-review-dialog").addEventListener("cancel", event => {
    if (el("trip-review-save").disabled) event.preventDefault();
  });
  el("trip-review-form").onsubmit = async (e) => {
    e.preventDefault();
    const target = { ...reviewTarget };
    const button = el("trip-review-save");
    if (button.disabled) return;
    button.disabled = true;
    try {
      const f = new FormData(e.target);
      if (target.mode === "bulk") {
        let saved = 0;
        const failures = [];
        const note = String(f.get("note") || "").trim();
        if (f.get("decision") === "rejected" && !note) throw new Error("A reason is required to deny trips.");
        el("trip-review-cancel").disabled = true;
        try {
          for (const trip of target.targets) {
            button.textContent = `Saving ${saved + failures.length + 1} of ${target.targets.length}…`;
            try {
              await api("/" + trip.id + "/review", {method: "POST", body: {decision:f.get("decision"), note, approval_version:trip.version}});
              saved++;
            } catch (error) {failures.push("Trip " + trip.id + ": " + error.message);}
          }
          el("trip-review-dialog").close();
          try {await list();} catch (error) {failures.push("Table refresh: " + error.message);}
          message(`${saved} of ${target.targets.length} trips updated.` + (failures.length ? " " + failures.join("; ") : ""), failures.length > 0);
        } finally {
          el("trip-review-cancel").disabled = false;
          button.textContent = "Save decision";
        }
        return;
      }
      await api(
        "/" +
          target.id +
          "/" +
          (target.mode === "submit" ? "submit" : "review"),
        {
          method: "POST",
          body:
            target.mode === "submit"
              ? { note: f.get("note") }
              : {
                  decision: f.get("decision"),
                  note: f.get("note"),
                  approval_version: target.version,
                },
        },
      );
      el("trip-review-dialog").close();
      message(
        target.mode === "submit"
          ? "Trip submitted for review."
          : "Review decision saved.",
      );
      await list();
      if (selected?.id === target.id) await load(target.id);
    } catch (error) {
      el("trip-review-error").textContent = error.message;
    } finally {
      button.disabled = false;
    }
  };
  el("trip-review-decision").onchange = (e) => {
    el("trip-review-note-input").required = e.target.value === "rejected";
  };
  let selectedSummary = null,
    tripMenu = null,
    tripMenuTrigger = null,
    endTimeEdited = false;
  function closeTripMenu(focus = false) {
    tripMenu?.remove();
    tripMenu = null;
    if (tripMenuTrigger) {
      tripMenuTrigger.setAttribute("aria-expanded", "false");
      if (focus) tripMenuTrigger.focus();
    }
    tripMenuTrigger = null;
  }
  function closeTripDialogs(except) {
    [
      "trip-detail",
      "trip-route-dialog",
      "trip-logs-dialog",
      "trip-end-dialog",
    ].forEach((id) => {
      if (id !== except && el(id).open) el(id).close();
    });
  }
  const tripCaption = (t) =>
    `#${t.id} · ${t.employee?.name || "Employee"}${t.purpose ? " · " + t.purpose : ""}`;
  async function openTrip(id) {
    closeTripMenu();
    closeTripDialogs("trip-detail");
    if (await load(id) === false || selected?.id !== id) return;
    el("trip-detail").showModal();
  }
  function renderRouteDetails() {
    if (!selected || !selectedSummary) return;
    const t = selected, summary = selectedSummary, root = el("trip-route-details");
    const evidence = el("trip-route-odometer");
    evidence.replaceChildren();
    [["start", "Start km", t.start_odometer_km], ["end", "End km", t.end_odometer_km]].forEach(([kind, label, reading]) => {
      const col = textNode("div", "", "col-12 col-sm-6");
      const card = textNode("div", "", "border rounded p-3 d-flex align-items-center justify-content-between flex-wrap gap-2 h-100");
      const value = textNode("div", "", "small");
      value.append(textNode("span", label, "d-block text-body-secondary"), textNode("strong", reading == null ? "Not entered" : reading + " km", "d-block"));
      const thumbnails = textNode("div", "", "d-flex flex-wrap gap-2");
      const photos = (t.photos || []).filter(photo => photo.kind === kind);
      photos.forEach(photo => {
        const link = document.createElement("a");
        link.href = base + "/" + t.id + "/photos/" + photo.id;
        link.target = "_blank"; link.rel = "noopener";
        link.title = "View " + kind + " odometer photo";
        link.setAttribute("aria-label", link.title);
        const image = document.createElement("img");
        image.src = link.href; image.alt = kind + " odometer";
        image.loading = "lazy";
        image.style.cssText = "width:64px;height:48px;object-fit:contain;border:1px solid var(--bs-border-color);border-radius:6px;background:var(--bs-tertiary-bg)";
        link.append(image); thumbnails.append(link);
      });
      if (!photos.length) thumbnails.append(textNode("span", "No photo", "small text-body-secondary"));
      card.append(value, thumbnails); col.append(card); evidence.append(col);
    });
    root.replaceChildren();
    const grid = textNode("dl", "", "row g-3 mb-4");
    const field = (label, value) => {
      const cell = textNode("div", "", "col-6 col-lg-3");
      cell.append(textNode("dt", label, "small text-body-secondary fw-normal"), textNode("dd", value == null || value === "" ? "Not available" : String(value), "small fw-semibold mb-0 text-break"));
      grid.append(cell);
    };
    field("Trip", t.id);
    field("Employee", t.employee?.name);
    field("Employee code", t.employee?.employee_id);
    field("Reporting manager", t.employee?.manager?.name || "Not assigned");
    field("Trip status", t.status === "active" ? "In progress" : "Ended");
    field("Purpose", t.purpose);
    field("Vehicle", t.vehicle_type_name);
    field("Registration", t.vehicle_registration);
    field("Started", t.started_at ? date(t.started_at) : null);
    field("Ended", t.ended_at ? date(t.ended_at) : "In progress");
    field("Duration", Math.floor(summary.duration_seconds / 3600) + " h " + Math.floor(summary.duration_seconds % 3600 / 60) + " min");
    field("GPS distance", summary.gps_distance_km + " km");
    field("Start odometer", t.start_odometer_km == null ? null : t.start_odometer_km + " km");
    field("End odometer", t.end_odometer_km == null ? null : t.end_odometer_km + " km");
    field("Odometer difference", summary.odometer_distance_km == null ? null : summary.odometer_distance_km + " km");
    field("Logs / excluded / gaps", `${t.logs_count ?? "—"} / ${summary.excluded_logs} / ${summary.route_gaps}`);
    field("Approval", approvalLabels[t.approval_status] || t.approval_status);
    field("Submitted", t.submitted_at ? date(t.submitted_at) : "Not submitted");
    field("Reviewed by", t.reviewer?.name);
    field("Reviewed", t.reviewed_at ? date(t.reviewed_at) : "Not reviewed");
    const overview = document.createElement("details");
    overview.className = "trip-map-detail-section";
    overview.append(textNode("summary", "Trip information", "fw-semibold small"), grid);
    grid.classList.add("mt-2");
    root.append(overview);
    const section = title => {
      const disclosure = document.createElement("details");
      disclosure.className = "trip-map-detail-section";
      const box = textNode("div", "", "pt-3");
      disclosure.append(textNode("summary", title, "fw-semibold small"), box);
      root.append(disclosure);
      return box;
    };
    const notes = section("Notes");
    const noteText = textNode("p", t.notes || "No trip notes.", "small mb-0 text-break");
    noteText.style.whiteSpace = "pre-wrap"; notes.append(noteText);
    if (!t.notes) notes.parentElement?.remove();
    const visits = section("Customers / businesses" + (t.visits?.length ? " · " + t.visits.length : ""));
    if (!t.visits?.length) visits.append(textNode("p", "No customers linked.", "small text-body-secondary"));
    (t.visits || []).forEach(v => {
      const row = textNode("div", "", "border rounded p-3 mb-2 small");
      row.append(textNode("strong", v.customer_name || "Name not available", "d-block"));
      if (v.business_name) row.append(textNode("div", v.business_name));
      row.append(textNode("div", "Status: " + v.status + (v.visited_at ? " · " + date(v.visited_at) : ""), "text-body-secondary"));
      if (v.notes) row.append(textNode("div", v.notes, "mt-1 text-break"));
      visits.append(row);
    });
    if (!t.visits?.length) visits.parentElement?.remove();
    const telemetry = section("Latest device status");
    const l = summary.last_log;
    if (!l) telemetry.append(textNode("p", "No logs received.", "small text-body-secondary"));
    else {
      const yesNo = (v,yes,no) => v == null ? "Unknown" : v ? yes : no;
      const readings = [
        ["Recorded", date(l.recorded_at)], ["Received", date(l.received_at)],
        ["Location", l.latitude == null || l.longitude == null ? "Unknown" : `${l.latitude}, ${l.longitude}`],
        ["Accuracy", l.accuracy_m == null ? "Unknown" : l.accuracy_m + " m"],
        ["Speed", l.speed_mps == null ? "Unknown" : (l.speed_mps * 3.6).toFixed(1) + " km/h"],
        ["Battery", l.battery_percent == null ? "Unknown" : l.battery_percent + "%"],
        ["Charging", yesNo(l.is_charging,"Yes","No")], ["Internet",yesNo(l.is_online,"Online","Offline")],
        ["GPS",yesNo(l.gps_enabled,"On","Off")], ["Mock location",yesNo(l.is_mock_location,"Yes","No")],
        ["Network",l.network_type || "Unknown"], ["Device",l.device_id || "Unknown"],
        ["Heading / altitude",(l.heading ?? "—") + "° / " + (l.altitude_m ?? "—") + " m"],
        ["App / OS",[l.metadata?.app_version,l.metadata?.os].filter(Boolean).join(" · ") || "Unknown"], ["Event",l.event],
      ];
      const readingsGrid=textNode("div","","row g-2");
      readings.forEach(([label,value])=>{const item=textNode("div","","col-6 col-lg-3 small");item.append(textNode("span",label,"d-block text-body-secondary"),textNode("span",value,"text-break"));readingsGrid.append(item);});
      telemetry.append(readingsGrid);
    }
    if (!l) telemetry.parentElement?.remove();
    const photos=section("Photos" + (t.photos?.length ? " · " + t.photos.length : ""));
    const photoGrid=textNode("div","","d-flex flex-wrap gap-3");
    if(!t.photos?.length) photos.append(textNode("p","No photos uploaded.","small text-body-secondary"));
    (t.photos || []).forEach(p=>{
      const card=textNode("div","","small");card.style.maxWidth="180px";
      const link=document.createElement("a");link.href=base+"/"+t.id+"/photos/"+p.id;link.target="_blank";link.rel="noopener";
      const img=document.createElement("img");img.src=link.href;img.alt=p.caption || p.kind+" photo";img.loading="lazy";img.style.cssText="width:140px;height:100px;object-fit:contain;border:1px solid var(--bs-border-color);border-radius:8px";
      link.append(img);card.append(link,textNode("div",p.kind.replaceAll("_"," "),"fw-semibold mt-1"));
      if(p.odometer_km!=null)card.append(textNode("div",p.odometer_km+" km"));
      if(p.captured_at)card.append(textNode("div",date(p.captured_at),"text-body-secondary"));
      if(p.caption)card.append(textNode("div",p.caption,"text-break"));photoGrid.append(card);
    });photos.append(photoGrid);
    if (!t.photos?.length) photos.parentElement?.remove();
    const history=section("Approval history");
    (t.reviews || []).forEach(r=>history.append(textNode("div",date(r.created_at)+" · "+(r.actor?.name || "Former employee")+" · "+r.action+(r.note?" · "+r.note:""),"small border-start ps-3 py-2 text-break")));
    if(!t.reviews?.length) history.parentElement?.remove();
  }
  function renderRouteReview() {
    if (!selected) return;
    const context = el("trip-route-context");
    context.replaceChildren();
    context.append(textNode("div", "Vehicle: " + (selected.vehicle_type_name || "Not selected") + (selected.vehicle_registration ? " · " + selected.vehicle_registration : "") + " · Reporting manager: " + (selected.employee?.manager?.name || "Not assigned") + " · Approval: " + selected.approval_status));
    context.append(textNode("div", "Odometer: " + (selected.start_odometer_km ?? "—") + " → " + (selected.end_odometer_km ?? "—") + " km"));
    context.append(textNode("div", "Customers / businesses: " + ((selected.visits || []).map(v => (v.business_name ? v.business_name + " · " : "") + v.customer_name + " (" + v.status + ")").join("; ") || "None selected")));
    const bar = el("trip-route-review");
    bar.replaceChildren(badge(selected.approval_status));
    const own = Number(selected.user_id) === Number(userId);
    const actions = textNode("div", "", "d-flex gap-2 flex-wrap");
    if (selected.can_review === true && selected.status === "completed" && selected.approval_status === "pending") {
      const choose = decision => {
        reviewDialog(selected, "review");
        el("trip-review-decision").value = decision;
        el("trip-review-note-input").required = decision === "rejected";
        el("trip-review-title").textContent = (decision === "approved" ? "Approve trip " : "Deny trip ") + selected.id;
      };
      actions.append(action("Approve", () => choose("approved"), "success"), action("Deny", () => choose("rejected"), "outline-danger"));
    } else {
      actions.append(reviewButtons(selected));
    }
    bar.append(actions);
    renderRouteDetails();
    const note = el("trip-route-review-note");
    note.textContent = selected.review_note ? (selected.reviewer?.name || "Reviewer") + ": " + selected.review_note : "";
    note.classList.toggle("d-none", !selected.review_note);
  }
  async function openRoute(id) {
    closeTripMenu();
    closeTripDialogs("trip-route-dialog");
    if (await load(id) === false || selected?.id !== id) return;
    el("trip-route-title").textContent = "Trip " + id;
    el("trip-route-meta").textContent =
      (selected.employee?.name || "Employee") + " · " + (selected.status === "active" ? "In progress" : "Ended");
    renderRouteReview();
    el("trip-route-dialog").showModal();
    fittedTrip = null;
    await draw(selectedSummary, id);
  }
  async function openLogs(id) {
    closeTripMenu();
    closeTripDialogs("trip-logs-dialog");
    if (await load(id) === false || selected?.id !== id) return;
    el("trip-logs-title").textContent = "Trip logs · #" + id;
    el("trip-logs-meta").textContent = tripCaption(selected);
    el("trip-logs-dialog").showModal();
    logsPage = 1;
    el("trip-logs").replaceChildren();
    el("trip-log-count").textContent = "Loading logs…";
    await timeline(id);
  }
  function localDateTime(value) {
    const d = new Date(value);
    const pad = (n) => String(n).padStart(2, "0");
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  }
  async function openEnd(id) {
    closeTripMenu();
    closeTripDialogs("trip-end-dialog");
    if (await load(id) === false || selected?.id !== id) return;
    if (
      Number(selected.user_id) !== Number(userId) ||
      selected.status !== "active"
    )
      throw new Error("Only the owner can end an active trip.");
    el("trip-end").reset();
    endRequest = null;
    endTimeEdited = false;
    el("trip-end-error").textContent = "";
    el("trip-end-title").textContent = "End trip · #" + id;
    el("trip-end-context").textContent =
      tripCaption(selected) +
      " · Started " +
      date(selected.started_at) +
      " · Starting odometer " +
      (selected.start_odometer_km === null
        ? "not entered"
        : selected.start_odometer_km + " km");
    el("trip-ended-at").value = localDateTime(new Date());
    el("trip-ended-at").min = localDateTime(selected.started_at);
    el("trip-ended-at").max = localDateTime(new Date());
    el("trip-end").elements.end_odometer_km.min =
      selected.start_odometer_km ?? 0;
    validateEndOdometer();
    el("trip-end-dialog").showModal();
  }
  function tripDropdown(t) {
    const trigger = action("", () => {
      if (tripMenuTrigger === trigger) closeTripMenu();
      else showTripMenu(t, trigger);
    }, "outline-secondary");
    trigger.append(textNode("i", "", "bi bi-three-dots"));
    trigger.classList.add("trip-view-trigger", "dropdown-toggle");
    trigger.title = "Trip actions";
    trigger.setAttribute("aria-label", "View trip options for #" + t.id);
    trigger.setAttribute("aria-haspopup", "menu");
    trigger.setAttribute("aria-expanded", "false");
    trigger.onkeydown = (e) => {
      if (e.key === "ArrowDown") {
        e.preventDefault();
        showTripMenu(t, trigger);
      }
    };
    return trigger;
  }
  function showTripMenu(t, trigger) {
    closeTripMenu();
    tripMenuTrigger = trigger;
    trigger.setAttribute("aria-expanded", "true");
    tripMenu = textNode(
      "div",
      "",
      "dropdown-menu show shadow trip-action-menu",
    );
    tripMenu.setAttribute("role", "menu");
    tripMenu.setAttribute("aria-label", "Trip #" + t.id + " actions");
    const add = (label, fn) => {
      const b = textNode("button", label, "dropdown-item");
      b.type = "button";
      b.setAttribute("role", "menuitem");
      b.tabIndex = -1;
      b.onclick = () => {
        closeTripMenu();
        Promise.resolve()
          .then(fn)
          .catch((e) => message(e.message, true));
      };
      tripMenu.append(b);
    };
    add("View route logs", () => openLogs(t.id));
    add("Update trip details", () => openTrip(t.id));
    const own = Number(t.user_id) === Number(userId);
    if (own && t.status === "active") add("End trip", () => openEnd(t.id));
    if (
      own &&
      t.status === "completed" &&
      ["draft", "rejected"].includes(t.approval_status)
    )
      add(
        t.approval_status === "rejected"
          ? "Resubmit for review"
          : "Submit for review",
        () => reviewDialog(t, "submit"),
      );
    if (t.can_review === true && t.status === "completed" && t.approval_status === "pending")
      add("Review on map", () => openRoute(t.id));
    document.body.append(tripMenu);
    const rect = trigger.getBoundingClientRect(),
      box = tripMenu.getBoundingClientRect();
    tripMenu.style.left =
      Math.max(
        8,
        Math.min(rect.right - box.width, innerWidth - box.width - 8),
      ) + "px";
    tripMenu.style.top =
      Math.max(
        8,
        rect.bottom + box.height + 6 > innerHeight
          ? rect.top - box.height - 6
          : rect.bottom + 6,
      ) + "px";
    const items = [...tripMenu.querySelectorAll("button")];
    items[0].focus();
    tripMenu.onkeydown = (e) => {
      if (e.key === "Escape") {
        e.preventDefault();
        closeTripMenu(true);
      } else if (e.key === "Tab") closeTripMenu();
      else if (["ArrowDown", "ArrowUp", "Home", "End"].includes(e.key)) {
        e.preventDefault();
        const index = items.indexOf(document.activeElement);
        items[
          e.key === "Home"
            ? 0
            : e.key === "End"
              ? items.length - 1
              : (index + (e.key === "ArrowDown" ? 1 : -1) + items.length) %
                items.length
        ].focus();
      }
    };
  }
  document.addEventListener("pointerdown", (e) => {
    if (
      tripMenu &&
      !tripMenu.contains(e.target) &&
      !tripMenuTrigger.contains(e.target)
    )
      closeTripMenu();
  });
  document.addEventListener(
    "scroll",
    (e) => {
      if (tripMenu && !tripMenu.contains(e.target)) closeTripMenu();
    },
    true,
  );
  window.addEventListener("resize", () => closeTripMenu());
  document
    .querySelectorAll("[data-trip-close]")
    .forEach((b) => (b.onclick = () => el(b.dataset.tripClose).close()));
  el("trip-route-dialog").addEventListener("close", stopTracking);
  el("trip-route-logs").onclick = () => {
    if (selected) openLogs(selected.id).catch((e) => message(e.message, true));
  };
  el("trip-logs-route").onclick = () => {
    if (selected) openRoute(selected.id).catch((e) => message(e.message, true));
  };
  el("trip-ended-at").oninput = () => {
    endTimeEdited = true;
    endRequest = null;
  };
  setInterval(() => {
    if (el("trip-end-dialog").open) {
      const now = localDateTime(new Date());
      el("trip-ended-at").max = now;
      if (!endTimeEdited) el("trip-ended-at").value = now;
    }
  }, 1000);
  function tripDateRange(preset, today) {
    const end = new Date(today + "T00:00:00Z");
    const start = new Date(end);
    if (preset === "yesterday") {
      start.setUTCDate(start.getUTCDate() - 1);
      end.setUTCDate(end.getUTCDate() - 1);
    } else if (preset === "week")
      start.setUTCDate(start.getUTCDate() - ((start.getUTCDay() + 6) % 7));
    else if (preset === "month") start.setUTCDate(1);
    if (!["today", "yesterday", "week", "month"].includes(preset)) return null;
    return {
      from: start.toISOString().slice(0, 10),
      to: end.toISOString().slice(0, 10),
    };
  }
  function tripToday() {
    const parts = new Intl.DateTimeFormat("en-CA", {
      timeZone: @json(config('app.timezone')),
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
    }).formatToParts(new Date());
    const part = (type) => parts.find((p) => p.type === type).value;
    return part("year") + "-" + part("month") + "-" + part("day");
  }
  async function list() {
    const sequence = ++listSequence;
    closeTripMenu();
    const params = new URLSearchParams(new FormData(el("trip-filter")));
    const range = tripDateRange(el("trip-date-range").value, tripToday());
    if (range) {
      params.set("from", range.from);
      params.set("to", range.to);
    }
    if (el("trip-date-range").value === "custom") {
      const from = params.get("from"), to = params.get("to");
      if (!from || !to || to < from || (new Date(to + "T00:00:00Z") - new Date(from + "T00:00:00Z")) / 86400000 > 30)
        throw new Error("Select a custom range of up to one month (31 days including both dates).");
    }
    params.set("page", page);
    params.set("limit", el("trip-limit").value);
    const [data] = await Promise.all([api("?" + params), refreshActiveTrip()]);
    if (sequence !== listSequence) return;
    lastPage = data.last_page;
    if (page > lastPage) {
      page = lastPage;
      return list();
    }
    el("trip-page").textContent = page + " / " + lastPage;
    el("trip-total").textContent =
      `${data.total} trips · ${data.from ?? 0}–${data.to ?? 0}`;
    el("trip-prev").disabled = page <= 1;
    el("trip-next").disabled = page >= lastPage;
    el("trip-list").replaceChildren();
    pageTrips = data.data;
    bulkTrips.clear();
    data.data.forEach((t) => {
      const tr = document.createElement("tr");
      tr.classList.add(t.status === "active" ? "trip-row-active" : "trip-row-ended");
      tr.style.cursor = "pointer";
      tr.tabIndex = 0;
      tr.setAttribute("aria-label", "View trip #" + t.id);
      tr.onclick = event => {
        if (event.target.closest("button, input, select, textarea, a, label, .trip-select-cell")) return;
        if (window.getSelection()?.toString()) return;
        openTrip(t.id).catch((e) => message(e.message, true));
      };
      tr.onkeydown = (e) => {
        if (e.target === tr && e.key === "Enter") {
          e.preventDefault();
          tr.click();
        }
      };
      const td = () => {
        const d = document.createElement("td");
        tr.append(d);
        return d;
      };
      const selectionCell = td();
      selectionCell.className = "trip-select-cell";
      selectionCell.onclick = event => event.stopPropagation();
      if (canApprove) {
        const checkbox = document.createElement("input");
        checkbox.type = "checkbox";
        checkbox.className = "user-select-checkbox";
        checkbox.dataset.tripSelect = t.id;
        checkbox.disabled = !bulkEligible(t);
        checkbox.setAttribute("aria-label", "Select trip " + t.id);
        checkbox.title = checkbox.disabled ? "Only completed, submitted trips you are authorized to review can be selected" : "Select for bulk review";
        checkbox.onclick = e => e.stopPropagation();
        checkbox.onchange = () => {checkbox.checked ? bulkTrips.set(t.id, t) : bulkTrips.delete(t.id); updateBulkSelection();};
        selectionCell.append(checkbox);
      }
      const who = td();
      who.append(
        textNode(
          "strong",
          t.id + " · " + (t.employee?.name || "Employee"),
          "d-block",
        ),
        textNode(
          "span",
          t.employee?.employee_id || "",
          "small text-body-secondary",
        ),
      );
      const manager = t.employee?.manager;
      who.append(textNode("span", "Reporting manager: " + (manager?.name || "Not assigned"), "d-block small text-body-secondary mt-1"));
      const times = td();
      times.style.minWidth = "165px";
      const startTime = textNode("div", "", "d-flex align-items-start gap-2 small mb-2");
      const startIcon = textNode("span", "▶", "fw-semibold text-success-emphasis text-nowrap");
      startIcon.title = "Start";
      startIcon.setAttribute("aria-label", "Start");
      startTime.append(startIcon, textNode("span", date(t.started_at), "trip-time-value"));
      const endTime = textNode("div", "", "d-flex align-items-start gap-2 small");
      const endIcon = textNode("span", "⚑", "fw-semibold text-danger-emphasis text-nowrap");
      endIcon.title = "End";
      endIcon.setAttribute("aria-label", "End");
      endTime.append(endIcon, textNode("span", t.ended_at ? date(t.ended_at) : "Not ended · In progress", t.ended_at ? "trip-time-value" : "text-primary-emphasis"));
      times.append(startTime, endTime);
      times.querySelectorAll(".trip-time-value").forEach(value => {
        const raw = value === startTime.querySelector(".trip-time-value") ? t.started_at : t.ended_at;
        const timestamp = new Date(raw);
        value.replaceChildren(textNode("span", timestamp.toLocaleDateString(), "d-block"), textNode("span", timestamp.toLocaleTimeString([], {hour:"2-digit",minute:"2-digit"}), "d-block text-body-secondary"));
      });
      td().append(textNode("span", t.purpose || "—"));
      const vehicleCell = td();
      const vehicleLabel = textNode("span", "", "d-flex align-items-center gap-2");
      if (t.vehicle_type_name) {
        const name = t.vehicle_type_name.toLowerCase();
        const icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        icon.setAttribute("viewBox", "0 0 24 24");
        icon.setAttribute("width", "18"); icon.setAttribute("height", "18");
        icon.setAttribute("fill", "none"); icon.setAttribute("stroke", "currentColor");
        icon.setAttribute("stroke-width", "1.7"); icon.setAttribute("stroke-linecap", "round");
        icon.setAttribute("stroke-linejoin", "round"); icon.setAttribute("aria-hidden", "true");
        icon.style.flexShrink = "0";
        const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
        path.setAttribute("d", /bike|motor|two.wheel|scooter|cycle/.test(name)
          ? "M8 17a4 4 0 1 1-8 0 4 4 0 0 1 8 0m16 0a4 4 0 1 1-8 0 4 4 0 0 1 8 0M4 17l5-9 5 9H4m5-9h8l3 9M16 4h3l1 4M7 8H5"
          : /bus|public|transport|train/.test(name)
            ? "M5 20v2m14-2v2M4 11h16M12 4v7M7 16h1m8 0h1M6 3h12a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"
            : /car|four.wheel|van|taxi/.test(name)
              ? "M5 17H3v-6l3-6h12l3 6v6h-2M9 17h6M3 11h18M9 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0m10 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0"
              : "M12 21s7-6 7-12a7 7 0 1 0-14 0c0 6 7 12 7 12Zm3-12a3 3 0 1 1-6 0 3 3 0 0 1 6 0");
        icon.append(path); vehicleLabel.append(icon);
      }
      vehicleLabel.append(textNode("span", t.vehicle_type_name || "—"));
      vehicleCell.append(vehicleLabel, textNode("span", t.vehicle_registration || "", "small text-body-secondary"));
      const visits = td();
      visits.style.minWidth = "180px";
      if (!t.visits?.length) visits.textContent = "—";
      else {
        t.visits
          .slice(0, 3)
          .forEach((v) =>
            visits.append(
              textNode(
                "div",
                v.business_name
                  ? `${v.business_name} · ${v.customer_name}`
                  : v.customer_name,
                "small",
              ),
            ),
          );
        if (t.visits.length > 3)
          visits.append(
            textNode(
              "span",
              "+" + (t.visits.length - 3) + " more",
              "small text-primary",
            ),
          );
        visits.append(
          textNode(
            "span",
            `${t.visits.filter((v) => v.status === "visited").length}/${t.visits.length} visited`,
            "d-block small text-body-secondary",
          ),
        );
      }
      const odo = td();
      odo.textContent =
        t.start_odometer_km !== null && t.end_odometer_km !== null
          ? (Number(t.end_odometer_km) - Number(t.start_odometer_km)).toFixed(2)
          : "—";
      const tripStatus = td();
      const active = t.status === "active";
      const statusBadge = textNode("span", "", "trip-state-badge " + (active ? "trip-state-active" : "trip-state-ended"));
      const statusIcon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      statusIcon.setAttribute("viewBox", "0 0 24 24");
      statusIcon.setAttribute("width", "15");
      statusIcon.setAttribute("height", "15");
      statusIcon.setAttribute("fill", "none");
      statusIcon.setAttribute("stroke", "currentColor");
      statusIcon.setAttribute("stroke-width", "2");
      statusIcon.setAttribute("stroke-linecap", "round");
      statusIcon.setAttribute("stroke-linejoin", "round");
      statusIcon.classList.add("trip-state-icon");
      const symbol = document.createElementNS("http://www.w3.org/2000/svg", "path");
      symbol.setAttribute("d", active
        ? "M5 16H3v-5l2-4h11l3 4v5h-2M7 16h6M3 11h16M6 7l-1 4m9-4 2 4M21 7h2m-2 4h2M1 4h3"
        : "M5 21V3m0 1c4-3 9 3 14 0v10c-5 3-10-3-14 0m5-9v8m5-7v8M5 9c4-3 9 3 14 0");
      statusIcon.append(symbol);
      if (active) {
        [6, 16].forEach((x) => {
          const wheel = document.createElementNS("http://www.w3.org/2000/svg", "circle");
          wheel.setAttribute("cx", String(x));
          wheel.setAttribute("cy", "16");
          wheel.setAttribute("r", "2");
          statusIcon.append(wheel);
        });
      }
      statusIcon.setAttribute("aria-hidden", "true");
      statusBadge.append(statusIcon, document.createTextNode(active ? " In progress" : " Ended"));
      tripStatus.append(statusBadge);
      const approval = td();
      approval.append(badge(t.approval_status));
      if (t.reviewer)
        approval.append(
          textNode(
            "span",
            t.reviewer.name,
            "d-block small text-body-secondary",
          ),
        );
      const actions = td();
      actions.className = "text-end";
      const actionButtons = textNode("div", "", "d-flex justify-content-end gap-2 trip-row-actions");
      const viewMap = action("", () => openRoute(t.id), "outline-secondary");
      const mapIcon = textNode("i", "", "bi bi-map me-1");
      mapIcon.setAttribute("aria-hidden", "true");
      viewMap.append(mapIcon, document.createTextNode("View map"));
      viewMap.setAttribute("aria-label", "View map for trip " + t.id);
      actionButtons.append(viewMap, tripDropdown(t));
      actions.append(actionButtons);
      el("trip-list").append(tr);
    });
    updateBulkSelection();
    if (!data.data.length) {
      const tr = document.createElement("tr");
      const td = textNode(
        "td",
        "No trips match these filters.",
        "text-center p-4 text-body-secondary",
      );
      td.colSpan = 10;
      tr.append(td);
      el("trip-list").append(tr);
    }
  }
  function details(t, own) {
    el("trip-detail-meta").textContent =
      `Started ${date(t.started_at)} · ${t.ended_at ? "Ended " + date(t.ended_at) : "In progress"} · ${t.vehicle_type_name || "Vehicle not specified"}${t.vehicle_registration ? " · " + t.vehicle_registration : ""} · ${approvalLabels[t.approval_status] || "Not submitted"}`;
    if (t.notes)
      el("trip-detail-meta").append(textNode("div", t.notes, "mt-1"));
    el("trip-detail-actions").replaceChildren(reviewButtons(t));
    el("trip-review-note").classList.toggle("d-none", !t.review_note);
    el("trip-review-note").textContent = t.review_note
      ? `${t.reviewer?.name || "Reviewer"}: ${t.review_note}`
      : "";
    el("trip-review-history").replaceChildren();
    (t.reviews || []).forEach((r) =>
      el("trip-review-history").append(
        textNode(
          "div",
          `${date(r.created_at)} · ${r.actor?.name || "Former employee"} · ${r.action}${r.note ? " · " + r.note : ""}`,
          "border-start ps-3 py-1",
        ),
      ),
    );
    if (!t.reviews?.length)
      el("trip-review-history").textContent = "Not submitted for review.";
    el("trip-visits").replaceChildren(
      textNode("h3", "Customers / businesses to meet", "h6"),
    );
    const editable =
      own && !["pending", "approved"].includes(t.approval_status);
    (t.visits || []).forEach((v) => {
      const row = document.createElement("div");
      row.className = "border rounded p-2 mb-2";
      row.append(
        textNode(
          "strong",
          v.business_name
            ? `${v.business_name} · ${v.customer_name}`
            : v.customer_name,
          "d-block small",
        ),
      );
      if (editable) {
        const form = document.createElement("form");
        form.className = "d-flex flex-wrap gap-2 mt-2";
        const select = document.createElement("select");
        select.name = "status";
        select.className = "form-select form-select-sm";
        select.style.width = "130px";
        select.setAttribute(
          "aria-label",
          "Visit status for " + v.customer_name,
        );
        ["planned", "visited", "skipped"].forEach((value) => {
          const o = textNode("option", value);
          o.value = value;
          select.append(o);
        });
        select.value = v.status;
        const notes = document.createElement("input");
        notes.name = "notes";
        notes.value = v.notes || "";
        notes.maxLength = 3000;
        notes.className = "form-control form-control-sm";
        notes.placeholder = "Visit notes";
        notes.setAttribute("aria-label", "Visit notes for " + v.customer_name);
        notes.style.flex = "1 1 180px";
        const save = textNode(
          "button",
          "Save visit",
          "btn btn-sm btn-outline-primary",
        );
        form.append(select, notes, save);
        form.onsubmit = (e) => {
          e.preventDefault();
          busy(form, async () => {
            await api("/" + t.id + "/visits/" + v.id, {
              method: "PATCH",
              body: { status: select.value, notes: notes.value },
            });
            await list();
            await load(t.id);
            message("Visit updated.");
          });
        };
        row.append(form);
      } else
        row.append(
          textNode(
            "span",
            `${v.status}${v.notes ? " · " + v.notes : ""}`,
            "small text-body-secondary",
          ),
        );
      if (v.visited_at)
        row.append(
          textNode(
            "span",
            "Visited " + date(v.visited_at),
            "d-block small text-body-secondary",
          ),
        );
      el("trip-visits").append(row);
    });
    if (!t.visits?.length)
      el("trip-visits").append(
        textNode(
          "p",
          "No customers linked to this trip.",
          "small text-body-secondary mb-0",
        ),
      );
  }
  const selectedCustomers = new Map();
  let customerPage = 1,
    customerCanSelect = false,
    customerQuerySequence = 0,
    customerSearchTimer = null;
  const customerResults = new Map();
  function customerIdentity(c) {
    const clean = (value) => {
      const text = String(value ?? "").trim();
      return /^[\s\-–—.]*$/u.test(text) ? "" : text;
    };
    const business = clean(c.company_name);
    const name =
      [c.firstname, c.middlename, c.lastname]
        .map(clean)
        .filter(Boolean)
        .join(" ") ||
      clean(c.name) ||
      business ||
      "Name not available";
    const mobile = clean(c.phone) || "No mobile number";
    const details = [
      business && business !== name ? business : "",
      mobile,
      c.party_code,
    ]
      .filter(Boolean)
      .join(" · ");
    return { name, details, label: name + " · " + details };
  }
  function customerChips() {
    el("trip-customer-selected").replaceChildren();
    el("trip-customer-summary").textContent = selectedCustomers.size
      ? customerIdentity(selectedCustomers.values().next().value).name +
        (selectedCustomers.size > 1
          ? " +" + (selectedCustomers.size - 1)
          : "") +
        " (" +
        selectedCustomers.size +
        " selected)"
      : "Select customers or businesses";
    selectedCustomers.forEach((c) => {
      el("trip-customer-selected").append(
        action(
          customerIdentity(c).label + " ×",
          () => {
            selectedCustomers.delete(c.id);
            customerChips();
            updateCustomerCheckboxes();
          },
          "secondary",
        ),
      );
    });
  }
  function updateCustomerCheckboxes() {
    el("trip-customer-results")
      .querySelectorAll('input[type="checkbox"]')
      .forEach((input) => {
        input.checked = selectedCustomers.has(Number(input.dataset.customerId));
      });
    const visible = [...customerResults.keys()];
    const checked = visible.filter((id) => selectedCustomers.has(id)).length;
    const all = el("trip-customer-select-visible");
    all.checked = visible.length > 0 && checked === visible.length;
    all.indeterminate = checked > 0 && checked < visible.length;
    all.disabled = !customerCanSelect || !visible.length;
    el("trip-customer-clear").disabled = !selectedCustomers.size;
    el("trip-customer-help").textContent = customerCanSelect
      ? selectedCustomers.size +
        " selected. Select up to 100 customers or businesses."
      : "Customer access permission is needed to link customers. You can still start a trip.";
  }
  function customerDropdown(open) {
    el("trip-customer-dropdown").classList.toggle("d-none", !open);
    el("trip-customer-toggle").setAttribute("aria-expanded", String(open));
    if (open) el("trip-customer-search").focus();
  }
  async function searchCustomers(append = false) {
    if (!customerCanSelect) return;
    const sequence = ++customerQuerySequence;
    if (!append) customerPage = 1;
    const params = new URLSearchParams({
      search: el("trip-customer-search").value,
      type: el("trip-customer-type").value,
      page: customerPage,
    });
    const data = await api("/customers?" + params);
    if (sequence !== customerQuerySequence) return;
    if (!append) {
      el("trip-customer-results").replaceChildren();
      customerResults.clear();
    }
    data.data.forEach((c) => {
      if (customerResults.has(c.id)) return;
      customerResults.set(c.id, c);
      const identity = customerIdentity(c);
      const label = document.createElement("label");
      label.className =
        "list-group-item list-group-item-action d-flex align-items-start gap-2 text-wrap text-break";
      label.style.cursor = "pointer";
      const input = document.createElement("input");
      input.type = "checkbox";
      input.className = "form-check-input flex-shrink-0 mt-1";
      input.dataset.customerId = c.id;
      input.checked = selectedCustomers.has(c.id);
      input.setAttribute("aria-label", identity.label);
      input.onchange = () => {
        if (
          input.checked &&
          !selectedCustomers.has(c.id) &&
          selectedCustomers.size >= 100
        ) {
          input.checked = false;
          message("Select no more than 100 customers per trip.", true);
          return;
        }
        input.checked
          ? selectedCustomers.set(c.id, c)
          : selectedCustomers.delete(c.id);
        customerChips();
        updateCustomerCheckboxes();
      };
      const text = document.createElement("span");
      text.append(
        textNode("strong", identity.name, "d-block"),
        textNode("span", identity.details, "d-block small text-body-secondary"),
      );
      label.append(input, text);
      el("trip-customer-results").append(label);
    });
    if (!data.data.length && !append)
      el("trip-customer-results").append(
        textNode(
          "div",
          "No matching customers in your access.",
          "p-2 small text-body-secondary",
        ),
      );
    el("trip-customer-more").classList.toggle("d-none", !data.next_page_url);
    updateCustomerCheckboxes();
  }
  async function options() {
    const data = await api("/options");
    [
      ["purpose", "trip-purpose"],
      ["vehicle", "trip-vehicle"],
    ].forEach(([kind, id]) => {
      const select = el(id);
      select.replaceChildren();
      const placeholder = textNode(
        "option",
        "Select " + (kind === "purpose" ? "purpose" : "vehicle type"),
      );
      placeholder.value = "";
      select.append(placeholder);
      data.data
        .filter((o) => o.kind === kind)
        .forEach((o) => {
          const option = textNode("option", o.name);
          option.value = o.id;
          select.append(option);
        });
    });
    customerCanSelect = data.can_select_customers;
    el("trip-customer-search").disabled = !customerCanSelect;
    el("trip-customer-type").disabled = !customerCanSelect;
    el("trip-customer-find").disabled = !customerCanSelect;
    el("trip-customer-toggle").disabled = !customerCanSelect;
    updateCustomerCheckboxes();
    el("trip-customer-help").textContent = customerCanSelect
      ? "Search and select the customers or businesses you will meet."
      : "Customer access permission is needed to link customers. You can still start a trip.";
  }
  let activeTripId = @json($activeTripId ?? null), activeCheckSequence = 0;
  function renderActiveTripButton() {
    const button = el("trip-new");
    const icon = textNode("i", "", "bi " + (activeTripId ? "bi-stop-circle" : "bi-plus-lg") + " me-1");
    icon.setAttribute("aria-hidden", "true");
    button.replaceChildren(icon, document.createTextNode(activeTripId ? "End trip" : "Start trip"));
    button.classList.toggle("btn-primary", !activeTripId);
    button.classList.toggle("btn-outline-primary", Boolean(activeTripId));
    button.title = activeTripId ? "End your running trip" : "Start a new trip";
  }
  async function refreshActiveTrip() {
    const sequence = ++activeCheckSequence;
    const result = await api("/active");
    if (sequence !== activeCheckSequence) return;
    activeTripId = result.data?.id ?? null;
    renderActiveTripButton();
  }
  el("trip-new").onclick = async () => {
    const button = el("trip-new");
    if (button.disabled) return;
    button.disabled = true;
    try {
      await refreshActiveTrip();
      if (activeTripId) {
        await openEnd(activeTripId);
        return;
      }
      el("trip-start-error").textContent = "";
      customerDropdown(false);
      el("trip-start-panel").showModal();
      await options();
      await searchCustomers();
    } catch (error) {
      message(error.message, true);
    } finally {
      button.disabled = false;
    }
  };
  el("trip-start-cancel").onclick = () => el("trip-start-panel").close();
  el("trip-customer-toggle").onclick = () =>
    customerDropdown(el("trip-customer-dropdown").classList.contains("d-none"));
  el("trip-customer-done").onclick = () => {
    customerDropdown(false);
    el("trip-customer-toggle").focus();
  };
  el("trip-customer-clear").onclick = () => {
    selectedCustomers.clear();
    customerChips();
    updateCustomerCheckboxes();
  };
  el("trip-customer-select-visible").onchange = (event) => {
    const missing = [...customerResults.keys()].filter(
      (id) => !selectedCustomers.has(id),
    );
    if (event.target.checked && selectedCustomers.size + missing.length > 100) {
      updateCustomerCheckboxes();
      message("Select no more than 100 customers per trip.", true);
      return;
    }
    customerResults.forEach((customer, id) =>
      event.target.checked
        ? selectedCustomers.set(id, customer)
        : selectedCustomers.delete(id),
    );
    customerChips();
    updateCustomerCheckboxes();
  };
  el("trip-customer-search").oninput = () => {
    clearTimeout(customerSearchTimer);
    customerSearchTimer = setTimeout(
      () => searchCustomers().catch((e) => message(e.message, true)),
      300,
    );
  };
  document.addEventListener("pointerdown", (event) => {
    if (!el("trip-customer-picker").contains(event.target))
      customerDropdown(false);
  });
  el("trip-customer-picker").addEventListener("keydown", (event) => {
    if (
      event.key === "Escape" &&
      !el("trip-customer-dropdown").classList.contains("d-none")
    ) {
      event.preventDefault();
      event.stopPropagation();
      customerDropdown(false);
      el("trip-customer-toggle").focus();
    }
  });
  el("trip-customer-find").onclick = () =>
    searchCustomers().catch((e) => message(e.message, true));
  el("trip-customer-type").onchange = () =>
    searchCustomers().catch((e) => message(e.message, true));
  el("trip-customer-search").onkeydown = (e) => {
    if (e.key === "Enter") {
      e.preventDefault();
      searchCustomers().catch((e) => message(e.message, true));
    }
  };
  el("trip-customer-more").onclick = () => {
    customerPage++;
    searchCustomers(true).catch((e) => message(e.message, true));
  };
  el("trip-close").onclick = () => {
    stopTracking();
    selected = null;
    loadSequence++;
    el("trip-detail").close();
  };
  function loadMaps() {
    if (!mapsEnabled) return Promise.reject(new Error("Google Maps is disabled in Trips map settings."));
    if (!key)
      return Promise.reject(
        new Error(
          "Google Maps is not configured. Ask an administrator to update Google Maps Settings. Trip logging remains available.",
        ),
      );
    if (window.google?.maps?.Map) return Promise.resolve();
    if (!mapPromise)
      mapPromise = new Promise((resolve, reject) => {
        window.initEmployeeTripMap = resolve;
        const s = document.createElement("script");
        s.src =
          "https://maps.googleapis.com/maps/api/js?key=" +
          encodeURIComponent(key) +
          "&loading=async&libraries=marker&callback=initEmployeeTripMap";
        s.async = true;
        s.onerror = () => reject(new Error("Google Maps could not load."));
        document.head.append(s);
      });
    return mapPromise;
  }
  async function draw(summary, id) {
    try {
      await loadMaps();
      if (selected?.id !== id) return;
      if (!map)
        map = new google.maps.Map(el("trip-map"), {
          center: { lat: 22.59, lng: 78.96 },
          zoom: 5,
          mapId,
          cameraControl: false,
          zoomControl: true,
          zoomControlOptions: { position: google.maps.ControlPosition.RIGHT_BOTTOM },
          mapTypeControl: true,
          mapTypeControlOptions: {
            style: google.maps.MapTypeControlStyle.DROPDOWN_MENU,
            mapTypeIds: ["roadmap", "satellite", "hybrid", "terrain"],
          },
          fullscreenControl: true,
          streetViewControl: true,
          scaleControl: true,
          rotateControl: true,
          keyboardShortcuts: true,
          gestureHandling: "cooperative",
        });
      overlays.forEach((o) => (o.setMap ? o.setMap(null) : (o.map = null)));
      overlays = [];
      const bounds = new google.maps.LatLngBounds();
      const points = summary.segments.flat();
      const info = new google.maps.InfoWindow();
      overlays.push({ setMap: () => info.close() });
      const routeColour = (at) => {
        const hour = Number(new Intl.DateTimeFormat("en-GB", { timeZone: "Asia/Kolkata", hour: "2-digit", hourCycle: "h23" }).format(new Date(at)));
        return ["#2563eb", "#16a34a", "#f59e0b", "#9333ea"][Math.floor(hour / 6)];
      };
      const pointInfo = (p, label) => {
        const box = document.createElement("div");
        box.style.cssText = "color:#1e293b;max-width:260px";
        box.append(textNode("strong", label), textNode("div", new Date(p.at).toLocaleString("en-IN", {timeZone: "Asia/Kolkata"}) + " IST"), textNode("div", `Latitude: ${p.lat} · Longitude: ${p.lng}`));
        info.setContent(box);
        info.setPosition({lat: p.lat, lng: p.lng});
        info.open({map});
      };
      summary.segments.forEach((segment) => {
        let path = [], colour = null;
        const flush = () => {
          if (path.length > 1) overlays.push(new google.maps.Polyline({
            path, map, strokeColor: colour, strokeWeight: 4,
            icons: [{
              icon: {path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW, scale: 1.5, strokeColor: "#ffffff", strokeWeight: 1.5, strokeOpacity: 1, fillColor: "#0f172a", fillOpacity: 1},
              offset: "40px", repeat: "100px",
            }],
          }));
        };
        segment.forEach((p, index) => {
          const nextColour = routeColour(p.at);
          if (colour && nextColour !== colour) {
            flush();
            path = index ? [{lat: segment[index - 1].lat, lng: segment[index - 1].lng}] : [];
          }
          colour = nextColour;
          path.push({lat: p.lat, lng: p.lng});
          bounds.extend({lat: p.lat, lng: p.lng});
          const dot = new google.maps.Circle({map, center: {lat: p.lat, lng: p.lng}, radius: 10, strokeColor: colour, strokeWeight: 1, fillColor: colour, fillOpacity: 0.85, clickable: true});
          dot.addListener("click", () => pointInfo(p, "Recorded GPS location"));
          overlays.push(dot);
        });
        flush();
      });
      el("trip-map-fit").disabled = !points.length;
      el("trip-map-fit").onclick = () => {
        if (!points.length) return;
        map.getStreetView().setVisible(false);
        map.fitBounds(bounds, 40);
        if (points.length === 1) map.setZoom(15);
      };
      if (points.length) {
        if (fittedTrip !== id) {
          map.fitBounds(bounds);
          if (points.length === 1) map.setZoom(15);
          fittedTrip = id;
        }
        [points[0], points.at(-1)].forEach((p, i) => {
          const label = i ? (selected.status === "completed" ? "Last recorded location" : "Latest recorded location") : "First recorded location";
          const completed = selected.status === "completed";
          const badge = textNode("span", i ? (completed ? "🏁 End" : "◎ Live") : "▶ Start");
          badge.setAttribute("aria-label", label);
          const samePosition = points[0].lat === points.at(-1).lat && points[0].lng === points.at(-1).lng;
          badge.style.cssText = `display:block;white-space:nowrap;background:${i ? (completed ? "#dc2626" : "#2563eb") : "#15803d"};color:white;border:2px solid white;border-radius:${i && completed ? "8px" : "24px"};padding:4px 7px;font:700 11px system-ui;box-shadow:0 2px 6px #0005;${samePosition ? "transform:translateX(" + (i ? "50%" : "-50%") + ")" : ""}`;
          const marker = new google.maps.marker.AdvancedMarkerElement({map, position: {lat: p.lat, lng: p.lng}, title: label + " · " + new Date(p.at).toLocaleString("en-IN", {timeZone: "Asia/Kolkata"}) + " IST", content: badge});
          marker.addListener("click", () => pointInfo(p, label));
          overlays.push(marker);
        });
      }
      el("trip-map-status").textContent = points.length
        ? `${points.length} GPS points · ${summary.route_gaps} gaps · ${summary.excluded_logs} excluded`
        : "No usable GPS fixes recorded yet.";
    } catch (e) {
      if (selected?.id === id) el("trip-map-status").textContent = e.message;
    }
  }
  function logTime(value) {
    return value
      ? new Date(value).toLocaleString(undefined, {
          timeZone: @json(config('app.timezone')),
          year: "numeric",
          month: "short",
          day: "2-digit",
          hour: "2-digit",
          minute: "2-digit",
          second: "2-digit",
          hour12: false,
        })
      : "—";
  }
  async function timeline(id, append = false) {
    try {
      const data = await api("/" + id + "/logs?page=" + logsPage);
      if (selected?.id !== id) return;
      if (!append) el("trip-logs").replaceChildren();
      el("trip-logs").querySelector("[data-empty-logs]")?.remove();
      const rowOffset = el("trip-logs").children.length;
      data.data.forEach((l, index) => {
        const tr = document.createElement("tr");
        const value = (v, suffix = "") => (v == null ? "—" : v + suffix);
        [
          rowOffset + index + 1,
          logTime(l.recorded_at),
          logTime(l.received_at),
          l.event,
          l.latitude == null || l.longitude == null
            ? "—"
            : Number(l.latitude).toFixed(7) +
              ", " +
              Number(l.longitude).toFixed(7),
          value(l.accuracy_m, " m"),
          l.speed_mps == null
            ? "—"
            : (Number(l.speed_mps) * 3.6).toFixed(1) + " km/h",
          value(l.heading, "°") + " / " + value(l.altitude_m, " m"),
          value(l.battery_percent, "%") +
            " / " +
            (l.is_charging == null
              ? "Unknown"
              : l.is_charging
                ? "Charging"
                : "Not charging"),
          (l.is_online == null
            ? "Unknown"
            : l.is_online
              ? "Online"
              : "Offline") +
            " / " +
            (l.network_type || "Unknown"),
          (l.gps_enabled == null ? "Unknown" : l.gps_enabled ? "On" : "Off") +
            " / " +
            (l.is_mock_location == null
              ? "Unknown"
              : l.is_mock_location
                ? "Mock"
                : "Not mock"),
          (l.device_id || "—") +
            " / " +
            [l.metadata?.app_version, l.metadata?.os].filter(Boolean).join(" "),
        ].forEach((v) => tr.append(textNode("td", v)));
        el("trip-logs").append(tr);
      });
      const count = el("trip-logs").children.length;
      el("trip-log-count").textContent =
        "Showing " +
        count +
        " of " +
        (data.total ?? count) +
        " logs · oldest first";
      if (!count) {
        const tr = document.createElement("tr");
        tr.dataset.emptyLogs = "true";
        const td = textNode(
          "td",
          "No location or device logs have been received.",
          "text-center py-4 text-body-secondary",
        );
        td.colSpan = 12;
        tr.append(td);
        el("trip-logs").append(tr);
      }
      el("trip-more-logs").classList.toggle("d-none", !data.next_page_url);
    } catch (error) {
      el("trip-log-count").textContent =
        "Could not load logs: " + error.message;
      throw error;
    }
  }
  function tripDistanceVariation(gps, entered) {
    if (gps == null || entered == null || !Number.isFinite(Number(gps)) || !Number.isFinite(Number(entered))) return null;
    const difference = Number((Number(entered) - Number(gps)).toFixed(3));
    return {difference, percent: Number(gps) > 0 ? (difference / Number(gps) * 100).toFixed(1) : null};
  }
  async function load(id) {
    if (trackingTrip !== null && trackingTrip !== id) stopTracking();
    const sequence = ++loadSequence;
    const result = await api("/" + id);
    if (sequence !== loadSequence) return false;
    selected = result.data;
    const s = result.summary;
    selectedSummary = s;
    const own = Number(selected.user_id) === Number(userId);
    details(selected, own);
    renderRouteReview();
    el("trip-title").textContent =
      "Update trip details · " +
      (selected.employee?.name || "Employee") +
      " · " +
      selected.status +
      (selected.purpose ? " · " + selected.purpose : "");
    el("trip-stats").replaceChildren();
    el("trip-route-stats").replaceChildren();
    [
      ["GPS distance", s.gps_distance_km + " km"],
      [
        "Odometer",
        s.odometer_distance_km === null
          ? "Not entered"
          : s.odometer_distance_km + " km",
      ],
      ["Duration", Math.floor(s.duration_seconds / 60) + " min"],
    ].forEach(([label, value]) => {
      const d = textNode("div", label, "col-4 small text-body-secondary");
      d.append(textNode("strong", value, "d-block fs-5 text-body"));
      el("trip-stats").append(d);

    });
    const variation = tripDistanceVariation(s.gps_distance_km, s.odometer_distance_km);
    const signed = value => (value > 0 ? "+" : "") + value;
    [
      ["GPS distance", Number(s.gps_distance_km).toFixed(3) + " km", "Recorded route"],
      ["Entered distance", s.odometer_distance_km == null ? "Not entered" : Number(s.odometer_distance_km).toFixed(3) + " km", selected.start_odometer_km == null || selected.end_odometer_km == null ? "End km − start km" : `${selected.end_odometer_km} − ${selected.start_odometer_km} km`],
      ["Variation", variation ? signed(variation.difference) + " km" : "—", variation ? "Entered − GPS" + (variation.percent == null ? " · % unavailable" : " · " + signed(Number(variation.percent)) + "%") : "Enter start and end readings"],
      ["Duration", Math.floor(s.duration_seconds / 60) + " min", selected.status === "active" ? "In progress" : "Completed"],
    ].forEach(([label, value, hint]) => {
      const card = textNode("div", "", "col-6 col-lg-3 small text-body-secondary");
      card.append(textNode("span", label, "d-block"), textNode("strong", value, "d-block fs-5 text-body"), textNode("span", hint, "d-block mt-1"));
      if (label === "Variation") card.title = "Positive means the entered odometer distance is higher than the recorded GPS distance. Negative means it is lower.";
      el("trip-route-stats").append(card);
    });
    el("trip-owner-actions").classList.toggle(
      "d-none",
      !own || selected.status !== "active",
    );
    el("trip-photo").classList.toggle(
      "d-none",
      !own || ["pending", "approved"].includes(selected.approval_status),
    );
    el("trip-track").disabled =
      !own || selected.status !== "active" || watch !== null;
    const l = s.last_log;
    el("trip-device").textContent = l
      ? `${date(l.recorded_at)} · Battery ${l.battery_percent ?? "unknown"}${l.battery_percent === null ? "" : "%"} · Internet ${l.is_online === null ? "unknown" : l.is_online ? "online" : "offline"} · GPS ${l.gps_enabled === null ? "unknown" : l.gps_enabled ? "on" : "off"}`
      : "No logs received.";
    el("trip-photos").replaceChildren();
    selected.photos.forEach((p) => {
      const a = document.createElement("a");
      a.href = base + "/" + id + "/photos/" + p.id;
      a.target = "_blank";
      a.rel = "noopener";
      const img = document.createElement("img");
      img.src = a.href;
      img.alt = p.caption || p.kind + " photo";
      img.loading = "lazy";
      img.style.cssText =
        "width:88px;height:88px;object-fit:contain;border-radius:8px";
      a.append(img, textNode("span", p.kind, "d-block small"));
      el("trip-photos").append(a);
    });
    if (exportUrl) URL.revokeObjectURL(exportUrl);
    exportUrl = URL.createObjectURL(
      new Blob(
        [
          JSON.stringify({
            type: "FeatureCollection",
            features: s.segments
              .filter((p) => p.length > 1)
              .map((path) => ({
                type: "Feature",
                properties: { trip_id: id },
                geometry: {
                  type: "LineString",
                  coordinates: path.map((p) => [p.lng, p.lat]),
                },
              })),
          }),
        ],
        { type: "application/geo+json" },
      ),
    );
    el("trip-export").href = exportUrl;
    el("trip-export").classList.remove("d-none");
    if (el("trip-route-dialog").open) draw(s, id);
    return true;
  }
  async function upload(id, file, kind, odometer = null) {
    const body = new FormData();
    body.set("photo", file);
    body.set("kind", kind);
    if (odometer !== null && odometer !== "") body.set("odometer_km", odometer);
    return api("/" + id + "/photos", { method: "POST", body });
  }
  let startRequestId = null,
    endRequest = null;
  el("trip-start").onsubmit = (e) => {
    e.preventDefault();
    busy(e.target, async () => {
      const f = new FormData(e.target);
      startRequestId ||= crypto.randomUUID();
      f.set("client_id", startRequestId);
      f.set("started_at", new Date().toISOString());
      [...selectedCustomers.keys()].forEach(id => f.append("customer_ids[]", id));
      const result = await api("", {method: "POST", body: f});
      startRequestId = null;
      message("Trip started.");
      el("trip-start-panel").close();
      selectedCustomers.clear();
      customerChips();
      updateCustomerCheckboxes();
      customerDropdown(false);
      await list();
      await openTrip(result.data.id);
      e.target.reset();
    });
  };
  function validateEndOdometer() {
    const input = el("trip-end").elements.end_odometer_km;
    const start = selected?.start_odometer_km;
    const tooLow = input.value !== "" && start != null && Number(input.value) < Number(start);
    input.setCustomValidity(tooLow ? "End kilometre reading must be at least " + start + " km (starting reading)." : "");
    return !tooLow;
  }
  el("trip-end").elements.end_odometer_km.addEventListener("input", () => {
    endRequest = null;
    validateEndOdometer();
  });
  el("trip-end").onsubmit = (e) => {
    e.preventDefault();
    validateEndOdometer();
    if (!e.target.reportValidity()) return;
    busy(e.target, async () => {
      const id = selected.id;
      const f = new FormData(e.target);
      if (!endRequest || endRequest.id !== id)
        endRequest = {
          id,
          body: {
            ended_at: endTimeEdited
              ? new Date(f.get("ended_at")).toISOString()
              : new Date().toISOString(),
            end_odometer_km: f.get("end_odometer_km") || null,
          },
        };
      await api("/" + id + "/end", { method: "POST", body: endRequest.body });
      endRequest = null;
      stopTracking();
      el("trip-end-dialog").close();
      message("Trip ended.");
      await list();
      await load(id);
      if (f.get("photo")?.size) {
        try {
          await upload(id, f.get("photo"), "end", f.get("end_odometer_km"));
          await load(id);
        } catch (error) {
          message(
            "Trip ended, but photo upload failed. Use Upload photo to retry: " +
              error.message,
            true,
          );
          return;
        }
      }
      e.target.reset();
    });
  };
  el("trip-photo").onsubmit = (e) => {
    e.preventDefault();
    busy(e.target, async () => {
      const id = selected.id;
      await api("/" + id + "/photos", {
        method: "POST",
        body: new FormData(e.target),
      });
      e.target.reset();
      await load(id);
      message("Photo uploaded.");
    });
  };
  function stopTracking() {
    if (watch !== null) navigator.geolocation.clearWatch(watch);
    watch = null;
    trackingTrip = null;
    el("trip-stop").disabled = true;
    el("trip-track").disabled =
      !selected ||
      selected.status !== "active" ||
      Number(selected.user_id) !== Number(userId);
  }
  el("trip-track").onclick = () => {
    if (!navigator.geolocation) {
      message("Geolocation is unavailable.", true);
      return;
    }
    trackingTrip = selected.id;
    el("trip-track").disabled = true;
    el("trip-stop").disabled = false;
    watch = navigator.geolocation.watchPosition(
      async (p) => {
        const id = trackingTrip;
        if (!id) return;
        try {
          await api("/" + id + "/logs", {
            method: "POST",
            body: {
              logs: [
                {
                  client_id: crypto.randomUUID(),
                  recorded_at: new Date(p.timestamp).toISOString(),
                  event: "location",
                  latitude: p.coords.latitude,
                  longitude: p.coords.longitude,
                  accuracy_m: p.coords.accuracy,
                  speed_mps: p.coords.speed,
                  heading: p.coords.heading,
                  altitude_m: p.coords.altitude,
                  is_online: navigator.onLine,
                  gps_enabled: true,
                },
              ],
            },
          });
          if (selected?.id === id) await load(id);
        } catch (e) {
          message("Location upload failed: " + e.message, true);
        }
      },
      (e) => {
        message(e.message, true);
        stopTracking();
      },
      { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 },
    );
  };
  el("trip-stop").onclick = stopTracking;
  window.addEventListener("pagehide", stopTracking);
  el("trip-date-range").onchange = () => {
    const custom = el("trip-date-range").value === "custom";
    ["from", "to"].forEach((key) => {
      el("trip-" + key + "-field").classList.toggle("d-none", !custom);
      el("trip-" + key).disabled = !custom;
      el("trip-" + key).required = custom;
    });
    if (!custom) {
      page = 1;
      list().catch((e) => message(e.message, true));
    }
  };
  el("trip-from").onchange = () => {
    const from = el("trip-from").value;
    el("trip-to").min = from;
    if (from) {
      const max = new Date(from + "T00:00:00Z");
      max.setUTCDate(max.getUTCDate() + 30);
      el("trip-to").max = max.toISOString().slice(0, 10);
    } else el("trip-to").removeAttribute("max");
  };
  el("trip-to").onchange = () => {
    const to = el("trip-to").value;
    el("trip-from").max = to;
    if (to) {
      const min = new Date(to + "T00:00:00Z");
      min.setUTCDate(min.getUTCDate() - 30);
      el("trip-from").min = min.toISOString().slice(0, 10);
    } else el("trip-from").removeAttribute("min");
  };
  el("trip-limit").onchange = () => {page = 1; list().catch(e => message(e.message, true));};
  el("trip-reset").onclick = () => {
    el("trip-filter").reset();
    el("trip-limit").value = "15";
    el("trip-date-range").value = "today";
    ["from", "to"].forEach(key => {
      el("trip-" + key + "-field").classList.add("d-none");
      const input = el("trip-" + key);
      input.disabled = true; input.required = false;
      input.removeAttribute("min"); input.removeAttribute("max");
    });
    page = 1;
    list().catch(e => message(e.message, true));
  };
  el("trip-filter").onsubmit = (e) => {
    e.preventDefault();
    page = 1;
    list().catch((e) => message(e.message, true));
  };
  el("trip-prev").onclick = () => {
    page = Math.max(1, page - 1);
    list().catch((e) => message(e.message, true));
  };
  el("trip-next").onclick = () => {
    page = Math.min(lastPage, page + 1);
    list().catch((e) => message(e.message, true));
  };
  el("trip-more-logs").onclick = async () => {
    if (!selected) return;
    const id = selected.id;
    const button = el("trip-more-logs");
    button.disabled = true;
    logsPage++;
    try {
      await timeline(id, true);
    } catch (e) {
      logsPage--;
      message(e.message, true);
    } finally {
      button.disabled = false;
    }
  };
  el("trip-refresh-logs").onclick = async () => {
    if (!selected) return;
    const id = selected.id;
    const button = el("trip-refresh-logs");
    button.disabled = true;
    logsPage = 1;
    try {
      await load(id);
      await timeline(id);
    } catch (e) {
      message(e.message, true);
    } finally {
      button.disabled = false;
    }
  };
  el("trip-refresh").onclick = () =>
    Promise.all([
      list(),
      selected ? load(selected.id) : Promise.resolve(),
    ]).catch((e) => message(e.message, true));
  setInterval(() => {
    if (!document.hidden) refreshActiveTrip().catch(() => {});
    if (
      !document.hidden &&
      selected?.status === "active" &&
      (el("trip-route-dialog").open || el("trip-detail").open)
    )
      load(selected.id).catch((e) => message(e.message, true));
  }, 30000);
  renderActiveTripButton();
  list().catch((e) => message(e.message, true));
})();
</script>
@endpush
