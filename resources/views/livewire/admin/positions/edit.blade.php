<?php

use App\Models\Department;
use App\Models\Position;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public Position $position;
    public string $department_id = '';
    public string $name = '';
    public string $description = '';

    public function mount(Position $position): void
    {
        $this->position = $position;
        $this->department_id = (string) $position->department_id;
        $this->name = $position->name;
        $this->description = $position->description ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('positions', 'name')
                    ->where('department_id', $this->department_id)
                    ->ignore($this->position->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->position->update($validated);

        session()->flash('success', 'Position updated successfully.');

        $this->redirect(route('admin.positions.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'departments' => Department::query()->orderBy('name')->get(),
        ];
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Edit Position') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Update position master data.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Department') }}</span>
                </div>
                <select wire:model="department_id" class="select select-bordered w-full" required>
                    <option value="">{{ __('Select department') }}</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Position Name') }}</span>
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
                <a href="{{ route('admin.positions.index') }}" class="btn btn-ghost" wire:navigate>
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary">
                    {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>
