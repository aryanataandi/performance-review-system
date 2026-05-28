<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">{{ __('Create account') }}</h1>
        <p class="mt-2 text-sm opacity-70">
            {{ __('Start using') }} {{ config('app.name', 'Laravel') }}.
        </p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <label class="form-control w-full">
            <div class="label">
                <span class="label-text">{{ __('Name') }}</span>
            </div>
            <input wire:model="name" id="name" class="input input-bordered w-full" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </label>

        <label class="form-control w-full">
            <div class="label">
                <span class="label-text">{{ __('Email') }}</span>
            </div>
            <input wire:model="email" id="email" class="input input-bordered w-full" type="email" name="email" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </label>

        <label class="form-control w-full">
            <div class="label">
                <span class="label-text">{{ __('Password') }}</span>
            </div>
            <input wire:model="password" id="password" class="input input-bordered w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </label>

        <label class="form-control w-full">
            <div class="label">
                <span class="label-text">{{ __('Confirm password') }}</span>
            </div>
            <input wire:model="password_confirmation" id="password_confirmation" class="input input-bordered w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </label>

        <button type="submit" class="btn btn-primary w-full">
            {{ __('Register') }}
        </button>

        <p class="text-center text-sm">
            {{ __('Already registered?') }}
            <a class="link link-primary" href="{{ route('login') }}" wire:navigate>{{ __('Log in') }}</a>
        </p>
    </form>
</div>
