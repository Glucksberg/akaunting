<x-layouts.admin>
    <x-slot name="title">
        {{ trans_choice('tax_obligations.tax_obligations', 2) }}
    </x-slot>

    <x-slot name="favorite"
        title="{{ trans_choice('tax_obligations.tax_obligations', 2) }}"
        icon="receipt_long"
        route="tax-obligations.index"
    ></x-slot>

    <x-slot name="buttons">
        @can('create-purchases-bills')
            <x-link href="{{ route('tax-obligations.create') }}" kind="primary">
                {{ trans('general.title.new', ['type' => trans_choice('tax_obligations.tax_obligations', 1)]) }}
            </x-link>
        @endcan
    </x-slot>

    <x-slot name="content">
        <x-index.container>
            <x-table>
                <x-table.thead>
                    <x-table.tr>
                        <x-table.th class="w-3/12">
                            <x-slot name="first">{{ trans('bills.due_date') }}</x-slot>
                            <x-slot name="second">{{ trans('bills.bill_date') }}</x-slot>
                        </x-table.th>
                        <x-table.th class="w-2/12">{{ trans('tax_obligations.competence') }}</x-table.th>
                        <x-table.th class="w-2/12">{{ trans_choice('general.types', 1) }}</x-table.th>
                        <x-table.th class="w-2/12">{{ trans_choice('general.statuses', 1) }}</x-table.th>
                        <x-table.th class="w-3/12">{{ trans_choice('general.vendors', 1) }}</x-table.th>
                        <x-table.th class="w-2/12" kind="amount">{{ trans('general.amount') }}</x-table.th>
                    </x-table.tr>
                </x-table.thead>

                <x-table.tbody>
                    @foreach($tax_obligations as $tax_obligation)
                        @php $bill = $tax_obligation->document; @endphp
                        <x-table.tr href="{{ route('tax-obligations.show', $tax_obligation->id) }}">
                            <x-table.td class="w-3/12">
                                <x-slot name="first" class="font-bold" override="class">
                                    <x-date :date="$bill->due_at" function="diffForHumans" />
                                </x-slot>
                                <x-slot name="second">
                                    <x-date :date="$bill->issued_at" />
                                </x-slot>
                            </x-table.td>

                            <x-table.td class="w-2/12">{{ $tax_obligation->competence }}</x-table.td>

                            <x-table.td class="w-2/12">{{ $tax_obligation->tax_type }}</x-table.td>

                            <x-table.td class="w-2/12">
                                <x-show.status status="{{ $bill->status }}" background-color="bg-{{ $bill->status_label }}" text-color="text-text-{{ $bill->status_label }}" />
                            </x-table.td>

                            <x-table.td class="w-3/12">
                                <x-slot name="first">{{ $bill->contact_name }}</x-slot>
                                <x-slot name="second">{{ $bill->document_number }}</x-slot>
                            </x-table.td>

                            <x-table.td class="w-2/12" kind="amount">
                                <x-money :amount="$bill->amount" :currency="$bill->currency_code" />
                            </x-table.td>

                            <x-table.td kind="action">
                                <x-link href="{{ route('bills.show', $bill->id) }}" class="material-icons" override="class">visibility</x-link>
                            </x-table.td>
                        </x-table.tr>
                    @endforeach
                </x-table.tbody>
            </x-table>

            <x-pagination :items="$tax_obligations" />
        </x-index.container>
    </x-slot>
</x-layouts.admin>
