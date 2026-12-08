<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    protected $fillable = [
        'business_name', 'city', 'category', 'description',
        'website_url', 'google_business_url', 'status',
    ];

    public function sources(): HasMany
    {
        return $this->hasMany(BusinessSource::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BusinessDocument::class);
    }

    public function researchRuns(): HasMany
    {
        return $this->hasMany(BusinessResearchRun::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class);
    }

}
