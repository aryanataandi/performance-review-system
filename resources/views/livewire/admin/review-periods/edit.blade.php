<?php

use App\Models\ReviewPeriod;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public ReviewPeriod $reviewPeriod;
    public string $name = '';
    public string $start_date = '';
    public string $end_date = '';
    public string $status = '';

    public function mount(ReviewPeriod $reviewPeriod): void
    {
        $this->reviewPeriod = $reviewPeriod;
        $this->name = $reviewPeriod->name;
        $this->start_date = $reviewPeriod->start_date->format('Y-m-d');
        $this->end_date = $reviewPeriod->end_date->format('Y-m-d');
        $this->status = $reviewPeriod->status;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('review_periods', 'name')->ignore($this->reviewPeriod->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(ReviewPeriod::STATUSES)],
        ]);

        $this->reviewPeriod->update($validated);

        session()->flash('success', 'Review period updated successfully.');

        $this->redirect(route('admin.review-periods.index'), navigate: true);
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Edit Review Period') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Update 360 degree review cycle data.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Name') }}</span>
                </div>
                <input wire:model="name" type="text" class="input input-bordered w-full" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="form-control w-full">
                    <div class="label">
                        <span class="label-text">{{ __('Start Date') }}</span>
                    </div>
                    <input wire:model="start_date" type="date" class="input input-bordered w-full" required />
                    <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                </label>

                <label class="form-control w-full">
                    <div class="label">
                        <span class="label-text">{{ __('End Date') }}</span>
                    </div>
                    <input wire:model="end_date" type="date" class="input input-bordered w-full" required />
                    <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                </label>
            </div>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Status') }}</span>
                </div>
                <select wire:model="status" class="select select-bordered w-full" required>
                    @foreach (ReviewPeriod::STATUSES as $status)
                        <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('status')" class="mt-2" />
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.review-periods.index') }}" class="btn btn-ghost" wire:navigate>
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary">
                    {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>
