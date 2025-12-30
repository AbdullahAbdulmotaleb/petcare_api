<?php

namespace App\Http\Controllers\API\V1;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\StoreMessageRequest;
use App\Http\Resources\API\V1\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ImageService;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $messages = $conversation->messages()
            ->with('sender')
            // Order by desc to get latest messages first (page 1 = latest)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return MessageResource::collection($messages);
    }

    public function store(StoreMessageRequest $request, Conversation $conversation)
    {
        $imageService = app(ImageService::class);

        $user = $request->user();

        $data = [
            'sender_id' => $user->id,
            'body' => $request->validated('body'),
        ];

        // Handle optional image upload
        if ($request->hasFile('image')) {
            $path = $imageService->uploadImage($request->file('image'), 'messages');
            // Store the raw path in the DB; clients get a full URL via MessageResource
            $data['imageUrl'] = $path;
        }

        // Ensure that at least body or image is present
        if (empty($data['body']) && empty($data['imageUrl'] ?? null)) {
            return response()->json([
                'message' => 'Message must contain text or an image.',
            ], 422);
        }

        $message = $conversation->messages()->create($data);

        // touch conversation updated_at so list is sorted by latest message
        $conversation->touch();

        MessageSent::dispatch($message->load('sender'));

        return (new MessageResource($message))->response()->setStatusCode(201);
    }

    public function markRead(Request $request, Message $message)
    {
        $this->authorize('markRead', $message);

        if (!$message->read_at) {
            $message->read_at = now();
            $message->save();
        }

        return new MessageResource($message->load('sender'));
    }
}