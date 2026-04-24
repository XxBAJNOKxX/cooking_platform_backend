<?php

namespace App\Http\Controllers;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Http\Resources\MessageResource;

/**
 * Privát üzenetek (beszélgetések, küldés, olvasottság).
 */
class MessageController extends Controller
{
    use AuthorizesRequests;

    public function unreadCount(Request $request)
    {
        $count = Message::where('receiver_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function markConversationRead(Request $request, int $partnerId)
    {
        $updated = Message::where('receiver_id', $request->user()->id)
            ->where('sender_id', $partnerId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['marked' => $updated]);
    }

    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $perPage = min($request->integer('per_page', 15), 100);

        $query = Message::with(['sender', 'receiver', 'tool'])
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)->orWhere('receiver_id', $userId);
            });

        if ($request->filled('partner_id')) {
            $partnerId = (int) $request->input('partner_id');
            $query->where(function ($q) use ($userId, $partnerId) {
                $q->where(function ($q2) use ($userId, $partnerId) {
                    $q2->where('sender_id', $userId)->where('receiver_id', $partnerId);
                })->orWhere(function ($q2) use ($userId, $partnerId) {
                    $q2->where('sender_id', $partnerId)->where('receiver_id', $userId);
                });
            });
        }

        return MessageResource::collection(
            $query->orderBy('created_at', 'desc')->paginate($perPage)
        );
    }

    public function store(Request $request)
    {
        $this->authorize('create', Message::class);

        $validated = $request->validate([
            'receiver_id' => ['required', 'exists:users,id', 'different:' . $request->user()->id],
            'content'     => ['required', 'string', 'max:1000'],
            'tool_id'     => ['nullable', 'exists:kitchen_tools,id'],
        ]);

        $message = $request->user()->sentMessages()->create([
            'receiver_id' => $validated['receiver_id'],
            'content'     => $validated['content'],
            'tool_id'     => $validated['tool_id'] ?? null,
            'type'        => 'text',
            'is_read'     => false,
        ]);

        return new MessageResource($message->load(['sender', 'receiver', 'tool']));
    }

    public function show(Request $request, Message $message)
    {
        $this->authorize('view', $message);

        if ($message->receiver_id === $request->user()->id && !$message->is_read) {
            $message->update(['is_read' => true]);
        }

        return new MessageResource($message->load(['sender', 'receiver', 'tool']));
    }

    public function update(Request $request, Message $message)
    {
        $this->authorize('update', $message);

        $validated = $request->validate([
            'is_read' => ['required', 'boolean'],
        ]);

        $message->update($validated);

        return new MessageResource($message->load(['sender', 'receiver', 'tool']));
    }

    public function destroy(Message $message)
    {
        $this->authorize('delete', $message);

        $message->delete();

        return response()->json(['message' => 'Az üzenet sikeresen törölve lett.'], 200);
    }
}
