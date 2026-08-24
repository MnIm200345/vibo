<?php

namespace App\Http\Controllers;

use App\Models\ContactRequest;
use App\Models\PrivateConversation;
use App\Models\PrivateMessage;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Http\Request;

class SocialController extends Controller
{
    public function follow(Request $request, $userId)
    {
        $target = User::findOrFail($userId);
        $user = $request->user();

        if ($target->id === $user->id) {
            return response()->json(['message' => 'Du kannst dir nicht selbst folgen.'], 422);
        }

        if ($user->isBlockedWith($target->id)) {
            return response()->json(['message' => 'Aktion nicht möglich.'], 403);
        }

        UserFollow::firstOrCreate([
            'follower_id' => $user->id,
            'following_id' => $target->id,
        ]);

        return response()->json(['message' => 'Du folgst dieser Person.', 'following' => true]);
    }

    public function unfollow(Request $request, $userId)
    {
        UserFollow::where('follower_id', $request->user()->id)
            ->where('following_id', $userId)
            ->delete();

        return response()->json(['message' => 'Du folgst dieser Person nicht mehr.', 'following' => false]);
    }

    public function requestContact(Request $request, $userId)
    {
        $target = User::findOrFail($userId);
        $user = $request->user();

        if ($target->id === $user->id) {
            return response()->json(['message' => 'Du kannst dir selbst keine Kontaktanfrage senden.'], 422);
        }

        if ($user->isBlockedWith($target->id)) {
            return response()->json(['message' => 'Aktion nicht möglich.'], 403);
        }

        $activeContact = $this->acceptedContact($user->id, $target->id);
        $conversation = $this->findConversation($user->id, $target->id);
        if ($activeContact) {
            return response()->json([
                'message' => 'Ihr könnt bereits schreiben.',
                'contact_status' => 'accepted',
                'conversation_id' => $conversation?->id,
            ]);
        }

        $existingPending = $this->pendingContact($user->id, $target->id);
        if ($existingPending) {
            return response()->json([
                'message' => $existingPending->requester_id === $user->id
                    ? 'Kontaktanfrage wurde bereits gesendet.'
                    : 'Diese Person hat dir bereits eine Kontaktanfrage gesendet.',
                'contact_status' => 'pending',
                'contact_direction' => $existingPending->requester_id === $user->id ? 'outgoing' : 'incoming',
                'contact_request_id' => $existingPending->id,
                'conversation_id' => $conversation?->id,
            ]);
        }

        $contact = ContactRequest::updateOrCreate(
            ['requester_id' => $user->id, 'recipient_id' => $target->id],
            ['status' => 'pending', 'responded_at' => null]
        );

        return response()->json([
            'message' => 'Kontaktanfrage gesendet.',
            'contact_status' => $contact->status,
            'contact_direction' => 'outgoing',
            'contact_request_id' => $contact->id,
            'conversation_id' => $conversation?->id,
        ]);
    }

    public function removeContact(Request $request, $userId)
    {
        $user = $request->user();
        $targetId = (int)$userId;
        User::findOrFail($targetId);

        // Remove contact status but keep any existing private conversation/history.
        ContactRequest::where(function ($q) use ($user, $targetId) {
            $q->where('requester_id', $user->id)->where('recipient_id', $targetId);
        })->orWhere(function ($q) use ($user, $targetId) {
            $q->where('requester_id', $targetId)->where('recipient_id', $user->id);
        })->delete();

        // Delete Follows (both ways)
        UserFollow::where(function ($q) use ($user, $targetId) {
            $q->where('follower_id', $user->id)->where('following_id', $targetId);
        })->orWhere(function ($q) use ($user, $targetId) {
            $q->where('follower_id', $targetId)->where('following_id', $user->id);
        })->delete();

        return response()->json(['message' => 'Verbindung erfolgreich entfernt.']);
    }

