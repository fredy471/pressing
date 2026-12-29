@extends('layouts.app')
@section('title', 'Réinitialiser le mot de passe')
@section('content')
<div class="w-full max-w-md mx-auto px-4 py-12">

    <!-- En-tête du formulaire -->
    <div class="text-center mb-8">
        <h1 class="font-display font-bold text-2xl text-text">Choisir un nouveau mot de passe</h1>
        <p class="text-muted text-sm mt-1">Définissez un nouveau mot de passe pour votre compte</p>
    </div>

    <!-- Statut de session / Erreurs -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email -->
        <div>
            <label for="email" class="block text-sm font-medium text-text mb-1.5">{{ __('Adresse e-mail') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                class="w-full rounded-lg border-muted/20 bg-bg text-text focus:border-accent focus:ring-accent text-sm">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-red-500" />
        </div>

        <!-- Nouveau mot de passe -->
        <div>
            <label for="password" class="block text-sm font-medium text-text mb-1.5">{{ __('Nouveau mot de passe') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="w-full rounded-lg border-muted/20 bg-bg text-text focus:border-accent focus:ring-accent text-sm">
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-red-500" />
        </div>

        <!-- Confirmer le mot de passe -->
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-text mb-1.5">{{ __('Confirmer le mot de passe') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="w-full rounded-lg border-muted/20 bg-bg text-text focus:border-accent focus:ring-accent text-sm">
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs text-red-500" />
        </div>

        <!-- Bouton de réinitialisation -->
        <button type="submit"
            class="w-full bg-accent text-inverse font-medium text-sm py-3 rounded-full hover:opacity-90 transition">
            {{ __('Réinitialiser le mot de passe') }}
        </button>

        <!-- Retour à la connexion -->
        @if (Route::has('login'))
        <p class="text-center text-sm text-muted pt-2">
            <a href="{{ route('login') }}" class="text-accent font-medium hover:underline">Retour à la connexion</a>
        </p>
        @endif
    </form>
</div>
@endsection