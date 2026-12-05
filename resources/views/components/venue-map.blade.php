@props(['latitude', 'longitude', 'label'])
@php
    $mapId = 'venue-map-'.uniqid();
@endphp
<x-map-assets />
<div id="{{ $mapId }}" class="huddle-map h-64 md:h-80 rounded-xl border border-slate-200 overflow-hidden" role="region" aria-label="{{ $label }}">
    <p class="huddle-map-message">{{ __('The venue address is listed above.') }}</p>
</div>
@push('scripts')
<script>
    (() => {
        const container = document.getElementById({{ Js::from($mapId) }});
        const point = {{ Js::from([(float) $longitude, (float) $latitude]) }};
        const fallback = () => {
            container.replaceChildren();
            const message = document.createElement('p');
            message.className = 'huddle-map-message';
            message.textContent = {{ Js::from(__('The map is unavailable. The venue address is listed above.')) }};
            container.append(message);
        };
        function loadVenueMap() {
            if (!container.clientWidth) return;
            observer?.disconnect();
            try {
                container.replaceChildren();
                const map = window.createHuddleMap(container, { center: point, zoom: 15 });
                const timeout = setTimeout(() => { map.remove(); fallback(); }, 15000);
                map.once('load', () => clearTimeout(timeout));
                new maplibregl.Marker({ color: '#047857' }).setLngLat(point).addTo(map);
            } catch (error) {
                fallback();
            }
        }
        const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(loadVenueMap);
        if (container.clientWidth) loadVenueMap();
        else observer?.observe(container);
    })();
</script>
@endpush
