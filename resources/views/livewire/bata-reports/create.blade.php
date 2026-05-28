<?php

use App\Models\BataReport;
use App\Models\User;
use App\Services\WeeklyUserLimitService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $reported_user_id = '';

    public string $category = BataReport::CATEGORY_CONDUCT;

    public string $description = '';

    public function save(): void
    {
        $limitService = app(WeeklyUserLimitService::class);
        $validated = $this->validate([
            'reported_user_id' => ['required', 'integer', 'exists:users,id'],
            'category' => ['required', Rule::in(BataReport::CATEGORIES)],
            'description' => ['required', 'string', 'max:3000'],
        ]);

        if ((int) $validated['reported_user_id'] === auth()->id()) {
            $this->addError('reported_user_id', 'You cannot report yourself.');

            return;
        }

        $user = auth()->user()->loadMissing('weeklyLimit');

        if ($limitService->bataUsed($user) >= $limitService->bataLimit($user)) {
            $this->addError('reported_user_id', 'Weekly Beri Bata limit reached.');

            return;
        }

        BataReport::create([
            'reporter_id' => $user->id,
            'reported_user_id' => $validated['reported_user_id'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'week_start_date' => $limitService->weekStartDate(),
            'status' => BataReport::STATUS_SUBMITTED,
        ]);

        session()->flash('success', 'Report submitted successfully.');

        $this->redirect(route('bata-reports.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'users' => User::query()
                ->whereKeyNot(auth()->id())
                ->orderBy('name')
                ->get(),
        ];
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <style>
        .ts-wrapper.select {
            padding: 0 !important;
            line-height: normal !important;
        }
        .ts-wrapper.select .ts-control {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            height: 100% !important;
            min-height: 2.9rem !important;
            display: flex;
            align-items: center;
            padding-left: 1rem;
            padding-right: 2.5rem;
            font-size: 0.875rem;
        }
        .ts-wrapper.select.focus .ts-control {
            box-shadow: none !important;
        }
        .ts-wrapper.select .ts-control > input {
            font-size: 0.875rem !important;
        }
    </style>

    <div>
        <h1 class="text-2xl font-semibold">{{ __('Create Bata Report') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Submit a report for an issue that needs administrative follow-up.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Reported User') }}</span>
                </div>
                <div wire:ignore>
                    <div x-data="{
                        tomSelectInstance: null,
                        init() {
                            this.tomSelectInstance = new TomSelect(this.$refs.select, {
                                create: false,
                                sortField: { field: 'text', direction: 'asc' },
                                onChange: (value) => {
                                    $wire.set('reported_user_id', value);
                                }
                            });
                            this.tomSelectInstance.setValue(@js($reported_user_id), true);
                            $watch('$wire.reported_user_id', (value) => {
                                if (this.tomSelectInstance.getValue() !== value) {
                                    this.tomSelectInstance.setValue(value, true);
                                }
                            });
                        }
                    }">
                        <select x-ref="select" class="select select-bordered w-full">
                            <option value="">{{ __('Select reported user') }}</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <x-input-error :messages="$errors->get('reported_user_id')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Category') }}</span>
                </div>
                <select wire:model="category" class="select select-bordered w-full">
                    @foreach (App\Models\BataReport::CATEGORIES as $categoryOption)
                        <option value="{{ $categoryOption }}">{{ str($categoryOption)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Description') }}</span>
                </div>
                <textarea wire:model="description" class="textarea textarea-bordered min-h-40 w-full"></textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('bata-reports.index') }}" class="btn btn-ghost" wire:navigate>{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Submit Report') }}</button>
            </div>
        </form>
    </div>
</div>
