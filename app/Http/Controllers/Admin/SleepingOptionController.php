<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasPageMetadata;
use App\Http\Requests\SleepingOptionRequest;
use App\Models\SleepingOption;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The ways to sleep in a night train, shared by every night train trip: maintained here once, linked to a trip in its
 * edit form.
 */
class SleepingOptionController extends Controller
{
    use HasPageMetadata;

    public function index(): Response
    {
        return Inertia::render('Admin/SleepingOptions/Index', [
            'options' => SleepingOption::withCount('trips')->orderBy('label')->get(),
            'title' => $this->pageTitle('sleeping_option.title_index'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/SleepingOptions/Create', [
            'limits' => $this->limits(),
            'title' => $this->pageTitle('sleeping_option.title_create'),
        ]);
    }

    public function store(SleepingOptionRequest $request): RedirectResponse
    {
        SleepingOption::create($request->validated());

        return redirect()->route('admin.sleeping-options.index')
            ->with('success', __('sleeping_option.created'));
    }

    public function edit(SleepingOption $sleepingOption): Response
    {
        return Inertia::render('Admin/SleepingOptions/Edit', [
            'option' => $sleepingOption,
            'limits' => $this->limits(),
            'title' => $this->pageTitle('sleeping_option.title_edit'),
        ]);
    }

    public function update(SleepingOptionRequest $request, SleepingOption $sleepingOption): RedirectResponse
    {
        $sleepingOption->update($request->validated());

        return redirect()->route('admin.sleeping-options.index')
            ->with('success', __('sleeping_option.updated'));
    }

    /**
     * Remove an option; the trips that offered it no longer do.
     */
    public function destroy(SleepingOption $sleepingOption): RedirectResponse
    {
        $sleepingOption->delete();

        return redirect()->route('admin.sleeping-options.index')
            ->with('success', __('sleeping_option.deleted'));
    }

    /**
     * @return array{label: int, value: int, note: int}
     */
    private function limits(): array
    {
        return [
            'label' => SleepingOption::MAX_LABEL_LENGTH,
            'value' => SleepingOption::MAX_VALUE_LENGTH,
            'note' => SleepingOption::MAX_NOTE_LENGTH,
        ];
    }
}
