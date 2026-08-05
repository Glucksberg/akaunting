@php $tax_obligation = $bill->tax_obligation; @endphp

@if ($tax_obligation)
    <x-show.accordion type="tax_obligation" :open="true">
        <x-slot name="head">
            <x-show.accordion.head
                title="{{ trans('tax_obligations.block_title') }}"
                description="{{ trans('tax_obligations.block_description') }}"
            />
        </x-slot>

        <x-slot name="body">
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-sm text-gray-500">{{ trans_choice('general.types', 1) }}</span>
                    <span class="text-sm font-medium">{{ $tax_obligation->tax_type }}</span>
                </div>

                <div class="flex justify-between">
                    <span class="text-sm text-gray-500">{{ trans('tax_obligations.competence') }}</span>
                    <span class="text-sm font-medium">{{ $tax_obligation->competence }}</span>
                </div>

                @if ($tax_obligation->assessment_start_at || $tax_obligation->assessment_end_at)
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">{{ trans('tax_obligations.assessment_period') }}</span>
                        <span class="text-sm font-medium">
                            @if ($tax_obligation->assessment_start_at)<x-date :date="$tax_obligation->assessment_start_at" />@endif
                            @if ($tax_obligation->assessment_start_at && $tax_obligation->assessment_end_at) - @endif
                            @if ($tax_obligation->assessment_end_at)<x-date :date="$tax_obligation->assessment_end_at" />@endif
                        </span>
                    </div>
                @endif

                @if ($tax_obligation->revenue_code)
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">{{ trans('tax_obligations.revenue_code') }}</span>
                        <span class="text-sm font-medium">{{ $tax_obligation->revenue_code }}</span>
                    </div>
                @endif

                @if ($tax_obligation->barcode)
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">{{ trans('tax_obligations.barcode') }}</span>
                        <span class="text-sm font-medium break-all">{{ $tax_obligation->barcode }}</span>
                    </div>
                @endif
            </div>
        </x-slot>
    </x-show.accordion>
@endif
