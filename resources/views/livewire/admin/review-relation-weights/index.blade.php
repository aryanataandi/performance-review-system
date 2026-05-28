<?php

use App\Models\ReviewRelationWeight;
use App\Services\ReviewSummaryRecalculator;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        ReviewRelationWeight::findOrFail($id)->delete();
        app(ReviewSummaryRecalculator::class)->recalculateAll();

        session()->flash('success', 'Review relation weight deleted successfully.');
    }

    public function with(): array
    {
        return [
            'weights' => ReviewRelationWeight::query()
                ->when($this->search !== '', fn ($query) => $query->where('reviewer_relation', 'like', '%'.$this->search.'%'))
                ->orderBy('reviewer_relation')
                ->paginate(10),
        ];
    }
}; ?>

<div class="space-y-6" x-data="{ deleteModalOpen: false, deleteId: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Relation Weights') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage final score weights for each reviewer relation.') }}</p>
        </div>

        <a href="{{ route('admin.review-relation-weights.create') }}" class="btn btn-primary" wire:navigate>
            {{ __('Add Weight') }}
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <input
                wire:model.live.debounce.300ms="search"
                type="search"
                class="input input-bordered w-full md:max-w-sm"
                placeholder="{{ __('Search relation...') }}"
            />

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Reviewer Relation') }}</th>
                            <th>{{ __('Weight') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Updated At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($weights as $weight)
                            <tr wire:key="review-relation-weight-{{ $weight->id }}">
                                <td>{{ str($weight->reviewer_relation)->replace('_', ' ')->title() }}</td>
                                <td>{{ number_format((float) $weight->weight, 2) }}%</td>
                                <td>
                                    <span class="badge {{ $weight->is_active ? 'badge-success' : 'badge-ghost' }}">
                                        {{ $weight->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td>{{ $weight->updated_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.review-relation-weights.edit', $weight) }}" class="btn btn-ghost btn-sm" wire:navigate>
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-error"
                                            @click="deleteId = {{ $weight->id }}; deleteModalOpen = true"
                                        >
                                            {{ __('Delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center opacity-70">
                                    {{ __('No relation weights found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $weights->links() }}</div>
        </div>
    </div>

    <dialog class="modal" :class="deleteModalOpen ? 'modal-open' : ''">
        <div class="modal-box">
            <h3 class="font-bold text-lg text-error">{{ __('Confirm Deletion') }}</h3>
            <p class="py-4">{{ __('Are you sure you want to delete this relation weight?') }}</p>
            <div class="modal-action">
                <button type="button" class="btn" @click="deleteModalOpen = false">{{ __('Cancel') }}</button>
                <button type="button" class="btn btn-error" @click="$wire.delete(deleteId); deleteModalOpen = false">{{ __('Yes, Delete') }}</button>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button type="button" @click="deleteModalOpen = false">close</button>
        </form>
    </dialog>
</div>
