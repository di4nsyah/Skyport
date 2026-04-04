@extends('layouts.app')

@section('title', 'Skyport — Global Aviation Explorer')

@section('content')

<!-- Stats Bar -->
<div class="stats-bar">
    <div class="stat-item">
        <span class="stat-number" id="totalAirports">{{ number_format($stats['airports']) }}</span>
        <span class="stat-label">Airports</span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
        <span class="stat-number" id="totalCountries">{{ $stats['countries'] }}</span>
        <span class="stat-label">Countries</span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
        <span class="stat-number">{{ $stats['airlines'] }}</span>
        <span class="stat-label">Airlines</span>
    </div>
</div>

<!-- Map Container -->
<div class="map-wrapper">
    <div id="map"></div>

    <!-- Map Controls -->
    <div class="map-controls">
        <button class="map-btn" id="btnResetView" title="Reset View">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
        </button>
        <button class="map-btn" id="btnLocate" title="My Location">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M1 12h4M19 12h4"/></svg>
        </button>
        <button class="map-btn active" id="btnClusters" title="Toggle Clusters">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><circle cx="12" cy="16" r="3"/></svg>
        </button>
    </div>

    <!-- Map Type Toggle -->
    <div class="map-type-toggle">
        <button class="type-btn active" data-type="dark" onclick="setMapType('dark')">Light</button>
        <button class="type-btn" data-type="satellite" onclick="setMapType('satellite')">Satellite</button>
        <button class="type-btn" data-type="terrain" onclick="setMapType('terrain')">Terrain</button>
    </div>
</div>

<!-- Airport Side Panel -->
<div class="side-panel" id="sidePanel">
    <button class="panel-close" id="panelClose">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
    </button>

    <div class="panel-content" id="panelContent">
        <!-- Filled dynamically -->
    </div>
</div>

<!-- Panel Overlay -->
<div class="panel-overlay" id="panelOverlay"></div>

@endsection

@push('scripts')
<script>
    // Pass airport data endpoint to JS
    window.SKYPORT = {
        airportsUrl: '{{ route("api.airports") }}',
        airportDetailUrl: '{{ url("/airport") }}',
    };
</script>
<script src="{{ asset('js/map.js') }}"></script>
@endpush