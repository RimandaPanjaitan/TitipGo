<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $fillable = [
        'provider',
        'account_number',
        'user_email',
        'amount',
        'status',
    ];
}