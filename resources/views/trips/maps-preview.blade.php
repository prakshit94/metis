<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="strict-origin-when-cross-origin"><title>Trip map configuration preview</title><style>html,body{margin:0;height:100%;font:14px system-ui,sans-serif}#preview-map{height:calc(100% - 50px);min-height:250px;background:#f1f5f9}#preview-status{box-sizing:border-box;min-height:50px;padding:14px 18px;color:#334155}</style></head><body><div id="preview-status" role="status">Loading saved Google Maps configuration…</div><div id="preview-map" aria-label="Google Maps configuration preview"></div>
<script>
(() => {
  const config = @json($maps),
    status = document.getElementById("preview-status");
  if (!config.enabled) {
    status.textContent =
      "Map display is disabled. Enable it in settings to preview.";
    return;
  }
  if (!config.api_key) {
    status.textContent = "No browser API key is configured.";
    return;
  }
  let authFailed = false;
  window.gm_authFailure = () => {
    authFailed = true;
    status.textContent =
      "Google rejected this configuration. Check the key, website/API restrictions, billing and API activation in Google Cloud.";
  };
  window.initTripSettingsPreview = () => {
    if (authFailed) return;
    try {
      const map = new google.maps.Map(document.getElementById("preview-map"), {
        center: { lat: 20.5937, lng: 78.9629 },
        zoom: 5,
        mapId: config.map_id,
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
      new google.maps.marker.AdvancedMarkerElement({
        map,
        position: { lat: 20.5937, lng: 78.9629 },
        title: "Configuration preview",
      });
      status.textContent =
        "Map initialized. Confirm that the map tiles appear without a Google error.";
    } catch {
      status.textContent =
        "The map could not initialize. Check the map ID and Google Cloud configuration.";
    }
  };
  const script = document.createElement("script");
  script.async = true;
  script.src =
    "https://maps.googleapis.com/maps/api/js?key=" +
    encodeURIComponent(config.api_key) +
    "&loading=async&libraries=marker&callback=initTripSettingsPreview";
  script.onerror = () =>
    (status.textContent =
      "Google Maps could not be reached. Check network access and try again.");
  document.head.append(script);
})();
</script></body></html>
