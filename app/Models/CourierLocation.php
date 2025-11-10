<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourierLocation extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'latitude', 'longitude', 'last_update'];

    protected $casts = [
        'last_update' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}