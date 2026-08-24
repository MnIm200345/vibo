<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_private_event_again_after_rejection(): void
    {
        $creator = User::factory()->create();
        $guest = User::factory()->create();
        $category = Category::create([
            'name' => 'Test',
            'icon_name' => 'calendar',
            'color_bg' => '#ffffff',
            'color_text' => '#000000',
        ]);

        $event = Event::create([
            'creator_id' => $creator->id,
            'category_id' => $category->id,
            'title' => 'Private Testveranstaltung',
            'date' => now()->addDay()->toDateString(),
            'time' => '18:00',
            'street' => 'Teststrasse',
            'house_number' => '1',
            'postal_code' => '44787',
            'city' => 'Bochum',
            'latitude' => 51.4818,
            'longitude' => 7.2162,
            'visibility' => 'private',
        ]);

        Sanctum::actingAs($guest);
        $this->postJson("/api/events/{$event->id}/request")
            ->assertCreated()
            ->assertJsonPath('request.status', 'pending');

        $eventRequest = EventRequest::firstOrFail();

        Sanctum::actingAs($creator);
        $this->postJson("/api/event-requests/{$eventRequest->id}/reject")
            ->assertOk();

        Sanctum::actingAs($guest);
        $this->postJson("/api/events/{$event->id}/request")
            ->assertCreated()
            ->assertJsonPath('request.status', 'pending');

        $this->assertDatabaseCount('event_requests', 1);
        $this->assertDatabaseHas('event_requests', [
            'event_id' => $event->id,
            'user_id' => $guest->id,
            'status' => 'pending',
        ]);
    }
}
