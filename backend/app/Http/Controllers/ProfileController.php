<?php

namespace App\Http\Controllers;

use App\Models\ContactRequest;
use App\Models\PrivateConversation;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $user->load('profile');

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at,
                'profile' => $user->profile ? [
                    'bio' => $user->profile->bio,
                    'avatar_url' => $user->profile->avatar_url,
                    'interests' => $user->profile->interests ?? [],
                ] : null,
                'stats' => [
                    'events_joined' => $user->participations()->count(),
                    'events_created' => $user->createdEvents()->count(),
                    'chats' => $user->participations()->count(),
                ],
            ],
        ]);
    }

    public function publicProfile(Request $request, $id)
    {
        $profileUser = User::with('profile')->findOrFail($id);
        $viewer = $this->optionalUser($request);
        $contact = null;

        if ($viewer && $viewer->id !== $profileUser->id) {
            $contact = $this->contactState($viewer->id, $profileUser->id);
        }

        return response()->json([
            'user' => [
                'id' => $profileUser->id,
                'name' => $profileUser->name,
                'initials' => $this->getInitials($profileUser->name),
                'profile' => [
                    'bio' => $profileUser->profile?->bio,
                    'avatar_url' => $profileUser->profile?->avatar_url,
                    'interests' => $profileUser->profile?->interests ?? [],
                ],
                'stats' => [
                    'events_created' => $profileUser->createdEvents()->count(),
                    'events_joined' => $profileUser->participations()->count(),
                ],
                'contact_status' => $contact['contact_status'] ?? null,
                'contact_direction' => $contact['contact_direction'] ?? null,
                'contact_request_id' => $contact['contact_request_id'] ?? null,
                'conversation_id' => $contact['conversation_id'] ?? null,
                'is_following' => $contact['is_following'] ?? false,
                'is_blocked' => $contact['is_blocked'] ?? false,
                'can_message' => $contact['can_message'] ?? false,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'bio' => 'nullable|string|max:1000',
            'interests' => 'nullable|array',
            'interests.*' => 'string',
        ]);

        $user = $request->user();

        if ($request->has('name')) {
            $user->update(['name' => $request->name]);
        }

        $profile = $user->profile;
        if (!$profile) {
            $profile = $user->profile()->create([
                'bio' => $request->bio,
                'interests' => $request->interests ?? [],
            ]);
        } else {
            if ($request->has('bio')) $profile->bio = $request->bio;
            if ($request->has('interests')) $profile->interests = $request->interests;
            $profile->save();
        }

        $user->load('profile');

        return response()->json([
            'message' => 'Profil aktualisiert.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'profile' => [
                    'bio' => $profile->bio,
                    'avatar_url' => $profile->avatar_url,
                    'interests' => $profile->interests ?? [],
                ],
            ],
        ]);
    }

    public function matching(Request $request)
    {
        $currentUser = $request->user();
        $currentUser->load('profile');
        $myInterests = $currentUser->profile?->interests ?? [];

        $query = \App\Models\User::where('id', '!=', $currentUser->id)->with('profile');

        if ($request->search) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhereHas('profile', function ($pq) use ($s) {
                      $pq->where('bio', 'like', "%{$s}%")
                         ->orWhere('interests', 'like', "%{$s}%");
                  });
            });
        }

        $otherUsers = $query->get();

        $followingIds = UserFollow::where('follower_id', $currentUser->id)->pluck('following_id')->all();

        $matches = $otherUsers->map(function ($user) use ($myInterests, $currentUser, $followingIds) {
            $userInterests = $user->profile?->interests ?? [];

            $intersect = count(array_intersect($myInterests, $userInterests));
            $union = count(array_unique(array_merge($myInterests, $userInterests)));

            $score = $union > 0 ? (int) round(($intersect / $union) * 100) : 0;

            $colors = [
                ['bg' => '#eaf3e6', 'tc' => '#5c8a4e'],
                ['bg' => '#fdf6e3', 'tc' => '#c8922a'],
                ['bg' => '#eeeeff', 'tc' => '#4a7fd4'],
                ['bg' => '#f3e8ff', 'tc' => '#8a4ad4'],
                ['bg' => '#ffe8e8', 'tc' => '#d44a4a'],
            ];
            $color = $colors[$user->id % count($colors)];

            $parts = explode(' ', $user->name);
            $initials = '';
            foreach ($parts as $part) {
                if ($part) $initials .= mb_strtoupper(mb_substr($part, 0, 1));
            }
            $initials = mb_substr($initials, 0, 2);

            $contact = $this->contactState($currentUser->id, $user->id);

            return [
                'id' => $user->id,
                'name' => $user->name,
                'init' => $initials,
                'bio' => $user->profile?->bio,
                'avatar_url' => $user->profile?->avatar_url,
                'interests' => $userInterests,
                'shared_interests' => $intersect,
                'score' => $score,
                'bg' => $color['bg'],
                'tc' => $color['tc'],
                'city' => null,
                'dist' => null,
                'is_following' => in_array($user->id, $followingIds, true),
                'is_blocked' => $currentUser->hasBlocked($user->id),
                'contact_status' => $contact['contact_status'],
                'contact_direction' => $contact['contact_direction'],
                'contact_request_id' => $contact['contact_request_id'],
                'conversation_id' => $contact['conversation_id'],
                'can_message' => $contact['can_message'],
            ];
        });

        $matches = $matches->sortByDesc('score')->values();

        return response()->json([
            'people' => $matches
        ]);
    }

    public function destroy(Request $request)
    {
        $user = $request->user();

        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            \App\Models\VerificationCode::where('email', $user->email)->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Konto erfolgreich gelöscht.'
        ]);
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();
        $profile = $user->profile;
        if (!$profile) {
            $profile = $user->profile()->create(['interests' => []]);
        }

        // Delete old avatar if it exists
        if ($profile->avatar_url) {
            $oldPath = public_path($profile->avatar_url);
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
        }

        $file = $request->file('avatar');
        $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        
        // Ensure directory exists
        $uploadPath = public_path('uploads');
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $file->move($uploadPath, $filename);
        
        $profile->avatar_url = '/uploads/' . $filename;
        $profile->save();

        return response()->json([
            'message' => 'Profilbild erfolgreich hochgeladen.',
            'avatar_url' => $profile->avatar_url,
        ]);
    }

    public function deleteAvatar(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile;
        if ($profile && $profile->avatar_url) {
            $oldPath = public_path($profile->avatar_url);
            if (file_exists($oldPath)) {
                @unlink($oldPath);
            }
            $profile->avatar_url = null;
            $profile->save();
        }

        return response()->json([
            'message' => 'Profilbild erfolgreich entfernt.',
        ]);
    }

    private function findConversation(int $a, int $b): ?PrivateConversation
    {
        [$one, $two] = $a < $b ? [$a, $b] : [$b, $a];

        return PrivateConversation::where('user_one_id', $one)->where('user_two_id', $two)->first();
    }

    private function optionalUser(Request $request): ?User
    {
        $user = $request->user();
        if ($user) {
            return $user;
        }

        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($token);
        $tokenUser = $accessToken?->tokenable;

        return $tokenUser instanceof User ? $tokenUser : null;
    }

    private function contactState(int $viewerId, int $targetId): array
    {
        $activeContact = $this->acceptedContact($viewerId, $targetId);
        $latestContact = $activeContact ?: $this->latestContact($viewerId, $targetId);
        $conversation = $this->findConversation($viewerId, $targetId);
        $viewer = User::find($viewerId);
        $isBlocked = $viewer ? $viewer->isBlockedWith($targetId) : false;

        return [
            'contact_status' => $activeContact ? 'accepted' : ($latestContact?->status),
            'contact_direction' => $latestContact
                ? ($latestContact->requester_id === $viewerId ? 'outgoing' : 'incoming')
                : null,
            'contact_request_id' => $latestContact?->id,
            'conversation_id' => $conversation?->id,
            'is_following' => UserFollow::where('follower_id', $viewerId)->where('following_id', $targetId)->exists(),
            'is_blocked' => $viewer ? $viewer->hasBlocked($targetId) : false,
            'can_message' => (bool) $activeContact && !$isBlocked,
        ];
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
