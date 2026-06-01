<x-filament-panels::page>
    <section class="max-w-xl rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.language.choose_language') }}</h2>
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ __('admin.language.cookie_notice') }}</p>

        <div class="mt-4 flex flex-wrap gap-2">
            <a class="rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white" href="{{ route('language.switch', ['locale' => 'es']) }}">
                {{ __('admin.language.spanish') }}
            </a>
            <a class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold dark:border-white/10" href="{{ route('language.switch', ['locale' => 'en']) }}">
                {{ __('admin.language.english') }}
            </a>
        </div>
    </section>
</x-filament-panels::page>