    public function block(Request $request, $userId)
    {
        $user = $request->user();
        $targetId = (int)$userId;
        User::findOrFail($targetId);

        if ($user->id === $targetId) {
            return response()->json(['message' => 'Du kannst dich nicht selbst blockieren.'], 422);
        }

        // Create block
        \App\Models\UserBlock::firstOrCreate([
            'blocker_id' => $user->id,
            'blocked_id' => $targetId,
        ]);

        // Unfollow both ways
        UserFollow::where(function ($q) use ($user, $targetId) {
            $q->where('follower_id', $user->id)->where('following_id', $targetId);
        })->orWhere(function ($q) use ($user, $targetId) {
            $q->where('follower_id', $targetId)->where('following_id', $user->id);
        })->delete();

        // Remove ContactRequest
        ContactRequest::where(function ($q) use ($user, $targetId) {
            $q->where('requester_id', $user->id)->where('recipient_id', $targetId);
        })->orWhere(function ($q) use ($user, $targetId) {
            $q->where('requester_id', $targetId)->where('recipient_id', $user->id);
        })->delete();

        return response()->json(['message' => 'Nutzer blockiert.']);
    }

    public function unblock(Request $request, $userId)
    {
        $user = $request->user();
        $targetId = (int)$userId;

        \App\Models\UserBlock::where('blocker_id', $user->id)
            ->where('blocked_id', $targetId)
            ->delete();

        return response()->json(['message' => 'Blockierung aufgehoben.']);
    }

    public function contactRequests(Request $request)
    {
        $requests = ContactRequest::where('recipient_id', $request->user()->id)
            ->where('status', 'pending')
            ->with('requester.profile')
            ->latest()
            ->get();

        return response()->json([
            'requests' => $requests->map(fn ($contact) => [
                'id' => $contact->id,
                'requester_id' => $contact->requester_id,
                'name' => $contact->requester->name,
                'bio' => optional($contact->requester->profile)->bio,
                'avatar_url' => optional($contact->requester->profile)->avatar_url,
                'initials' => $this->getInitials($contact->requester->name),
                'created_at' => $contact->created_at,
            ]),
        ]);
    }

    public function acceptContact(Request $request, $id)
    {
        $contact = ContactRequest::findOrFail($id);
        if ($contact->recipient_id !== $request->user()->id) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        if ($request->user()->isBlockedWith($contact->requester_id)) {
            return response()->json(['message' => 'Aktion nicht möglich.'], 403);
        }

        $contact->update(['status' => 'accepted', 'responded_at' => now()]);
        $conversation = $this->ensureConversation($contact->requester_id, $contact->recipient_id);

        PrivateMessage::create([
            'private_conversation_id' => $conversation->id,
            'user_id' => null,
            'body' => 'Kontaktanfrage akzeptiert. Ihr könnt privat schreiben.',
            'type' => 'system',
        ]);

        return response()->json([
            'message' => 'Kontaktanfrage akzeptiert.',
            'conversation_id' => $conversation->id,
        ]);
    }

    public function rejectContact(Request $request, $id)
    {
        $contact = ContactRequest::findOrFail($id);
        if ($contact->recipient_id !== $request->user()->id) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        $contact->update(['status' => 'rejected', 'responded_at' => now()]);

        return response()->json(['message' => 'Kontaktanfrage abgelehnt.']);
    }

    private function orderedPair(int $a, int $b): array
    {
        return $a < $b ? [$a, $b] : [$b, $a];
    }

    private function findConversation(int $a, int $b): ?PrivateConversation
    {
        [$one, $two] = $this->orderedPair($a, $b);
        return PrivateConversation::where('user_one_id', $one)->where('user_two_id', $two)->first();
    }

    private function acceptedContact(int $a, int $b): ?ContactRequest
    {
        return $this->contactBetween($a, $b)
            ->where('status', 'accepted')
            ->latest('responded_at')
            ->latest()
            ->first();
    }

    private function pendingContact(int $a, int $b): ?ContactRequest
    {
        return $this->contactBetween($a, $b)
            ->where('status', 'pending')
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

    private function ensureConversation(int $a, int $b): PrivateConversation
    {
        [$one, $two] = $this->orderedPair($a, $b);
        return PrivateConversation::firstOrCreate(['user_one_id' => $one, 'user_two_id' => $two]);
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
