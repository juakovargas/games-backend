<x-filament-panels::page>
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.api_testing.token_helper') }}</h2>
            <div class="mt-4 space-y-3">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.email') }}</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-950" type="email" wire:model="email">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.password') }}</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-950" type="password" wire:model="password">
                </label>
                <div class="flex flex-wrap gap-2">
                    <button class="rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white" type="button" wire:click="loginApi">{{ __('admin.api_testing.login_api') }}</button>
                    <button class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold dark:border-white/10" type="button" wire:click="saveToken">{{ __('admin.api_testing.save_token') }}</button>
                    <button class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold dark:border-white/10" type="button" wire:click="clearToken">{{ __('admin.api_testing.clear_token') }}</button>
                </div>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.api_testing.bearer_token') }}</span>
                    <textarea class="mt-1 min-h-24 w-full rounded-lg border-gray-300 font-mono text-xs dark:border-white/10 dark:bg-gray-950" wire:model="apiToken"></textarea>
                </label>
            </div>
        </section>

        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.api_testing.client_headers') }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">X-Game-Client</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-950" wire:model="gameClient">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">X-Game-Id</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-950" wire:model="gameId">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">X-App-Version</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-950" wire:model="appVersion">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">X-Request-Id</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 font-mono text-xs dark:border-white/10 dark:bg-gray-950" wire:model="requestId">
                </label>
            </div>
            <button class="mt-3 rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold dark:border-white/10" type="button" wire:click="generateRequestId">{{ __('admin.api_testing.generate_request_id') }}</button>
        </section>

        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.api_testing.path_params') }}</h2>
            <div class="mt-4 space-y-3">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.game') }}</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-950" wire:model="gameCode">
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.fields.uuid') }}</span>
                    <input class="mt-1 w-full rounded-lg border-gray-300 font-mono text-xs dark:border-white/10 dark:bg-gray-950" wire:model="sessionUuid">
                </label>
            </div>
        </section>

        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 xl:col-span-3">
            <div class="grid gap-4 lg:grid-cols-2">
                <div>
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.api_testing.endpoint') }}</span>
                        <select class="mt-1 w-full rounded-lg border-gray-300 dark:border-white/10 dark:bg-gray-950" wire:model.live="selectedEndpoint">
                            @foreach ($this->endpointGroups() as $group => $endpoints)
                                <optgroup label="{{ $group }}">
                                    @foreach ($endpoints as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </label>
                    <div class="mt-3 rounded-lg bg-gray-50 p-3 font-mono text-xs dark:bg-gray-950">
                        {{ $this->currentEndpoint()['method'] }} {{ $this->currentEndpoint()['path'] }}
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold dark:border-white/10" type="button" wire:click="loadSampleBody">{{ __('admin.api_testing.load_sample_body') }}</button>
                        <button class="rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white" type="button" wire:click="sendRequest">{{ __('admin.api_testing.send_request') }}</button>
                    </div>
                </div>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.api_testing.request_body') }}</span>
                    <textarea class="mt-1 min-h-72 w-full rounded-lg border-gray-300 font-mono text-xs dark:border-white/10 dark:bg-gray-950" wire:model="bodyJson"></textarea>
                </label>
            </div>
        </section>

        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 xl:col-span-3">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('admin.api_testing.last_response') }}</h2>
            @if ($lastResult)
                <dl class="mt-4 grid gap-4 sm:grid-cols-4">
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.status') }}</dt>
                        <dd class="text-xl font-semibold">{{ data_get($lastResult, 'status') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.elapsed') }}</dt>
                        <dd class="text-xl font-semibold">{{ data_get($lastResult, 'elapsed_ms') }} ms</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.url') }}</dt>
                        <dd class="font-mono text-xs">{{ data_get($lastResult, 'method') }} {{ data_get($lastResult, 'url') }}</dd>
                    </div>
                </dl>
                <div class="mt-4 grid gap-4 lg:grid-cols-3">
                    <div>
                        <h3 class="text-sm font-semibold">{{ __('admin.api_testing.sent_headers') }}</h3>
                        <pre class="mt-2 overflow-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100">{{ json_encode(data_get($lastResult, 'headers'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold">{{ __('admin.api_testing.sent_body') }}</h3>
                        <pre class="mt-2 overflow-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100">{{ json_encode(data_get($lastResult, 'body'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold">{{ __('admin.api_testing.response_json') }}</h3>
                        <pre class="mt-2 overflow-auto rounded-lg bg-gray-950 p-3 text-xs text-gray-100">{{ json_encode(data_get($lastResult, 'json') ?? data_get($lastResult, 'raw'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                </div>
            @else
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">{{ __('admin.api_testing.no_response') }}</p>
            @endif
        </section>
    </div>
</x-filament-panels::page>
