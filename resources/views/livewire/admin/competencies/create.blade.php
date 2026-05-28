<?php

use App\Models\Competency;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $name = '';
    public string $description = '';

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', 'unique:competencies,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Competency::create($validated);

        session()->flash('success', 'Competency created successfully.');

        $this->redirect(route('admin.competencies.index'), navigate: true);
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Add Competency') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Create a new competency master record.') }}</p>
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

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Description') }}</span>
                </div>
                <textarea wire:model="description" class="textarea textarea-bordered min-h-28 w-full"></textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.competencies.index') }}" class="btn btn-ghost" wire:navigate>
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary">
                    {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>
