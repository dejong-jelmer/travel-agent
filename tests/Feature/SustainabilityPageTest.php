<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SustainabilityPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_is_served_as_html_instead_of_a_download(): void
    {
        $response = $this->get(route('sustainability'));

        $response->assertOk();
        $this->assertStringStartsWith('text/html', (string) $response->headers->get('Content-Type'));
        $this->assertFalse($response->headers->has('Content-Disposition'));
    }

    public function test_former_url_redirects_permanently_to_the_page(): void
    {
        $this->assertSame(url('/reizen-met-aandacht'), route('sustainability'));

        $this->get('/duurzaamheid')->assertStatus(301)->assertRedirect(route('sustainability'));
    }

    public function test_page_has_its_own_metadata(): void
    {
        $response = $this->get(route('sustainability'));

        $response->assertSee('<title>'.e(__('seo.sustainability.title').' | '.config('app.name')).'</title>', false);
        $response->assertSee('<meta name="description" content="'.e(__('seo.sustainability.description')).'">', false);
        $response->assertSee('<meta property="og:description" content="'.e(__('seo.sustainability.description')).'">', false);
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('<link rel="canonical" href="'.route('sustainability').'">', false);
        $response->assertInertia(fn ($page) => $page->component('Sustainability'));
    }
}
