<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LoyaltyMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'tier',
        'tenure_months',
        'visits_30d',
        'spend_30d',
        'last_visit_at',
        'churned'
    ];

    /**
     * Determine whether the member has churned.
     *
     * @return bool
     */
    public function isChurned(): bool
    {
        return $this->churned;
    }
}
