@extends('layouts.app')
@section('title', 'Google Maps Settings')
@section('page', 'trips')
@section('content')
<div id="trip-map-settings">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"><h1 class="h4 mb-0">Google Maps Settings</h1><a href="{{ route('trips.index') }}" class="btn btn-sm btn-outline-secondary">Back to trips</a></div>
    <div id="maps-message" class="alert d-none" role="status"></div>
    @if(!$maps['storage_ready'])<div class="alert alert-warning">Settings storage is not ready. Run the Trips migrations before saving.</div>@endif
    <div class="card border shadow-sm maps-settings-card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-4"><div><strong id="maps-source"></strong><span id="maps-masked-key" class="small text-body-secondary font-monospace ms-2"></span></div><span id="maps-status" class="badge"></span></div>
        <form id="maps-form" method="post" action="{{ route('web.trips.maps.settings.update') }}">
            @csrf @method('PUT')
            <input type="hidden" name="version" id="maps-version" value="{{ $maps['version'] }}">
            <label class="form-check form-switch mb-4"><input type="checkbox" name="enabled" id="maps-enabled" class="form-check-input" value="1"><span class="form-check-label fw-semibold">Enable trip maps</span></label>
            <label for="maps-key-action" class="form-label">API key</label><select name="key_action" id="maps-key-action" class="form-select mb-3"><option value="keep">Keep current key</option><option value="replace">Replace key</option><option value="environment">Use environment default</option><option value="clear">Remove key</option></select>
            <div id="maps-key-field" class="mb-3 d-none"><label for="maps-key" class="form-label">New browser API key</label><div class="input-group"><input type="password" name="browser_key" id="maps-key" class="form-control" autocomplete="new-password" spellcheck="false" minlength="20" maxlength="200" disabled><button id="maps-key-show" class="btn btn-outline-secondary" type="button" aria-label="Show newly entered API key">Show</button></div></div>
            <div id="maps-key-action-note" class="small text-body-secondary mb-3" role="status"></div>
            <label for="maps-map-id" class="form-label">Map ID <span class="text-body-secondary fw-normal">(optional)</span></label><input type="text" name="map_id" id="maps-map-id" class="form-control font-monospace" maxlength="128" pattern="[A-Za-z0-9_-]+" placeholder="DEMO_MAP_ID" spellcheck="false" aria-describedby="maps-map-id-help"><div id="maps-map-id-help" class="form-text mb-4">Leave blank to use the default map ID.</div>
            <div class="d-flex flex-wrap gap-2 pt-3 border-top"><button id="maps-save" type="submit" class="btn btn-primary" @disabled(!$maps['storage_ready'])>Save settings</button><button id="maps-preview" class="btn btn-outline-primary" type="button">Preview map</button><button id="maps-reload" class="btn btn-outline-secondary" type="button">Reset changes</button></div>
            <div class="small text-body-secondary mt-3">Last saved: <span id="maps-updated"></span></div>
        </form>
        <details class="mt-4 pt-3 border-top"><summary class="small text-body-secondary">Setup &amp; troubleshooting</summary><div class="small text-body-secondary mt-3"><p>Enable Maps JavaScript API and billing in Google Cloud. Restrict your browser key to this website and Maps JavaScript API.</p><p>Preview uses saved settings. Reopen the trip map after saving. Disabling maps does not stop trip logging or distance calculations.</p><a href="https://developers.google.com/maps/documentation/javascript/error-messages" target="_blank" rel="noopener noreferrer">Google Maps error guide ↗</a></div></details>
    </div></div>
    <dialog id="maps-preview-dialog" aria-labelledby="maps-preview-title" style="width:min(1100px,calc(100vw - 32px));padding:0;border:1px solid var(--bs-border-color);border-radius:16px;background:var(--bs-body-bg);color:var(--bs-body-color)"><div class="d-flex justify-content-between align-items-center p-3 border-bottom"><h2 class="h6 mb-0" id="maps-preview-title">Saved map preview</h2><button type="button" id="maps-preview-close" class="btn btn-sm btn-outline-secondary">Close</button></div><iframe id="maps-preview-frame" title="Saved Google Maps configuration preview" referrerpolicy="strict-origin-when-cross-origin" style="border:0;display:block;width:100%;height:65dvh;min-height:300px" src="about:blank"></iframe></dialog>
