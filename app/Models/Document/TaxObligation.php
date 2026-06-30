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

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
