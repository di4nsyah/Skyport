@extends('layouts.app')

@section('title', $airport->name . ' — Skyport')

@section('content')
<div class="detail-page">

    <!-- Back Button -->
    <a href="{{ route('home') }}" class="back-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Back to Map
    </a>

    <!-- Airport Header -->
    <div class="airport-header">
        <div class="airport-codes">
            @if($airport->iata_code)
            <div class="code-badge iata">
                <span class="code-label">IATA</span>
                <span class="code-value">{{ $airport->iata_code }}</span>
            </div>
            @endif
            @if($airport->icao_code)
            <div class="code-badge icao">
                <span class="code-label">ICAO</span>
                <span class="code-value">{{ $airport->icao_code }}</span>
            </div>
            @endif
        </div>
        <h1 class="airport-name">{{ $airport->name }}</h1>
        <p class="airport-location">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            {{ $airport->city }}, {{ $airport->country }}
        </p>
    </div>

    <!-- Detail Grid -->
    <div class="detail-grid">

        <!-- Map Card -->
        <div class="detail-card map-card">
            <div class="card-header">
                <h3>Location</h3>
            </div>
            <div id="detailMap" class="detail-map-container"></div>
        </div>

        <!-- Info Card -->
        <div class="detail-card info-card">
            <div class="card-header">
                <h3>Airport Information</h3>
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-icon">🌍</span>
                    <div class="info-data">
                        <span class="info-label">Country</span>
                        <span class="info-value">{{ $airport->country }}</span>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-icon">🏙️</span>
                    <div class="info-data">
                        <span class="info-label">City</span>
                        <span class="info-value">{{ $airport->city ?? 'N/A' }}</span>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-icon">📐</span>
                    <div class="info-data">
                        <span class="info-label">Elevation</span>
                        <span class="info-value">{{ $airport->elevation_ft ? number_format($airport->elevation_ft) . ' ft' : 'N/A' }}</span>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-icon">🛬</span>
                    <div class="info-data">
                        <span class="info-label">Runways</span>
                        <span class="info-value">{{ $airport->runways ?? 'N/A' }}</span>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-icon">🧭</span>
                    <div class="info-data">
                        <span class="info-label">Coordinates</span>
                        <span class="info-value">{{ round($airport->latitude, 4) }}, {{ round($airport->longitude, 4) }}</span>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-icon">🔤</span>
                    <div class="info-data">
                        <span class="info-label">Type</span>
                        <span class="info-value">{{ ucfirst(str_replace('_', ' ', $airport->type ?? 'Airport')) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Airlines Card -->
        <div class="detail-card airlines-card">
            <div class="card-header">
                <h3>Airlines Operating Here</h3>
                <span class="card-badge">{{ count($airlines ?? []) }}</span>
            </div>
            @if(count($airlines ?? []) > 0)
                <div class="airlines-grid">
                    @foreach($airlines as $airline)
                    <div class="airline-item">
                        <div class="airline-logo">{{ substr($airline->name, 0, 2) }}</div>
                        <div class="airline-info">
                            <span class="airline-name">{{ $airline->name }}</span>
                            <span class="airline-code">{{ $airline->iata_code }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <span>No airline data available</span>
                </div>
            @endif
        </div>

        <!-- Nearby Card -->
        <div class="detail-card nearby-card">
            <div class="card-header">
                <h3>Nearby Airports</h3>
            </div>
            @if(count($nearby ?? []) > 0)
                <div class="nearby-list">
                    @foreach($nearby as $near)
                    <a href="{{ route('airports.show', $near->icao_code) }}" class="nearby-item">
                        <div class="nearby-codes">
                            <span class="nearby-icao">{{ $near->icao_code }}</span>
                        </div>
                        <div class="nearby-info">
                            <span class="nearby-name">{{ $near->name }}</span>
                            <span class="nearby-city">{{ $near->city }}, {{ $near->country }}</span>
                        </div>
                        <svg class="nearby-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                    </a>
                    @endforeach
                </div>
            @else
                <div class="empty-state">No nearby airports found</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Initialize detail map
    const detailMap = L.map('detailMap', { zoomControl: true }).setView(
        [{{ $airport->latitude }}, {{ $airport->longitude }}], 13
    );

    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
        attribution: '© CartoDB',
        maxZoom: 19
    }).addTo(detailMap);

    // Custom marker
    const airportIcon = L.divIcon({
        className: 'custom-airport-icon',
        html: `<div class="marker-pulse"><svg viewBox="0 0 24 24" fill="#00C2FF" width="20" height="20"><path d="M22 16.5l-9.5-9.5-2 6-6-2 9.5 9.5z"/></svg></div>`,
        iconSize: [40, 40],
        iconAnchor: [20, 20]
    });

    L.marker([{{ $airport->latitude }}, {{ $airport->longitude }}], { icon: airportIcon })
        .addTo(detailMap)
        .bindPopup('<strong>{{ $airport->name }}</strong>');
</script>
@endpush