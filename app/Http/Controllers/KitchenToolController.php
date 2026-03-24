<?php

namespace App\Http\Controllers;

use App\Models\KitchenTool;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\KitchenToolResource;

class KitchenToolController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $kitchenTools = KitchenTool::with('user')->paginate(15);
        return KitchenToolResource::collection($kitchenTools);
    }

    public function store(Request $request)
    {
        $this->authorize('create', KitchenTool::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'url', 'max:255'],
            'price_per_day' => ['required', 'numeric', 'min:0'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_available' => 'boolean',
        ]);

        $validated['is_available'] = $validated['is_available'] ?? true;

        $kitchenTool = $request->user()->kitchenTools()->create($validated);

        return new KitchenToolResource($kitchenTool->load('user'));
    }

    public function show(KitchenTool $kitchenTool)
    {
        $kitchenTool->load('user');
        return new KitchenToolResource($kitchenTool);
    }

    public function update(Request $request, KitchenTool $kitchenTool)
    {
        $this->authorize('update', $kitchenTool);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'url', 'max:255'],
            'price_per_day' => ['sometimes', 'required', 'numeric', 'min:0'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_available' => 'boolean',
        ]);

        $kitchenTool->update($validated);

        return new KitchenToolResource($kitchenTool->fresh()->load('user'));
    }

    public function destroy(KitchenTool $kitchenTool)
    {
        $this->authorize('delete', $kitchenTool);

        $kitchenTool->delete();

        return response()->json(['message' => 'Kitchen tool deleted successfully.']);
    }
}
