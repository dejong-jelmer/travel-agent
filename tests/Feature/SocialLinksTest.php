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

    public function test_the_links_are_built_from_the_env_values_in_the_form_each_expects(): void
    {
        $socials = $this->socialsWithEnv([
            'SOC_PHONE' => '31600000000',
            'SOC_INSTA' => 'example',
            'SOC_LINKEDIN' => 'example-123',
            'SOC_SIGNAL' => 'abc-DEF_123',
        ]);

        $this->assertSame([
            'instagram' => 'https://www.instagram.com/example',
            'linkedin' => 'https://www.linkedin.com/in/example-123',
            'whatsapp' => 'https://wa.me/31600000000',
            'sms' => 'sms:+31600000000',
            'signal' => 'https://signal.me/#eu/abc-DEF_123',
        ], $socials);
    }

    public function test_a_link_whose_env_value_is_not_set_is_null(): void
    {
        $socials = $this->socialsWithEnv([
            'SOC_PHONE' => '',
            'SOC_INSTA' => '',
            'SOC_LINKEDIN' => '',
            'SOC_SIGNAL' => '',
        ]);

        $this->assertSame([
            'instagram' => null,
            'linkedin' => null,
            'whatsapp' => null,
            'sms' => null,
            'signal' => null,
        ], $socials);
    }

    /**
     * Reads config/socials.php with the given env values. They go in $_SERVER, which env() reads first, and the
     * previous values come back afterwards.
     *
     * @param  array<string, string>  $values
     * @return array<string, string|null>
     */
    private function socialsWithEnv(array $values): array
    {
        $previous = array_map(fn (string $key) => $_SERVER[$key] ?? null, array_combine(array_keys($values), array_keys($values)));

        try {
            foreach ($values as $key => $value) {
                $_SERVER[$key] = $value;
            }

            return require config_path('socials.php');
        } finally {
            foreach ($previous as $key => $value) {
                if ($value === null) {
                    unset($_SERVER[$key]);
                } else {
                    $_SERVER[$key] = $value;
                }
            }
        }
    }
}
