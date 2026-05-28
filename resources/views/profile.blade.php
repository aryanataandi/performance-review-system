<x-app-layout>
    <div class="max-w-7xl space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold">{{ __('Profile') }}</h1>
                <p class="mt-1 text-sm opacity-70">{{ __('Manage your account profile and security settings.') }}</p>
            </div>
        </div>
        <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>
        </div>

        <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <div class="max-w-xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>
        </div>

        {{-- <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <div class="max-w-xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div> --}}
    </div>
</x-app-layout>
