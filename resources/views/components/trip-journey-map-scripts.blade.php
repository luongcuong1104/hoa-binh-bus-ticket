<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
<script>
window.__hbRoadGeometryCache = window.__hbRoadGeometryCache || new Map();

window.tripJourneyMapWidget = function tripJourneyMapWidget(geometryApiUrl, isMini = false) {
    let rawMap = null;
    let rawMarkers = [];
    let animMarker = null;
    let animRafId = null;
    let lastCoords = [];
    let mapLoaded = false;
    let renderSeq = 0;

    return {
        isMini: Boolean(isMini),
        tripData: null,
        progress: 0,
        loadingRoute: false,

        statusText() {
            const st = this.tripData?.trip_status;
            if (st === 'route') return 'Tuyến cố định A ➔ B';
            if (st === 'completed' || this.progress >= 100) return 'Đã cập bến';
            if (st === 'departed' || this.progress > 0) return 'Đang di chuyển';
            return 'Chờ xuất bến';
        },

        statusBadgeClass() {
            const st = this.tripData?.trip_status;
            if (st === 'route') return 'bg-[#F3F0E6] text-[#5C4632] border-[#DFD9C8]';
            if (st === 'completed' || this.progress >= 100) return 'bg-emerald-50 text-emerald-700 border-emerald-200';
            if (st === 'departed' || this.progress > 0) return 'bg-[#F3F0E6] text-[#5C4632] border-[#DFD9C8]';
            return 'bg-amber-50 text-amber-700 border-amber-200';
        },

        async renderFromTrip(trip) {
            if (!trip) return;
            const rawTrip = (window.Alpine && typeof Alpine.raw === 'function') ? Alpine.raw(trip) : trip;
            const seq = ++renderSeq;
            this.tripData = rawTrip;
            this.progress = Number(rawTrip.progress || 0);

            await this.$nextTick();
            if (seq !== renderSeq || !this.$refs.mapBox || typeof maplibregl === 'undefined') return;

            const origLat = Number(rawTrip.origin_lat || 20.8172);
            const origLng = Number(rawTrip.origin_lng || 105.3376);
            const destLat = Number(rawTrip.dest_lat || 21.0285);
            const destLng = Number(rawTrip.dest_lng || 105.7782);

            let coords;
            if (Array.isArray(rawTrip.path_coordinates) && rawTrip.path_coordinates.length >= 2) {
                coords = rawTrip.path_coordinates.map(pt => [Number(pt[0]), Number(pt[1])]);
            } else {
                coords = await this.fetchRoadCoords(origLat, origLng, destLat, destLng);
            }
            if (seq !== renderSeq) return;

            this.drawMap(coords, origLat, origLng, destLat, destLng);
        },

        async fetchRoadCoords(origLat, origLng, destLat, destLng) {
            const fallback = [[origLng, origLat], [destLng, destLat]];
            const key = `${origLat.toFixed(4)},${origLng.toFixed(4)}|${destLat.toFixed(4)},${destLng.toFixed(4)}`;
            if (window.__hbRoadGeometryCache.has(key)) {
                return window.__hbRoadGeometryCache.get(key);
            }

            this.loadingRoute = true;
            try {
                const url = `${geometryApiUrl}?orig_lat=${origLat}&orig_lng=${origLng}&dest_lat=${destLat}&dest_lng=${destLng}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    if (Array.isArray(data.coordinates) && data.coordinates.length > 2) {
                        window.__hbRoadGeometryCache.set(key, data.coordinates);
                        return data.coordinates;
                    }
                }

                // Fallback gọi trực tiếp OSRM từ trình duyệt nếu backend bị timeout
                const osrmUrl = `https://router.project-osrm.org/route/v1/driving/${origLng},${origLat};${destLng},${destLat}?overview=full&geometries=geojson`;
                const osrmRes = await fetch(osrmUrl, { headers: { 'Accept': 'application/json' } });
                if (osrmRes.ok) {
                    const osrmData = await osrmRes.json();
                    const coords = osrmData?.routes?.[0]?.geometry?.coordinates;
                    if (Array.isArray(coords) && coords.length >= 2) {
                        window.__hbRoadGeometryCache.set(key, coords);
                        return coords;
                    }
                }
            } catch (e) {} finally {
                this.loadingRoute = false;
            }
            return fallback;
        },

        canReplayJourney() {
            const st = this.tripData?.trip_status;
            return !this.isMini && this.tripData?.mode !== 'route' && (st === 'completed' || Number(this.tripData?.progress || 0) >= 100);
        },

        stopJourneyAnimation() {
            if (animRafId) {
                cancelAnimationFrame(animRafId);
                animRafId = null;
            }
            if (animMarker) {
                animMarker.remove();
                animMarker = null;
            }
        },

        makeAnimatedCarPin() {
            const el = document.createElement('div');
            el.className = 'relative flex items-center justify-center w-9 h-9 pointer-events-none';
            el.innerHTML = `
                <div class="absolute inset-0 rounded-full bg-[#8C7355]/30 animate-ping"></div>
                <div class="relative w-8 h-8 rounded-full bg-[#5C4632] border-2 border-white shadow-xl flex items-center justify-center text-white">
                    <i class="fa-solid fa-car-side text-xs"></i>
                </div>
            `;
            return el;
        },

        replayJourneyAnimation() {
            if (!rawMap || !Array.isArray(lastCoords) || lastCoords.length < 2) return;
            this.stopJourneyAnimation();

            const startPos = this.interpolateAlongPath(lastCoords, 0);
            animMarker = new maplibregl.Marker({ element: this.makeAnimatedCarPin() })
                .setLngLat([startPos.lng, startPos.lat])
                .addTo(rawMap);

            const durationMs = 3800;
            const startedAt = performance.now();
            this.progress = 0;

            const step = (now) => {
                const elapsed = now - startedAt;
                const t = Math.min(1, elapsed / durationMs);
                const pos = this.interpolateAlongPath(lastCoords, t);
                if (animMarker) {
                    animMarker.setLngLat([pos.lng, pos.lat]);
                }
                this.progress = Math.round(t * 100);

                if (t < 1) {
                    animRafId = requestAnimationFrame(step);
                } else {
                    animRafId = null;
                    this.progress = 100;
                }
            };

            animRafId = requestAnimationFrame(step);
        },

        clearMarkers() {
            this.stopJourneyAnimation();
            rawMarkers.forEach(m => m.remove());
            rawMarkers = [];
        },

        interpolateAlongPath(coords, ratio) {
            if (!coords || coords.length < 2) {
                return { lng: coords[0][0], lat: coords[0][1], bearing: 0 };
            }
            const clamped = Math.max(0, Math.min(1, ratio));
            const segLengths = [];
            let total = 0;
            for (let i = 0; i < coords.length - 1; i++) {
                const dx = coords[i + 1][0] - coords[i][0];
                const dy = coords[i + 1][1] - coords[i][1];
                const len = Math.hypot(dx, dy);
                segLengths.push(len);
                total += len;
            }
            if (total <= 0) {
                return { lng: coords[0][0], lat: coords[0][1], bearing: 0 };
            }

            let target = total * clamped;
            for (let i = 0; i < segLengths.length; i++) {
                if (target <= segLengths[i] || i === segLengths.length - 1) {
                    const t = segLengths[i] > 0 ? target / segLengths[i] : 0;
                    const p1 = coords[i];
                    const p2 = coords[i + 1];
                    const lng = p1[0] + (p2[0] - p1[0]) * t;
                    const lat = p1[1] + (p2[1] - p1[1]) * t;
                    const bearing = this.computeBearing(p1[1], p1[0], p2[1], p2[0]);
                    return { lng, lat, bearing };
                }
                target -= segLengths[i];
            }
            const last = coords[coords.length - 1];
            return { lng: last[0], lat: last[1], bearing: 0 };
        },

        computeBearing(lat1, lng1, lat2, lng2) {
            const toRad = d => d * Math.PI / 180;
            const toDeg = r => r * 180 / Math.PI;
            const phi1 = toRad(lat1);
            const phi2 = toRad(lat2);
            const dLambda = toRad(lng2 - lng1);
            const y = Math.sin(dLambda) * Math.cos(phi2);
            const x = Math.cos(phi1) * Math.sin(phi2) - Math.sin(phi1) * Math.cos(phi2) * Math.cos(dLambda);
            return (toDeg(Math.atan2(y, x)) + 360) % 360;
        },

        makeStationPin(iconHtml, bgClass, labelText) {
            const el = document.createElement('div');
            el.title = labelText || '';
            if (this.isMini) {
                el.className = 'group relative flex items-center justify-center cursor-pointer';
                el.innerHTML = `
                    <div class="w-7 h-7 rounded-full ${bgClass} border-2 border-white shadow-md flex items-center justify-center text-white transition-transform group-hover:scale-110">${iconHtml}</div>
                `;
                return el;
            }
            el.className = 'flex flex-col items-center cursor-pointer';
            el.innerHTML = `
                <div class="px-1.5 py-0.5 mb-0.5 rounded bg-white/95 border border-slate-200 shadow-xs text-[9px] font-bold text-slate-800 max-w-[115px] truncate">${labelText}</div>
                <div class="w-7 h-7 rounded-full ${bgClass} border-2 border-white shadow-md flex items-center justify-center text-white">${iconHtml}</div>
            `;
            return el;
        },

        makeBusPin() {
            const el = document.createElement('div');
            el.className = 'relative flex items-center justify-center w-10 h-10 cursor-pointer';
            el.innerHTML = `
                <div class="absolute -top-1 left-1/2 -translate-x-1/2 w-0 h-0 border-l-[5px] border-l-transparent border-r-[5px] border-r-transparent border-b-[8px] border-b-rose-600 z-10"></div>
                <div class="absolute inset-0 rounded-full bg-rose-500/35 animate-ping"></div>
                <div class="relative w-8 h-8 rounded-full bg-rose-600 border-2 border-white shadow-xl flex items-center justify-center text-white">
                    <i class="fa-solid fa-bus text-xs"></i>
                </div>
            `;
            return el;
        },

        drawMap(coords, origLat, origLng, destLat, destLng) {
            const plainCoords = Array.isArray(coords)
                ? coords.map(pt => [Number(pt[0]), Number(pt[1])])
                : [[Number(origLng), Number(origLat)], [Number(destLng), Number(destLat)]];
            lastCoords = plainCoords;

            const renderLayers = () => {
                if (!rawMap) return;

                const geojson = {
                    type: 'Feature',
                    geometry: { type: 'LineString', coordinates: plainCoords }
                };

                if (rawMap.getSource('hb-route-src')) {
                    rawMap.getSource('hb-route-src').setData(geojson);
                } else {
                    rawMap.addSource('hb-route-src', { type: 'geojson', data: geojson });
                    rawMap.addLayer({
                        id: 'hb-route-casing',
                        type: 'line',
                        source: 'hb-route-src',
                        layout: { 'line-join': 'round', 'line-cap': 'round' },
                        paint: { 'line-color': '#E7E2D2', 'line-width': 8, 'line-opacity': 0.9 }
                    });
                    rawMap.addLayer({
                        id: 'hb-route-line',
                        type: 'line',
                        source: 'hb-route-src',
                        layout: { 'line-join': 'round', 'line-cap': 'round' },
                        paint: { 'line-color': '#5C4632', 'line-width': 4, 'line-opacity': 0.95 }
                    });
                }

                this.clearMarkers();

                const origEl = this.makeStationPin('<i class="fa-solid fa-bus text-[11px]"></i>', 'bg-[#5C4632]', this.tripData?.origin || 'Bến đi');
                const origMarker = new maplibregl.Marker({ element: origEl, anchor: this.isMini ? 'center' : 'bottom' })
                    .setLngLat([origLng, origLat])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML(`<strong>Điểm đầu:</strong> ${this.tripData?.origin || 'Bến đi'}`))
                    .addTo(rawMap);
                rawMarkers.push(origMarker);

                const destEl = this.makeStationPin('<i class="fa-solid fa-location-dot text-xs"></i>', 'bg-[#8C7355]', this.tripData?.destination || 'Bến đến');
                const destMarker = new maplibregl.Marker({ element: destEl, anchor: this.isMini ? 'center' : 'bottom' })
                    .setLngLat([destLng, destLat])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML(`<strong>Điểm cuối:</strong> ${this.tripData?.destination || 'Bến đến'}`))
                    .addTo(rawMap);
                rawMarkers.push(destMarker);

                if (this.tripData?.mode !== 'route' && this.progress > 0 && this.progress < 100) {
                    const pos = this.interpolateAlongPath(coords, this.progress / 100);
                    const speedText = this.tripData?.speed_kmh ? `${this.tripData.speed_kmh} km/h` : 'Đang di chuyển';
                    const busMarker = new maplibregl.Marker({
                        element: this.makeBusPin(),
                        rotation: pos.bearing,
                        rotationAlignment: 'map',
                    })
                        .setLngLat([pos.lng, pos.lat])
                        .setPopup(new maplibregl.Popup({ offset: 18 }).setHTML(`<strong>Xe đang chạy</strong> • ~${speedText}<br>Tiến độ: <strong>${this.progress}%</strong>`))
                        .addTo(rawMap);
                    rawMarkers.push(busMarker);
                }

                const bounds = new maplibregl.LngLatBounds([origLng, origLat], [origLng, origLat]);
                plainCoords.forEach(c => bounds.extend(c));
                rawMap.resize();
                const pad = this.isMini
                    ? { top: 30, bottom: 34, left: 30, right: 30 }
                    : { top: 42, bottom: 24, left: 28, right: 28 };
                rawMap.fitBounds(bounds, { padding: pad, maxZoom: 12, duration: 400 });

                if (this.canReplayJourney()) {
                    setTimeout(() => this.replayJourneyAnimation(), 300);
                }
            };

            if (!rawMap) {
                rawMap = new maplibregl.Map({
                    container: this.$refs.mapBox,
                    style: 'https://basemaps.cartocdn.com/gl/positron-gl-style/style.json',
                    center: [(origLng + destLng) / 2, (origLat + destLat) / 2],
                    zoom: 8,
                    attributionControl: this.isMini ? { compact: true } : false,
                });
                if (!this.isMini) {
                    rawMap.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
                }
                rawMap.on('load', () => {
                    mapLoaded = true;
                    renderLayers();
                });
            } else if (mapLoaded) {
                renderLayers();
            } else {
                rawMap.once('load', () => {
                    mapLoaded = true;
                    renderLayers();
                });
            }

            setTimeout(() => rawMap && rawMap.resize(), 120);
            setTimeout(() => rawMap && rawMap.resize(), 350);
        }
    };
};
</script>
