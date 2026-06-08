<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\LoyaltyMember;

class RetentionOfferLog extends Model
{
    protected $fillable = [
        'loyalty_member_id'
    ];

    public function loyaltyMember () {
        return $this->belongsTo(LoyaltyMember::class);
    }
}
