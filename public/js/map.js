/**
 * SKYPORT — Map Explorer
 * Leaflet.js interactive airport map
 */

(function () {
    'use strict';

    // --------------------------------------------------------
    // Configuration
    // --------------------------------------------------------
    const CONFIG = {
        defaultCenter: [20, 0],
        defaultZoom: 3,
        minZoom: 2,
        maxZoom: 18,
        tileUrls: {
            dark:      'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
            satellite: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            terrain:   'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png',
        },
    };

    // --------------------------------------------------------
    // State
    // --------------------------------------------------------
    let map, tileLayer, markerCluster;
    let clusteringEnabled = true;
    let currentAirports   = [];
    let selectedMarker    = null;
    let fetchTimeout      = null;

    // --------------------------------------------------------
    // Initialize Map
    // --------------------------------------------------------
    function initMap() {
        map = L.map('map', {
            center:     CONFIG.defaultCenter,
            zoom:       CONFIG.defaultZoom,
            minZoom:    CONFIG.minZoom,
            maxZoom:    CONFIG.maxZoom,
            zoomControl: false,
            attributionControl: true,
        });

        L.control.zoom({ position: 'bottomright' }).addTo(map);

        // Initial tile layer (dark)
        tileLayer = L.tileLayer(CONFIG.tileUrls.dark, {
            attribution: '© CartoDB',
            subdomains:  'abcd',
            maxZoom:     19,
        }).addTo(map);

        // Marker cluster group
        markerCluster = L.markerClusterGroup({
            chunkedLoading:   true,
            maxClusterRadius: 60,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            iconCreateFunction: createClusterIcon,
        });

        map.addLayer(markerCluster);

        // Bind events
        map.on('moveend', onMapMoveEnd);
        map.on('zoomend', onMapMoveEnd);

        // Initial load
        loadAirports();
    }

    // --------------------------------------------------------
    // Cluster Icon Factory
    // --------------------------------------------------------
    function createClusterIcon(cluster) {
        const count = cluster.getChildCount();
        const size  = count > 500 ? 44 : count > 100 ? 38 : 32;

        return L.divIcon({
        html: `<div style="
            width:${size}px; height:${size}px;
            background:rgba(245, 168, 0, 0.15);
            border:1.5px solid rgba(245, 168, 0, 0.6);
            border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            font-family:Orbitron,monospace;
            font-size:10px; font-weight:700;
            color:#0A0A0A;
            box-shadow: 0 2px 12px rgba(245,168,0,0.2);
            backdrop-filter: blur(8px);
        ">${formatCount(count)}</div>`,
            className: '',
            iconSize: [size, size],
        });
    }

    function formatCount(n) {
        if (n >= 1000) return Math.round(n / 1000) + 'k';
        return n;
    }

    // --------------------------------------------------------
    // Airport Marker Factory
    // --------------------------------------------------------
    function createMarkerIcon(airport) {
        let colorClass = 'small';
        if (airport.type === 'large_airport')  colorClass = 'large';
        if (airport.type === 'medium_airport') colorClass = 'medium';

        return L.divIcon({
            html:      `<div class="marker-dot ${colorClass}"></div>`,
            className: 'airport-marker',
            iconSize:  [10, 10],
            iconAnchor:[5, 5],
        });
    }

    // --------------------------------------------------------
    // Load Airports from API
    // --------------------------------------------------------
    function loadAirports() {
        const bounds = map.getBounds();
        const zoom   = map.getZoom();

        const params = new URLSearchParams({
            sw_lat: bounds.getSouth().toFixed(4),
            sw_lng: bounds.getWest().toFixed(4),
            ne_lat: bounds.getNorth().toFixed(4),
            ne_lng: bounds.getEast().toFixed(4),
            zoom:   zoom,
        });

        fetch(`${window.SKYPORT.airportsUrl}?${params}`)
            .then(r => r.json())
            .then(airports => {
                currentAirports = airports;
                renderMarkers(airports);
            })
            .catch(err => console.error('Airport load failed:', err));
    }

    // --------------------------------------------------------
    // Render Markers
    // --------------------------------------------------------
    function renderMarkers(airports) {
        markerCluster.clearLayers();

        const markers = airports.map(airport => {
            const marker = L.marker(
                [airport.latitude, airport.longitude],
                { icon: createMarkerIcon(airport) }
            );

            // Hover popup
            const popupContent = `
                <div class="popup-name">${airport.name}</div>
                <div class="popup-codes">
                    ${airport.iata_code ? `<span class="popup-iata">${airport.iata_code}</span><span class="popup-sep">·</span>` : ''}
                    <span class="popup-icao">${airport.icao_code || ''}</span>
                </div>
            `;
            marker.bindPopup(popupContent, { autoPan: false, closeButton: false });

            marker.on('mouseover', function () { this.openPopup(); });
            marker.on('mouseout',  function () { this.closePopup(); });
            marker.on('click',     function () { openSidePanel(airport); });

            return marker;
        });

        markerCluster.addLayers(markers);
    }

    // --------------------------------------------------------
    // Map move/zoom debounce
    // --------------------------------------------------------
    function onMapMoveEnd() {
        clearTimeout(fetchTimeout);
        fetchTimeout = setTimeout(loadAirports, 400);
    }

    // --------------------------------------------------------
    // Side Panel
    // --------------------------------------------------------
    function openSidePanel(airport) {
        const panel   = document.getElementById('sidePanel');
        const content = document.getElementById('panelContent');
        const overlay = document.getElementById('panelOverlay');

        const iata = airport.iata_code || '—';
        const icao = airport.icao_code || '—';

        content.innerHTML = `
            <div class="panel-airport-header">
                <div class="panel-codes">
                    <span class="panel-badge iata">${iata}</span>
                    <span class="panel-badge icao">${icao}</span>
                </div>
                <h2 class="panel-airport-name">${airport.name}</h2>
                <p class="panel-location">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    ${airport.city ? airport.city + ', ' : ''}${airport.country || ''}
                </p>
            </div>

            <div class="panel-data-grid">
                <div class="panel-data-item">
                    <div class="panel-data-label">Elevation</div>
                    <div class="panel-data-value">${airport.elevation_ft ? formatNumber(airport.elevation_ft) + ' ft' : 'N/A'}</div>
                </div>
                <div class="panel-data-item">
                    <div class="panel-data-label">Runways</div>
                    <div class="panel-data-value">${airport.runways || 'N/A'}</div>
                </div>
                <div class="panel-data-item">
                    <div class="panel-data-label">Type</div>
                    <div class="panel-data-value">${formatType(airport.type)}</div>
                </div>
                <div class="panel-data-item">
                    <div class="panel-data-label">IATA</div>
                    <div class="panel-data-value">${iata}</div>
                </div>
            </div>

            ${airport.icao_code ? `
            <a href="${window.SKYPORT.airportDetailUrl}/${airport.icao_code}" class="panel-detail-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 18l6-6-6-6"/>
                </svg>
                View Full Details
            </a>
            ` : ''}
        `;

        panel.classList.add('open');
        overlay.classList.add('visible');
    }

    function closeSidePanel() {
        document.getElementById('sidePanel').classList.remove('open');
        document.getElementById('panelOverlay').classList.remove('visible');
    }

    // --------------------------------------------------------
    // Map Type Switcher
    // --------------------------------------------------------
    window.setMapType = function (type) {
        map.removeLayer(tileLayer);
        tileLayer = L.tileLayer(CONFIG.tileUrls[type], {
            attribution: '© CartoDB / Esri / OpenTopo',
            subdomains:  'abcd',
            maxZoom:     19,
        }).addTo(map);

        document.querySelectorAll('.type-btn').forEach(b => b.classList.remove('active'));
        document.querySelector(`[data-type="${type}"]`).classList.add('active');
    };

    // --------------------------------------------------------
    // Search
    // --------------------------------------------------------
    const searchInput   = document.getElementById('globalSearch');
    const searchResults = document.getElementById('searchResults');
    let searchTimeout   = null;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(searchTimeout);

            if (q.length < 2) {
                searchResults.classList.remove('visible');
                return;
            }

            searchTimeout = setTimeout(() => fetchSearch(q), 300);
        });

        searchInput.addEventListener('blur', function () {
            setTimeout(() => searchResults.classList.remove('visible'), 200);
        });
    }

    function fetchSearch(q) {
        const url = window.SKYPORT.airportsUrl.replace('/airports', '/airports/search') + '?q=' + encodeURIComponent(q);

        fetch(url)
            .then(r => r.json())
            .then(results => renderSearchResults(results))
            .catch(() => {});
    }

    function renderSearchResults(results) {
        if (!results.length) {
            searchResults.innerHTML = '<div class="search-result-item" style="color: var(--text-muted)">No airports found</div>';
        } else {
            searchResults.innerHTML = results.map(a => `
                <div class="search-result-item" onclick="flyToAirport(${a.latitude}, ${a.longitude}, '${escapeHtml(JSON.stringify(a))}')">
                    <div class="result-codes">
                        <span class="result-iata">${a.iata_code || '—'}</span>
                        <span class="result-icao">${a.icao_code || ''}</span>
                    </div>
                    <div class="result-info">
                        <div class="result-name">${escapeHtml(a.name)}</div>
                        <div class="result-location">${[a.city, a.country].filter(Boolean).join(', ')}</div>
                    </div>
                </div>
            `).join('');
        }
        searchResults.classList.add('visible');
    }

    window.flyToAirport = function (lat, lng, airportJson) {
        const airport = JSON.parse(airportJson);
        map.flyTo([lat, lng], 12, { duration: 1.5 });
        searchResults.classList.remove('visible');
        searchInput.value = '';
        setTimeout(() => openSidePanel(airport), 800);
    };

    // --------------------------------------------------------
    // Map Control Buttons
    // --------------------------------------------------------
    document.getElementById('btnResetView')?.addEventListener('click', function () {
        map.flyTo(CONFIG.defaultCenter, CONFIG.defaultZoom, { duration: 1.2 });
    });

    document.getElementById('btnLocate')?.addEventListener('click', function () {
        navigator.geolocation?.getCurrentPosition(pos => {
            map.flyTo([pos.coords.latitude, pos.coords.longitude], 10, { duration: 1.2 });
        });
    });

    document.getElementById('btnClusters')?.addEventListener('click', function () {
        this.classList.toggle('active');
        clusteringEnabled = !clusteringEnabled;

        if (clusteringEnabled) {
            map.addLayer(markerCluster);
        } else {
            map.removeLayer(markerCluster);
        }
    });

    document.getElementById('panelClose')?.addEventListener('click', closeSidePanel);
    document.getElementById('panelOverlay')?.addEventListener('click', closeSidePanel);

    // --------------------------------------------------------
    // Helpers
    // --------------------------------------------------------
    function formatNumber(n) {
        return parseInt(n).toLocaleString();
    }

    function formatType(type) {
        if (!type) return 'Airport';
        return type.replace('_airport', '').replace('_', ' ')
            .replace(/\b\w/g, c => c.toUpperCase()) + ' Airport';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // --------------------------------------------------------
    // Boot
    // --------------------------------------------------------
    document.addEventListener('DOMContentLoaded', initMap);

})();