<?php

namespace App\Models\Document;

use App\Abstracts\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaxObligation extends Model
{
    use HasFactory;

    protected $table = 'tax_obligations';

    protected $fillable = [
        'company_id',
        'document_id',
        'tax_type',
        'competence',
        'assessment_start_at',
        'assessment_end_at',
        'revenue_code',
        'barcode',
        'created_from',
        'created_by',
    ];

    protected $casts = [
        'assessment_start_at' => 'date',
        'assessment_end_at'   => 'date',
        'deleted_at'          => 'datetime',
    ];

    protected $sortable = [
        'tax_type',
        'competence',
        'created_at',
    ];

    protected static function booted()
    {
        static::saving(function (TaxObligation $tax_obligation) {
            $document_exists = Document::query()
                ->withoutGlobalScopes()
                ->where('documents.id', $tax_obligation->document_id)
                ->where('documents.company_id', $tax_obligation->company_id)
                ->where('documents.type', Document::BILL_TYPE)
                ->whereNull('documents.deleted_at')
                ->exists();

            if (! $document_exists) {
                throw new \DomainException('Tax obligation must reference an active bill from the same company.');
            }
        });
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
