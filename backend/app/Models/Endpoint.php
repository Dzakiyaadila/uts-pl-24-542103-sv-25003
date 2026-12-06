<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Endpoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'url',
        'expected_status',
        'timeout_seconds',
        'latency_threshold_ms',
        'expect_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'expected_status' => 'integer',
            'timeout_seconds' => 'integer',
            'latency_threshold_ms' => 'integer',
            'expect_json' => 'boolean',
            'is_active' => 'boolean',
            'consecutive_failures' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(EndpointCheck::class);
    }

    public function latestCheck(): HasOne
    {
        return $this->hasOne(EndpointCheck::class)
            ->latestOfMany('checked_at');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function openIncident(): HasOne
    {
        return $this->hasOne(Incident::class)
            ->whereNull('resolved_at');
    }
}