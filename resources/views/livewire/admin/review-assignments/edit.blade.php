<?php

use App\Models\ReviewAssignment;
use App\Models\ReviewPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public ReviewAssignment $reviewAssignment;

    public string $review_period_id = '';

    public string $reviewee_id = '';

    public string $status = '';

    public array $reviewers = [];

    public array $deleted_assignment_ids = [];

    public function mount(ReviewAssignment $reviewAssignment): void
    {
        $this->reviewAssignment = $reviewAssignment;
        $this->review_period_id = (string) $reviewAssignment->review_period_id;
        $this->reviewee_id = (string) $reviewAssignment->reviewee_id;
        $this->status = $reviewAssignment->status;

        $assignments = ReviewAssignment::query()
            ->where('review_period_id', $reviewAssignment->review_period_id)
            ->where('reviewee_id', $reviewAssignment->reviewee_id)
            ->with('reviewer')
            ->orderBy('id')
            ->get();

        $this->reviewers = $assignments
            ->map(fn (ReviewAssignment $assignment) => [
                'id' => (string) Str::uuid(),
                'assignment_id' => $assignment->id,
                'user_id' => (string) $assignment->reviewer_id,
                'relation' => $assignment->relation,
                'notes' => $assignment->notes ?? '',
            ])
            ->values()
            ->all();
    }

    public function addReviewer(): void
    {
        $this->reviewers[] = [
            'id' => (string) Str::uuid(),
            'assignment_id' => null,
            'user_id' => '',
            'relation' => ReviewAssignment::RELATION_PEER,
            'notes' => '',
        ];
    }

    public function removeReviewer(string $rowId): void
    {
        $reviewer = collect($this->reviewers)->firstWhere('id', $rowId);

        if (! empty($reviewer['assignment_id'])) {
            $this->deleted_assignment_ids[] = $reviewer['assignment_id'];
        }

        $this->reviewers = collect($this->reviewers)
            ->reject(fn ($reviewer) => $reviewer['id'] === $rowId)
            ->values()
            ->all();

        if (empty($this->reviewers)) {
            $this->addReviewer();
        }
    }

    public function updateReviewerUserId(string $rowId, string $userId): void
    {
        $index = collect($this->reviewers)->search(fn ($reviewer) => $reviewer['id'] === $rowId);

        if ($index === false) {
            return;
        }

        if ($this->reviewers[$index]['user_id'] !== $userId) {
            $this->reviewers[$index]['user_id'] = $userId;
            $this->autoSelectRelation($rowId);
        }
    }

    public function autoSelectRelation(string $rowId): void
    {
        $index = collect($this->reviewers)->search(fn ($reviewer) => $reviewer['id'] === $rowId);

        if ($index === false || ! $this->reviewee_id || empty($this->reviewers[$index]['user_id'])) {
            return;
        }

        $reviewee = User::find($this->reviewee_id);
        $reviewer = User::find($this->reviewers[$index]['user_id']);

        if (! $reviewee || ! $reviewer) {
            return;
        }

        if ($reviewee->id === $reviewer->id) {
            $this->reviewers[$index]['relation'] = ReviewAssignment::RELATION_SELF;

            return;
        }

        $reviewerIsManager = $reviewer->hasRole('manager');
        $revieweeIsManager = $reviewee->hasRole('manager');

        if ($reviewerIsManager && ! $revieweeIsManager) {
            $this->reviewers[$index]['relation'] = ReviewAssignment::RELATION_MANAGER;
        } elseif (! $reviewerIsManager && $revieweeIsManager) {
            $this->reviewers[$index]['relation'] = ReviewAssignment::RELATION_SUBORDINATE;
        } else {
            $this->reviewers[$index]['relation'] = ReviewAssignment::RELATION_PEER;
        }
    }

    public function updatedRevieweeId(): void
    {
        foreach ($this->reviewers as $reviewer) {
            $this->autoSelectRelation($reviewer['id']);
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'review_period_id' => ['required', 'integer', 'exists:review_periods,id'],
            'reviewee_id' => ['required', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(ReviewAssignment::STATUSES)],
            'reviewers' => ['required', 'array', 'min:1'],
            'reviewers.*.assignment_id' => ['nullable', 'integer', 'exists:review_assignments,id'],
            'reviewers.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'reviewers.*.relation' => ['required', Rule::in(ReviewAssignment::RELATIONS)],
            'reviewers.*.notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'reviewers.*.user_id.required' => 'The reviewer field is required.',
            'reviewers.*.user_id.exists' => 'The selected reviewer is invalid.',
            'reviewers.*.relation.required' => 'The relation field is required.',
            'reviewers.*.relation.in' => 'The selected relation is invalid.',
            'reviewers.*.notes.max' => 'The notes may not be greater than 2000 characters.',
        ]);

        $reviewerIds = collect($validated['reviewers'])->pluck('user_id');

        if ($reviewerIds->duplicates()->isNotEmpty()) {
            $this->addError('reviewers', 'You cannot add the same reviewer multiple times.');

            return;
        }

        foreach ($validated['reviewers'] as $index => $reviewer) {
            $reviewerId = (int) $reviewer['user_id'];
            $revieweeId = (int) $validated['reviewee_id'];
            $isSelf = $reviewerId === $revieweeId;

            if ($isSelf && $reviewer['relation'] !== ReviewAssignment::RELATION_SELF) {
                $this->addError("reviewers.{$index}.relation", 'Relation must be self when reviewer and reviewee are the same user.');

                return;
            }

            if (! $isSelf && $reviewer['relation'] === ReviewAssignment::RELATION_SELF) {
                $this->addError("reviewers.{$index}.relation", 'Self relation can only be used when reviewer and reviewee are the same user.');

                return;
            }

            $duplicateQuery = ReviewAssignment::query()
                ->where('review_period_id', $validated['review_period_id'])
                ->where('reviewer_id', $reviewerId)
                ->where('reviewee_id', $revieweeId)
                ->where('relation', $reviewer['relation']);

            if (! empty($reviewer['assignment_id'])) {
                $duplicateQuery->whereKeyNot($reviewer['assignment_id']);
            }

            if ($duplicateQuery->exists()) {
                $this->addError("reviewers.{$index}.user_id", 'This review assignment already exists.');

                return;
            }
        }

        DB::transaction(function () use ($validated) {
            foreach (array_unique($this->deleted_assignment_ids) as $assignmentId) {
                $assignment = ReviewAssignment::find($assignmentId);

                if (! $assignment) {
                    continue;
                }

                if ($assignment->responses()->exists()) {
                    throw ValidationException::withMessages([
                        'reviewers' => 'Assignment with responses cannot be removed from this batch.',
                    ]);
                }

                $assignment->delete();
            }

            foreach ($validated['reviewers'] as $reviewer) {
                $payload = [
                    'review_period_id' => $validated['review_period_id'],
                    'reviewee_id' => $validated['reviewee_id'],
                    'reviewer_id' => $reviewer['user_id'],
                    'relation' => $reviewer['relation'],
                    'status' => $validated['status'],
                    'notes' => $reviewer['notes'] ?? null,
                    'assigned_by' => auth()->id(),
                ];

                if (! empty($reviewer['assignment_id'])) {
                    ReviewAssignment::query()
                        ->whereKey($reviewer['assignment_id'])
                        ->update($payload);
                } else {
                    ReviewAssignment::create($payload);
                }
            }
        });

        session()->flash('success', 'Review assignments updated successfully.');

        $this->redirect(route('admin.review-assignments.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'reviewPeriods' => ReviewPeriod::query()->latest()->get(),
            'users' => User::query()->orderBy('name')->get(),
            'relations' => ReviewAssignment::RELATIONS,
            'statuses' => ReviewAssignment::STATUSES,
        ];
    }
}; ?>

