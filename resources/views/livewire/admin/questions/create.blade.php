<?php

use App\Models\Competency;
use App\Models\Question;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public string $competency_id = '';

    public string $question = '';

    public string $type = Question::TYPE_RATING;

    public string $weight = '1';

    public bool $is_active = true;

    public function save(): void
    {
        $validated = $this->validate([
            'competency_id' => ['required', 'integer', 'exists:competencies,id'],
            'question' => ['required', 'string', 'max:2000'],
            'type' => ['required', Rule::in(Question::TYPES)],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        Question::create($validated);

        session()->flash('success', 'Question created successfully.');

        $this->redirect(route('admin.questions.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'competencies' => Competency::query()->orderBy('name')->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Add Question') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Create a new 360 review question.') }}</p>
    </div>

    @if ($competencies->isEmpty())
        <div class="alert alert-warning">
            <span>{{ __('Create a competency before adding questions.') }}</span>
        </div>
    @endif

    <form wire:submit="save" class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <label class="form-control">
                <span class="label-text">{{ __('Competency') }}</span>
                <select wire:model="competency_id" class="select select-bordered">
                    <option value="">{{ __('Select competency') }}</option>
                    @foreach ($competencies as $competency)
                        <option value="{{ $competency->id }}">{{ $competency->name }}</option>
                    @endforeach
                </select>
                @error('competency_id')
                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                @enderror
            </label>

            <label class="form-control">
                <span class="label-text">{{ __('Question') }}</span>
                <textarea wire:model="question" class="textarea textarea-bordered min-h-32" placeholder="{{ __('Write the question...') }}"></textarea>
                @error('question')
                    <span class="mt-1 text-sm text-error">{{ $message }}</span>
                @enderror
            </label>

            <div class="grid gap-4 md:grid-cols-3">
                <label class="form-control">
                    <span class="label-text">{{ __('Type') }}</span>
                    <select wire:model="type" class="select select-bordered">
                        @foreach (App\Models\Question::TYPES as $typeOption)
                            <option value="{{ $typeOption }}">{{ str($typeOption)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                    @error('type')
                        <span class="mt-1 text-sm text-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="form-control">
                    <span class="label-text">{{ __('Weight') }}</span>
                    <input wire:model="weight" type="number" min="0" max="100" step="0.01" class="input input-bordered" />
                    @error('weight')
                        <span class="mt-1 text-sm text-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="form-control justify-end">
                    <span class="label-text">{{ __('Active') }}</span>
                    <input wire:model="is_active" type="checkbox" class="toggle toggle-primary mt-3" />
                    @error('is_active')
                        <span class="mt-1 text-sm text-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.questions.index') }}" class="btn btn-ghost" wire:navigate>
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary" @disabled($competencies->isEmpty())>
                    {{ __('Save') }}
                </button>
            </div>
        </div>
    </form>
</div>
