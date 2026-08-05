<?php

namespace App\Http\Controllers\Purchases;

use App\Abstracts\Http\Controller;
use App\Http\Requests\Purchase\TaxObligation as Request;
use App\Jobs\Document\CreateDocument;
use App\Models\Common\Contact;
use App\Models\Common\Item;
use App\Models\Document\Document;
use App\Models\Document\TaxObligation;
use App\Models\Setting\Category;
use App\Utilities\Date;
use App\Interfaces\Utility\DocumentNumber;
use Illuminate\Support\Facades\DB;

class TaxObligations extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:read-purchases-bills')->only('index', 'show');
        $this->middleware('permission:create-purchases-bills')->only('create', 'store');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $tax_obligations = TaxObligation::with(['document.contact', 'document.transactions'])
            ->whereHas('document', function ($query) {
                $query->bill();
            })
            ->join('documents', 'documents.id', '=', 'tax_obligations.document_id')
            ->where('documents.company_id', company_id())
            ->whereNull('documents.deleted_at')
            ->select('tax_obligations.*')
            ->orderBy('documents.due_at')
            ->paginate((int) request('limit', setting('default.list_limit', '25')));

        return $this->response('purchases.tax_obligations.index', compact('tax_obligations'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $tax_types = $this->getTaxTypes();
        $currency = config('money.currencies.' . default_currency());
        $category_id = $this->getDefaultTaxCategoryId();

        return view('purchases.tax_obligations.create', compact('tax_types', 'currency', 'category_id'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     *
     * @return Response
     */
    public function store(Request $request)
    {
        try {
            $tax_obligation = DB::transaction(function () use ($request) {
                $vendor = Contact::vendor()->findOrFail($request->get('contact_id'));
                $category = Category::expense()->findOrFail($request->get('category_id'));
                $currency_code = default_currency();
                $tax_type = $this->getTaxTypeName($request);

                $document_request = $this->getDocumentRequest($request, $vendor, $category, $tax_type, $currency_code);

                $request->merge($document_request);

                $bill = $this->dispatch(new CreateDocument($request));

                return TaxObligation::create([
                    'company_id'           => company_id(),
                    'document_id'          => $bill->id,
                    'tax_type'             => $tax_type,
                    'competence'           => $request->get('competence'),
                    'assessment_start_at'  => $request->get('assessment_start_at'),
                    'assessment_end_at'    => $request->get('assessment_end_at'),
                    'revenue_code'         => $request->get('revenue_code'),
                    'barcode'              => $request->get('barcode'),
                    'created_from'         => 'core::ui',
                    'created_by'           => user_id(),
                ]);
            });

            $response = [
                'success'  => true,
                'redirect' => route('tax-obligations.show', $tax_obligation->id),
            ];

            flash(trans('messages.success.created', ['type' => trans_choice('tax_obligations.tax_obligations', 1)]))->success();
        } catch (\Throwable $e) {
            $response = [
                'success'  => false,
                'redirect' => route('tax-obligations.create'),
                'message'  => $e->getMessage(),
            ];

            flash($e->getMessage())->error()->important();
        }

        return response()->json($response);
    }

    /**
     * Display the specified resource.
     *
     * @param TaxObligation $tax_obligation
     *
     * @return Response
     */
    public function show(TaxObligation $tax_obligation)
    {
        return redirect()->route('bills.show', $tax_obligation->document_id);
    }

    protected function getDocumentRequest(Request $request, Contact $vendor, Category $category, string $tax_type, string $currency_code): array
    {
        $amount = $request->get('amount');
        $item = Item::name($tax_type)->enabled()->first();
        $notes = $this->getDocumentNotes($request, $tax_type);

        return [
            'company_id'          => company_id(),
            'type'                => Document::BILL_TYPE,
            'document_number'     => app(DocumentNumber::class)->getNextNumber(Document::BILL_TYPE, $vendor),
            'order_number'        => $request->get('revenue_code'),
            'status'              => 'received',
            'issued_at'           => $request->get('issued_at'),
            'due_at'              => $request->get('due_at'),
            'amount'              => 0,
            'currency_code'       => $currency_code,
            'currency_rate'       => currency($currency_code)->getRate(),
            'discount_type'       => 'percentage',
            'discount'            => 0,
            'category_id'         => $category->id,
            'contact_id'          => $vendor->id,
            'contact_name'        => $vendor->name,
            'contact_email'       => $vendor->email,
            'contact_tax_number'  => $vendor->tax_number,
            'contact_phone'       => $vendor->phone,
            'contact_address'     => $vendor->address,
            'contact_city'        => $vendor->city,
            'contact_zip_code'    => $vendor->zip_code,
            'contact_state'       => $vendor->state,
            'contact_country'     => $vendor->country,
            'notes'               => $notes,
            'parent_id'           => 0,
            'created_from'        => 'core::ui',
            'created_by'          => user_id(),
            'items'               => [
                [
                    'item_id'       => $item?->id,
                    'category_id'   => $category->id,
                    'name'          => $tax_type,
                    'description'   => trans('tax_obligations.competence') . ': ' . $request->get('competence'),
                    'quantity'      => 1,
                    'price'         => $amount,
                    'tax_ids'       => [],
                    'discount'      => 0,
                    'discount_type' => 'percentage',
                ],
            ],
        ];
    }

    protected function getDocumentNotes(Request $request, string $tax_type): string
    {
        $notes = [
            trans_choice('tax_obligations.tax_obligations', 1) . ': ' . $tax_type,
            trans('tax_obligations.competence') . ': ' . $request->get('competence'),
        ];

        if ($request->filled('assessment_start_at') || $request->filled('assessment_end_at')) {
            $start = $request->filled('assessment_start_at') ? Date::parse($request->get('assessment_start_at'))->format('d/m/Y') : '';
            $end = $request->filled('assessment_end_at') ? Date::parse($request->get('assessment_end_at'))->format('d/m/Y') : '';

            $notes[] = trans('tax_obligations.assessment_period') . ': ' . trim($start . ' - ' . $end);
        }

        if ($request->filled('revenue_code')) {
            $notes[] = trans('tax_obligations.revenue_code') . ': ' . $request->get('revenue_code');
        }

        if ($request->filled('barcode')) {
            $notes[] = trans('tax_obligations.barcode') . ': ' . $request->get('barcode');
        }

        if ($request->filled('notes')) {
            $notes[] = $request->get('notes');
        }

        return implode(PHP_EOL, $notes);
    }

    protected function getDefaultTaxCategoryId(): int|null
    {
        $category = Category::expense()
            ->enabled()
            ->whereIn('name', ['Impostos e Taxas', 'Taxes', 'Tax'])
            ->first();

        return $category?->id ?: setting('default.expense_category');
    }

    protected function getTaxTypes(): array
    {
        return [
            'INSS'  => 'INSS',
            'DAS'   => 'DAS',
            'DARF'  => 'DARF',
            'FGTS'  => 'FGTS',
            'ISS'   => 'ISS',
            'IRRF'  => 'IRRF',
            'OTHER' => trans_choice('general.others', 1),
        ];
    }

    protected function getTaxTypeName(Request $request): string
    {
        $type = (string) $request->get('tax_type');

        if ($type === 'OTHER' && $request->filled('tax_type_custom')) {
            return trim($request->get('tax_type_custom'));
        }

        return $this->getTaxTypes()[$type] ?? $type;
    }
}
