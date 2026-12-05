<x-app-layout>
    <x-map-assets />
    @push('styles')
        <style>
            .search-result-count { display: inline-flex; flex-wrap: wrap; justify-content: center; align-items: center; overflow-wrap: anywhere; gap: .5rem; padding: .625rem 1.25rem; border: none; border-radius: 2rem; background: linear-gradient(135deg, #059669 0%, #0284c7 100%); box-shadow: 0 4px 15px rgba(5,150,105,.35); color: #fff; }
            .event-map-title { color: #047857; font-size: .875rem; font-weight: 700; line-height: 1.35; text-transform: none; }
            .event-map-date { display: block; margin-top: .25rem; color: #475569; font-size: .75rem; line-height: 1.35; text-transform: none; }
            .search-filter-form { padding: .625rem; border: 1px solid rgba(255,255,255,.22); border-radius: .875rem; background: rgba(255,255,255,.1); }
            .search-filter-primary, .search-filter-secondary { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
            .search-filter-primary { margin-bottom: .5rem; }
            .search-filter-primary .search-filter-field { flex: 1 1 9rem; min-width: 0; }
            .search-filter-primary .search-filter-keyword { flex-grow: 1.45; }
            .search-filter-primary .input-field { min-height: 2.5rem; padding-top: .5rem; padding-bottom: .5rem; }
            .search-filter-actions, .search-filter-audience, .search-filter-location { display: flex; flex-wrap: wrap; align-items: center; gap: .375rem; }
            .search-filter-label { color: rgba(255,255,255,.85); font-size: .75rem; font-weight: 700; white-space: nowrap; }
            .search-filter-secondary { justify-content: space-between; }
            @media (max-width: 767px) {
                .search-filter-primary .search-filter-field { flex-basis: calc(50% - .25rem); }
                .search-filter-primary .search-filter-keyword { flex-basis: 100%; }
                .search-filter-actions { width: 100%; }
                .search-filter-actions button { flex: 1; }
                .search-filter-secondary { gap: .625rem; }
            }
        </style>
    @endpush

    @php
        $hasSearch = request()->query('submitted') === '1' || request()->hasAny(['q', 'place', 'city', 'category_id', 'audience', 'event_type', 'lat', 'lng', 'start_date', 'end_date', 'sort', 'page']);
        $initialEditing = !$hasSearch || request()->query('edit_filters') === '1' || $errors->any();
    @endphp
    {{-- Hero Search Bar --}}
    <div x-data="{ editing: {{ $initialEditing ? 'true' : 'false' }} }" class="bg-gradient-to-br from-emerald-700 via-teal-700 to-sky-700 py-2">
        <div class="app-content">
            <h1 class="sr-only">{{ __('Explore Events') }}</h1>

            <div x-show="!editing" class="flex flex-wrap items-center justify-center gap-3" @if($initialEditing) style="display: none;" @endif>
                <span class="text-white text-sm">{{ __('Search results') }}@if(request('q')): {{ request('q') }}@endif @if(request('place')) &middot; {{ request('place') }}@endif</span>
                <a role="button" href="{{ route('search', array_merge(request()->query(), ['edit_filters' => '1'])) }}" @click.prevent="editing = true; $nextTick(() => document.querySelector('#searchForm input[name=q]').focus())" class="btn-secondary text-sm" aria-controls="searchForm">{{ __('Edit Filters') }}</a>
                <a href="{{ route('search') }}" class="btn-secondary text-sm">{{ __('Clear') }}</a>
            </div>
            <form x-show="editing" method="GET" action="{{ route('search') }}" id="searchForm" class="search-filter-form" @if(!$initialEditing) style="display: none;" @endif>
                <input type="hidden" name="submitted" value="1">
                @if($errors->any())
                    <div role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-left text-sm text-red-800">
                        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                {{-- Keep incoming links intact while the visible controls stay compact. --}}
                <input type="hidden" name="lat" id="latField" value="{{ request('lat') }}">
                <input type="hidden" name="lng" id="lngField" value="{{ request('lng') }}">
                <input type="hidden" name="radius_km" id="radiusField" value="{{ request('radius_km', 25) }}">
                @if(request()->filled('city'))
                    <input type="hidden" name="city" value="{{ request('city') }}">
                @endif
                @if(request()->filled('sort'))
                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                @endif
                <div class="search-filter-primary">
                    <input class="input-field text-sm search-filter-field search-filter-keyword" type="text" name="q" aria-label="{{ __('Keyword') }}" placeholder="{{ __('What? (keyword, event name...)') }}" value="{{ request('q') }}">
                    <input class="input-field text-sm search-filter-field" name="place" aria-label="{{ __('Location') }}" placeholder="{{ __('City or destination') }}" value="{{ request('place') }}">
                    <select class="input-field text-sm search-filter-field" name="category_id" aria-label="{{ __('Category') }}">
                        <option value="">{{ __('All Categories') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) request('category_id') === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <select class="input-field text-sm search-filter-field" name="event_type" aria-label="{{ __('Event price') }}">
                        <option value="">{{ __('Free + Paid') }}</option>
                        <option value="free" @selected(request('event_type') === 'free')>{{ __('Free Only') }}</option>
                        <option value="paid" @selected(request('event_type') === 'paid')>{{ __('Paid Only') }}</option>
                    </select>
                    <input class="input-field text-sm search-filter-field" type="date" name="start_date" aria-label="{{ __('From date') }}" value="{{ request('start_date') }}">
                    <input class="input-field text-sm search-filter-field" type="date" name="end_date" aria-label="{{ __('To date') }}" value="{{ request('end_date') }}">
                    <div class="search-filter-actions">
                        <button type="submit" class="btn-primary text-sm px-4">{{ __('Search Events') }}</button>
                        <a href="{{ route('search') }}" class="btn-secondary text-sm px-4">{{ __('Clear') }}</a>
                    </div>
                </div>

                <div class="search-filter-secondary">
                {{-- Target Audience --}}
                <div class="search-filter-audience">
                    <span class="search-filter-label">
                        {{ __('Target Audience:') }}
                    </span>
                    @php
                        $audienceFilterOptions = [
                            \App\Models\Event::AUDIENCE_KIDS => ['label' => __('Kids'), 'icon' => '🎈'],
                            \App\Models\Event::AUDIENCE_TEENS => ['label' => __('Teens'), 'icon' => '🎮'],
                            \App\Models\Event::AUDIENCE_ADULTS => ['label' => __('Adults'), 'icon' => '🍸'],
                            \App\Models\Event::AUDIENCE_ALL_AGES => ['label' => __('All Ages'), 'icon' => '🌟'],
                        ];
                        $currentAudienceReq = (array) request('audience', []);
                        if (is_string(request('audience'))) {
                            $currentAudienceReq = array_map('trim', explode(',', request('audience')));
                        }
                    @endphp
                    <div class="search-filter-audience">
                        @foreach($audienceFilterOptions as $audKey => $audMeta)
                            @php $isAudChecked = in_array($audKey, $currentAudienceReq, true); @endphp
                            <label class="inline-flex items-center gap-1 px-2 py-1 rounded-xl text-xs font-semibold cursor-pointer transition-all border {{ $isAudChecked ? 'bg-white text-emerald-800 border-white shadow-sm' : 'bg-white/15 text-white border-white/20 hover:bg-white/25' }}">
                                <input type="checkbox" name="audience[]" value="{{ $audKey }}" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" @checked($isAudChecked)>
                                <span>{{ $audMeta['icon'] }} {{ $audMeta['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Location Shortcuts --}}
                <div class="search-filter-location">
                    <button type="button" id="useMyLocationBtn" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white text-emerald-700 font-semibold text-sm shadow hover:shadow-md transition-all hover:-translate-y-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                        {{ __('Use My Location') }}
                    </button>
                    <span class="search-filter-label">{{ __('Radius:') }}</span>
                    @foreach([5,10,25,50,100] as $r)
                        <button type="button" class="radius-btn px-2 py-1 rounded-xl text-xs font-medium transition-all border {{ request('radius_km', 25) == $r ? 'bg-white text-emerald-700 border-white shadow' : 'bg-white/15 text-white border-white/30 hover:bg-white/25' }}" data-radius="{{ $r }}">
                            {{ $r }} km
                        </button>
                    @endforeach
                    @if($resolvedPlace)
                        <span class="text-emerald-200 text-xs">📍 {{ $resolvedPlace['display_name'] }}</span>
                    @endif
                </div>

                </div>
            </form>
        </div>
    </div>

    <section class="page-section bg-slate-50">
        <div class="app-content space-y-6">

            {{-- Map (collapsible) --}}
            <div x-data="{ showMap: {{ ((request()->filled('lat') && request()->filled('lng')) || request()->filled('place') || request()->filled('city')) ? 'true' : 'false' }} }">
                <div class="relative flex flex-col sm:flex-row items-center justify-center gap-3 mb-3 sm:px-36">
                    <div class="search-result-count text-center text-xl sm:text-2xl font-bold" aria-live="polite">
                        <svg class="w-5 h-5 flex-shrink-0 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ $events->total() }} {{ $events->total() === 1 ? __('event found') : __('events found') }}</span>
                        @if(request('q'))
                            <span class="text-sm font-medium text-white/80">{{ __('for') }} "<span class="italic">{{ request('q') }}</span>"</span>
                        @endif
                    </div>
                    <button @click="showMap = !showMap; $nextTick(() => window.dispatchEvent(new Event('resize')))" :aria-expanded="showMap.toString()" aria-controls="eventsMap" class="btn-secondary text-xs px-4 py-2 sm:absolute sm:right-0">
                        <svg class="w-4 h-4 mr-1 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        <span x-text="showMap ? '{{ __('Hide Map') }}' : '{{ __('Show Map') }}'">{{ __('Show Map') }}</span>
                    </button>
                </div>

                <div x-show="showMap" x-transition class="surface p-3 mb-6">
                    <div id="eventsMap" class="huddle-map h-72 md:h-96 rounded-xl overflow-hidden"></div>
                </div>
            </div>

            {{-- Category Filter Tabs --}}
            @if($categories->count())
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="{{ route('search', array_merge(request()->except(['category_id', 'page']), [])) }}"
                       class="px-4 py-2 rounded-xl text-sm font-medium transition-all {{ !request('category_id') ? 'bg-emerald-600 text-white shadow-md' : 'bg-white border border-slate-200 text-slate-700 hover:border-emerald-300 hover:text-emerald-700' }}">
                        {{ __('All Categories') }}
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ route('search', array_merge(request()->except(['category_id', 'page']), ['category_id' => $cat->id])) }}"
                           class="px-4 py-2 rounded-xl text-sm font-medium transition-all {{ (int)request('category_id') === $cat->id ? 'bg-emerald-600 text-white shadow-md' : 'bg-white border border-slate-200 text-slate-700 hover:border-emerald-300 hover:text-emerald-700' }}">
                            {{ $cat->icon ?? '' }} {{ __($cat->name) }}
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Target Audience Filter Tabs --}}
            <div class="flex items-center gap-2 flex-wrap pt-1">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider mr-1">{{ __('Target Audience:') }}</span>
                @php
                    $audienceBaseParams = request()->except(['audience', 'page']);
                    $isAllAudienceActive = empty($currentAudienceReq);
                @endphp
                <a href="{{ route('search', $audienceBaseParams) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $isAllAudienceActive ? 'bg-emerald-600 text-white shadow-md' : 'bg-white border border-slate-200 text-slate-700 hover:border-emerald-300 hover:text-emerald-700' }}">
                    {{ __('All Ages & Groups') }}
                </a>
                @foreach($audienceFilterOptions as $audKey => $audMeta)
                    @php
                        $isChipActive = in_array($audKey, $currentAudienceReq, true);
                        $toggledAudience = $currentAudienceReq;
                        if ($isChipActive) {
                            $toggledAudience = array_values(array_diff($toggledAudience, [$audKey]));
                        } else {
                            $toggledAudience[] = $audKey;
                        }
                        $chipParams = request()->except(['page']);
                        if (!empty($toggledAudience)) {
                            $chipParams['audience'] = $toggledAudience;
                        } else {
                            unset($chipParams['audience']);
                        }
                    @endphp
                    <a href="{{ route('search', $chipParams) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all {{ $isChipActive ? 'bg-emerald-600 text-white shadow-md' : 'bg-white border border-slate-200 text-slate-700 hover:border-emerald-300 hover:text-emerald-700' }}">
                        <span>{{ $audMeta['icon'] }}</span>
                        <span>{{ $audMeta['label'] }}</span>
                        @if($isChipActive)
                            <span class="ml-0.5 text-xs font-bold text-white/80">&times;</span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Results --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($events as $event)
                    <x-event-card :event="$event" :return-to="request()->getRequestUri()" />
                @empty
                    <div class="md:col-span-3 surface p-12 text-center">
                        <div class="text-5xl mb-4">🔍</div>
                        <h3 class="text-xl font-bold text-slate-900 mb-2">{{ __('No events found') }}</h3>
                        <p class="text-slate-600 mb-5">{{ __('Try adjusting your search filters or expanding the search area.') }}</p>
                        <a href="{{ route('search') }}" class="btn-primary">{{ __('Clear Filters') }}</a>
                    </div>
                @endforelse
            </div>

            <div>{{ $events->links() }}</div>
        </div>
    </section>

    @php
        $mapPoints = $events->getCollection()->map(function ($e) {
            return [
                'title' => $e->title,
                'lat'   => $e->latitude,
                'lng'   => $e->longitude,
                'url'   => route('events.show', ['slug' => $e->slug, 'return_to' => request()->getRequestUri()]),
                'date'  => optional($e->event_date)->format('M j, Y'),
                'type'  => $e->event_type,
            ];
        })->filter(function ($e) {
            return is_numeric($e['lat']) && is_numeric($e['lng']) && $e['lat'] >= -90 && $e['lat'] <= 90 && $e['lng'] >= -180 && $e['lng'] <= 180;
        })->values();
    @endphp
    @push('scripts')
    <script>
        // The URL identifies a search; session storage only remembers its local scroll position.
        const scrollKey = 'event-search-scroll:' + location.pathname + location.search;
        try {
            const savedScroll = sessionStorage.getItem(scrollKey);
            if (savedScroll !== null) {
                sessionStorage.removeItem(scrollKey);
                requestAnimationFrame(() => window.scrollTo(0, Number(savedScroll) || 0));
            }
        } catch (error) {}
        document.addEventListener('click', function (event) {
            if (event.target.closest('[data-search-event-link]')) {
                try { sessionStorage.setItem(scrollKey, String(window.scrollY)); } catch (error) {}
            }
        });

        const latField = document.getElementById('latField');
        const lngField = document.getElementById('lngField');
        const radiusField = document.getElementById('radiusField');

        document.querySelector('#searchForm input[name="place"]')?.addEventListener('input', () => {
            latField.value = '';
            lngField.value = '';
            document.querySelector('#searchForm input[name="city"]')?.remove();
        });

        document.getElementById('useMyLocationBtn')?.addEventListener('click', function () {
            if (!navigator.geolocation) return alert({{ Js::from(__('Geolocation is not supported by your browser.')) }});
            const locationButton = this;
            const originalLabel = locationButton.innerHTML;
            locationButton.textContent = {{ Js::from(__('Locating...')) }};
            navigator.geolocation.getCurrentPosition(function (position) {
                latField.value = position.coords.latitude.toFixed(6);
                lngField.value = position.coords.longitude.toFixed(6);
                const form = document.getElementById('searchForm');
                form.querySelector('input[name="place"]').value = '';
                form.querySelector('input[name="city"]')?.remove();
                if (!radiusField.value) radiusField.value = 25;
                document.getElementById('searchForm').submit();
            }, function () {
                locationButton.innerHTML = originalLabel;
                alert({{ Js::from(__('Unable to get your location. Please allow location access.')) }});
            });
        });

        document.querySelectorAll('.radius-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                radiusField.value = btn.dataset.radius;
                document.querySelectorAll('.radius-btn').forEach(function (b) {
                    b.classList.remove('bg-white','text-emerald-700','border-white','shadow');
                    b.classList.add('bg-white/15','text-white','border-white/30');
                });
                btn.classList.add('bg-white','text-emerald-700','border-white','shadow');
                btn.classList.remove('bg-white/15','text-white','border-white/30');
            });
        });

        const mapEl = document.getElementById('eventsMap');
        const points = {{ Js::from($mapPoints) }};
        const fallback = () => {
            mapEl.replaceChildren();
            const message = document.createElement('p');
            message.className = 'huddle-map-message';
            message.setAttribute('role', 'status');
            message.textContent = {{ Js::from(__('The map is unavailable. You can still browse the event list.')) }};
            mapEl.append(message);
        };
        let searchMapStarted = false;
        function showSearchMap() {
            if (searchMapStarted || !mapEl || !mapEl.clientWidth) return;
            searchMapStarted = true;
            try {
                const map = window.createHuddleMap(mapEl);
                const timeout = setTimeout(() => { map.remove(); fallback(); }, 15000);
                map.once('load', () => clearTimeout(timeout));
                const bounds = new maplibregl.LngLatBounds();
                for (const point of points) {
                    const coordinates = [Number(point.lng), Number(point.lat)];
                    bounds.extend(coordinates);
                    const popup = document.createElement('div');
                    const link = document.createElement('a');
                    link.href = point.url;
                    link.dataset.searchEventLink = '';
                    link.className = 'event-map-title';
                    link.textContent = point.title;
                    const date = document.createElement('small');
                    date.className = 'event-map-date';
                    date.textContent = point.date || '';
                    popup.append(link, date);
                    new maplibregl.Marker({ color: '#047857' })
                        .setLngLat(coordinates)
                        .setPopup(new maplibregl.Popup({ offset: 24 }).setDOMContent(popup))
                        .addTo(map);
                }
                if (points.length) map.fitBounds(bounds, { padding: 48, maxZoom: 14, duration: 0 });
            } catch (error) {
                fallback();
            }
        }
        if (mapEl) {
            if (typeof ResizeObserver !== 'undefined') new ResizeObserver(showSearchMap).observe(mapEl);
            showSearchMap();
        }
    </script>
    @endpush
</x-app-layout>
