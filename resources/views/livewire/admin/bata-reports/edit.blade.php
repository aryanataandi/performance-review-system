<?php

use App\Models\BataReport;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public BataReport $bataReport;
    public string $status = '';
    public string $admin_notes = '';

    public function mount(BataReport $bataReport): void
    {
        $this->bataReport = $bataReport;
        $this->status = $bataReport->status;
        $this->admin_notes = $bataReport->admin_notes ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'status' => ['required', Rule::in(BataReport::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $validated['reviewed_by'] = auth()->id();
        $validated['reviewed_at'] = now();

        $this->bataReport->update($validated);

        session()->flash('success', 'Bata report updated successfully.');

        $this->redirect(route('admin.bata-reports.index'), navigate: true);
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Review Bata Report') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Update the status and add internal notes for this report.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-box bg-base-200 p-4">
                    <div class="text-xs uppercase opacity-60">{{ __('Reporter') }}</div>
                    <div class="font-medium">{{ $bataReport->reporter?->name ?? '-' }}</div>
                    <div class="text-sm opacity-70">{{ $bataReport->reporter?->email }}</div>
                </div>

                <div class="rounded-box bg-base-200 p-4">
                    <div class="text-xs uppercase opacity-60">{{ __('Reported User') }}</div>
                    <div class="font-medium">{{ $bataReport->reportedUser?->name ?? '-' }}</div>
                    <div class="text-sm opacity-70">{{ $bataReport->reportedUser?->email }}</div>
                </div>
            </div>

            <div class="rounded-box bg-base-200 p-4">
                <div class="text-xs uppercase opacity-60">{{ __('Category') }}</div>
                <div class="font-medium">{{ str($bataReport->category)->replace('_', ' ')->title() }}</div>
            </div>

            <div class="rounded-box bg-base-200 p-4">
                <div class="text-xs uppercase opacity-60">{{ __('Description') }}</div>
                <div class="whitespace-pre-line">{{ $bataReport->description }}</div>
            </div>

            <label class="form-control w-full">
                <div class="label"><span class="label-text">{{ __('Status') }}</span></div>
                <select wire:model="status" class="select select-bordered w-full">
                    @foreach (App\Models\BataReport::STATUSES as $statusOption)
                        <option value="{{ $statusOption }}">{{ str($statusOption)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('status')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label"><span class="label-text">{{ __('Admin Notes') }}</span></div>
                <textarea wire:model="admin_notes" class="textarea textarea-bordered min-h-32 w-full"></textarea>
                <x-input-error :messages="$errors->get('admin_notes')" class="mt-2" />
            </label>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.bata-reports.index') }}" class="btn btn-ghost" wire:navigate>{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
