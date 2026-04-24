<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EscapesLikeSearch;
use App\Models\KitchenTool;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\KitchenToolResource;
use App\Http\Resources\MessageResource;

/**
 * Konyhai eszköz-kölcsönzés CRUD + állapotváltások (elérhető / kikölcsönözve).
 */
class KitchenToolController extends Controller
{
    use AuthorizesRequests;
    use EscapesLikeSearch;

    public function index(Request $request)
    {
        $query = KitchenTool::with('user');

        if ($request->filled('search')) {
            $search = $this->escapeLike($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }

        if ($request->filled('max_price')) {
            $query->where('price_per_day', '<=', (float) $request->input('max_price'));
        }

        if ($request->boolean('available_only')) {
            $query->where('is_available', true);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        $perPage = min($request->integer('per_page', 15), 50);

        return KitchenToolResource::collection($query->orderByDesc('created_at')->paginate($perPage));
    }

    public function store(Request $request)
    {
        $this->authorize('create', KitchenTool::class);

        $validated = $this->validateToolInput($request);

        $validated['is_available'] = $validated['is_available'] ?? true;

        $kitchenTool = $request->user()->kitchenTools()->create($validated);

        return KitchenToolResource::detailed($kitchenTool->load('user'));
    }

    public function show(KitchenTool $kitchenTool)
    {
        $kitchenTool->load('user');
        return KitchenToolResource::detailed($kitchenTool);
    }

    public function update(Request $request, KitchenTool $kitchenTool)
    {
        $this->authorize('update', $kitchenTool);

        $validated = $this->validateToolInput($request, partial: true);

        $kitchenTool->update($validated);

        return KitchenToolResource::detailed($kitchenTool->load('user'));
    }

    public function destroy(KitchenTool $kitchenTool)
    {
        $this->authorize('delete', $kitchenTool);

        $kitchenTool->delete();

        return response()->json(['message' => 'Az eszköz sikeresen törölve lett.']);
    }

    /**
     * Owner marks the tool as rented out to a specific user.
     * Flips is_available to false and drops a system message into the
     * conversation with the receiver.
     */
    public function markAsRented(Request $request, KitchenTool $kitchenTool)
    {
        $this->authorize('update', $kitchenTool);

        if (!$kitchenTool->is_available) {
            return response()->json([
                'message' => 'Ez az eszköz már ki van adva.',
            ], 422);
        }

        $validated = $request->validate([
            'receiver_id' => ['required', 'exists:users,id', 'different:' . $request->user()->id],
        ]);

        $kitchenTool->update(['is_available' => false]);

        $message = $request->user()->sentMessages()->create([
            'receiver_id' => $validated['receiver_id'],
            'content'     => "Az eszköz kiadva: {$kitchenTool->name}",
            'tool_id'     => $kitchenTool->id,
            'type'        => 'system',
            'is_read'     => false,
        ]);

        return new MessageResource($message->load(['sender', 'receiver', 'tool']));
    }

    /**
     * Owner releases the tool back to "available" state.
     * Sends a system message if a conversation partner is provided.
     */
    public function markAsAvailable(Request $request, KitchenTool $kitchenTool)
    {
        $this->authorize('update', $kitchenTool);

        if ($kitchenTool->is_available) {
            return response()->json([
                'message' => 'Ez az eszköz már elérhető.',
            ], 422);
        }

        $validated = $request->validate([
            'receiver_id' => ['nullable', 'exists:users,id', 'different:' . $request->user()->id],
        ]);

        $kitchenTool->update(['is_available' => true]);

        if (!empty($validated['receiver_id'])) {
            $message = $request->user()->sentMessages()->create([
                'receiver_id' => $validated['receiver_id'],
                'content'     => "Az eszköz újra elérhető: {$kitchenTool->name}",
                'tool_id'     => $kitchenTool->id,
                'type'        => 'system',
                'is_read'     => false,
            ]);

            return new MessageResource($message->load(['sender', 'receiver', 'tool']));
        }

        return KitchenToolResource::detailed($kitchenTool->load('user'));
    }

    /**
     * Owner flips the is_available flag without creating a conversation —
     * used when pausing or re-opening a listing outside of a rental flow.
     */
    public function toggleAvailability(Request $request, KitchenTool $kitchenTool)
    {
        $this->authorize('update', $kitchenTool);

        $validated = $request->validate([
            'is_available' => ['required', 'boolean'],
        ]);

        $kitchenTool->update(['is_available' => $validated['is_available']]);

        return KitchenToolResource::detailed($kitchenTool->load('user'));
    }

    private function validateToolInput(Request $request, bool $partial = false): array
    {
        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return $request->validate([
            'name'          => [...$required, 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'image_url'     => ['nullable', 'url', 'max:1024'],
            'price_per_day' => [...$required, 'numeric', 'min:0'],

            // Structured address
            'country'       => ['nullable', 'string', 'max:100'],
            'county'        => ['nullable', 'string', 'max:120'],
            'city'          => [...$required, 'string', 'max:120'],
            'postal_code'   => ['nullable', 'string', 'max:20'],
            'street'        => ['nullable', 'string', 'max:200'],
            'house_number'  => ['nullable', 'string', 'max:30'],

            // Kept for backwards compatibility / one-line display
            'address'       => ['nullable', 'string', 'max:255'],

            'latitude'      => [...$required, 'numeric', 'between:-90,90'],
            'longitude'     => [...$required, 'numeric', 'between:-180,180'],
            'is_available'  => ['nullable', 'boolean'],
        ]);
    }
}
