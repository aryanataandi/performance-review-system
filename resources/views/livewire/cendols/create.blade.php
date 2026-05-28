<?php

use App\Models\Cendol;
use App\Models\User;
use App\Services\WeeklyUserLimitService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $receiver_id = '';

    public string $category = Cendol::CATEGORY_TEAMWORK;

    public string $message = '';

    public function save(): void
    {
        $limitService = app(WeeklyUserLimitService::class);
        $validated = $this->validate([
            'receiver_id' => ['required', 'integer', 'exists:users,id'],
            'category' => ['required', Rule::in(Cendol::CATEGORIES)],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        if ((int) $validated['receiver_id'] === auth()->id()) {
            $this->addError('receiver_id', 'You cannot give cendol to yourself.');

            return;
        }

        $user = auth()->user()->loadMissing('weeklyLimit');

        if ($limitService->cendolUsed($user) >= $limitService->cendolLimit($user)) {
            $this->addError('receiver_id', 'Weekly Beri Cendol limit reached.');

            return;
        }

        Cendol::create([
            'giver_id' => $user->id,
            'receiver_id' => $validated['receiver_id'],
            'category' => $validated['category'],
            'message' => $validated['message'],
            'week_start_date' => $limitService->weekStartDate(),
        ]);

        session()->flash('success', 'Cendol sent successfully.');

        $this->redirect(route('cendols.index'), navigate: true);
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
        <h1 class="text-2xl font-semibold">{{ __('Give Cendol') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Send appreciation to a teammate for something worth celebrating.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Receiver') }}</span>
                </div>
                <div wire:ignore>
                    <div x-data="{
                        tomSelectInstance: null,
                        init() {
                            this.tomSelectInstance = new TomSelect(this.$refs.select, {
                                create: false,
                                sortField: { field: 'text', direction: 'asc' },
                                onChange: (value) => {
                                    $wire.set('receiver_id', value);
                                }
                            });
                            this.tomSelectInstance.setValue(@js($receiver_id), true);
                            $watch('$wire.receiver_id', (value) => {
                                if (this.tomSelectInstance.getValue() !== value) {
                                    this.tomSelectInstance.setValue(value, true);
                                }
                            });
                        }
                    }">
                        <select x-ref="select" class="select select-bordered w-full">
                            <option value="">{{ __('Select receiver') }}</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <x-input-error :messages="$errors->get('receiver_id')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Category') }}</span>
                </div>
                <select wire:model="category" class="select select-bordered w-full">
                    @foreach (App\Models\Cendol::CATEGORIES as $categoryOption)
                        <option value="{{ $categoryOption }}">{{ str($categoryOption)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Message') }}</span>
                </div>
                <textarea wire:model="message" class="textarea textarea-bordered min-h-32 w-full"></textarea>
                <x-input-error :messages="$errors->get('message')" class="mt-2" />
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('cendols.index') }}" class="btn btn-ghost" wire:navigate>{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Send Cendol') }}</button>
            </div>
        </form>
    </div>
</div>
