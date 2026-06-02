@php
    $currentLocale = app()->getLocale();
    $currentLabel = $currentLocale === 'en'
        ? __('admin.language.english')
        : __('admin.language.spanish');
@endphp

<div class="me-2 hidden sm:block">
    <x-filament::dropdown placement="bottom-end" width="xs" teleport>
        <x-slot name="trigger">
            <x-filament::button
                color="gray"
                outlined
                size="sm"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedLanguage"
            >
                {{ $currentLabel }}
            </x-filament::button>
        </x-slot>

        <x-filament::dropdown.list>
            <x-filament::dropdown.list.item
                :href="route('language.switch', ['locale' => 'es'])"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck"
                :icon-color="$currentLocale === 'es' ? 'primary' : 'gray'"
            >
                {{ __('admin.language.spanish') }}
            </x-filament::dropdown.list.item>

            <x-filament::dropdown.list.item
                :href="route('language.switch', ['locale' => 'en'])"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck"
                :icon-color="$currentLocale === 'en' ? 'primary' : 'gray'"
            >
                {{ __('admin.language.english') }}
            </x-filament::dropdown.list.item>
        </x-filament::dropdown.list>
    </x-filament::dropdown>
</div>
