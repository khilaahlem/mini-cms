<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Intervention extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'equipment_id',
        'title',
        'description',
        'priority',
        'status',
        'estimated_cost',
        'reported_at',
        'resolved_at',
        'is_urgent',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'date',
            'resolved_at' => 'date',
            'is_urgent' => 'boolean',
            'estimated_cost' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }
}
