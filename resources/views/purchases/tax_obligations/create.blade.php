<x-layouts.admin>
    <x-slot name="title">
        {{ trans('general.title.new', ['type' => trans_choice('tax_obligations.tax_obligations', 1)]) }}
    </x-slot>

    <x-slot name="favorite"
        title="{{ trans('general.title.new', ['type' => trans_choice('tax_obligations.tax_obligations', 1)]) }}"
        icon="receipt_long"
        route="tax-obligations.create"
    ></x-slot>

    <x-slot name="content">
        <x-form.container>
            <x-form id="tax-obligation" route="tax-obligations.store">
                <x-form.section>
                    <x-slot name="head">
                        <x-form.section.head title="{{ trans('general.general') }}" description="{{ trans('tax_obligations.form_description.general') }}" />
                    </x-slot>

                    <x-slot name="body">
                        <x-form.group.select name="tax_type" label="{{ trans_choice('general.types', 1) }}" :options="$tax_types" clearable="false" v-model="tax_type" change="onTaxTypeChange" />

                        <x-form.group.text name="tax_type_custom" label="{{ trans('tax_obligations.custom_type') }}" placeholder="{{ trans('tax_obligations.custom_type_placeholder') }}" v-show="tax_type == 'OTHER'" />

                        <x-form.group.text name="competence" label="{{ trans('tax_obligations.competence') }}" placeholder="2026-06" />

                        <x-form.group.date name="issued_at" label="{{ trans('bills.bill_date') }}" icon="calendar_today" value="{{ Date::now()->toDateString() }}" show-date-format="{{ company_date_format() }}" date-format="Y-m-d" autocomplete="off" />

                        <x-form.group.date name="due_at" label="{{ trans('bills.due_date') }}" icon="calendar_today" value="{{ Date::now()->toDateString() }}" show-date-format="{{ company_date_format() }}" date-format="Y-m-d" autocomplete="off" />

                        <x-form.group.money name="amount" label="{{ trans('general.amount') }}" value="0" :currency="$currency" />
                    </x-slot>
                </x-form.section>

                <x-form.section>
                    <x-slot name="head">
                        <x-form.section.head title="{{ trans('general.assign') }}" description="{{ trans('tax_obligations.form_description.assign') }}" />
                    </x-slot>

                    <x-slot name="body">
                        <x-form.group.vendor name="contact_id" label="{{ trans('tax_obligations.payee') }}" />

                        <x-form.group.category type="expense" :selected="$category_id" without-add-new />
                    </x-slot>
                </x-form.section>

                <x-form.section>
                    <x-slot name="head">
                        <x-form.section.head title="{{ trans_choice('general.others', 1) }}" description="{{ trans('tax_obligations.form_description.other') }}" />
                    </x-slot>

                    <x-slot name="body">
                        <x-form.group.date name="assessment_start_at" label="{{ trans('tax_obligations.assessment_start_at') }}" icon="calendar_today" show-date-format="{{ company_date_format() }}" date-format="Y-m-d" autocomplete="off" not-required />

                        <x-form.group.date name="assessment_end_at" label="{{ trans('tax_obligations.assessment_end_at') }}" icon="calendar_today" show-date-format="{{ company_date_format() }}" date-format="Y-m-d" autocomplete="off" not-required />

                        <x-form.group.text name="revenue_code" label="{{ trans('tax_obligations.revenue_code') }}" not-required />

                        <x-form.group.textarea name="barcode" label="{{ trans('tax_obligations.barcode') }}" not-required />

                        <x-form.group.textarea name="notes" label="{{ trans_choice('general.notes', 2) }}" not-required />

                        <x-form.group.attachment />
                    </x-slot>
                </x-form.section>

                <x-form.section>
                    <x-slot name="foot">
                        <x-form.buttons cancel-route="tax-obligations.index" />
                    </x-slot>
                </x-form.section>
            </x-form>
        </x-form.container>
    </x-slot>

    <x-script folder="purchases" file="tax-obligations" />
</x-layouts.admin>
