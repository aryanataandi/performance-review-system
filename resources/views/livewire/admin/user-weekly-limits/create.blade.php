<?php

use App\Models\User;
use App\Models\UserWeeklyLimit;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $user_id = '';
    public string $cendol_limit_per_week = '5';
    public string $bata_limit_per_week = '2';
    public bool $is_active = true;
    public string $notes = '';

    public function save(): void
    {
        $validated = $this->validate([
            'user_id' => ['required', 'integer', 'exists:users,id', 'unique:user_weekly_limits,user_id'],
            'cendol_limit_per_week' => ['required', 'integer', 'min:0', 'max:100'],
            'bata_limit_per_week' => ['required', 'integer', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        UserWeeklyLimit::create($validated);

        session()->flash('success', 'User weekly limit created successfully.');

        $this->redirect(route('admin.user-weekly-limits.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'users' => User::query()->orderBy('name')->get(),
        ];
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Add Weekly Limit') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Create custom weekly cendol and bata limits for a user.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <label class="form-control w-full">
                <div class="label"><span class="label-text">{{ __('User') }}</span></div>
                <select wire:model="user_id" class="select select-bordered w-full">
                    <option value="">{{ __('Select user') }}</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} - {{ $user->email }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
            </label>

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
