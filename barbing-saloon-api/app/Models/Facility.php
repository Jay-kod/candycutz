<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Shared\Enums\FacilityCategory;
use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** @property FacilityCategory|string $category */
class Facility extends Model
{
    /** @use HasFactory<FacilityFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'description',
        'image_path',
        'image_alt',
        'image_width',
        'image_height',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'category' => FacilityCategory::class,
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'image_width' => 'integer',
        'image_height' => 'integer',
    ];

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /** @param Builder<Facility> $query
     * @return Builder<Facility>
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
