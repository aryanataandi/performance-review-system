<?php

use App\Models\Competency;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public Competency $competency;
    public string $name = '';
    public string $description = '';

    public function mount(Competency $competency): void
    {
        $this->competency = $competency;
        $this->name = $competency->name;
        $this->description = $competency->description ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('competencies', 'name')->ignore($this->competency->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->competency->update($validated);

        session()->flash('success', 'Competency updated successfully.');

        $this->redirect(route('admin.competencies.index'), navigate: true);
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Edit Competency') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Update competency master data.') }}</p>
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
