<?php

use App\Models\ReviewAssignment;
use App\Models\ReviewPeriod;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $review_period_id = '';

    public string $relation = '';

    public string $status = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedReviewPeriodId(): void
    {
        $this->resetPage();
    }

    public function updatedRelation(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $assignment = ReviewAssignment::findOrFail($id);

        $assignment->delete();

        session()->flash('success', 'Review assignment deleted successfully.');
    }

    private function applyAssignmentFilters($query)
    {
        return $query
            ->when($this->search !== '', function ($query) {
                $query->where(function ($query) {
                    $query
                        ->whereHas('reviewer', fn ($query) => $query
                            ->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%'))
                        ->orWhereHas('reviewee', fn ($query) => $query
                            ->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->review_period_id !== '', fn ($query) => $query->where('review_period_id', $this->review_period_id))
            ->when($this->relation !== '', fn ($query) => $query->where('relation', $this->relation))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status));
    }

    public function with(): array
    {
        $assignmentFilter = fn ($query) => $this->applyAssignmentFilters($query);

        return [
            'revieweeGroups' => User::query()
                ->whereHas('reviewAssignmentsReceived', $assignmentFilter)
                ->with([
                    'reviewAssignmentsReceived' => function ($query) use ($assignmentFilter) {
                        $assignmentFilter($query);

                        $query
                            ->with(['reviewPeriod', 'reviewer'])
                            ->latest();
                    },
                ])
                ->withCount([
                    'reviewAssignmentsReceived as assignments_count' => $assignmentFilter,
                ])
                ->orderBy('name')
                ->paginate(10),
            'reviewPeriods' => ReviewPeriod::query()->latest()->get(),
            'relations' => ReviewAssignment::RELATIONS,
            'statuses' => ReviewAssignment::STATUSES,
        ];
    }
}; ?>

<div class="space-y-6" x-data="{ deleteModalOpen: false, deleteId: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Review Assignments') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage reviewer and reviewee assignments for 360 reviews.') }}</p>
        </div>

        <a href="{{ route('admin.review-assignments.create') }}" class="btn btn-primary" wire:navigate>
            {{ __('Add Assignment') }}
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <div class="grid gap-3 lg:grid-cols-4">
                <input
                    wire:model.live.debounce.300ms="search"
                    type="search"
                    class="input input-bordered w-full"
                    placeholder="{{ __('Search reviewer or reviewee...') }}"
                />

                <select wire:model.live="review_period_id" class="select select-bordered w-full">
                    <option value="">{{ __('All review periods') }}</option>
                    @foreach ($reviewPeriods as $reviewPeriod)
                        <option value="{{ $reviewPeriod->id }}">{{ $reviewPeriod->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="relation" class="select select-bordered w-full">
                    <option value="">{{ __('All relations') }}</option>
                    @foreach ($relations as $relationOption)
                        <option value="{{ $relationOption }}">{{ str($relationOption)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>

                <select wire:model.live="status" class="select select-bordered w-full">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}">{{ str($statusOption)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Review Period') }}</th>
                            <th>{{ __('Reviewer') }}</th>
                            <th>{{ __('Relation') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($revieweeGroups as $reviewee)
                            @php($firstAssignment = $reviewee->reviewAssignmentsReceived->first())
                            <tr wire:key="reviewee-group-{{ $reviewee->id }}" class="bg-base-200/70">
                                <td colspan="6">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <div class="font-semibold">{{ $reviewee->name }}</div>
                                            <div class="text-xs opacity-70">{{ $reviewee->email }}</div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="badge badge-outline">
                                                {{ trans_choice(':count assignment|:count assignments', $reviewee->assignments_count, ['count' => $reviewee->assignments_count]) }}
                                            </span>
                                            @if ($firstAssignment)
                                                <a href="{{ route('admin.review-assignments.edit', $firstAssignment) }}" class="btn btn-outline btn-sm" wire:navigate>
                                                    {{ __('Edit Batch') }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            @foreach ($reviewee->reviewAssignmentsReceived as $assignment)
                                <tr wire:key="review-assignment-{{ $assignment->id }}">
                                    <td>{{ $assignment->reviewPeriod?->name ?: '-' }}</td>
                                    <td>
                                        <div class="font-medium">{{ $assignment->reviewer?->name ?: '-' }}</div>
                                        <div class="text-xs opacity-70">{{ $assignment->reviewer?->email }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-outline">{{ str($assignment->relation)->replace('_', ' ')->title() }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $assignment->status === App\Models\ReviewAssignment::STATUS_ACTIVE ? 'badge-success' : 'badge-ghost' }}">
                                            {{ str($assignment->status)->replace('_', ' ')->title() }}
                                        </span>
                                    </td>
                                    <td>{{ $assignment->created_at->format('d M Y') }}</td>
                                    <td>
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('admin.review-assignments.edit', $assignment) }}" class="btn btn-ghost btn-sm" wire:navigate>
                                                {{ __('Edit Batch') }}
                                            </a>
                                            <button
                                                type="button"
                                                class="btn btn-ghost btn-sm text-error"
                                                @click="deleteId = {{ $assignment->id }}; deleteModalOpen = true"
                                            >
                                                {{ __('Delete') }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center opacity-70">
                                    {{ __('No review assignments found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $revieweeGroups->links() }}
            </div>
        </div>
    </div>

    <dialog class="modal" :class="deleteModalOpen ? 'modal-open' : ''">
        <div class="modal-box">
            <h3 class="font-bold text-lg text-error">{{ __('Confirm Deletion') }}</h3>
            <p class="py-4">{{ __('Are you sure you want to delete this review assignment? This action cannot be undone.') }}</p>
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
