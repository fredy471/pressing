@extends('layouts.app')
@section('title', 'Confirmation du mot de passe')
@section('content')
<div class="w-full max-w-md mx-auto px-4 py-12">

    <!-- En-tête -->
    <div class="text-center mb-8">
        <h1 class="font-display font-bold text-2xl text-text">Zone sécurisée</h1>
        <p class="text-muted text-sm mt-2 leading-relaxed">
            {{ __('Ceci est une zone sécurisée de l’application. Veuillez confirmer votre mot de passe avant de continuer.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <!-- Mot de passe -->
        <div>
            <label for="password" class="block text-sm font-medium text-text mb-1.5">{{ __('Mot de passe') }}</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" autofocus
                class="w-full rounded-lg border-muted/20 bg-bg text-text focus:border-accent focus:ring-accent text-sm">
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-red-500" />
        </div>

        <!-- Bouton de confirmation -->
        <button type="submit"
            class="w-full bg-accent text-inverse font-medium text-sm py-3 rounded-full hover:opacity-90 transition">
            {{ __('Confirmer') }}
        </button>
    </form>
</div>
@endsection