<?php

namespace App\Http\Controllers;

use App\Models\Airport;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AirportController extends Controller
{
    /**
     * Home page: render the map explorer
     */
    public function index(): View
    {
        $stats = Cache::remember('skyport_stats', 3600, function () {
            return [
                'airports' => Airport::count(),
                'countries' => Airport::distinct('country')->count('country'),
                'airlines'  => 0, // extend when airlines table is added
            ];
        });

        return view('map', compact('stats'));
    }

    /**
     * Airport detail page
     */
    public function show(string $icao): View
    {
        $airport = Airport::where('icao_code', strtoupper($icao))->firstOrFail();

        // Nearby airports (within 200km, exclude self)
        $nearby = Airport::nearby($airport->latitude, $airport->longitude, 200, 6)
            ->where('id', '!=', $airport->id)
            ->get();

        // Placeholder airlines - extend when airlines table exists
        $airlines = collect([]);

        return view('airports.show', compact('airport', 'nearby', 'airlines'));
    }

    /**
     * API: return airports as JSON for the map
     * Supports bounding box filtering for performance
     */
    public function apiAirports(Request $request): JsonResponse
    {
        $query = Airport::query();

        // Bounding box filter (when user pans/zooms map)
        if ($request->filled(['sw_lat', 'sw_lng', 'ne_lat', 'ne_lng'])) {
            $query->whereBetween('latitude',  [$request->sw_lat,  $request->ne_lat])
                  ->whereBetween('longitude', [$request->sw_lng,  $request->ne_lng]);
        }

        // Zoom-level based filtering
        $zoom = $request->integer('zoom', 3);
        if ($zoom < 4) {
            // Only show large airports at low zoom
            $query->whereIn('type', ['large_airport', 'medium_airport'])
                  ->whereNotNull('iata_code');
        } elseif ($zoom < 7) {
            $query->whereIn('type', ['large_airport', 'medium_airport', 'small_airport']);
        }
        // At zoom >= 7, show all airports

        $airports = $query->select([
            'id', 'name', 'iata_code', 'icao_code',
            'country', 'city', 'latitude', 'longitude',
            'elevation_ft', 'runways', 'type',
        ])->limit(2000)->get();

        return response()->json($airports);
    }

    /**
     * API: search airports (for search bar)
     */
    public function apiSearch(Request $request): JsonResponse
    {
        $term = $request->get('q', '');

        if (strlen($term) < 2) {
            return response()->json([]);
        }

        $results = Airport::search($term)
            ->select(['id', 'name', 'iata_code', 'icao_code', 'city', 'country', 'latitude', 'longitude'])
            ->limit(8)
            ->get();

        return response()->json($results);
    }
}