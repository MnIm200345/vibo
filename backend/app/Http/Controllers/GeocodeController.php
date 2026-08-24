<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodeController extends Controller
{
    private const FALLBACK_CITIES = [
        ['city' => 'Aachen', 'latitude' => 50.7753, 'longitude' => 6.0839],
        ['city' => 'Berlin', 'latitude' => 52.52, 'longitude' => 13.405],
        ['city' => 'Bochum', 'latitude' => 51.4818, 'longitude' => 7.2162],
        ['city' => 'Bonn', 'latitude' => 50.7374, 'longitude' => 7.0982],
        ['city' => 'Bottrop', 'latitude' => 51.5291, 'longitude' => 6.9447],
        ['city' => 'Bremen', 'latitude' => 53.0793, 'longitude' => 8.8017],
        ['city' => 'Dortmund', 'latitude' => 51.5136, 'longitude' => 7.4653],
        ['city' => 'Duisburg', 'latitude' => 51.4344, 'longitude' => 6.7623],
        ['city' => 'Düsseldorf', 'latitude' => 51.2277, 'longitude' => 6.7735],
        ['city' => 'Erlangen', 'latitude' => 49.5897, 'longitude' => 11.0119],
        ['city' => 'Eschweiler', 'latitude' => 50.819, 'longitude' => 6.271],
        ['city' => 'Essen', 'latitude' => 51.4556, 'longitude' => 7.0116],
        ['city' => 'Esslingen am Neckar', 'latitude' => 48.7433, 'longitude' => 9.3201],
        ['city' => 'Frankfurt am Main', 'latitude' => 50.1109, 'longitude' => 8.6821],
        ['city' => 'Gelsenkirchen', 'latitude' => 51.5177, 'longitude' => 7.0857],
        ['city' => 'Hamburg', 'latitude' => 53.5511, 'longitude' => 9.9937],
        ['city' => 'Hannover', 'latitude' => 52.3759, 'longitude' => 9.732],
        ['city' => 'Köln', 'latitude' => 50.9375, 'longitude' => 6.9603],
        ['city' => 'Leipzig', 'latitude' => 51.3397, 'longitude' => 12.3731],
        ['city' => 'München', 'latitude' => 48.1351, 'longitude' => 11.582],
        ['city' => 'Münster', 'latitude' => 51.9607, 'longitude' => 7.6261],
        ['city' => 'Nürnberg', 'latitude' => 49.4521, 'longitude' => 11.0767],
        ['city' => 'Wuppertal', 'latitude' => 51.2562, 'longitude' => 7.1508],
    ];
    // ─────────────────────────────────────────────────────────────────────────
    // Shared helper: call Nominatim with structured or free-text query
    // ─────────────────────────────────────────────────────────────────────────

    private function nominatimSearch(array $params, int $limit = 8): array
    {
        $cacheKey = 'nominatim:search:' . md5(json_encode([$params, $limit]));

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($params, $limit) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(8)
                    ->withHeaders(['User-Agent' => 'Vibo-App/1.0'])
                    ->get('https://nominatim.openstreetmap.org/search', array_merge([
                        'format'          => 'json',
                        'addressdetails'  => 1,
                        'limit'           => $limit,
                        'countrycodes'    => 'de',
                        'accept-language' => 'de',
                    ], $params));

                if ($response->successful()) {
                    return $response->json() ?? [];
                }
            } catch (\Exception $e) {
                Log::warning('Nominatim request failed: ' . $e->getMessage());
            }

            return [];
        });
    }

    private function extractCity(array $addr): string
    {
        return $addr['city']
            ?? $addr['town']
            ?? $addr['village']
            ?? $addr['municipality']
            ?? $addr['county']
            ?? '';
    }

    private function extractStreet(array $addr): string
    {
        return $addr['road']
            ?? $addr['pedestrian']
            ?? $addr['footway']
            ?? $addr['cycleway']
            ?? $addr['path']
            ?? $addr['residential']
            ?? '';
    }

    private function normalizeTerm(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return strtr($value, [
            'ä' => 'ae',
            'ö' => 'oe',
            'ü' => 'ue',
            'ß' => 'ss',
        ]);
    }

    private function cityRank(string $city, string $normalizedQuery): ?int
    {
        $normalizedCity = $this->normalizeTerm($city);

        if (str_starts_with($normalizedCity, $normalizedQuery)) {
            return 0;
        }

        if (str_contains($normalizedCity, $normalizedQuery)) {
            return 1;
        }

        return null;
    }

    private function localCitySuggestions(string $cityQuery)
    {
        $normalizedQuery = $this->normalizeTerm($cityQuery);

        $eventCities = Event::query()
            ->selectRaw('city, MIN(latitude) as latitude, MIN(longitude) as longitude')
            ->whereNotNull('city')
            ->where(function ($query) use ($cityQuery) {
                $query->where('city', 'like', "{$cityQuery}%")
                    ->orWhere('city', 'like', "%{$cityQuery}%");
            })
            ->groupBy('city')
            ->limit(12)
            ->get()
            ->map(fn ($event) => [
                'city' => $event->city,
                'postal_code' => '',
                'latitude' => $event->latitude !== null ? (float) $event->latitude : null,
                'longitude' => $event->longitude !== null ? (float) $event->longitude : null,
            ]);

        $fallbackCities = collect(self::FALLBACK_CITIES)->map(fn ($city) => [
            'city' => $city['city'],
            'postal_code' => '',
            'latitude' => $city['latitude'],
            'longitude' => $city['longitude'],
        ]);

        return $eventCities
            ->concat($fallbackCities)
            ->map(function ($item) use ($normalizedQuery) {
                $rank = $this->cityRank($item['city'], $normalizedQuery);
                if ($rank === null) return null;
                $item['rank'] = $rank;
                return $item;
            })
            ->filter()
            ->unique('city')
            ->sortBy([
                ['rank', 'asc'],
                ['city', 'asc'],
            ])
            ->values();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Street autocomplete — only suggests street names
    // ─────────────────────────────────────────────────────────────────────────

    public function suggestStreet(Request $request)
    {
        $street = trim((string) $request->query('street', ''));
        $city   = trim((string) $request->query('city', ''));

        if (mb_strlen($street) < 3) {
            return response()->json(['suggestions' => []]);
        }

        $query = $city ? "{$street}, {$city}" : $street;

        $results = $this->nominatimSearch(['q' => $query]);

        $suggestions = collect($results)
            ->map(function ($item) {
                $addr   = $item['address'] ?? [];
                $street = $this->extractStreet($addr);
                $city   = $this->extractCity($addr);

                if (!$street) return null;

                return [
                    'street'      => $street,
                    'postal_code' => $addr['postcode'] ?? '',
                    'city'        => $city,
                    'latitude'    => isset($item['lat']) ? (float) $item['lat'] : null,
                    'longitude'   => isset($item['lon']) ? (float) $item['lon'] : null,
                ];
            })
            ->filter()
            ->unique('street')
            ->values();

        return response()->json(['suggestions' => $suggestions]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // House-number autocomplete — only suggests house numbers for a given street
    // ─────────────────────────────────────────────────────────────────────────

    public function suggestHouseNumber(Request $request)
    {
        $street      = trim((string) $request->query('street', ''));
        $houseNumber = trim((string) $request->query('house_number', ''));
        $city        = trim((string) $request->query('city', ''));

        if (!$street || mb_strlen($houseNumber) < 1) {
            return response()->json(['suggestions' => []]);
        }

        $query = trim("{$street} {$houseNumber}, {$city}");

        $results = $this->nominatimSearch(['q' => $query]);

        $suggestions = collect($results)
            ->map(function ($item) {
                $addr        = $item['address'] ?? [];
                $houseNumber = $addr['house_number'] ?? '';

                if (!$houseNumber) return null;

                return [
                    'house_number' => $houseNumber,
                    'street'       => $this->extractStreet($addr),
                    'postal_code'  => $addr['postcode'] ?? '',
                    'city'         => $this->extractCity($addr),
                    'latitude'     => isset($item['lat']) ? (float) $item['lat'] : null,
                    'longitude'    => isset($item['lon']) ? (float) $item['lon'] : null,
                ];
            })
            ->filter()
            ->unique('house_number')
            ->values();

        return response()->json(['suggestions' => $suggestions]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Postal-code autocomplete — only suggests postal codes
    // ─────────────────────────────────────────────────────────────────────────

    public function suggestPostalCode(Request $request)
    {
        $postalCode = trim((string) $request->query('postal_code', ''));

        if (mb_strlen($postalCode) < 2) {
            return response()->json(['suggestions' => []]);
        }

        // Nominatim structured postalcode search
        $results = $this->nominatimSearch([
            'postalcode'  => $postalCode,
            'country'     => 'de',
        ], 10);

        $suggestions = collect($results)
            ->map(function ($item) use ($postalCode) {
                $addr = $item['address'] ?? [];
                $pc   = $addr['postcode'] ?? '';
                $city = $this->extractCity($addr);

                // Only return results where postal code starts with our input
                if (!$pc || !str_starts_with($pc, $postalCode)) return null;

                return [
                    'postal_code' => $pc,
                    'city'        => $city,
                    'latitude'    => isset($item['lat']) ? (float) $item['lat'] : null,
                    'longitude'   => isset($item['lon']) ? (float) $item['lon'] : null,
                ];
            })
            ->filter()
            ->unique('postal_code')
            ->values();

        return response()->json(['suggestions' => $suggestions]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // City autocomplete — only suggests city names
    // ─────────────────────────────────────────────────────────────────────────

    public function suggestCity(Request $request)
    {
        $cityQuery = trim((string) $request->query('city', ''));

        if (mb_strlen($cityQuery) < 2) {
            return response()->json(['suggestions' => []]);
        }

        $localSuggestions = $this->localCitySuggestions($cityQuery);
        $prefixCount = $localSuggestions->where('rank', 0)->count();
        $results = [];

        if ($prefixCount < 6) {
            // Free-text query works better for partial city names
            $results = $this->nominatimSearch(['q' => $cityQuery], 8);

            // If no results, try with explicit Deutschland suffix
            if (empty($results)) {
                $results = $this->nominatimSearch(['q' => $cityQuery . ' Deutschland'], 8);
            }
        }

        $normalizedQuery = $this->normalizeTerm($cityQuery);

        $remoteSuggestions = collect($results)
            ->map(function ($item) use ($normalizedQuery) {
                $addr = $item['address'] ?? [];
                $city = $this->extractCity($addr);

                if (!$city) {
                    $class = $item['class'] ?? '';
                    $type  = $item['type']  ?? '';
                    if (in_array($class, ['place', 'boundary']) || $type === 'administrative') {
                        $city = $item['name'] ?? '';
                    }
                }

                if (!$city) return null;

                $rank = $this->cityRank($city, $normalizedQuery);
                if ($rank === null) {
                    return null;
                }

                return [
                    'city'        => $city,
                    'postal_code' => $addr['postcode'] ?? '',
                    'latitude'    => isset($item['lat']) ? (float) $item['lat'] : null,
                    'longitude'   => isset($item['lon']) ? (float) $item['lon'] : null,
                    'rank'        => $rank,
                ];
            })
            ->filter();

        $mergedSuggestions = $localSuggestions
            ->concat($remoteSuggestions)
            ->unique('city');

        if ($mergedSuggestions->where('rank', 0)->isNotEmpty()) {
            $mergedSuggestions = $mergedSuggestions->where('rank', 0);
        }

        $suggestions = $mergedSuggestions
            ->sortBy([
                ['rank', 'asc'],
                ['city', 'asc'],
            ])
            ->take(8)
            ->map(function ($item) {
                unset($item['rank']);
                return $item;
            })
            ->values();

        return response()->json(['suggestions' => $suggestions]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Legacy: suggest all fields at once (kept for backward compat)
    // ─────────────────────────────────────────────────────────────────────────

    public function suggest(Request $request)
    {
        $street      = trim((string) $request->query('street', ''));
        $houseNumber = trim((string) $request->query('house_number', ''));
        $postalCode  = trim((string) $request->query('postal_code', ''));
        $city        = trim((string) $request->query('city', ''));

        $totalLength = mb_strlen($street) + mb_strlen($houseNumber) + mb_strlen($postalCode) + mb_strlen($city);
        if ($totalLength < 3) {
            return response()->json(['suggestions' => []]);
        }

        $streetPart = trim($street . ' ' . $houseNumber);
        $cityPart   = trim($postalCode . ' ' . $city);

        $query = trim(implode(', ', array_filter([$streetPart, $cityPart])));
        if (!$query) $query = trim($street . ' ' . $city);

        $results = $this->nominatimSearch(['q' => $query]);

        $suggestions = collect($results)
            ->map(function ($item) use ($street, $city) {
                $addr       = $item['address'] ?? [];
                $streetName = $this->extractStreet($addr);
                $cityName   = $this->extractCity($addr);

                return [
                    'display_name' => $item['display_name'] ?? '',
                    'street'       => $streetName ?: $street,
                    'house_number' => $addr['house_number'] ?? '',
                    'postal_code'  => $addr['postcode'] ?? '',
                    'city'         => $cityName ?: $city,
                    'latitude'     => isset($item['lat']) ? (float) $item['lat'] : null,
                    'longitude'    => isset($item['lon']) ? (float) $item['lon'] : null,
                ];
            })
            ->filter(fn($item) => !empty($item['street']) || !empty($item['city']))
            ->unique(fn($item) => strtolower($item['street'] . '|' . $item['house_number'] . '|' . $item['postal_code'] . '|' . $item['city']))
            ->values();

        return response()->json(['suggestions' => $suggestions]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Resolve precise coordinates for a complete address
    // ─────────────────────────────────────────────────────────────────────────

    public function resolve(Request $request)
    {
        $street = $request->query('street');
        $hNum   = $request->query('house_number', '');
        $pCode  = $request->query('postal_code', '');
        $city   = $request->query('city', '');

        if (!$street || !$city) {
            return response()->json(['latitude' => null, 'longitude' => null]);
        }

        $query = trim("{$street} {$hNum}, {$pCode} {$city}");

        try {
            $response = Http::withoutVerifying()->timeout(8)->withHeaders(['User-Agent' => 'Vibo-App/1.0'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q'      => $query,
                    'format' => 'json',
                    'limit'  => 1,
                ]);

            if ($response->successful() && count($response->json()) > 0) {
                $result = $response->json()[0];
                return response()->json([
                    'latitude'  => (float) $result['lat'],
                    'longitude' => (float) $result['lon'],
                ]);
            }
        } catch (\Exception $e) {
            Log::warning("Geocode Resolve fehlgeschlagen: " . $e->getMessage());
        }

        return response()->json(['latitude' => null, 'longitude' => null]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Reverse geocode browser GPS to city name
    // ─────────────────────────────────────────────────────────────────────────

    public function reverse(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        try {
            $response = Http::withoutVerifying()->timeout(8)->withHeaders(['User-Agent' => 'Vibo-App/1.0'])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'lat'            => $request->query('lat'),
                    'lon'            => $request->query('lng'),
                    'format'         => 'json',
                    'addressdetails' => 1,
                    'accept-language'=> 'de',
                ]);

            if ($response->successful()) {
                $address = $response->json('address') ?? [];
                $city    = $address['city']
                    ?? $address['town']
                    ?? $address['village']
                    ?? $address['municipality']
                    ?? $address['suburb']
                    ?? 'Mein Standort';

                return response()->json([
                    'city'      => $city,
                    'latitude'  => (float) $request->query('lat'),
                    'longitude' => (float) $request->query('lng'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Reverse-Geocoding fehlgeschlagen: ' . $e->getMessage());
        }

        return response()->json([
            'city'      => 'Mein Standort',
            'latitude'  => (float) $request->query('lat'),
            'longitude' => (float) $request->query('lng'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Resolve manually entered city name to coordinates
    // ─────────────────────────────────────────────────────────────────────────

    public function city(Request $request)
    {
        $request->validate([
            'city' => 'required|string|min:2|max:255',
        ]);

        try {
            $cityNameInput = trim($request->query('city'));

            $response = Http::withoutVerifying()->timeout(8)->withHeaders(['User-Agent' => 'Vibo-App/1.0'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'city'           => $cityNameInput,
                    'format'         => 'json',
                    'addressdetails' => 1,
                    'limit'          => 1,
                    'countrycodes'   => 'de',
                    'accept-language'=> 'de',
                ]);

            if ($response->successful() && count($response->json()) > 0) {
                $result  = $response->json()[0];
                $address = $result['address'] ?? [];

                $city = $address['city']
                    ?? $address['town']
                    ?? $address['village']
                    ?? $address['municipality']
                    ?? $address['suburb']
                    ?? null;

                if (!$city) {
                    $placeClass = $result['class'] ?? '';
                    $placeType  = $result['type']  ?? '';
                    if ($placeClass === 'place' || ($placeClass === 'boundary' && $placeType === 'administrative')) {
                        $city = $result['name'] ?? $cityNameInput;
                    }
                }

                if ($city) {
                    return response()->json([
                        'city'      => $city,
                        'latitude'  => (float) $result['lat'],
                        'longitude' => (float) $result['lon'],
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Stadt-Geocoding fehlgeschlagen: ' . $e->getMessage());
        }

        return response()->json(['message' => 'Stadt konnte nicht gefunden werden.'], 404);
    }
}
