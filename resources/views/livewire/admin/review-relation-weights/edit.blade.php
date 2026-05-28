<?php

use App\Models\ReviewAssignment;
use App\Models\ReviewRelationWeight;
use App\Services\ReviewSummaryRecalculator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public ReviewRelationWeight $reviewRelationWeight;

    public string $reviewer_relation = '';

    public string $weight = '';

    public bool $is_active = true;

    public function mount(ReviewRelationWeight $reviewRelationWeight): void
    {
        $this->reviewRelationWeight = $reviewRelationWeight;
        $this->reviewer_relation = $reviewRelationWeight->reviewer_relation;
        $this->weight = (string) $reviewRelationWeight->weight;
        $this->is_active = $reviewRelationWeight->is_active;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'reviewer_relation' => [
                'required',
                Rule::in(ReviewAssignment::RELATIONS),
                Rule::unique('review_relation_weights', 'reviewer_relation')->ignore($this->reviewRelationWeight->id),
            ],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $this->reviewRelationWeight->update($validated);
        app(ReviewSummaryRecalculator::class)->recalculateAll();

        session()->flash('success', 'Review relation weight updated successfully.');

        $this->redirectRoute('admin.review-relation-weights.index', navigate: true);
    }

    public function with(): array
    {
        return [
            'relations' => ReviewAssignment::RELATIONS,
        ];
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Edit Relation Weight') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Update weighted contribution for a reviewer relation.') }}</p>
    </div>

    <form wire:submit="save" class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <label class="form-control">
                <span class="label-text mb-1">{{ __('Reviewer Relation') }}</span>
                <select wire:model="reviewer_relation" class="select select-bordered">
                    <option value="">{{ __('Select relation') }}</option>
                    @foreach ($relations as $relation)
                        <option value="{{ $relation }}">{{ str($relation)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                @error('reviewer_relation')
                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="form-control">
                <span class="label-text mb-1">{{ __('Weight') }}</span>
                <input wire:model="weight" type="number" min="0" max="100" step="0.01" class="input input-bordered" />
                @error('weight')
                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="label cursor-pointer justify-start gap-3">
                <input wire:model="is_active" type="checkbox" class="toggle toggle-primary" />
                <span class="label-text">{{ __('Active') }}</span>
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.review-relation-weights.index') }}" class="btn btn-ghost" wire:navigate>{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
            </div>
        </div>
    </form>
</div>
