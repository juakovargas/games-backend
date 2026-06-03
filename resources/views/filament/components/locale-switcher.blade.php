@php
    $currentLocale = app()->getLocale();
    $localeLabels = [
        'es' => __('admin.language.spanish'),
        'en' => __('admin.language.english'),
        'fr' => __('admin.language.french'),
    ];
    $currentLabel = $localeLabels[$currentLocale] ?? $localeLabels['es'];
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
            @foreach ($localeLabels as $locale => $label)
                <x-filament::dropdown.list.item
                    :href="route('language.switch', ['locale' => $locale])"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck"
                    :icon-color="$currentLocale === $locale ? 'primary' : 'gray'"
                >
                    {{ $label }}
                </x-filament::dropdown.list.item>
            @endforeach
        </x-filament::dropdown.list>
    </x-filament::dropdown>
</div>
