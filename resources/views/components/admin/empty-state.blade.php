@props([
    'title' => __('admin.common.no_records'),
    'message' => __('admin.common.empty_state_hint'),
    'icon' => \Filament\Support\Icons\Heroicon::OutlinedInbox,
])

@php
    $iconHtml = \Filament\Support\generate_icon_html(
        $icon,
        attributes: (new \Illuminate\View\ComponentAttributeBag())->class(['h-6 w-6'])
    );
@endphp

<div {{ $attributes->class(['rounded-lg border border-dashed border-gray-300 bg-gray-50 px-6 py-8 text-center dark:border-white/10 dark:bg-gray-950']) }}>
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400">
        @if ($iconHtml instanceof \Illuminate\Contracts\Support\Htmlable)
            {!! $iconHtml->toHtml() !!}
        @else
            {!! $iconHtml !!}
        @endif
    </div>

    <div class="mt-3 text-sm font-semibold text-gray-950 dark:text-white">
        {{ $title }}
    </div>

    <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
        {{ $message }}
    </div>
</div>