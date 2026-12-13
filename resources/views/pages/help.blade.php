@auth
    <x-app-layout active="Help & Support" heading="Help & Support">
        @include('pages.partials.help')
    </x-app-layout>
@else
    <x-legal-page title="Help & Support">
        @include('pages.partials.help')
    </x-legal-page>
@endauth
