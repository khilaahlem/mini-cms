<x-layout>
    <x-slot:title>Inscription - Mini-CMS</x-slot:title>

    <div class="max-w-md mx-auto">
        <x-page-header title="Inscription" subtitle="Créez un compte pour publier et gérer vos articles." />

        @if ($errors->any())
            <x-alert type="error" title="Inscription impossible" class="mb-6">
                Vérifiez les informations saisies.
            </x-alert>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Nom</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Mot de passe</label>
                <input type="password" id="password" name="password" required autocomplete="new-password" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirmer le mot de passe</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
            </div>

            <button type="submit" class="w-full rounded-md bg-indigo-600 px-5 py-2.5 font-medium text-white hover:bg-indigo-700">Créer mon compte</button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-600">
            Déjà un compte ?
            <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Se connecter</a>
        </p>
    </div>
</x-layout>
