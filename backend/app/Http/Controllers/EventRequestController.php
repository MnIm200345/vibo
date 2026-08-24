<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRequest;
use App\Models\Message;
use Illuminate\Http\Request;

class EventRequestController extends Controller
{
    /**
     * Request to join a private event
     */
    public function store(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);
        $user = $request->user();

        if ($event->creator_id === $user->id) {
            return response()->json(['message' => 'Du bist Ersteller dieses Events.'], 422);
        }

        if ($user->isBlockedWith($event->creator_id)) {
            return response()->json(['message' => 'Aktion nicht möglich.'], 403);
        }

        if ($event->visibility !== 'private') {
            return response()->json(['message' => 'Dieses Event ist öffentlich. Tritt direkt bei.'], 422);
        }

        if ($event->participants()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Du bist bereits Teilnehmer.'], 422);
        }

        if ($event->isFull()) {
            return response()->json(['message' => 'Dieses Event ist voll.'], 422);
        }

        $existing = EventRequest::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing?->status === 'pending') {
            return response()->json(['message' => 'Du hast bereits eine Anfrage gesendet.'], 422);
        }

        $eventRequest = EventRequest::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $user->id],
            ['status' => 'pending']
        );

        return response()->json([
            'message' => 'Anfrage gesendet.',
            'request' => [
                'id' => $eventRequest->id,
                'status' => 'pending',
            ],
        ], 201);
    }

    /**
     * List requests for an event (only creator can see)
     */
    public function index(Request $request, $eventId)
    {
        $event = Event::findOrFail($eventId);

        if ($event->creator_id !== $request->user()->id) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        $requests = $event->requests()->with('user.profile')->where('status', 'pending')->get();

        return response()->json([
            'requests' => $requests->map(function ($r) {
                return [
                    'id' => $r->id,
                    'user' => [
                        'id' => $r->user->id,
                        'name' => $r->user->name,
                        'avatar_url' => $r->user->profile?->avatar_url,
                        'initials' => $this->getInitials($r->user->name),
                    ],
                    'status' => $r->status,
                    'created_at' => $r->created_at,
                ];
            }),
        ]);
    }

    /**
     * Accept a request
     */
    public function accept(Request $request, $requestId)
    {
        $eventRequest = EventRequest::findOrFail($requestId);
        $event = $eventRequest->event;

        if ($event->creator_id !== $request->user()->id) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        if ($eventRequest->status !== 'pending') {
            return response()->json(['message' => 'Diese Anfrage wurde bereits bearbeitet.'], 422);
        }

        if ($event->participants()->where('user_id', $eventRequest->user_id)->exists()) {
            $eventRequest->update(['status' => 'accepted']);
            return response()->json(['message' => 'Nutzer ist bereits Teilnehmer.']);
        }

        if ($event->isFull()) {
            return response()->json(['message' => 'Event ist voll.'], 422);
        }

        $eventRequest->update(['status' => 'accepted']);
        $event->participants()->syncWithoutDetaching([$eventRequest->user_id]);

        Message::create([
            'event_id' => $event->id,
            'user_id' => null,
            'body' => $eventRequest->user->name . ' ist beigetreten.',
            'type' => 'system',
        ]);

        return response()->json(['message' => 'Anfrage akzeptiert.']);
    }

    /**
     * Reject a request
     */
    public function reject(Request $request, $requestId)
    {
        $eventRequest = EventRequest::findOrFail($requestId);
        $event = $eventRequest->event;

        if ($event->creator_id !== $request->user()->id) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        if ($eventRequest->status !== 'pending') {
            return response()->json(['message' => 'Diese Anfrage wurde bereits bearbeitet.'], 422);
        }

        $eventRequest->update(['status' => 'rejected']);

        return response()->json(['message' => 'Anfrage abgelehnt.']);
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
