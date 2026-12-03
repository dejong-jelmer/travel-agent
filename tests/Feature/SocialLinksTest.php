<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SocialLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_gets_the_social_links_from_the_config(): void
    {
        config([
            'socials.instagram' => 'https://www.instagram.com/example',
            'socials.linkedin' => 'https://www.linkedin.com/in/example',
            'socials.whatsapp' => 'https://wa.me/31600000000',
            'socials.sms' => 'sms:+31600000000',
            'socials.signal' => 'https://signal.me/#eu/example',
        ]);

        $this->get(route('about'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('socials.instagram', 'https://www.instagram.com/example')
                ->where('socials.linkedin', 'https://www.linkedin.com/in/example')
                ->where('socials.whatsapp', 'https://wa.me/31600000000')
                ->where('socials.sms', 'sms:+31600000000')
                ->where('socials.signal', 'https://signal.me/#eu/example')
            );
    }

    public function test_whatsapp_and_sms_use_the_same_number_in_the_form_each_expects(): void
    {
        $this->assertMatchesRegularExpression('#^https://wa\.me/[1-9]\d+$#', config('socials.whatsapp'));
        $this->assertSame('sms:+'.substr(config('socials.whatsapp'), strlen('https://wa.me/')), config('socials.sms'));
    }

    public function test_the_signal_link_is_a_username_link_when_set(): void
    {
        $signal = config('socials.signal');

        $this->assertTrue($signal === null || str_starts_with($signal, 'https://signal.me/#eu/'));
    }
}
