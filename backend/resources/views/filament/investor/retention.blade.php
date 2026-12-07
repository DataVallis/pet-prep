<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.investor.retention.heading')" :description="__('admin.investor.retention.description')">
        @if (empty($cohorts))
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.investor.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 dark:text-gray-400">
                            <th class="py-2 pr-4 font-medium">{{ __('admin.investor.retention.cohort') }}</th>
                            <th class="py-2 pr-4 font-medium text-right">{{ __('admin.investor.retention.size') }}</th>
                            @foreach ($retentionWeeks as $w)
                                <th class="py-2 px-2 font-medium text-center">{{ __('admin.investor.retention.week', ['n' => $w]) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cohorts as $c)
                            <tr class="border-t border-gray-200 dark:border-white/10">
                                <td class="py-2 pr-4 whitespace-nowrap">{{ \Carbon\CarbonImmutable::parse($c['week'])->format('j. n. Y') }}</td>
                                <td class="py-2 pr-4 text-right font-semibold">{{ $c['size'] }}</td>
                                @foreach ($retentionWeeks as $w)
                                    @php($v = $c['cells'][$w])
                                    <td class="py-1 px-2 text-center">
                                        @if ($v === null)
                                            <span class="text-gray-400">·</span>
                                        @else
                                            <span class="font-semibold"
                                                  style="display:inline-block;min-width:3.5rem;white-space:nowrap;border-radius:.375rem;padding:.25rem .5rem;background: rgba(16,185,129,{{ 0.12 + $v / 100 * 0.75 }}); color: {{ $v >= 45 ? '#fff' : 'inherit' }}">{{ (int) $v }} %</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
