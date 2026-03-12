<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Airport extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'iata_code',
        'icao_code',
        'country',
        'city',
        'latitude',
        'longitude',
        'elevation_ft',
        'runways',
        'type',
        'continent',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'elevation_ft' => 'integer',
        'runways' => 'integer',
    ];

    public function scopeByCountry($query, string $country)
    {
        return $query->where('country', $country);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('iata_code', 'like', "%{$term}%")
              ->orWhere('icao_code', 'like', "%{$term}%")
              ->orWhere('city', 'like', "%{$term}%");
        });
    }

    public function scopeNearby($query, float $lat, float $lng, float $radiusKm = 200, int $limit = 5)
    {
        return $query->selectRaw("*, 
            (6371 * acos(
                cos(radians(?)) * cos(radians(latitude)) 
                * cos(radians(longitude) - radians(?)) 
                + sin(radians(?)) * sin(radians(latitude))
            )) AS distance", [$lat, $lng, $lat])
            ->having('distance', '<', $radiusKm)
            ->orderBy('distance')
            ->limit($limit);
    }

    public function getIataDisplayAttribute(): string
    {
        return $this->iata_code ?? '-';
    }

    public function getIcaoDisplayAttribute(): string
    {
        return $this->icao_code ?? '-';
    }
}
?>