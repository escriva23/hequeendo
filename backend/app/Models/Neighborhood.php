<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Neighborhood extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'boundary',
        'center_point',
    ];

    /**
     * Get the provider profiles that operate in this neighborhood.
     */
    public function providerProfiles(): BelongsToMany
    {
        return $this->belongsToMany(ProviderProfile::class, 'neighborhood_provider_profile');
    }

    /**
     * Scope to find neighborhoods within a certain distance of a point.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param float $latitude
     * @param float $longitude
     * @param int $radiusInKm
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithinRadius($query, $latitude, $longitude, $radiusInKm = 10)
    {
        return $query->whereRaw(
            'ST_Distance_Sphere(center_point, POINT(?, ?)) <= ?',
            [$longitude, $latitude, $radiusInKm * 1000]
        );
    }

    /**
     * Get the latitude from the center point.
     *
     * @return float|null
     */
    public function getLatitudeAttribute()
    {
        if (!$this->center_point) {
            return null;
        }

        $result = DB::selectOne('SELECT ST_Y(center_point) as latitude FROM neighborhoods WHERE id = ?', [$this->id]);
        return $result ? (float) $result->latitude : null;
    }

    /**
     * Get the longitude from the center point.
     *
     * @return float|null
     */
    public function getLongitudeAttribute()
    {
        if (!$this->center_point) {
            return null;
        }

        $result = DB::selectOne('SELECT ST_X(center_point) as longitude FROM neighborhoods WHERE id = ?', [$this->id]);
        return $result ? (float) $result->longitude : null;
    }

    /**
     * Get coordinates as an array [longitude, latitude].
     *
     * @return array|null
     */
    public function getCoordinatesAttribute()
    {
        if (!$this->center_point) {
            return null;
        }

        $result = DB::selectOne(
            'SELECT ST_X(center_point) as longitude, ST_Y(center_point) as latitude FROM neighborhoods WHERE id = ?', 
            [$this->id]
        );

        return $result ? [(float) $result->longitude, (float) $result->latitude] : null;
    }

    /**
     * Calculate distance to another point in kilometers.
     *
     * @param float $latitude
     * @param float $longitude
     * @return float|null Distance in kilometers
     */
    public function distanceTo($latitude, $longitude)
    {
        if (!$this->center_point) {
            return null;
        }

        $result = DB::selectOne(
            'SELECT ST_Distance_Sphere(center_point, POINT(?, ?)) / 1000 as distance FROM neighborhoods WHERE id = ?',
            [$longitude, $latitude, $this->id]
        );

        return $result ? (float) $result->distance : null;
    }
}