</div>
<style>#maps-preview-dialog::backdrop{background:#0f172a80}#trip-map-settings .card{border-radius:14px;overflow:hidden}#trip-map-settings .card-body{padding:24px}#trip-map-settings .maps-settings-card{max-width:760px}#trip-map-settings summary{cursor:pointer}@media(max-width:575.98px){#trip-map-settings .card-body{padding:18px}}</style>
@endsection
@push('scripts')
<script>
(() => {
  const el = (id) => document.getElementById(id),
    base = @json(url('/admin/trip-data/maps-settings')),
    preview = @json(route('trips.maps.preview'));
  let state = @json($maps),
    saving = false;
  function message(text, error = false) {
    el("maps-message").textContent = text;
    el("maps-message").className =
      "alert " + (error ? "alert-danger" : "alert-success");
  }
  function keyAction() {
    const replace = el("maps-key-action").value === "replace";
    el("maps-key-field").classList.toggle("d-none", !replace);
    el("maps-key").disabled = !replace;
    el("maps-key").required = replace;
    if (!replace) el("maps-key").value = "";
    el("maps-key-action-note").textContent = {
      keep: "",
      replace: "Enter the new browser key below.",
      environment:
        "The saved custom key will be removed; Trips will use TRIPS_GOOGLE_MAPS_KEY.",
      clear:
        "The key will be removed from Trips. The environment key will not be used until you choose the environment default.",
    }[el("maps-key-action").value];
  }
  function render() {
    el("maps-enabled").checked = state.enabled;
    el("maps-version").value = state.version;
    el("maps-map-id").value = state.map_id;
    el("maps-key-action").value = "keep";
    el("maps-key").value = "";
    el("maps-key").type = "password";
    el("maps-key-show").textContent = "Show";
    el("maps-key-show").setAttribute(
      "aria-label",
      "Show newly entered API key",
    );
    keyAction();
    el("maps-source").textContent = state.has_key
      ? state.key_source === "environment"
        ? "Environment default"
        : "Saved browser key"
      : "No key configured";
    el("maps-masked-key").textContent = state.masked_key || "—";
    el("maps-updated").textContent = state.updated_at
      ? new Date(state.updated_at).toLocaleString()
      : "Environment defaults";
    el("maps-status").textContent = !state.enabled
      ? "Disabled"
      : state.key_error
        ? "Key needs replacement"
        : state.has_key
          ? "Configured"
          : "Key required";
    el("maps-status").className =
      "badge " +
      (!state.enabled
        ? "text-bg-secondary"
        : state.has_key && !state.key_error
          ? "text-bg-success"
          : "text-bg-warning");
    el("maps-preview").disabled =
      !state.enabled || !state.has_key || state.key_error;
    el("maps-save").disabled = !state.storage_ready;
    if (state.key_error)
      message(
        "The saved key could not be decrypted. Replace it or choose the environment default.",
        true,
      );
  }
  async function request(options = {}) {
    const response = await fetch(base, {
      ...options,
      cache: "no-store",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
          .content,
      },
      body: options.body ? JSON.stringify(options.body) : undefined,
    });
    let data;
    try {
      data = await response.json();
    } catch {
      throw new Error("Unable to read settings. Refresh and try again.");
    }
    if (!response.ok)
      throw new Error(
        Object.values(data.errors || {})
          .flat()
          .join(" ") ||
          data.message ||
          "Unable to save settings",
      );
    return data;
  }
  el("maps-key-action").onchange = keyAction;
  el("maps-key-show").onclick = () => {
    const show = el("maps-key").type === "password";
    el("maps-key").type = show ? "text" : "password";
    el("maps-key-show").textContent = show ? "Hide" : "Show";
    el("maps-key-show").setAttribute(
      "aria-label",
      (show ? "Hide" : "Show") + " newly entered API key",
    );
  };
  el("maps-form").onsubmit = async (event) => {
    event.preventDefault();
    if (saving) return;
    saving = true;
    el("maps-save").disabled = true;
    el("maps-save").textContent = "Saving…";
    el("maps-form").setAttribute("aria-busy", "true");
    el("maps-reload").disabled = true;
    try {
      const result = await request({
        method: "PUT",
        body: {
          version: Number(el("maps-version").value),
          enabled: el("maps-enabled").checked,
          key_action: el("maps-key-action").value,
          browser_key:
            el("maps-key-action").value === "replace"
              ? el("maps-key").value
              : null,
          map_id: el("maps-map-id").value.trim() || null,
        },
      });
      state = result.data;
      render();
      message(result.message);
    } catch (error) {
      message(error.message, true);
    } finally {
      saving = false;
      el("maps-save").textContent = "Save settings";
      el("maps-form").removeAttribute("aria-busy");
      el("maps-save").disabled = !state.storage_ready;
      el("maps-reload").disabled = false;
    }
  };
  el("maps-reload").onclick = async () => {
    el("maps-reload").disabled = true;
    try {
      const result = await request();
      state = result.data;
      render();
      if (!state.key_error) message("Saved settings loaded.");
    } catch (error) {
      message(error.message, true);
    } finally {
      el("maps-reload").disabled = false;
    }
  };
  el("maps-preview").onclick = () => {
    el("maps-preview-frame").src = preview;
    el("maps-preview-dialog").showModal();
  };
  el("maps-preview-close").onclick = () => el("maps-preview-dialog").close();
  el("maps-preview-dialog").addEventListener(
    "close",
    () => (el("maps-preview-frame").src = "about:blank"),
  );
  render();
})();
</script>
@endpush
