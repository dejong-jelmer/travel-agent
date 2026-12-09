<?php

namespace Tests\Feature;

use App\Enums\Trip\TripFormat;
use App\Enums\Trip\TripType;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TripFaqTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    private Collection $destinations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CountrySeeder::class);

        Storage::fake(config('images.disk'));
        Storage::makeDirectory(config('images.directory'));

        $this->destinations = Destination::factory(2)->create();
        $this->trip = Trip::factory()->create();
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function baseTripData(array $overrides = []): array
    {
        return array_merge([
            'name' => fake()->words(2, true),
            'subtitle' => fake()->text(150),
            'description' => fake()->paragraph(),
            'heroImage' => UploadedFile::fake()->image('hero.jpg'),
            'images' => [UploadedFile::fake()->image('img.jpg')],
            'destinations' => $this->destinations->modelKeys(),
            'published_at' => now()->toDateTimeString(),
            'type' => TripType::CityTrip->value,
            'format' => TripFormat::Individual->value,
            'meta_title' => fake()->text(60),
            'meta_description' => fake()->text(160),
        ], $overrides);
    }

    /**
     * The questions of a trip as [question, answer, order] in the order of the relation.
     *
     * @return list<array{0: string, 1: string, 2: int}>
     */
    private function storedFaqs(Trip $trip): array
    {
        return $trip->faqs()->get()
            ->map(fn (Faq $faq) => [$faq->question, $faq->answer, $faq->order])
            ->all();
    }

    public function test_admin_can_create_a_trip_with_faqs_in_the_submitted_order(): void
    {
        $this->actingAsAdmin();

        $response = $this->post(route('admin.trips.store'), $this->baseTripData([
            'faqs' => [
                ['question' => 'Hoeveel bagage mag mee?', 'answer' => 'Twee koffers per persoon.'],
                ['question' => 'Is de reis flexibel?', 'answer' => 'Ja, tot zes weken voor vertrek.'],
            ],
        ]));

        $trip = Trip::latest('id')->firstOrFail();
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.trips.show', $trip));

        $this->assertSame([
            ['Hoeveel bagage mag mee?', 'Twee koffers per persoon.', 1],
            ['Is de reis flexibel?', 'Ja, tot zes weken voor vertrek.', 2],
        ], $this->storedFaqs($trip));
    }

    public function test_admin_can_create_a_trip_without_faqs(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.trips.store'), $this->baseTripData())->assertSessionHasNoErrors();

        $this->assertSame(0, Trip::latest('id')->firstOrFail()->faqs()->count());
    }

    public function test_trip_store_rejects_the_id_of_an_existing_faq(): void
    {
        $this->actingAsAdmin();
        $faq = Faq::factory()->create(['trip_id' => $this->trip->id]);

        $this->post(route('admin.trips.store'), $this->baseTripData([
            'faqs' => [['id' => $faq->id, 'question' => 'Overgenomen vraag?', 'answer' => 'Antwoord.']],
        ]))->assertSessionHasErrors('faqs.0.id');

        $this->assertNotSame('Overgenomen vraag?', $faq->fresh()->question);
    }

    public function test_trip_update_updates_existing_faqs_adds_new_ones_deletes_left_out_ones_and_saves_the_order(): void
    {
        $this->actingAsAdmin();
        $kept = Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Oude vraag?', 'order' => 1]);
        $removed = Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Weg ermee?', 'order' => 2]);
        $moved = Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Naar voren?', 'answer' => 'Ja.', 'order' => 3]);

        $response = $this->post(route('admin.trips.update', $this->trip), $this->baseTripData([
            'faqs' => [
                ['id' => $moved->id, 'question' => 'Naar voren?', 'answer' => 'Ja.'],
                ['question' => 'Nieuwe vraag?', 'answer' => 'Nieuw antwoord.'],
                ['id' => $kept->id, 'question' => 'Bijgewerkte vraag?', 'answer' => 'Bijgewerkt antwoord.'],
            ],
        ]));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.trips.show', $this->trip->fresh()));

        $this->assertSame([
            ['Naar voren?', 'Ja.', 1],
            ['Nieuwe vraag?', 'Nieuw antwoord.', 2],
            ['Bijgewerkte vraag?', 'Bijgewerkt antwoord.', 3],
        ], $this->storedFaqs($this->trip));

        // Existing questions are updated in place, not recreated
        $this->assertSame('Naar voren?', $moved->fresh()->question);
        $this->assertSame('Bijgewerkte vraag?', $kept->fresh()->question);
        $this->assertModelMissing($removed);
    }

    public function test_trip_update_without_faqs_deletes_all_faqs_of_the_trip(): void
    {
        $this->actingAsAdmin();
        Faq::factory()->count(2)->create(['trip_id' => $this->trip->id]);
        $otherTripFaq = Faq::factory()->create();

        // FormData leaves out an empty list, so the field is missing altogether
        $this->post(route('admin.trips.update', $this->trip), $this->baseTripData())->assertSessionHasNoErrors();

        $this->assertSame(0, $this->trip->faqs()->count());
        $this->assertModelExists($otherTripFaq);
    }

    public function test_trip_update_requires_a_question_and_an_answer_in_every_row(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.trips.update', $this->trip), $this->baseTripData([
            'faqs' => [
                ['question' => '', 'answer' => 'Antwoord zonder vraag.'],
                ['question' => 'Vraag zonder antwoord?', 'answer' => ''],
                ['question' => '', 'answer' => ''],
            ],
        ]))->assertSessionHasErrors([
            'faqs.0.question' => trans('validation.custom')['faqs.*.question.required'],
            'faqs.1.answer' => trans('validation.custom')['faqs.*.answer.required'],
            'faqs.2.question',
            'faqs.2.answer',
        ]);

        $this->assertSame(0, $this->trip->faqs()->count());
    }

    public function test_trip_update_accepts_a_question_of_the_maximum_length(): void
    {
        $this->actingAsAdmin();
        $question = Str::repeat('a', Faq::MAX_QUESTION_LENGTH);

        $this->post(route('admin.trips.update', $this->trip), $this->baseTripData([
            'faqs' => [['question' => $question, 'answer' => 'Antwoord.']],
        ]))->assertSessionHasNoErrors();

        $this->assertSame($question, $this->trip->faqs()->value('question'));
    }

    public function test_trip_update_rejects_a_question_that_is_too_long(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.trips.update', $this->trip), $this->baseTripData([
            'faqs' => [['question' => Str::repeat('a', Faq::MAX_QUESTION_LENGTH + 1), 'answer' => 'Antwoord.']],
        ]))->assertSessionHasErrors('faqs.0.question');

        $this->assertSame(0, $this->trip->faqs()->count());
    }

    public function test_trip_update_accepts_an_answer_of_the_maximum_length(): void
    {
        $this->actingAsAdmin();
        $answer = Str::repeat('a', Faq::MAX_ANSWER_LENGTH);

        $this->post(route('admin.trips.update', $this->trip), $this->baseTripData([
            'faqs' => [['question' => 'Vraag?', 'answer' => $answer]],
        ]))->assertSessionHasNoErrors();

        $this->assertSame($answer, $this->trip->faqs()->value('answer'));
    }

    public function test_trip_update_rejects_an_answer_that_is_too_long_with_its_own_message(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.trips.update', $this->trip), $this->baseTripData([
            'faqs' => [['question' => 'Vraag?', 'answer' => Str::repeat('a', Faq::MAX_ANSWER_LENGTH + 1)]],
        ]))->assertSessionHasErrors([
            'faqs.0.answer' => str_replace(':max', (string) Faq::MAX_ANSWER_LENGTH, trans('validation.custom')['faqs.*.answer.max']),
        ]);

        $this->assertSame(0, $this->trip->faqs()->count());
    }

    public function test_trip_update_rejects_a_faq_of_another_trip(): void
    {
        $this->actingAsAdmin();
        $otherTripFaq = Faq::factory()->create(['question' => 'Van een andere reis?']);

        $this->post(route('admin.trips.update', $this->trip), $this->baseTripData([
            'faqs' => [['id' => $otherTripFaq->id, 'question' => 'Gekaapt?', 'answer' => 'Nee.']],
        ]))->assertSessionHasErrors('faqs.0.id');

        $this->assertSame('Van een andere reis?', $otherTripFaq->fresh()->question);
        $this->assertSame($otherTripFaq->trip_id, $otherTripFaq->fresh()->trip_id);
    }

    public function test_trip_edit_passes_the_faqs_in_their_order(): void
    {
        $this->actingAsAdmin();
        $second = Faq::factory()->create(['trip_id' => $this->trip->id, 'order' => 2]);
        $first = Faq::factory()->create(['trip_id' => $this->trip->id, 'order' => 1]);

        $this->get(route('admin.trips.edit', $this->trip))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Trip/Edit')
                ->has('trip.faqs', 2)
                ->where('trip.faqs.0.id', $first->id)
                ->where('trip.faqs.1.id', $second->id)
            );
    }

    public function test_force_deleting_a_trip_deletes_its_faqs(): void
    {
        $faqs = Faq::factory()->count(2)->create(['trip_id' => $this->trip->id]);
        $otherTripFaq = Faq::factory()->create();

        $this->trip->forceDelete();

        $faqs->each(fn (Faq $faq) => $this->assertModelMissing($faq));
        $this->assertModelExists($otherTripFaq);
    }

    public function test_soft_deleting_a_trip_keeps_its_faqs_for_a_restore(): void
    {
        $faq = Faq::factory()->create(['trip_id' => $this->trip->id]);

        $this->trip->delete();
        $this->assertModelExists($faq);

        $this->trip->restore();
        $this->assertSame([$faq->id], $this->trip->faqs()->pluck('id')->all());
    }

    public function test_trip_show_passes_the_faqs_in_the_order_set_in_the_admin(): void
    {
        $third = Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Derde?', 'answer' => 'C', 'order' => 3]);
        $first = Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Eerste?', 'answer' => 'A', 'order' => 1]);
        $second = Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Tweede?', 'answer' => 'B', 'order' => 2]);

        $this->get(route('trips.show', $this->trip))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Trip/Show')
                ->missing('trip.faqs')
                ->where('faqs', [
                    ['id' => $first->id, 'question' => 'Eerste?', 'answer' => 'A'],
                    ['id' => $second->id, 'question' => 'Tweede?', 'answer' => 'B'],
                    ['id' => $third->id, 'question' => 'Derde?', 'answer' => 'C'],
                ])
            );
    }

    public function test_trip_show_passes_an_empty_list_without_faqs(): void
    {
        $this->get(route('trips.show', $this->trip))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Trip/Show')
                ->where('faqs', [])
            );
    }

    public function test_trip_page_adds_a_faq_page_to_the_json_ld_with_the_questions_in_order(): void
    {
        Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Tweede?', 'answer' => 'B', 'order' => 2]);
        Faq::factory()->create(['trip_id' => $this->trip->id, 'question' => 'Eerste?', 'answer' => 'A', 'order' => 1]);

        $jsonLd = $this->jsonLd($this->get(route('trips.show', $this->trip)));

        $this->assertSame('https://schema.org', $jsonLd['@context']);
        $this->assertSame(['TouristTrip', 'FAQPage', 'BreadcrumbList'], array_column($jsonLd['@graph'], '@type'));
        $this->assertSame([
            ['@type' => 'Question', 'name' => 'Eerste?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'A']],
            ['@type' => 'Question', 'name' => 'Tweede?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'B']],
        ], $jsonLd['@graph'][1]['mainEntity']);
    }

    public function test_trip_page_has_no_faq_page_in_the_json_ld_without_faqs(): void
    {
        $jsonLd = $this->jsonLd($this->get(route('trips.show', $this->trip)));

        $this->assertSame(['TouristTrip', 'BreadcrumbList'], array_column($jsonLd['@graph'], '@type'));
    }

    private function jsonLd(TestResponse $response): array
    {
        $response->assertOk();

        $found = preg_match('#<script type="application/ld\+json">\s*(.+?)\s*</script>#s', $response->getContent(), $matches);
        $this->assertSame(1, $found, 'The page renders no JSON-LD block.');

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
