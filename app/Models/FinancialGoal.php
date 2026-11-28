<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialGoal extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'category',
        'target_amount',
        'current_amount',
        'target_date',
        'color',
        'icon',
        'is_completed',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'target_date' => 'date',
            'is_completed' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the financial goal.
     */
     public function user(): BelongsTo
     {
         return $this->belongsTo(User::class);
     }

    /**
     * Get the percentage achieved so far.
     */
    public function getPercentageAttribute(): float
    {
        if ($this->target_amount <= 0) {
            return 0.0;
        }

        return min(100.0, round(((float) $this->current_amount / (float) $this->target_amount) * 100, 1));
    }
}
