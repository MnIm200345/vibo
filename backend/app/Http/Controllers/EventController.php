<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRequest;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class EventController extends Controller
{
    /**
     * List events with filters
     */
    public function index(Request $request)
    {
        $query = Event::with(['creator.profile', 'category', 'participants', 'participants.profile']);

        // Search
        if ($request->search) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhere('city', 'like', "%{$s}%")
                  ->orWhere('street', 'like', "%{$s}%");
            });
        }

        // Category filter
        if ($request->category) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('name', $request->category);
            });
        }

        $area = $request->query('area') === 'city' ? 'city' : 'radius';
        $city = trim((string) $request->query('city', ''));

        // City filter
        if ($city !== '') {
            $query->where(function ($q) use ($city, $area) {
                if ($area === 'city') {
                    $q->where('city', 'like', $city)
                      ->orWhere('city', 'like', "{$city}%");
                } else {
                    $q->where('city', 'like', "%{$city}%");
                }
            });
        }

        // Visibility filter
        if ($request->visibility) {
            $query->where('visibility', $request->visibility);
        }

        // Date filter
        if ($request->date === 'today') {
            $query->whereDate('date', today());
        } elseif ($request->date === 'week') {
            $query->whereBetween('date', [today(), today()->addWeek()]);
        } elseif ($request->date) {
            $query->whereDate('date', $request->date);
        }

        $userId = $this->optionalUserId($request);
        $lat = $request->filled('lat') ? (float) $request->query('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : null;
        $radius = $this->normalizeRadius($request->query('radius'));
        $hasCoords = !is_null($lat) && !is_null($lng);
        $filterByRadius = $area !== 'city' && $hasCoords;

        if ($filterByRadius) {
            $this->applyBoundingBox($query, $lat, $lng, $radius);
        }

        $events = $query->orderBy('date')->orderBy('time')->get();

        // Process distance and filter in PHP to avoid SQLite acos issues
        if ($hasCoords) {
            $events = $events->map(function ($event) use ($lat, $lng) {
                $event->distance = $this->calculateDistance($lat, $lng, $event->latitude, $event->longitude);
                return $event;
            });

            if ($filterByRadius) {
                $events = $events->filter(function ($event) use ($radius) {
                    return !is_null($event->distance) && $event->distance <= $radius;
                })->sortBy('distance')->values();
            }
        } else {
            $events = $events->map(function ($event) {
                $event->distance = null;
                return $event;
            });
        }

        return response()->json([
            'events' => $events->map(function ($event) use ($userId) {
                return $this->formatEvent($event, $userId);
            }),
        ]);
    }

    /**
     * Show single event
     */
    public function show(Request $request, $id)
    {
        $event = Event::with(['creator.profile', 'category', 'participants', 'participants.profile'])->findOrFail($id);
        $userId = $this->optionalUserId($request);

        return response()->json([
            'event' => $this->formatEvent($event, $userId),
        ]);
    }

    /**
     * Create event
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string|max:2000',
            'category_id'      => 'required|exists:categories,id',
            'date'             => 'required|date|after_or_equal:today',
            'time'             => 'required|string',
            'street'           => 'required|string|max:255',
            'house_number'     => 'required|string|max:20',
            'postal_code'      => 'required|string|max:10',
            'city'             => 'required|string|max:255',
            'address_note'     => 'nullable|string|max:255',
            'max_participants'  => 'nullable|integer|min:2|max:1000',
            'visibility'       => 'in:public,private',
            'latitude'         => 'nullable|numeric',
            'longitude'        => 'nullable|numeric',
        ]);

        $user = $request->user();
        $createdCount = Event::where('creator_id', $user->id)->count();
        if ($createdCount >= 3) {
            throw ValidationException::withMessages([
                'limit' => ['Du hast das Limit von 3 erstellten Events erreicht. Bitte lösche eines deiner Events, um ein neues zu erstellen.'],
            ]);
        }

        $data = $request->only([
            'title', 'description', 'category_id', 'date', 'time',
            'street', 'house_number', 'postal_code', 'city', 'address_note',
            'max_participants', 'visibility'
        ]);
        $data['creator_id'] = $request->user()->id;
        $data['visibility'] = $data['visibility'] ?? 'public';

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $data['latitude']  = (float) $request->latitude;
            $data['longitude'] = (float) $request->longitude;
        } else {
            $fullAddr = "{$data['street']} {$data['house_number']}, {$data['postal_code']} {$data['city']}";
            $coords = $this->geocodeAddress($fullAddr, $data['city']);
            $data['latitude']  = $coords['lat'];
            $data['longitude'] = $coords['lng'];
        }

        $event = Event::create($data);

        // Creator auto-joins
        $event->participants()->attach($request->user()->id);

        // System message
        Message::create([
            'event_id' => $event->id,
            'user_id' => null,
            'body' => $request->user()->name . ' hat das Event erstellt.',
            'type' => 'system',
        ]);

        $event->load(['creator.profile', 'category', 'participants.profile']);

        return response()->json([
            'message' => 'Event erfolgreich erstellt.',
            'event' => $this->formatEvent($event, $request->user()->id),
        ], 201);
    }

    /**
     * Update event (only creator)
     */
    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if ($event->creator_id !== $request->user()->id) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        $request->validate([
            'title'            => 'sometimes|string|max:255',
            'description'      => 'nullable|string|max:2000',
            'category_id'      => 'sometimes|required|exists:categories,id',
            'date'             => 'sometimes|date',
            'time'             => 'sometimes|string',
            'street'           => 'sometimes|string|max:255',
            'house_number'     => 'nullable|string|max:20',
            'postal_code'      => 'nullable|string|max:10',
            'city'             => 'nullable|string|max:255',
            'address_note'     => 'nullable|string|max:255',
            'max_participants'  => 'nullable|integer|min:2|max:1000',
            'visibility'       => 'in:public,private',
            'latitude'         => 'nullable|numeric',
            'longitude'        => 'nullable|numeric',
        ]);

        $data = $request->only([
            'title', 'description', 'category_id', 'date', 'time',
            'street', 'house_number', 'postal_code', 'city', 'address_note',
            'max_participants', 'visibility'
        ]);

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $data['latitude']  = (float) $request->latitude;
            $data['longitude'] = (float) $request->longitude;
        } elseif (isset($data['street']) || isset($data['house_number']) || isset($data['postal_code']) || isset($data['city'])) {
            $street = $data['street'] ?? $event->street;
            $hNum = $data['house_number'] ?? $event->house_number;
            $pCode = $data['postal_code'] ?? $event->postal_code;
            $city = $data['city'] ?? $event->city;

            $fullAddr = "{$street} {$hNum}, {$pCode} {$city}";
            $coords = $this->geocodeAddress($fullAddr, $city);
            $data['latitude'] = $coords['lat'];
            $data['longitude'] = $coords['lng'];
        }

        $event->update($data);
        $event->load(['creator.profile', 'category', 'participants.profile']);

        return response()->json([
            'message' => 'Event aktualisiert.',
            'event' => $this->formatEvent($event, $request->user()->id),
        ]);
    }

    /**
     * Delete event (only creator)
     */
    public function destroy(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if ($event->creator_id !== $request->user()->id) {
            return response()->json(['message' => 'Nicht berechtigt.'], 403);
        }

        $event->delete();

        return response()->json(['message' => 'Event gelöscht.']);
    }

    /**
     * Join a public event
     */
    public function join(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $user = $request->user();

        if ($event->participants()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Du bist bereits Teilnehmer.'], 422);
        }

        if ($user->isBlockedWith($event->creator_id)) {
            return response()->json(['message' => 'Aktion nicht möglich.'], 403);
        }

        if ($event->visibility === 'private') {
            return response()->json(['message' => 'Dieses Event ist privat. Bitte sende eine Anfrage.'], 422);
        }

        if ($event->isFull()) {
            return response()->json(['message' => 'Dieses Event ist voll.'], 422);
        }

        $event->participants()->attach($user->id);

        // System message
        Message::create([
            'event_id' => $event->id,
            'user_id' => null,
            'body' => $user->name . ' ist beigetreten.',
            'type' => 'system',
        ]);

        $event->load('participants');

        return response()->json([
            'message' => 'Erfolgreich beigetreten.',
            'participant_count' => $event->participants->count(),
        ]);
    }

    /**
     * Leave an event
     */
    public function leave(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $user = $request->user();

        if ($event->creator_id === $user->id) {
            return response()->json(['message' => 'Als Ersteller kannst du das Event nicht verlassen. Lösche es stattdessen.'], 422);
        }

        if (!$event->participants()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Du bist kein Teilnehmer.'], 422);
        }

        $event->participants()->detach($user->id);

        // System message
        Message::create([
            'event_id' => $event->id,
            'user_id' => null,
            'body' => $user->name . ' hat das Event verlassen.',
            'type' => 'system',
        ]);

        $event->load('participants');

        return response()->json([
            'message' => 'Event verlassen.',
            'participant_count' => $event->participants->count(),
        ]);
    }

    /**
     * Get event participants
     */
    public function participants($id)
    {
        $event = Event::findOrFail($id);

        return response()->json([
            'participants' => $event->participants->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'initials' => $this->getInitials($user->name),
                ];
            }),
        ]);
    }

    /**
     * Format event for API response
     */
    private function formatEvent(Event $event, ?int $userId): array
    {
        $participantCount = $event->participants->count();
        $isParticipant = $userId ? $event->participants->contains('id', $userId) : false;
        $isCreator = $userId ? $event->creator_id === $userId : false;

        // Check if user has a pending request for private events
        $requestStatus = null;
        if ($userId && $event->visibility === 'private' && !$isParticipant) {
            $req = EventRequest::where('event_id', $event->id)
                ->where('user_id', $userId)
                ->latest()
                ->first();
            $requestStatus = $req ? $req->status : null;
        }

        $maxP = $event->max_participants;
        $spotsLeft = $maxP ? $maxP - $participantCount : null;
        $isFull = $maxP ? $participantCount >= $maxP : false;

        $address = "{$event->street} {$event->house_number}, {$event->postal_code} {$event->city}";

        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'date' => $event->date ? $event->date->format('Y-m-d') : null,
            'time' => $event->time,
            'street' => $event->street,
            'house_number' => $event->house_number,
            'postal_code' => $event->postal_code,
            'city' => $event->city,
            'address_note' => $event->address_note,
            'address' => $address,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'max_participants' => $maxP,
            'visibility' => $event->visibility,
            'created_at' => $event->created_at,
            'distance' => isset($event->distance) ? round($event->distance, 2) : null,
            'category' => $event->category ? [
                'id' => $event->category->id,
                'name' => $event->category->name,
                'icon_name' => $event->category->icon_name,
                'color_bg' => $event->category->color_bg,
                'color_text' => $event->category->color_text,
            ] : null,
            'creator' => $event->creator ? [
                'id' => $event->creator->id,
                'name' => $event->creator->name,
                'initials' => $this->getInitials($event->creator->name),
                'avatar_url' => $event->creator->profile?->avatar_url,
                'bio' => $event->creator->profile?->bio,
            ] : null,
            'participant_count' => $participantCount,
            'spots_left' => $spotsLeft,
            'is_full' => $isFull,
            'is_participant' => $isParticipant,
            'is_creator' => $isCreator,
            'request_status' => $requestStatus,
            'participants_preview' => $event->participants->take(3)->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'initials' => $this->getInitials($u->name),
                    'avatar_url' => $u->profile ? $u->profile->avatar_url : null,
                ];
            }),
        ];
    }

    /**
     * Geocode address to lat/lng using Nominatim
     */
    private function geocodeAddress(string $address, ?string $city = null): array
    {
        try {
            $response = Http::withoutVerifying()->withHeaders([
                'User-Agent' => 'Vibo-App/1.0',
            ])->get('https://nominatim.openstreetmap.org/search', [
                'q' => $address,
                'format' => 'json',
                'limit' => 1,
            ]);

            if ($response->successful() && count($response->json()) > 0) {
                $result = $response->json()[0];
                return [
                    'lat' => (float) $result['lat'],
                    'lng' => (float) $result['lon'],
                ];
            }
        } catch (\Exception $e) {
            \Log::warning("Geocoding failed for address '$address': " . $e->getMessage());
        }

        // Fallback 1: Geocode only the city
        if ($city) {
            try {
                $response = Http::withoutVerifying()->withHeaders([
                    'User-Agent' => 'Vibo-App/1.0',
                ])->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $city,
                    'format' => 'json',
                    'limit' => 1,
                ]);

                if ($response->successful() && count($response->json()) > 0) {
                    $result = $response->json()[0];
                    return [
                        'lat' => (float) $result['lat'],
                        'lng' => (float) $result['lon'],
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning("Geocoding fallback failed for city '$city': " . $e->getMessage());
            }
        }

        // Fallback 2: Default to Bochum coordinates
        return [
            'lat' => 51.4818,
            'lng' => 7.2162,
        ];
    }

    private function calculateDistance($lat1, $lng1, $lat2, $lng2)
    {
        if (is_null($lat1) || is_null($lng1) || is_null($lat2) || is_null($lng2)) {
            return null;
        }
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng/2) * sin($dLng/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $earthRadius * $c;
    }

    private function normalizeRadius($radius): float
    {
        if (!is_numeric($radius)) {
            return 15.0;
        }

        return min(250.0, max(1.0, (float) $radius));
    }

    private function applyBoundingBox($query, float $lat, float $lng, float $radius): void
    {
        $latDelta = $radius / 111.32;
        $lngDenominator = 111.32 * max(abs(cos(deg2rad($lat))), 0.01);
        $lngDelta = $radius / $lngDenominator;

        $query->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('longitude', [$lng - $lngDelta, $lng + $lngDelta]);
    }

    private function optionalUserId(Request $request): ?int
    {
        $user = $request->user();
        if ($user) {
            return $user->id;
        }

        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($token);
        $tokenUser = $accessToken?->tokenable;

        return $tokenUser instanceof User ? $tokenUser->id : null;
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
