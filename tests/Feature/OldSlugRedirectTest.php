<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OldSlugRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_url_of_a_renamed_trip_redirects_permanently(): void
    {
        $trip = Trip::factory()->create(['slug' => 'oude-naam']);

        $trip->update(['slug' => 'nieuwe-naam']);

        $this->get('/reizen/oude-naam')
            ->assertStatus(301)
            ->assertRedirect(route('trips.show', 'nieuwe-naam'));
    }

    public function test_every_old_url_of_a_trip_renamed_twice_redirects_to_the_current_one(): void
    {
        $trip = Trip::factory()->create(['slug' => 'eerste']);

        $trip->update(['slug' => 'tweede']);
        $trip->update(['slug' => 'derde']);

        $this->get('/reizen/eerste')->assertStatus(301)->assertRedirect(route('trips.show', 'derde'));
        $this->get('/reizen/tweede')->assertStatus(301)->assertRedirect(route('trips.show', 'derde'));
    }

    public function test_a_trip_that_gets_its_old_name_back_keeps_no_redirect_to_itself(): void
    {
        $trip = Trip::factory()->create(['slug' => 'eerste']);

        $trip->update(['slug' => 'tweede']);
        $trip->update(['slug' => 'eerste']);

        $this->assertDatabaseMissing('old_slugs', ['slug' => 'eerste']);
        $this->get('/reizen/tweede')->assertStatus(301)->assertRedirect(route('trips.show', 'eerste'));
    }

    public function test_an_old_slug_taken_by_another_trip_belongs_to_that_trip(): void
    {
        $renamed = Trip::factory()->create(['slug' => 'gedeelde-naam']);
        $renamed->update(['slug' => 'andere-naam']);

        $newcomer = Trip::factory()->create(['slug' => 'gedeelde-naam']);

        $this->assertDatabaseMissing('old_slugs', ['slug' => 'gedeelde-naam']);

        // Renamed in turn, the slug now leads to the trip that had it last
        $newcomer->update(['slug' => 'nog-een-naam']);

        $this->get('/reizen/gedeelde-naam')->assertStatus(301)->assertRedirect(route('trips.show', 'nog-een-naam'));
    }

    public function test_old_url_of_a_deleted_trip_is_not_found(): void
    {
        $trip = Trip::factory()->create(['slug' => 'oude-naam']);
        $trip->update(['slug' => 'nieuwe-naam']);

        $trip->delete();

        $this->get('/reizen/oude-naam')->assertNotFound();
    }

    public function test_unknown_trip_url_is_not_found(): void
    {
        $this->get('/reizen/bestaat-niet')->assertNotFound();
    }

    public function test_old_url_of_a_renamed_blog_post_redirects_permanently(): void
    {
        $post = BlogPost::factory()->published()->create(['slug' => 'oude-titel']);

        $post->update(['slug' => 'nieuwe-titel']);

        $this->get('/mijn-verhalen/oude-titel')
            ->assertStatus(301)
            ->assertRedirect(route('blog.show', 'nieuwe-titel'));
    }

    public function test_old_url_of_a_renamed_draft_blog_post_is_not_found(): void
    {
        $post = BlogPost::factory()->draft()->create(['slug' => 'oude-titel']);

        $post->update(['slug' => 'nieuwe-titel']);

        $this->get('/mijn-verhalen/oude-titel')->assertNotFound();
    }

    public function test_unknown_blog_post_url_is_not_found(): void
    {
        $this->get('/mijn-verhalen/bestaat-niet')->assertNotFound();
    }

    public function test_a_trip_and_a_blog_post_can_both_have_had_the_same_slug(): void
    {
        Trip::factory()->create(['slug' => 'verona'])->update(['slug' => 'verona-en-het-gardameer']);
        BlogPost::factory()->published()->create(['slug' => 'verona'])->update(['slug' => 'een-week-in-verona']);

        $this->get('/reizen/verona')->assertRedirect(route('trips.show', 'verona-en-het-gardameer'));
        $this->get('/mijn-verhalen/verona')->assertRedirect(route('blog.show', 'een-week-in-verona'));
    }
}
