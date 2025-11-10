<?php

namespace App\Http\Controllers;

use App\Models\Umkm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UmkmController extends Controller
{
    public function index()
    {
        $umkms = Umkm::with('user')->where('is_active', true)->get();
        return response()->json($umkms);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'address' => 'required|string',
            'phone' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('umkm_images', 'public');
        }

        $umkm = Umkm::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'description' => $request->description,
            'address' => $request->address,
            'phone' => $request->phone,
            'image' => $imagePath,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        return response()->json($umkm, 201);
    }

    public function show(Umkm $umkm)
    {
        return response()->json($umkm->load(['user', 'products']));
    }

    public function update(Request $request, Umkm $umkm)
    {
        if ($umkm->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'address' => 'sometimes|string',
            'phone' => 'sometimes|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($request->hasFile('image')) {
            if ($umkm->image) {
                Storage::disk('public')->delete($umkm->image);
            }
            $imagePath = $request->file('image')->store('umkm_images', 'public');
            $umkm->image = $imagePath;
        }

        $umkm->update($request->except('image'));

        return response()->json($umkm);
    }

    public function destroy(Umkm $umkm)
    {
        if ($umkm->user_id !== request()->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Hapus gambar jika ada
        if ($umkm->image) {
            Storage::disk('public')->delete($umkm->image);
        }

        $umkm->delete();

        return response()->json(['message' => 'UMKM deleted successfully']);
    }

    public function myUmkm(Request $request)
    {
        $umkm = Umkm::with(['products'])->where('user_id', $request->user()->id)->first();
        
        if (!$umkm) {
            return response()->json(['message' => 'UMKM not found'], 404);
        }

        return response()->json($umkm);
    }

    public function uploadImage(Request $request, Umkm $umkm)
    {
        if ($umkm->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Hapus gambar lama jika ada
        if ($umkm->image) {
            Storage::disk('public')->delete($umkm->image);
        }

        // Simpan gambar baru
        $imagePath = $request->file('image')->store('umkm_images', 'public');
        $umkm->update(['image' => $imagePath]);

        return response()->json([
            'message' => 'Image uploaded successfully',
            'image_path' => $imagePath,
            'full_url' => asset('storage/'.$imagePath)
        ]);
    }  
}