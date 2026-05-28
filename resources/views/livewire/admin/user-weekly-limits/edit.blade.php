<?php

use App\Models\UserWeeklyLimit;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public UserWeeklyLimit $userWeeklyLimit;
    public string $cendol_limit_per_week = '';
    public string $bata_limit_per_week = '';
    public bool $is_active = true;
    public string $notes = '';

    public function mount(UserWeeklyLimit $userWeeklyLimit): void
    {
        $this->userWeeklyLimit = $userWeeklyLimit;
        $this->cendol_limit_per_week = (string) $userWeeklyLimit->cendol_limit_per_week;
        $this->bata_limit_per_week = (string) $userWeeklyLimit->bata_limit_per_week;
        $this->is_active = $userWeeklyLimit->is_active;
        $this->notes = $userWeeklyLimit->notes ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'cendol_limit_per_week' => ['required', 'integer', 'min:0', 'max:100'],
            'bata_limit_per_week' => ['required', 'integer', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->userWeeklyLimit->update($validated);

        session()->flash('success', 'User weekly limit updated successfully.');

        $this->redirect(route('admin.user-weekly-limits.index'), navigate: true);
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Edit Weekly Limit') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Update custom weekly cendol and bata limits.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <div class="rounded-box bg-base-200 p-4 text-sm">
                <div class="font-medium">{{ $userWeeklyLimit->user?->name }}</div>
                <div class="opacity-70">{{ $userWeeklyLimit->user?->email }}</div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="form-control w-full">
                    <div class="label"><span class="label-text">{{ __('Cendol Limit Per Week') }}</span></div>
                    <input wire:model="cendol_limit_per_week" type="number" min="0" max="100" class="input input-bordered w-full" />
                    <x-input-error :messages="$errors->get('cendol_limit_per_week')" class="mt-2" />
                </label>

                <label class="form-control w-full">
                    <div class="label"><span class="label-text">{{ __('Bata Limit Per Week') }}</span></div>
                    <input wire:model="bata_limit_per_week" type="number" min="0" max="100" class="input input-bordered w-full" />
                    <x-input-error :messages="$errors->get('bata_limit_per_week')" class="mt-2" />
                </label>
            </div>

            <label class="form-control w-full">
                <div class="label"><span class="label-text">{{ __('Notes') }}</span></div>
                <textarea wire:model="notes" class="textarea textarea-bordered min-h-28 w-full"></textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
            </label>

            <label class="label cursor-pointer justify-start gap-3">
                <input wire:model="is_active" type="checkbox" class="toggle toggle-primary" />
                <span class="label-text">{{ __('Active') }}</span>
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.user-weekly-limits.index') }}" class="btn btn-ghost" wire:navigate>{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
