<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">{{ __('Log in') }}</h1>
        <p class="mt-2 text-sm opacity-70">
            {{ __('Use your email and password to continue.') }}
        </p>
    </div>

    @if (session('status'))
        <div class="alert alert-success mb-4">
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form wire:submit="login" class="space-y-4">
        <label class="form-control w-full">
            <div class="label">
                <span class="label-text">{{ __('Email') }}</span>
            </div>
            <input wire:model="form.email" id="email" class="input input-bordered w-full" type="email" name="email" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </label>

        <label class="form-control w-full">
            <div class="label">
                <span class="label-text">{{ __('Password') }}</span>
            </div>
            <input wire:model="form.password" id="password" class="input input-bordered w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </label>

        <div class="flex items-center justify-between gap-3">
            {{-- <label class="label cursor-pointer justify-start gap-3 p-0">
                <input wire:model="form.remember" id="remember" type="checkbox" class="checkbox checkbox-primary checkbox-sm" name="remember">
                <span class="label-text">{{ __('Remember me') }}</span>
            </label> --}}

            {{-- @if (Route::has('password.request'))
                <a class="link link-primary text-sm" href="{{ route('password.request') }}" wire:navigate>
                    {{ __('Forgot your password?') }}
                </a>
            @endif --}}
        </div>

        <button type="submit" class="btn btn-primary w-full">
            {{ __('Log in') }}
        </button>

        <p class="text-center text-sm">
            {{ __("Don't have an account?") }}
            <a href="{{ route('register') }}" class="link link-primary" wire:navigate>{{ __('Register') }}</a>
        </p>
    </form>
</div>
