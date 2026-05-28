<?php

use App\Models\Setting;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

new #[Layout('layouts.app')] class extends Component
{
    use WithFileUploads;

    public string $appName = '';
    public string $appTheme = 'light';

    public ?string $appLogo = null;
    public $newAppLogo;

    public ?string $appFavicon = null;
    public $newAppFavicon;

    public function mount(): void
    {
        $this->appName = Setting::getVal('app_name', config('app.name', 'Laravel'));
        $this->appTheme = Setting::getVal('app_theme', 'light');
        $this->appLogo = Setting::getVal('app_logo');
        $this->appFavicon = Setting::getVal('app_favicon');
    }

    public function save(): void
    {
        $this->validate([
            'appName' => ['required', 'string', 'max:255'],
            'appTheme' => ['required', 'string', Rule::in(config('app_themes'))],
            'newAppLogo' => ['nullable', 'image', 'max:2048'],
            'newAppFavicon' => ['nullable', 'image', 'mimes:png,ico,jpg,jpeg', 'max:1024'],
        ]);

        Setting::setVal('app_name', $this->appName);
        Setting::setVal('app_theme', $this->appTheme);

        if ($this->newAppLogo) {
            if ($this->appLogo) {
                Storage::disk('public')->delete($this->appLogo);
            }
            $path = $this->newAppLogo->store('settings', 'public');
            Setting::setVal('app_logo', $path);
            $this->appLogo = $path;
            $this->newAppLogo = null;
        }

        if ($this->newAppFavicon) {
            if ($this->appFavicon) {
                Storage::disk('public')->delete($this->appFavicon);
            }
            $path = $this->newAppFavicon->store('settings', 'public');
            Setting::setVal('app_favicon', $path);
            $this->appFavicon = $path;
            $this->newAppFavicon = null;
        }

        session()->flash('success', 'Settings updated successfully.');
        $this->redirect(route('admin.settings.index'));
    }

    public function deleteLogo(): void
    {
        if ($this->appLogo) {
            Storage::disk('public')->delete($this->appLogo);
            Setting::setVal('app_logo', null);
            session()->flash('success', 'Logo removed successfully.');
            $this->redirect(route('admin.settings.index'), navigate: true);
        }
    }

    public function deleteFavicon(): void
    {
        if ($this->appFavicon) {
            Storage::disk('public')->delete($this->appFavicon);
            Setting::setVal('app_favicon', null);
            session()->flash('success', 'Favicon removed successfully.');
            $this->redirect(route('admin.settings.index'), navigate: true);
        }
    }
}; ?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Application Settings') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Manage application name, logo, favicon, and theme.') }}</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body">
            <form wire:submit="save" class="space-y-6 max-w-2xl">

                <!-- App Name -->
                <div class="form-control">
                    <label class="label" for="appName">
                        <span class="label-text font-medium">{{ __('Application Name') }}</span>
                    </label>
                    <input type="text" id="appName" wire:model="appName" class="input input-bordered w-full" required />
                    @error('appName')
                        <span class="text-error text-sm mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <!-- App Theme -->
                <div class="form-control">
                    <label class="label" for="appTheme">
                        <span class="label-text font-medium">{{ __('Theme') }}</span>
                    </label>
                    <select id="appTheme" wire:model="appTheme" class="select select-bordered w-full">
                        @foreach(config('app_themes') as $theme)
                            <option value="{{ $theme }}">{{ Str::of($theme)->replace('-', ' ')->title() }}</option>
                        @endforeach
                    </select>
                    @error('appTheme')
                        <span class="text-error text-sm mt-1">{{ $message }}</span>
                    @enderror
                </div>

                <!-- App Logo -->
                <div class="form-control">
                    <label class="label">
                        <span class="label-text font-medium">{{ __('Application Logo') }}</span>
                    </label>
                    <div class="flex items-start gap-4">
                        <div class="w-24 h-24 bg-base-200 flex items-center justify-center rounded-lg border border-base-300 overflow-hidden shrink-0">
                            @if ($newAppLogo)
                                <img src="{{ $newAppLogo->temporaryUrl() }}" class="max-w-full max-h-full object-contain">
                            @elseif ($appLogo)
                                <img src="{{ asset('storage/' . $appLogo) }}" class="max-w-full max-h-full object-contain">
                            @else
                                <span class="text-xs opacity-50">{{ __('Default') }}</span>
                            @endif
                        </div>
                        <div class="flex-1 space-y-2">
                            <input type="file" wire:model="newAppLogo" class="file-input file-input-bordered file-input-sm w-full" accept="image/*" />
                            @error('newAppLogo')
                                <div class="text-error text-sm">{{ $message }}</div>
                            @enderror
                            @if ($appLogo)
                                <button type="button" wire:click="deleteLogo" class="btn btn-error btn-sm btn-outline">
                                    {{ __('Remove Logo') }}
                                </button>
                            @endif
                            <p class="text-xs opacity-70">{{ __('Leave empty to use default logo. Max size: 2MB.') }}</p>
                        </div>
                    </div>
                </div>

                <!-- App Favicon -->
                <div class="form-control">
                    <label class="label">
                        <span class="label-text font-medium">{{ __('Favicon') }}</span>
                    </label>
                    <div class="flex items-start gap-4">
                        <div class="w-16 h-16 bg-base-200 flex items-center justify-center rounded-lg border border-base-300 overflow-hidden shrink-0">
                            @if ($newAppFavicon)
                                <img src="{{ $newAppFavicon->temporaryUrl() }}" class="max-w-full max-h-full object-contain">
                            @elseif ($appFavicon)
                                <img src="{{ asset('storage/' . $appFavicon) }}" class="max-w-full max-h-full object-contain">
                            @else
                                <span class="text-xs opacity-50">{{ __('Default') }}</span>
                            @endif
                        </div>
                        <div class="flex-1 space-y-2">
                            <input type="file" wire:model="newAppFavicon" class="file-input file-input-bordered file-input-sm w-full" accept=".png,.ico,.jpg,.jpeg" />
                            @error('newAppFavicon')
                                <div class="text-error text-sm">{{ $message }}</div>
                            @enderror
                            @if ($appFavicon)
                                <button type="button" wire:click="deleteFavicon" class="btn btn-error btn-sm btn-outline">
                                    {{ __('Remove Favicon') }}
                                </button>
                            @endif
                            <p class="text-xs opacity-70">{{ __('Recommended: 32x32px or 64x64px PNG/ICO. Max size: 1MB.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-base-300">
                    <button type="submit" class="btn btn-primary">
                        <span wire:loading.remove wire:target="save">{{ __('Save Settings') }}</span>
                        <span wire:loading wire:target="save" class="loading loading-spinner loading-sm"></span>
                    </button>
                    <x-action-message class="ms-3" on="settings-updated">
                        {{ __('Saved.') }}
                    </x-action-message>
                </div>
            </form>
        </div>
    </div>
</div>
