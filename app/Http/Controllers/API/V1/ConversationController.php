<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\CreateDirectConversationRequest;
use App\Http\Resources\API\V1\ConversationResource;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $this->authorize('viewAny', Conversation::class);

        $conversations = Conversation::with(['participants', 'lastMessage.sender'])
            ->whereHas('participants', fn($q) => $q->where('user_id', $user->id))
            ->has('messages')
            ->latest('updated_at')
            ->get();

        return ConversationResource::collection($conversations);
    }

    public function store(CreateDirectConversationRequest $request)
    {
        $authId = $request->user()->id;
        $otherId = (int) $request->validated('user_id');

        $otherUser = User::findOrFail($otherId);

        $pairKey = implode(':', [min($authId, $otherUser->id), max($authId, $otherUser->id)]);

        // First, try to find an existing direct conversation by pair_key
        $conversation = Conversation::where('type', 'direct')
            ->where('pair_key', $pairKey)
            ->first();

        if (!$conversation) {
            DB::beginTransaction();

            try {
                $conversation = Conversation::create([
                    'type' => 'direct',
                    'pair_key' => $pairKey,
                ]);
                $conversation->participants()->attach([$authId, $otherUser->id]);
                DB::commit();

            } catch (QueryException $e) {
                DB::rollBack();
                // If we got here because another request created it at the same time,
                // fetch that conversation by pair_key
                $conversation = Conversation::where('type', 'direct')
                    ->where('pair_key', $pairKey)
                    ->firstOrFail();
            }
        }

        return (new ConversationResource($conversation->load(['participants', 'lastMessage.sender'])))
            ->response()
            ->setStatusCode(201);
    }

    public function markAsRead(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $conversation->messages()
            ->where('sender_id', '!=', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Conversation marked as read']);
    }
}