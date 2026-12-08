<x-filament-panels::page>
    @if ($this->newToken !== null)
        <x-filament::section>
            <x-slot name="heading">{{ __('admin.mcp.new_token_heading') }}</x-slot>
            <p class="text-sm">{{ __('admin.mcp.new_token_help') }}</p>
            <pre class="mt-3 select-all overflow-x-auto rounded-lg bg-gray-100 p-3 font-mono text-sm dark:bg-gray-800">{{ $this->newToken }}</pre>
            <x-filament::button class="mt-3" wire:click="dismissToken" color="gray">{{ __('admin.mcp.done') }}</x-filament::button>
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">{{ __('admin.mcp.how_heading') }}</x-slot>
        @unless ($this->enabled())
            <p class="mb-2 text-sm font-semibold text-danger-600">{{ __('admin.mcp.disabled') }}</p>
        @endunless
        <ol class="list-decimal space-y-1 pl-5 text-sm">
            <li>{{ __('admin.mcp.how_1') }}</li>
            <li>{!! __('admin.mcp.how_2', ['url' => '<code>'.e($this->endpoint()).'</code>']) !!}</li>
            <li>{!! __('admin.mcp.how_3') !!}</li>
            <li>{{ __('admin.mcp.how_4') }}</li>
        </ol>
    </x-filament::section>

    {{ $this->table }}

    <x-filament::section>
        <x-slot name="heading">{{ __('admin.mcp.calls') }}</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="py-2 pr-4">{{ __('admin.mcp.call_at') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.mcp.call_who') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.mcp.call_what') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.mcp.call_outcome') }}</th>
                        <th class="py-2 pr-4">ms</th>
                        <th class="py-2">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->getCalls() as $call)
                        <tr class="border-b align-top dark:border-gray-800">
                            <td class="py-1 pr-4 whitespace-nowrap">{{ $call->created_at->timezone('Europe/Ljubljana')->format('Y-m-d H:i:s') }}</td>
                            <td class="py-1 pr-4">{{ $call->user?->email ?? '—' }}</td>
                            <td class="py-1 pr-4">
                                <span class="font-mono">{{ $call->tool ?? $call->method }}</span>
                                @if ($call->arguments)
                                    <span class="block font-mono text-xs text-gray-500">{{ \Illuminate\Support\Str::limit(json_encode($call->arguments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 120) }}</span>
                                @endif
                            </td>
                            <td class="py-1 pr-4">
                                {{ __('admin.mcp.outcomes.'.$call->outcome) }}
                                @if ($call->error)
                                    <span class="block text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($call->error, 100) }}</span>
                                @endif
                            </td>
                            <td class="py-1 pr-4">{{ $call->duration_ms }}</td>
                            <td class="py-1">{{ $call->ip }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-2 text-gray-500">{{ __('admin.mcp.no_calls') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
