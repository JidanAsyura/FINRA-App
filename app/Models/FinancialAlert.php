<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialAlert extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'severity',
        'title',
        'message',
        'is_read',
        'action_url',
        'related_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'related_id' => 'integer',
        ];
    }

    /**
     * Get the user that owns the financial alert.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
