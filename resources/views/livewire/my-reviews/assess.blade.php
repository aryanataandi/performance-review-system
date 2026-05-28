<?php

use App\Models\ReviewAssignment;
use App\Models\Competency;
use App\Models\Question;
use App\Models\ReviewResponse;
use App\Services\ReviewScoreCalculator;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.app')] class extends Component
{
    public ReviewAssignment $assignment;
    public array $scores = [];
    public array $comments = [];

    public function mount(ReviewAssignment $assignment): void
    {
        // 1. Validasi otorisasi & status penugasan
        if ($assignment->reviewer_id !== auth()->id() || $assignment->status !== ReviewAssignment::STATUS_ACTIVE) {
            abort(403, 'Unauthorized action or assignment is not active.');
        }

        $this->assignment = $assignment;

        // 2. Pre-populate input arrays untuk semua pertanyaan aktif
        $questions = Question::where('is_active', true)->get();
        foreach ($questions as $q) {
            if ($q->type === Question::TYPE_RATING || $q->type === Question::TYPE_YES_NO) {
                $this->scores[$q->id] = null;
            }
            $this->comments[$q->id] = '';
        }
    }

    public function save(): void
    {
        $questions = Question::where('is_active', true)->get();

        // 1. Bangun rules validasi dinamis
        $rules = [];
        $messages = [];
        foreach ($questions as $q) {
            if ($q->type === Question::TYPE_RATING) {
                $rules["scores.{$q->id}"] = ['required', 'integer', 'between:1,5'];
                $messages["scores.{$q->id}.required"] = __('Please rate this item.');
            } elseif ($q->type === Question::TYPE_YES_NO) {
                $rules["scores.{$q->id}"] = ['required', 'integer', 'in:1,5'];
                $messages["scores.{$q->id}.required"] = __('Please select Yes or No.');
            } elseif ($q->type === Question::TYPE_TEXT) {
                $rules["comments.{$q->id}"] = ['required', 'string', 'min:5', 'max:2000'];
                $messages["comments.{$q->id}.required"] = __('Please provide a written answer.');
                $messages["comments.{$q->id}.min"] = __('Answer must be at least 5 characters.');
            }
        }

        $this->validate($rules, $messages);

        // 2. Simpan penilaian menggunakan DB Transaction
        DB::transaction(function () use ($questions) {
            // Simpan detail jawaban
            foreach ($questions as $q) {
                ReviewResponse::create([
                    'review_assignment_id' => $this->assignment->id,
                    'question_id' => $q->id,
                    'score' => ($q->type !== Question::TYPE_TEXT) ? $this->scores[$q->id] : null,
                    'comment' => $this->comments[$q->id] !== '' ? $this->comments[$q->id] : null,
                ]);
            }

            // Update status tugas menjadi selesai
            $this->assignment->update([
                'status' => ReviewAssignment::STATUS_COMPLETED,
            ]);

            // Hitung dan update rekapitulasi nilai akhir reviewee
            app(ReviewScoreCalculator::class)->recalculateSummary(
                $this->assignment->review_period_id,
                $this->assignment->reviewee_id,
            );
        });

        session()->flash('success', __('Review submitted successfully. Thank you for your feedback!'));

        $this->redirect(route('my-reviews.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'competencies' => Competency::whereHas('questions', function ($q) {
                    $q->where('is_active', true);
                })
                ->with(['questions' => function ($q) {
                    $q->where('is_active', true);
                }])
                ->get(),
        ];
    }
}; ?>

