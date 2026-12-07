<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.investor.countries.heading')" :description="__('admin.investor.countries.description')">
        @if (empty($rows))
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.investor.empty') }}</p>
        @else
            <div class="overflow-x-auto">
            <table class="w-full text-sm" style="white-space:nowrap">
                <thead>
                    <tr class="text-left text-gray-500 dark:text-gray-400">
                        <th class="py-2 pr-4 font-medium">{{ __('admin.investor.countries.country') }}</th>
                        <th class="py-2 px-2 font-medium text-right">{{ __('admin.investor.series.families') }}</th>
                        <th class="py-2 px-2 font-medium text-right">{{ __('admin.investor.series.children') }}</th>
                        <th class="py-2 px-2 font-medium text-right">{{ __('admin.investor.series.pets') }}</th>
                        <th class="py-2 px-2 font-medium text-right">{{ __('admin.investor.countries.active') }}</th>
                        <th class="py-2 pl-2 font-medium" style="width:22%;min-width:7rem">{{ __('admin.investor.countries.share') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="py-2 pr-4 whitespace-nowrap">{{ $r['label'] }}</td>
                            <td class="py-2 px-2 text-right font-semibold">{{ $r['families'] }}</td>
                            <td class="py-2 px-2 text-right">{{ $r['children'] }}</td>
                            <td class="py-2 px-2 text-right">{{ $r['pets'] }}</td>
                            <td class="py-2 px-2 text-right">{{ $r['active_30d'] }}</td>
                            <td class="py-2 pl-2">
                                <div style="display:flex;align-items:center;gap:.5rem">
                                    <div style="flex:1;height:.5rem;border-radius:.25rem;background:rgba(148,163,184,.25)">
                                        <div style="height:.5rem;border-radius:.25rem;width:{{ $r['share'] }}%;background:#3b82f6"></div>
                                    </div>
                                    <span class="text-gray-500 dark:text-gray-400" style="width:2.75rem;text-align:right">{{ $r['share'] }} %</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
