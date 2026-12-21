<x-guest-layout>
    <div class="mb-4 text-sm text-muted">
        Mot de passe oublié ? Saisissez l’adresse e-mail associée à votre compte. Nous vous enverrons un lien pour en choisir un nouveau.
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-button type="submit">
                Envoyer le lien de réinitialisation
            </x-button>
        </div>
    </form>

    <p class="mt-4 text-center text-sm text-muted">
        <a href="{{ route('login') }}" class="text-accent hover:underline">Retour à la connexion</a>
    </p>
</x-guest-layout>
