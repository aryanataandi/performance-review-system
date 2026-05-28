<?php

use App\Models\ReviewAssignment;
use App\Models\ReviewPeriod;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $review_period_id = '';

    public string $reviewee_id = '';

    public string $status = ReviewAssignment::STATUS_DRAFT;

    public array $reviewers = [];

    public function mount(): void
    {
        $this->addReviewer();
    }

    public function addReviewer(): void
    {
        $this->reviewers[] = [
            'id' => uniqid(),
            'user_id' => '',
            'relation' => ReviewAssignment::RELATION_PEER,
            'notes' => '',
        ];
    }

    public function removeReviewer(string $rowId): void
    {
        $this->reviewers = array_filter($this->reviewers, fn($r) => $r['id'] !== $rowId);
        $this->reviewers = array_values($this->reviewers);
    }

    public function updateReviewerUserId(string $rowId, string $userId): void
    {
        $index = collect($this->reviewers)->search(fn($r) => $r['id'] === $rowId);
        if ($index !== false) {
            // BUG FIX: Hanya lakukan auto-select relation jika user_id benar-benar berubah
            $oldUserId = $this->reviewers[$index]['user_id'];
            if ($oldUserId !== $userId) {
                $this->reviewers[$index]['user_id'] = $userId;
                $this->autoSelectRelation($rowId);
            }
        }
    }

    public function autoSelectRelation(string $rowId): void
    {
        $index = collect($this->reviewers)->search(fn($r) => $r['id'] === $rowId);
        if ($index === false) {
            return;
        }

        if (!$this->reviewee_id || empty($this->reviewers[$index]['user_id'])) {
            return;
        }

        $reviewee = User::find($this->reviewee_id);
        $reviewer = User::find($this->reviewers[$index]['user_id']);

        if (!$reviewee || !$reviewer) {
            return;
        }

        if ($reviewee->id === $reviewer->id) {
            $this->reviewers[$index]['relation'] = ReviewAssignment::RELATION_SELF;
            return;
        }

        $reviewerIsManager = $reviewer->hasRole('manager');
        $revieweeIsManager = $reviewee->hasRole('manager');

        if ($reviewerIsManager && !$revieweeIsManager) {
            $this->reviewers[$index]['relation'] = ReviewAssignment::RELATION_MANAGER;
        } elseif (!$reviewerIsManager && $revieweeIsManager) {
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

        $reviewerIds = collect($this->reviewers)->pluck('user_id')->filter()->all();

        // 1. Check for duplicate reviewers in the input list
        if (count($reviewerIds) !== count(array_unique($reviewerIds))) {
            $this->addError('reviewers', 'You cannot add the same reviewer multiple times.');
            return;
        }

        // 2. Validate relations and duplicate assignments in DB
        foreach ($this->reviewers as $index => $rev) {
            $reviewerId = $rev['user_id'];
            $relation = $rev['relation'];

            if ($relation !== ReviewAssignment::RELATION_SELF && $reviewerId == $this->reviewee_id) {
                $this->addError("reviewers.{$index}.user_id", 'Reviewer and reviewee must be different unless relation is self.');
                return;
            }

            if ($relation === ReviewAssignment::RELATION_SELF && $reviewerId != $this->reviewee_id) {
                $this->addError("reviewers.{$index}.user_id", 'For self relation, reviewer and reviewee must be the same user.');
                return;
            }

            $duplicateExists = ReviewAssignment::query()
                ->where('review_period_id', $this->review_period_id)
                ->where('reviewer_id', $reviewerId)
                ->where('reviewee_id', $this->reviewee_id)
                ->where('relation', $relation)
                ->exists();

            if ($duplicateExists) {
                $this->addError("reviewers.{$index}.user_id", 'This review assignment already exists.');
                return;
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () {
            foreach ($this->reviewers as $rev) {
                ReviewAssignment::create([
                    'review_period_id' => $this->review_period_id,
                    'reviewee_id' => $this->reviewee_id,
                    'reviewer_id' => $rev['user_id'],
                    'relation' => $rev['relation'],
                    'status' => $this->status,
                    'notes' => $rev['notes'] ?? null,
                    'assigned_by' => auth()->id(),
                ]);
            }
        });

        session()->flash('success', 'Review assignments created successfully.');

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
        /* Memperbaiki tampilan TomSelect agar menyatu sempurna dengan DaisyUI */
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
            font-size: 0.875rem; /* Menyamakan ukuran teks DaisyUI */
        }
        .ts-wrapper.select.focus .ts-control {
            box-shadow: none !important;
        }
        .ts-wrapper.select .ts-control > input {
            font-size: 0.875rem !important;
        }
    </style>

    <div>
        <h1 class="text-2xl font-semibold">{{ __('Add Review Assignments (Batch)') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Assign multiple reviewers for a single reviewee at once.') }}</p>
    </div>

    @if ($reviewPeriods->isEmpty() || $users->isEmpty())
        <div class="alert alert-warning">
            <span>{{ __('Create at least one review period and one user before adding review assignments.') }}</span>
        </div>
    @endif

    <form wire:submit="save" class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-6">
            <!-- Review Period and Status -->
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

            <!-- Reviewee Selection (Searchable) -->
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

            <!-- Reviewers Table Repeater -->
            <div class="border border-base-300 rounded-lg p-4 bg-base-50">
                <div class="flex justify-between items-center mb-4">
                    <span class="font-semibold text-lg">{{ __('Reviewers') }}</span>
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
                        <div wire:key="reviewer-row-{{ $reviewer['id'] }}" class="grid gap-4 md:grid-cols-12 items-end border border-base-200 p-4 rounded-lg bg-base-100 shadow-sm relative">
                            
                            <!-- Select Reviewer (Searchable) -->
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

                            <!-- Select Relation -->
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

                            <!-- Input Notes -->
                            <div class="form-control md:col-span-3">
                                <span class="label-text mb-1">{{ __('Notes') }}</span>
                                <input wire:key="notes-{{ $reviewer['id'] }}" type="text" wire:model="reviewers.{{ $index }}.notes" class="input input-bordered w-full" placeholder="Optional notes" />
                                @error("reviewers.{$index}.notes")
                                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <!-- Remove Button -->
                            <div class="flex justify-end md:col-span-1 pb-1">
                                <button type="button" wire:click="removeReviewer('{{ $reviewer['id'] }}')" class="btn btn-error btn-square btn-outline btn-sm" @disabled(count($reviewers) <= 1) title="{{ __('Remove') }}">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Submit and Cancel Buttons -->
            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.review-assignments.index') }}" class="btn btn-ghost" wire:navigate>
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary" @disabled($reviewPeriods->isEmpty() || $users->isEmpty())>
                    {{ __('Save Assignments') }}
                </button>
            </div>
        </div>
    </form>
</div>
