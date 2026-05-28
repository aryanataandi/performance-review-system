<?php

use App\Models\Question;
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
        $question = Question::findOrFail($id);

        $question->delete();

        session()->flash('success', 'Question deleted successfully.');
    }

    public function with(): array
    {
        return [
            'questions' => Question::query()
                ->with('competency')
                ->when($this->search !== '', fn ($query) => $query->where('question', 'like', '%'.$this->search.'%'))
                ->latest()
                ->paginate(10),
        ];
    }
}; ?>

<div class="space-y-6" x-data="{ deleteModalOpen: false, deleteId: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Questions') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage 360 review question master data.') }}</p>
        </div>

        <a href="{{ route('admin.questions.create') }}" class="btn btn-primary" wire:navigate>
            {{ __('Add Question') }}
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
                class="input input-bordered w-full sm:max-w-sm"
                placeholder="{{ __('Search question...') }}"
            />

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Question') }}</th>
                            <th>{{ __('Competency') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Weight') }}</th>
                            <th>{{ __('Active') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($questions as $question)
                            <tr wire:key="question-{{ $question->id }}">
                                <td class="max-w-lg font-medium">{{ $question->question }}</td>
                                <td>{{ $question->competency?->name ?: '-' }}</td>
                                <td>
                                    <span class="badge badge-outline">{{ str($question->type)->replace('_', ' ')->title() }}</span>
                                </td>
                                <td>{{ $question->weight }}</td>
                                <td>
                                    <span class="badge {{ $question->is_active ? 'badge-success' : 'badge-ghost' }}">
                                        {{ $question->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td>{{ $question->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.questions.edit', $question) }}" class="btn btn-ghost btn-sm" wire:navigate>
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-error"
                                            @click="deleteId = {{ $question->id }}; deleteModalOpen = true"
                                        >
                                            {{ __('Delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center opacity-70">
                                    {{ __('No questions found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $questions->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Hapus -->
    <dialog class="modal" :class="deleteModalOpen ? 'modal-open' : ''">
        <div class="modal-box">
            <h3 class="font-bold text-lg text-error">{{ __('Confirm Deletion') }}</h3>
            <p class="py-4">{{ __('Are you sure you want to delete this question? This action cannot be undone.') }}</p>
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
