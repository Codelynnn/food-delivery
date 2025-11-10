<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // Relationship dengan UMKM (jika user adalah pemilik UMKM)
    public function umkm()
    {
        return $this->hasOne(Umkm::class);
    }

    // Relationship dengan Cart
    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    // Relationship dengan Order (sebagai customer)
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Relationship dengan CourierLocation (jika user adalah kurir)
    public function courierLocation()
    {
        return $this->hasOne(CourierLocation::class);
    }

    // Relationship dengan Order (sebagai kurir)
    public function deliveryOrders()
    {
        return $this->hasMany(Order::class, 'courier_id');
    }
}