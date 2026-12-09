<x-layout>
    <x-slot:title>Connexion - Mini-CMS</x-slot:title>

    <div class="max-w-md mx-auto">
        <x-page-header title="Connexion" subtitle="Identifiez-vous pour écrire et gérer vos articles." />

        @if ($errors->any())
            <x-alert type="error" title="Connexion impossible" class="mb-6">
                Vérifiez votre adresse e-mail et votre mot de passe.
            </x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Mot de passe</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                <label for="remember" class="text-sm text-gray-700">Se souvenir de moi</label>
            </div>

            <button type="submit" class="w-full rounded-md bg-indigo-600 px-5 py-2.5 font-medium text-white hover:bg-indigo-700">Se connecter</button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-600">
            Pas encore de compte ?
            <a href="{{ route('register') }}" class="font-medium text-indigo-600 hover:text-indigo-500">S'inscrire</a>
        </p>
    </div>
</x-layout>
