@extends('layouts.app')
@section('title', 'Vérification de l’adresse e-mail')
@section('content')
<div class="w-full max-w-md mx-auto px-4 py-12">

    <!-- En-tête -->
    <div class="text-center mb-8">
        <h1 class="font-display font-bold text-2xl text-text">Vérifiez votre e-mail</h1>
        <p class="text-muted text-sm mt-2 leading-relaxed">
            {{ __('Merci pour votre inscription ! Avant de commencer, veuillez vérifier votre adresse e-mail en cliquant sur le lien que nous venons de vous envoyer. Si vous ne l’avez pas reçu, nous vous en renverrons un avec plaisir.') }}
        </p>
    </div>

    <!-- Confirmation de renvoi -->
    @if (session('status') == 'verification-link-sent')
    <div class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-700 text-center">
        {{ __('Un nouveau lien de vérification a été envoyé à l’adresse e-mail indiquée lors de votre inscription.') }}
    </div>
    @endif

    <!-- Actions -->
    <div class="space-y-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <button type="submit"
                class="w-full bg-accent text-inverse font-medium text-sm py-3 rounded-full hover:opacity-90 transition">
                {{ __('Renvoyer l’e-mail de vérification') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center pt-1">
            @csrf

            <button type="submit"
                class="text-sm text-muted hover:text-text underline transition">
                {{ __('Se déconnecter') }}
            </button>
        </form>
    </div>
</div>
@endsection