<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('my-reviews.index') }}" class="btn btn-ghost btn-sm" wire:navigate>
            &larr; {{ __('Back to list') }}
        </a>
    </div>

    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Colleague Assessment Form') }}</h1>
            <p class="mt-1 text-sm opacity-70">
                {{ __('You are assessing') }} <strong class="text-base-content">{{ $assignment->reviewee->name }}</strong> 
                ({{ __('Relation:') }} <span class="capitalize">{{ $assignment->relation }}</span>) 
                {{ __('for period') }} <span class="font-medium">{{ $assignment->reviewPeriod->name }}</span>.
            </p>
        </div>
    </div>

    <!-- Info Banner -->
    <div class="alert alert-info shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="h-6 w-6 shrink-0 stroke-current"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <div>
            <h3 class="font-bold">{{ __('Assessment Instructions') }}</h3>
            <div class="text-xs">
                {{ __('Please give honest rating scores and constructive feedback to help your colleague develop. Rating scale: 1 (Poor) to 5 (Excellent).') }}
            </div>
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">
        @csrf
        @foreach ($competencies as $competency)
            <div class="card border border-base-300 bg-base-100 shadow-sm overflow-hidden" wire:key="competency-{{ $competency->id }}">
                <div class="bg-base-200/50 px-6 py-4 border-b border-base-300">
                    <h2 class="text-lg font-bold text-base-content">{{ $competency->name }}</h2>
                    @if ($competency->description)
                        <p class="text-sm opacity-70 mt-0.5">{{ $competency->description }}</p>
                    @endif
                </div>

                <div class="card-body divide-y divide-base-200 p-0">
                    @foreach ($competency->questions as $question)
                        <div class="p-6 space-y-4" wire:key="question-{{ $question->id }}">
                            <div class="flex items-start justify-between gap-4">
                                <span class="font-medium text-base-content text-base">{{ $question->question }}</span>
                            </div>

                            @if ($question->type === \App\Models\Question::TYPE_RATING)
                                <div class="space-y-3">
                                    <div class="flex flex-wrap gap-2 justify-between sm:justify-start sm:gap-6">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <label class="flex items-center gap-2 cursor-pointer py-1 px-3 rounded-lg border border-base-300 hover:bg-base-200 transition">
                                                <input 
                                                    type="radio" 
                                                    wire:model="scores.{{ $question->id }}" 
                                                    value="{{ $i }}" 
                                                    class="radio radio-primary radio-sm" 
                                                />
                                                <span class="text-sm font-semibold">{{ $i }}</span>
                                            </label>
                                        @endfor
                                    </div>
                                    <div class="flex justify-between text-xs opacity-60 max-w-md px-1">
                                        <span>1 ({{ __('Poor') }})</span>
                                        <span>2 ({{ __('Fair') }})</span>
                                        <span>3 ({{ __('Good') }})</span>
                                        <span>4 ({{ __('Very Good') }})</span>
                                        <span>5 ({{ __('Excellent') }})</span>
                                    </div>
                                    <x-input-error :messages="$errors->get('scores.'.$question->id)" />
                                </div>

                                <!-- Optional Comment for Rating -->
                                <div class="mt-2">
                                    <label class="label">
                                        <span class="label-text-alt opacity-70">{{ __('Additional feedback / comments (optional)') }}</span>
                                    </label>
                                    <textarea 
                                        wire:model="comments.{{ $question->id }}" 
                                        placeholder="{{ __('Share specific examples...') }}"
                                        class="textarea textarea-bordered textarea-sm w-full min-h-16"
                                    ></textarea>
                                    <x-input-error :messages="$errors->get('comments.'.$question->id)" />
                                </div>

                            @elseif ($question->type === \App\Models\Question::TYPE_YES_NO)
                                <div class="space-y-3">
                                    <div class="flex gap-4">
                                        <label class="flex items-center gap-2 cursor-pointer py-1 px-4 rounded-lg border border-base-300 hover:bg-base-200 transition">
                                            <input 
                                                type="radio" 
                                                wire:model="scores.{{ $question->id }}" 
                                                value="5" 
                                                class="radio radio-success radio-sm" 
                                            />
                                            <span class="text-sm font-semibold">{{ __('Yes') }}</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer py-1 px-4 rounded-lg border border-base-300 hover:bg-base-200 transition">
                                            <input 
                                                type="radio" 
                                                wire:model="scores.{{ $question->id }}" 
                                                value="1" 
                                                class="radio radio-error radio-sm" 
                                            />
                                            <span class="text-sm font-semibold">{{ __('No') }}</span>
                                        </label>
                                    </div>
                                    <x-input-error :messages="$errors->get('scores.'.$question->id)" />
                                </div>

                                <!-- Optional Comment for Yes/No -->
                                <div class="mt-2">
                                    <label class="label">
                                        <span class="label-text-alt opacity-70">{{ __('Additional feedback / comments (optional)') }}</span>
                                    </label>
                                    <textarea 
                                        wire:model="comments.{{ $question->id }}" 
                                        placeholder="{{ __('Share specific examples...') }}"
                                        class="textarea textarea-bordered textarea-sm w-full min-h-16"
                                    ></textarea>
                                    <x-input-error :messages="$errors->get('comments.'.$question->id)" />
                                </div>

                            @elseif ($question->type === \App\Models\Question::TYPE_TEXT)
                                <div class="space-y-2">
                                    <textarea 
                                        wire:model="comments.{{ $question->id }}" 
                                        placeholder="{{ __('Write down your comprehensive feedback here...') }}"
                                        class="textarea textarea-bordered w-full min-h-24"
                                        required
                                    ></textarea>
                                    <x-input-error :messages="$errors->get('comments.'.$question->id)" />
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <!-- Submit & Cancel Button -->
        <div class="flex justify-end gap-2 bg-base-100 p-4 rounded-xl border border-base-300 shadow-sm">
            <a href="{{ route('my-reviews.index') }}" class="btn btn-ghost" wire:navigate>
                {{ __('Cancel') }}
            </a>
            <button type="submit" class="btn btn-primary min-w-[120px]">
                {{ __('Submit Review') }}
            </button>
        </div>
    </form>
</div>
