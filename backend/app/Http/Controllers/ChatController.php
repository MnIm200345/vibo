<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\ContactRequest;
use App\Models\Message;
use App\Models\PrivateConversation;
use App\Models\PrivateMessage;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    /**
     * Get messages for an event chat
     */
    public function index(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);
        $user = $request->user();

        // Only participants can see messages
        if (!$event->participants()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Du bist kein Teilnehmer dieses Events.'], 403);
        }

        $messages = $event->messages()
            ->with('user.profile')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'messages' => $messages->map(function ($msg) use ($user) {
                return [
                    'id' => $msg->id,
                    'type' => $msg->type === 'system' ? 'sys' : ($msg->user_id === $user->id ? 'me' : 'other'),
                    'text' => $msg->body,
                    'name' => $msg->user ? $msg->user->name : null,
                    'av' => $msg->user ? $this->getInitials($msg->user->name) : null,
                    'avatar_url' => $msg->user ? $msg->user->profile?->avatar_url : null,
                    'user_id' => $msg->user_id,
                    'created_at' => $msg->created_at,
                ];
            }),
        ]);
    }

    /**
     * Send a message in an event chat
     */
    public function store(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);
        $user = $request->user();

        if (!$event->participants()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Du bist kein Teilnehmer dieses Events.'], 403);
        }

        $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $msg = Message::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'body' => $request->body,
            'type' => 'text',
        ]);

        return response()->json([
            'message' => [
                'id' => $msg->id,
                'type' => 'me',
                'text' => $msg->body,
                'name' => $user->name,
                'av' => $this->getInitials($user->name),
                'user_id' => $user->id,
                'created_at' => $msg->created_at,
            ],
        ], 201);
    }

    /**
     * Get all chats (events user participates in, with last message)
     */
    public function myChats(Request $request)
    {
        $user = $request->user();

        $events = $user->participations()
            ->with(['category', 'messages' => function ($q) {
                $q->latest()->limit(1);
            }])
            ->withCount('participants')
            ->get();

        $groupChats = $events->map(function ($event) {
                $lastMsg = $event->messages->first();
                return [
                    'id' => 'event-' . $event->id,
                    'resource_id' => $event->id,
                    'kind' => 'group',
                    'name' => $event->title,
                    'title' => ($event->category ? $event->category->name : '') . ' – ' . $event->title,
                    'iconName' => $event->category ? $event->category->icon_name : 'calendar',
                    'bg' => $event->category ? $event->category->color_bg : '#eaf3e6',
                    'sub' => $event->participants_count . ' Mitglieder',
                    'last' => $lastMsg ? ($lastMsg->type === 'system' ? $lastMsg->body : ($lastMsg->user ? $lastMsg->user->name . ': ' : '') . $lastMsg->body) : 'Noch keine Nachrichten',
                    'time' => $lastMsg ? $lastMsg->created_at->diffForHumans(short: true) : '',
                    'badge' => 0,
                    'unread' => false,
                ];
            });

        $privateConversations = PrivateConversation::where('user_one_id', $user->id)
            ->orWhere('user_two_id', $user->id)
            ->with(['userOne.profile', 'userTwo.profile', 'messages' => function ($q) {
                $q->latest()->limit(1);
            }])
            ->get();

        $privateChats = $privateConversations->map(function ($conversation) use ($user) {
            $other = $conversation->user_one_id === $user->id ? $conversation->userTwo : $conversation->userOne;
            $lastMsg = $conversation->messages->first();
            $state = $this->privateConversationState($conversation, $user);

            return [
                'id' => 'private-' . $conversation->id,
                'resource_id' => $conversation->id,
                'kind' => 'private',
                'other_user_id' => $other->id,
                'name' => $other->name,
                'avatar_url' => $other->profile?->avatar_url,
                'initials' => $this->getInitials($other->name),
                'title' => 'Privat – ' . $other->name,
                'iconName' => 'user',
                'bg' => '#f6ead6',
                'sub' => $this->privateConversationSubtitle($state),
                'last' => $lastMsg ? ($lastMsg->type === 'system' ? $lastMsg->body : ($lastMsg->user_id === $user->id ? 'Du: ' : $other->name . ': ') . $lastMsg->body) : 'Noch keine Nachrichten',
                'time' => $lastMsg ? $lastMsg->created_at->diffForHumans(short: true) : '',
                'badge' => 0,
                'unread' => false,
                'contact_status' => $state['contact_status'],
                'contact_direction' => $state['contact_direction'],
                'contact_request_id' => $state['contact_request_id'],
                'can_message' => $state['can_message'],
                'is_blocked' => $state['is_blocked'],
                'is_disconnected' => $state['is_disconnected'],
            ];
        })->values();

        return response()->json([
            'group_chats' => $groupChats->values(),
            'private_chats' => $privateChats,
            'chats' => $groupChats->concat($privateChats)->values(),
        ]);
    }

    public function privateIndex(Request $request, $conversationId)
    {
        $conversation = PrivateConversation::with(['userOne', 'userTwo'])->findOrFail($conversationId);
        $user = $request->user();

        if (!$this->isConversationMember($conversation, $user->id)) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        $state = $this->privateConversationState($conversation, $user);

        $messages = $conversation->messages()
            ->with('user.profile')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'messages' => $messages->map(fn ($msg) => [
                'id' => $msg->id,
                'type' => $msg->type === 'system' ? 'sys' : ($msg->user_id === $user->id ? 'me' : 'other'),
                'text' => $msg->body,
                'name' => $msg->user ? $msg->user->name : null,
                'av' => $msg->user ? $this->getInitials($msg->user->name) : null,
                'avatar_url' => $msg->user ? $msg->user->profile?->avatar_url : null,
                'user_id' => $msg->user_id,
                'created_at' => $msg->created_at,
            ]),
            'meta' => [
                'other_user_id' => $state['other_user_id'],
                'contact_status' => $state['contact_status'],
                'contact_direction' => $state['contact_direction'],
                'contact_request_id' => $state['contact_request_id'],
                'can_message' => $state['can_message'],
                'is_blocked' => $state['is_blocked'],
                'is_disconnected' => $state['is_disconnected'],
                'sub' => $this->privateConversationSubtitle($state),
            ],
        ]);
    }

    public function privateStore(Request $request, $conversationId)
    {
        $conversation = PrivateConversation::findOrFail($conversationId);
        $user = $request->user();

        if (!$this->isConversationMember($conversation, $user->id)) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        $state = $this->privateConversationState($conversation, $user);
        if ($state['is_blocked']) {
            return response()->json(['message' => 'Dieser Chat ist blockiert.'], 403);
        }

        if (!$state['can_message']) {
            return response()->json([
                'message' => 'Ihr seid nicht mehr verbunden. Sende erneut eine Kontaktanfrage, um wieder schreiben zu können.',
            ], 403);
        }

        $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $msg = PrivateMessage::create([
            'private_conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'body' => $request->body,
            'type' => 'text',
        ]);

        return response()->json([
            'message' => [
                'id' => $msg->id,
                'type' => 'me',
                'text' => $msg->body,
                'name' => $user->name,
                'av' => $this->getInitials($user->name),
                'user_id' => $user->id,
                'created_at' => $msg->created_at,
            ],
        ], 201);
    }

    private function isConversationMember(PrivateConversation $conversation, int $userId): bool
    {
        return $conversation->user_one_id === $userId || $conversation->user_two_id === $userId;
    }

    private function privateConversationState(PrivateConversation $conversation, $user): array
    {
        $otherId = $conversation->user_one_id === $user->id ? $conversation->user_two_id : $conversation->user_one_id;
        $activeContact = $this->acceptedContact($user->id, $otherId);
        $latestContact = $activeContact ?: $this->latestContact($user->id, $otherId);
        $isBlocked = $user->isBlockedWith($otherId);

        return [
            'other_user_id' => $otherId,
            'contact_status' => $activeContact ? 'accepted' : ($latestContact?->status),
            'contact_direction' => $latestContact
                ? ($latestContact->requester_id === $user->id ? 'outgoing' : 'incoming')
                : null,
            'contact_request_id' => $latestContact?->id,
            'can_message' => (bool) $activeContact && !$isBlocked,
            'is_blocked' => $isBlocked,
            'is_disconnected' => !$activeContact && !$isBlocked,
        ];
    }

    private function privateConversationSubtitle(array $state): string
    {
        if ($state['is_blocked']) {
            return 'Blockiert';
        }

        if ($state['can_message']) {
            return 'Private Unterhaltung';
        }

        if ($state['contact_status'] === 'pending') {
            return 'Kontaktanfrage ausstehend';
        }

        return 'Aktuell nicht verbunden';
    }

    private function acceptedContact(int $a, int $b): ?ContactRequest
    {
        return $this->contactBetween($a, $b)
            ->where('status', 'accepted')
            ->latest('responded_at')
            ->latest()
            ->first();
    }

    private function latestContact(int $a, int $b): ?ContactRequest
    {
        return $this->contactBetween($a, $b)
            ->latest()
            ->first();
    }

    private function contactBetween(int $a, int $b)
    {
        return ContactRequest::where(function ($query) use ($a, $b) {
            $query->where(function ($q) use ($a, $b) {
                $q->where('requester_id', $a)->where('recipient_id', $b);
            })->orWhere(function ($q) use ($a, $b) {
                $q->where('requester_id', $b)->where('recipient_id', $a);
            });
        });
    }

    private function getInitials(string $name): string
    {
        $parts = explode(' ', $name);
        $initials = '';
        foreach ($parts as $part) {
            if ($part) $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return mb_substr($initials, 0, 2);
    }
}
