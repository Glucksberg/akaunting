<?php

namespace App\Http\Requests\Purchase;

use App\Abstracts\Http\FormRequest;

class TaxObligation extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $attachment = 'nullable';

        if ($this->files->get('attachment')) {
            $attachment = 'mimes:' . config('filesystems.mimes') . '|between:0,' . config('filesystems.max_size') * 1024;
        }

        return [
            'tax_type'             => 'required|string|max:50',
            'tax_type_custom'      => 'required_if:tax_type,OTHER|nullable|string|max:50',
            'competence'           => 'required|date_format:Y-m',
            'issued_at'            => 'required|date_format:Y-m-d H:i:s|before_or_equal:due_at',
            'due_at'               => 'required|date_format:Y-m-d H:i:s|after_or_equal:issued_at',
            'amount'               => 'required|amount',
            'contact_id'           => 'required|integer',
            'category_id'          => 'required|integer',
            'assessment_start_at'  => 'nullable|date_format:Y-m-d',
            'assessment_end_at'    => 'nullable|date_format:Y-m-d|after_or_equal:assessment_start_at',
            'revenue_code'         => 'nullable|string|max:255',
            'barcode'              => 'nullable|string',
            'notes'                => 'nullable|string',
            'attachment.*'         => $attachment,
        ];
    }
}
