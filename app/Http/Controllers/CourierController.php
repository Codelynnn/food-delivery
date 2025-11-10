<?php

namespace App\Http\Controllers;

use App\Models\CourierLocation;
use Illuminate\Http\Request;

class CourierController extends Controller
{
    public function updateLocation(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $location = CourierLocation::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'last_update' => now(),
            ]
        );

        return response()->json($location);
    }

    public function getLocation($courierId)
    {
        $location = CourierLocation::with('user')
            ->where('user_id', $courierId)
            ->first();

        if (!$location) {
            return response()->json(['message' => 'Location not found'], 404);
        }

        return response()->json($location);
    }

    public function getActiveCouriers()
    {
        $activeCouriers = CourierLocation::with('user')
            ->where('last_update', '>=', now()->subMinutes(10))
            ->get();

        return response()->json($activeCouriers);
    }
}