@props([
    'title',
    'sessions',
])

<section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $title }}</h2>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="py-2 pe-4">{{ __('admin.fields.session') }}</th>
                    <th class="py-2 pe-4">{{ __('admin.fields.game') }}</th>
                    <th class="py-2 pe-4">{{ __('admin.fields.game_mode') }}</th>
                    <th class="py-2 pe-4">{{ __('admin.fields.last_activity_at') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                @forelse ($sessions as $session)
                    <tr>
                        <td class="py-2 pe-4 font-mono text-xs">{{ $session->uuid }}</td>
                        <td class="py-2 pe-4">{{ $session->game?->name ?? __('admin.common.empty') }}</td>
                        <td class="py-2 pe-4">{{ $session->mode?->name ?? __('admin.common.empty') }}</td>
                        <td class="py-2 pe-4">{{ $session->last_activity_at?->format('Y-m-d H:i') ?? $session->finished_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="py-3 text-gray-500 dark:text-gray-400" colspan="4">{{ __('admin.common.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
