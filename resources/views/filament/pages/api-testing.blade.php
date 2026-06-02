<x-filament-panels::page>
    @php
        $gameOptions = $this->gameOptions();
        $groupOptions = $this->groupOptions();
        $endpointOptions = $this->endpointOptions();
        $currentEndpoint = $this->currentEndpoint();
        $requestPreview = $this->requestPreview();
        $method = data_get($currentEndpoint, 'method', 'GET');
        $methodColor = match ($method) {
            'GET' => 'info',
            'POST' => 'success',
            'PUT', 'PATCH' => 'warning',
            'DELETE' => 'danger',
            default => 'gray',
        };
        $responseStatus = data_get($lastResult, 'status');
        $responseSuccess = (bool) data_get($lastResult, 'success');
        $responseColor = $responseSuccess ? 'success' : 'danger';
        $responseErrors = data_get($lastResult, 'json.errors');
    @endphp

    <div class="space-y-6">
        <x-filament::section
            :heading="__('admin.pages.api_testing.title')"
            :description="__('admin.api_testing.description')"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedCommandLine"
        >
            <x-slot name="afterHeader">
                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="primary">
                        {{ __('admin.api_testing.environment') }}: {{ $this->environmentName() }}
                    </x-filament::badge>
                    <x-filament::badge color="gray">
                        {{ __('admin.fields.game') }}: {{ $this->selectedGameName() }}
                    </x-filament::badge>
                </div>
            </x-slot>

            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-gray-950">
                    <div class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.base_url') }}</div>
                    <div class="mt-1 break-all font-mono text-sm text-gray-950 dark:text-white">{{ $this->baseUrl() }}</div>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-gray-950">
                    <div class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.endpoint') }}</div>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <x-filament::badge :color="$methodColor">{{ $method }}</x-filament::badge>
                        <span class="break-all font-mono text-sm text-gray-950 dark:text-white">{{ data_get($currentEndpoint, 'path') }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section
            :heading="__('admin.api_testing.selection_panel')"
            :description="__('admin.api_testing.selection_panel_description')"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedAdjustmentsHorizontal"
        >
            <div class="grid gap-5 xl:grid-cols-3">
                <div class="space-y-5">
                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.game') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="selectedGameId">
                                @forelse ($gameOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @empty
                                    <option value="">{{ __('admin.api_testing.no_active_games') }}</option>
                                @endforelse
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>

                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.api_testing.group') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="selectedGroup">
                                @foreach ($groupOptions as $group => $label)
                                    <option value="{{ $group }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>

                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.api_testing.endpoint') }}</span>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model.live="selectedEndpoint">
                                @forelse ($endpointOptions as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @empty
                                    <option value="">{{ __('admin.api_testing.no_endpoint_available') }}</option>
                                @endforelse
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>
                </div>

                <div class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.email') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input type="email" wire:model="email" />
                            </x-filament::input.wrapper>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.password') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input type="password" wire:model="password" />
                            </x-filament::input.wrapper>
                        </label>
                    </div>

                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.api_testing.bearer_token') }}</span>
                        <x-filament::input.wrapper>
                            <textarea class="block min-h-28 w-full border-0 bg-transparent px-3 py-2 font-mono text-xs text-gray-950 outline-none placeholder:text-gray-400 focus:ring-0 dark:text-white" wire:model="apiToken"></textarea>
                        </x-filament::input.wrapper>
                    </label>

                    <div class="flex flex-wrap gap-2">
                        <x-filament::button wire:click="loginApi" wire:loading.attr="disabled" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRightEndOnRectangle">
                            {{ __('admin.api_testing.login_api') }}
                        </x-filament::button>
                        <x-filament::button color="gray" outlined wire:click="saveToken">
                            {{ __('admin.api_testing.save_token') }}
                        </x-filament::button>
                        <x-filament::button color="gray" outlined wire:click="clearToken">
                            {{ __('admin.api_testing.clear_token') }}
                        </x-filament::button>
                    </div>
                </div>

                <div class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">X-Game-Client</span>
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="gameClient" />
                            </x-filament::input.wrapper>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">X-Game-Id</span>
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="gameHeaderId" />
                            </x-filament::input.wrapper>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">X-App-Version</span>
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="appVersion" />
                            </x-filament::input.wrapper>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.game') }} {{ __('admin.api_testing.path_code') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="gameCode" />
                            </x-filament::input.wrapper>
                        </label>
                    </div>

                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">X-Request-Id</span>
                        <x-filament::input.wrapper>
                            <x-filament::input class="font-mono text-xs" wire:model="requestId" />
                        </x-filament::input.wrapper>
                    </label>

                    <div class="grid gap-3 sm:grid-cols-[1fr_auto]">
                        <label class="block">
                            <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.uuid') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input class="font-mono text-xs" wire:model="sessionUuid" />
                            </x-filament::input.wrapper>
                        </label>
                        <div class="flex items-end">
                            <x-filament::button color="gray" outlined wire:click="generateRequestId" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath">
                                {{ __('admin.api_testing.generate_request_id') }}
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-filament::section
                :heading="__('admin.api_testing.request')"
                :description="data_get($requestPreview, 'url')"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedPaperAirplane"
            >
                <x-slot name="afterHeader">
                    <x-filament::badge :color="$methodColor">{{ $method }}</x-filament::badge>
                </x-slot>

                <div class="space-y-5">
                    <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-white/10">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                                <tr>
                                    <th class="px-3 py-2">{{ __('admin.api_testing.header') }}</th>
                                    <th class="px-3 py-2">{{ __('admin.api_testing.value') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                @foreach (data_get($requestPreview, 'headers', []) as $name => $value)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $name }}</td>
                                        <td class="px-3 py-2 break-all font-mono text-xs text-gray-950 dark:text-white">{{ $value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <label class="block">
                        <span class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.api_testing.request_body') }}</span>
                        <x-filament::input.wrapper>
                            <textarea class="block min-h-80 w-full border-0 bg-transparent px-3 py-2 font-mono text-xs text-gray-950 outline-none focus:ring-0 dark:text-white" wire:model="bodyJson"></textarea>
                        </x-filament::input.wrapper>
                    </label>

                    <pre id="api-request-preview" class="hidden">{{ json_encode($requestPreview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>

                    <div class="flex flex-wrap justify-end gap-2">
                        <x-filament::button color="gray" outlined wire:click="loadSampleBody" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath">
                            {{ __('admin.api_testing.reset_example') }}
                        </x-filament::button>
                        <x-filament::button color="gray" outlined onclick="navigator.clipboard.writeText(document.getElementById('api-request-preview').textContent.trim())" :icon="\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument">
                            {{ __('admin.api_testing.copy_request') }}
                        </x-filament::button>
                        <x-filament::button wire:click="sendRequest" wire:loading.attr="disabled" :icon="\Filament\Support\Icons\Heroicon::OutlinedPlay">
                            {{ __('admin.api_testing.send_request') }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section
                :heading="__('admin.api_testing.response')"
                :description="$lastResult ? data_get($lastResult, 'full_url') : __('admin.api_testing.no_response')"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedServerStack"
            >
                <x-slot name="afterHeader">
                    @if ($lastResult)
                        <div class="flex flex-wrap items-center gap-2">
                            <x-filament::badge :color="$responseColor">
                                {{ $responseSuccess ? __('admin.api_testing.success') : __('admin.api_testing.failure') }}
                            </x-filament::badge>
                            <x-filament::badge color="gray">
                                {{ __('admin.api_testing.status') }}: {{ $responseStatus ?? __('admin.common.empty') }}
                            </x-filament::badge>
                            <x-filament::badge color="gray">
                                {{ data_get($lastResult, 'elapsed_ms') ?? 0 }} ms
                            </x-filament::badge>
                        </div>
                    @endif
                </x-slot>

                @if ($lastResult)
                    <div class="space-y-4">
                        @if (is_array($responseErrors) && $responseErrors !== [])
                            <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                <div class="font-semibold">{{ __('admin.api_testing.validation_errors') }}</div>
                                <ul class="mt-2 list-disc space-y-1 ps-5">
                                    @foreach ($responseErrors as $field => $messages)
                                        <li><span class="font-mono">{{ $field }}</span>: {{ implode(', ', (array) $messages) }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <pre id="api-response-json" class="max-h-[34rem] overflow-auto rounded-lg bg-gray-950 p-4 text-xs text-gray-100 ring-1 ring-white/10">{{ $this->responseJsonForDisplay() }}</pre>

                        <div class="flex justify-end">
                            <x-filament::button color="gray" outlined onclick="navigator.clipboard.writeText(document.getElementById('api-response-json').textContent.trim())" :icon="\Filament\Support\Icons\Heroicon::OutlinedClipboardDocument">
                                {{ __('admin.api_testing.copy_response') }}
                            </x-filament::button>
                        </div>
                    </div>
                @else
                    <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-8 text-center dark:border-white/10 dark:bg-gray-950">
                        <div class="text-sm font-medium text-gray-950 dark:text-white">{{ __('admin.api_testing.no_response') }}</div>
                        <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.execute_to_see_response') }}</div>
                    </div>
                @endif
            </x-filament::section>
        </div>

        <x-filament::section
            :heading="__('admin.api_testing.history')"
            :description="__('admin.api_testing.history_note')"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedClock"
        >
            <x-slot name="afterHeader">
                <x-filament::button color="danger" outlined wire:click="clearTestLogs" :icon="\Filament\Support\Icons\Heroicon::OutlinedTrash">
                    {{ __('admin.api_testing.clear_test_logs') }}
                </x-filament::button>
            </x-slot>

            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
                <table class="w-full min-w-[60rem] text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                        <tr>
                            <th class="px-3 py-2">{{ __('admin.fields.created_at') }}</th>
                            <th class="px-3 py-2">{{ __('admin.fields.game') }}</th>
                            <th class="px-3 py-2">{{ __('admin.api_testing.endpoint') }}</th>
                            <th class="px-3 py-2">{{ __('admin.api_testing.method') }}</th>
                            <th class="px-3 py-2">{{ __('admin.api_testing.status') }}</th>
                            <th class="px-3 py-2">{{ __('admin.api_testing.elapsed') }}</th>
                            <th class="px-3 py-2">{{ __('admin.api_testing.result') }}</th>
                            <th class="px-3 py-2">{{ __('admin.api_testing.details') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($this->latestTestLogs() as $log)
                            @php
                                $logOk = (int) $log->response_status >= 200 && (int) $log->response_status < 300;
                            @endphp
                            <tr class="align-top">
                                <td class="px-3 py-3 whitespace-nowrap">{{ $log->executed_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-3 py-3">{{ $log->game?->name ?? __('admin.common.empty') }}</td>
                                <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $log->endpoint_key }}</td>
                                <td class="px-3 py-3"><x-filament::badge color="gray">{{ $log->method }}</x-filament::badge></td>
                                <td class="px-3 py-3"><x-filament::badge :color="$logOk ? 'success' : 'danger'">{{ $log->response_status ?? __('admin.common.empty') }}</x-filament::badge></td>
                                <td class="px-3 py-3 whitespace-nowrap">{{ $log->duration_ms ?? 0 }} ms</td>
                                <td class="px-3 py-3"><x-filament::badge :color="$logOk ? 'success' : 'danger'">{{ $logOk ? __('admin.api_testing.success') : __('admin.api_testing.failure') }}</x-filament::badge></td>
                                <td class="px-3 py-3">
                                    <details>
                                        <summary class="cursor-pointer text-sm font-semibold text-primary-700 dark:text-primary-300">{{ __('admin.api_testing.view_payloads') }}</summary>
                                        <div class="mt-2 grid gap-2 lg:grid-cols-2">
                                            <pre class="max-h-64 overflow-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100">{{ json_encode(['headers' => $log->request_headers, 'body' => $log->request_body], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                            <pre class="max-h-64 overflow-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100">{{ json_encode($log->response_body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-3 py-8" colspan="8">
                                    <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-6 text-center dark:border-white/10 dark:bg-gray-950">
                                        <div class="text-sm font-medium text-gray-950 dark:text-white">{{ __('admin.api_testing.no_history') }}</div>
                                        <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.history_empty_hint') }}</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
