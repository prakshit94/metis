<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Trip route</title>
<style>html,body{height:100%;margin:0;font:14px system-ui;color:#182230}#map{height:100%;background:#f5f6fa}#status{position:absolute;bottom:12px;left:12px;right:12px;padding:10px;background:white;border-radius:10px;box-shadow:0 2px 8px #0002}button{position:absolute;top:12px;left:12px;border:0;border-radius:8px;padding:10px;background:white;color:#684fd8}</style></head>
<body><div id="map" aria-label="Recorded trip route"></div><button id="fit" type="button">Full route</button><div id="status" role="status">Loading Google Maps…</div>
<script>
let summary = @json($summary), map, lines=[], markers=[], bounds;
window.gm_authFailure = () => { document.getElementById('status').textContent='Google Maps rejected the configured key. Check billing, Maps JavaScript API and website restrictions in backend map settings.'; };
window.updateRoute = function(next) {
 summary=next;
 if(!map) return;
 lines.forEach(x=>x.setMap(null));markers.forEach(x=>x.setMap(null));lines=[];markers=[];
 bounds=new google.maps.LatLngBounds();const points=[];
 (summary.segments||[]).forEach(segment=>{
  const path=segment.filter(p=>Number.isFinite(Number(p.lat))&&Number.isFinite(Number(p.lng))).map(p=>({lat:Number(p.lat),lng:Number(p.lng)}));
  path.forEach(p=>{bounds.extend(p);points.push(p)});
  lines.push(new google.maps.Polyline({map,path,strokeColor:'#7B61FF',strokeWeight:5,strokeOpacity:.9}));
 });
 if(points.length){
  markers.push(new google.maps.Marker({map,position:points[0],label:'S',title:'First recorded position'}));
  markers.push(new google.maps.Marker({map,position:points[points.length-1],label:'L',title:'Latest recorded position'}));
 }
 document.getElementById('status').textContent=points.length ? `${summary.gps_distance_km??0} km GPS · ${summary.route_gaps??0} gaps · ${summary.excluded_logs??0} excluded samples. S: start, L: latest. Only recorded segments are joined.` : 'No verified GPS samples yet.';
};
window.addEventListener('message', event => {
 if(event.source !== window.parent || typeof event.data !== 'string') return;
 try { const message=JSON.parse(event.data); if(message.type==='metis-trip-route' && Array.isArray(message.summary?.segments)) window.updateRoute(message.summary); } catch (_) {}
});
window.initTripMap=function(){map=new google.maps.Map(document.getElementById('map'),{center:{lat:20.5937,lng:78.9629},zoom:5,mapTypeControl:false,streetViewControl:false});window.updateRoute(summary);if(bounds&&!bounds.isEmpty())map.fitBounds(bounds,40);};
document.getElementById('fit').onclick=()=>{if(map&&bounds&&!bounds.isEmpty())map.fitBounds(bounds,40)};
</script>
@if($maps['enabled'] && $maps['api_key'])
<script async src="https://maps.googleapis.com/maps/api/js?key={{ urlencode($maps['api_key']) }}&amp;callback=initTripMap&amp;loading=async" onerror="document.getElementById('status').textContent='Map unavailable. Check internet connection and retry.'"></script>
@else
<script>document.getElementById('status').textContent='Google Maps is disabled or no key is configured in backend trip map settings.';</script>
@endif
</body></html>