<div class="space-y-6">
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
        <h1 class="text-2xl font-semibold">{{ __('Edit Review Assignments (Batch)') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Update multiple reviewers for a single reviewee at once.') }}</p>
    </div>

    <form wire:submit="save" class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-6">
            <div class="grid gap-4 md:grid-cols-2">
                <label class="form-control">
                    <span class="label-text mb-1">{{ __('Review Period') }}</span>
                    <select wire:model="review_period_id" class="select select-bordered">
                        <option value="">{{ __('Select review period') }}</option>
                        @foreach ($reviewPeriods as $reviewPeriod)
                            <option value="{{ $reviewPeriod->id }}">{{ $reviewPeriod->name }}</option>
                        @endforeach
                    </select>
                    @error('review_period_id')
                        <span class="mt-1 text-sm text-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="form-control">
                    <span class="label-text mb-1">{{ __('Status') }}</span>
                    <select wire:model="status" class="select select-bordered">
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption }}">{{ str($statusOption)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                    @error('status')
                        <span class="mt-1 text-sm text-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <div class="form-control">
                <span class="label-text mb-1">{{ __('Reviewee') }}</span>
                <div wire:ignore>
                    <div x-data="{
                        tomSelectInstance: null,
                        init() {
                            this.tomSelectInstance = new TomSelect(this.$refs.select, {
                                create: false,
                                sortField: { field: 'text', direction: 'asc' },
                                onChange: (value) => {
                                    $wire.set('reviewee_id', value);
                                }
                            });
                            this.tomSelectInstance.setValue(@js($reviewee_id), true);
                            $watch('$wire.reviewee_id', (value) => {
                                if (this.tomSelectInstance.getValue() !== value) {
                                    this.tomSelectInstance.setValue(value, true);
                                }
                            });
                        }
                    }">
                        <select x-ref="select" class="select select-bordered w-full">
                            <option value="">{{ __('Select reviewee') }}</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @error('reviewee_id')
                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="rounded-lg border border-base-300 bg-base-50 p-4">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <span class="text-lg font-semibold">{{ __('Reviewers') }}</span>
                    <button type="button" wire:click="addReviewer" class="btn btn-primary btn-sm btn-outline">
                        + {{ __('Add Reviewer') }}
                    </button>
                </div>

                @error('reviewers')
                    <div class="alert alert-error mb-4">
                        <span>{{ $message }}</span>
                    </div>
                @enderror

                <div class="space-y-4">
                    @foreach ($reviewers as $index => $reviewer)
                        <div wire:key="reviewer-row-{{ $reviewer['id'] }}" class="relative grid items-end gap-4 rounded-lg border border-base-200 bg-base-100 p-4 shadow-sm md:grid-cols-12">
                            <div class="form-control md:col-span-5">
                                <span class="label-text mb-1">{{ __('Reviewer') }}</span>
                                <div wire:ignore>
                                    <div x-data="{
                                        tomSelectInstance: null,
                                        init() {
                                            this.tomSelectInstance = new TomSelect(this.$refs.select, {
                                                create: false,
                                                sortField: { field: 'text', direction: 'asc' },
                                                onChange: (value) => {
                                                    $wire.updateReviewerUserId('{{ $reviewer['id'] }}', value);
                                                }
                                            });
                                            this.tomSelectInstance.setValue(@js($reviewer['user_id']), true);
                                            $watch('$wire.reviewers.{{ $index }}.user_id', (value) => {
                                                if (this.tomSelectInstance.getValue() !== value) {
                                                    this.tomSelectInstance.setValue(value, true);
                                                }
                                            });
                                        }
                                    }">
                                        <select x-ref="select" class="select select-bordered w-full">
                                            <option value="">{{ __('Select reviewer') }}</option>
                                            @foreach ($users as $user)
                                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @error("reviewers.{$index}.user_id")
                                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-control md:col-span-3">
                                <span class="label-text mb-1">{{ __('Relation') }}</span>
                                <select wire:key="relation-{{ $reviewer['id'] }}" wire:model="reviewers.{{ $index }}.relation" class="select select-bordered w-full">
                                    @foreach ($relations as $relationOption)
                                        <option value="{{ $relationOption }}">{{ str($relationOption)->replace('_', ' ')->title() }}</option>
                                    @endforeach
                                </select>
                                @error("reviewers.{$index}.relation")
                                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-control md:col-span-3">
                                <span class="label-text mb-1">{{ __('Notes') }}</span>
                                <input wire:key="notes-{{ $reviewer['id'] }}" type="text" wire:model="reviewers.{{ $index }}.notes" class="input input-bordered w-full" placeholder="{{ __('Optional notes') }}" />
                                @error("reviewers.{$index}.notes")
                                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="flex justify-end pb-1 md:col-span-1">
                                <button type="button" wire:click="removeReviewer('{{ $reviewer['id'] }}')" class="btn btn-error btn-square btn-outline btn-sm" title="{{ __('Remove') }}">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.review-assignments.index') }}" class="btn btn-ghost" wire:navigate>
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary">
                    {{ __('Save Batch Assignment') }}
                </button>
            </div>
        </div>
    </form>
</div>
