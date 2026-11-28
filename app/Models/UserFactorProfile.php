<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserFactorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'archetype_key',
        'archetype_name',
        'horizon_years',
        'risk_tolerance_score',
        'beta_market',
        'weight_smb',
        'weight_hml',
        'weight_rmw',
        'weight_cma',
        'allocation_breakdown',
        'answers',
    ];

    protected $casts = [
        'beta_market' => 'float',
        'weight_smb' => 'float',
        'weight_hml' => 'float',
        'weight_rmw' => 'float',
        'weight_cma' => 'float',
        'allocation_breakdown' => 'array',
        'answers' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
