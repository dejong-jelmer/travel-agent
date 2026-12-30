<?php

namespace Tests\Feature;

use App\Models\NewsletterCampaign;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tests_have_an_image_disk_of_their_own(): void
    {
        $this->assertStringStartsWith(
            storage_path('framework/testing'),
            Storage::disk(config('images.disk'))->path(''),
        );
    }

    public function test_seeding_a_database_that_is_in_use_keeps_its_images(): void
    {
        // Here as well, as this test would otherwise remove the images of the local site
        $disk = Storage::fake(config('images.disk'));
        $this->app['env'] = 'local';

        User::factory()->admin()->create();
        $image = NewsletterCampaign::factory()->withHeroImage()->create()->heroImage;
        $disk->put($image->full_path, 'photo');

        try {
            $this->seed();
            $this->fail('The seeder should stop at the admin, who is there already.');
        } catch (UniqueConstraintViolationException) {
            $disk->assertExists($image->full_path);
        }
    }
}
