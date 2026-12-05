@once('huddle-map-assets')
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.css">
        <style>
            .huddle-map { font-family: inherit; }
            .huddle-map .maplibregl-popup-content { padding: .8rem 1.6rem .8rem .8rem; border-radius: .65rem; }
            .huddle-map-message { display: grid; place-items: center; padding: 1rem; height: 100%; color: #475569; text-align: center; }
        </style>
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/maplibre-gl@5.6.2/dist/maplibre-gl.js"></script>
        <script>
            window.createHuddleMap = (container, options = {}) => {
                const map = new maplibregl.Map({
                    container,
                    style: {{ Js::from(config('huddle_maps.style')) }},
                    center: [0, 20],
                    zoom: 2,
                    scrollZoom: false,
                    ...options,
                });
                map.addControl(new maplibregl.NavigationControl({ showCompass: false }));
                return map;
            };
        </script>
    @endpush
@endonce
