<?php

namespace Tests\Feature\Purchases;

use App\Exports\Purchases\Bills\Bills as Export;
use App\Jobs\Document\CreateDocument;
use App\Jobs\Document\UpdateDocument;
use App\Models\Banking\Transaction;
use App\Models\Common\Contact;
use App\Models\Document\Document;
use App\Models\Document\TaxObligation;
use App\Models\Setting\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Feature\FeatureTestCase;

class BillsTest extends FeatureTestCase
{
    public function testItShouldSeeBillListPage()
    {
        $this->loginAs()
            ->get(route('bills.index'))
            ->assertStatus(200)
            ->assertSeeText(trans_choice('general.bills', 2));
    }

    public function testItShouldSeeBillShowPage()
    {
        $request = $this->getRequest();

        $bill = $this->dispatch(new CreateDocument($request));

        $this->loginAs()
            ->get(route('bills.show', $bill->id))
            ->assertStatus(200)
            ->assertSee($bill->contact_email);
    }

    public function testItShouldSeeBillCreatePage()
    {
        $this->loginAs()
            ->get(route('bills.create'))
            ->assertStatus(200)
            ->assertSeeText(trans('general.title.new', ['type' => trans_choice('general.bills', 1)]));
    }

    public function testItShouldCreateBill()
    {
        $request = $this->getRequest();

        $this->loginAs()
            ->post(route('bills.store'), $request)
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        $this->assertDatabaseHas('documents', [
            'document_number' => $request['document_number'],
        ]);
    }

    public function testItShouldSeeTaxObligationListPage()
    {
        $this->loginAs()
            ->get(route('tax-obligations.index'))
            ->assertStatus(200)
            ->assertSeeText(trans_choice('tax_obligations.tax_obligations', 2));
    }

    public function testItShouldSeeTaxObligationCreatePage()
    {
        $this->loginAs()
            ->get(route('tax-obligations.create'))
            ->assertStatus(200)
            ->assertSeeText(trans('general.title.new', ['type' => trans_choice('tax_obligations.tax_obligations', 1)]))
            ->assertSee('title="' . trans('tax_obligations.payee') . '"', false)
            ->assertSee('form-select-contact_id', false)
            ->assertSee('form-select-category_id', false)
            ->assertSee('tax_type_custom', false)
            ->assertSee('public/js/purchases/tax-obligations.min.js', false);
    }

    public function testItShouldCreateTaxObligationAsBill()
    {
        $vendor = Contact::factory()->vendor()->enabled()->create();
        $category = Category::factory()->expense()->enabled()->create();

        $request = [
            'tax_type' => 'INSS',
            'competence' => '2026-06',
            'issued_at' => '2026-06-29',
            'due_at' => '2026-07-20',
            'amount' => '1500',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
            'revenue_code' => '1234',
        ];

        $this->loginAs()
            ->post(route('tax-obligations.store'), $request)
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        $tax_obligation = TaxObligation::first();

        $this->assertNotNull($tax_obligation);
        $this->assertEquals('INSS', $tax_obligation->tax_type);
        $this->assertEquals('2026-06', $tax_obligation->competence);

        $this->assertDatabaseHas('documents', [
            'id' => $tax_obligation->document_id,
            'type' => Document::BILL_TYPE,
            'status' => 'received',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
            'amount' => 1500,
        ]);
    }

    public function testItShouldCreateTaxObligationWithCustomType()
    {
        $vendor = Contact::factory()->vendor()->enabled()->create();
        $category = Category::factory()->expense()->enabled()->create();

        $request = [
            'tax_type' => 'OTHER',
            'tax_type_custom' => 'ICMS',
            'competence' => '2026-06',
            'issued_at' => '2026-06-29',
            'due_at' => '2026-07-20',
            'amount' => '250',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
        ];

        $this->loginAs()
            ->post(route('tax-obligations.store'), $request)
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        $tax_obligation = TaxObligation::first();

        $this->assertNotNull($tax_obligation);
        $this->assertEquals('ICMS', $tax_obligation->tax_type);

        $this->assertDatabaseHas('documents', [
            'id' => $tax_obligation->document_id,
            'type' => Document::BILL_TYPE,
            'amount' => 250,
        ]);

        $this->assertDatabaseHas('document_items', [
            'document_id' => $tax_obligation->document_id,
            'name' => 'ICMS',
            'price' => 250,
        ]);
    }

    public function testItShouldCreateTaxObligationInDefaultCurrency()
    {
        $vendor_currency_code = collect(array_keys(config('money.currencies')))
            ->first(fn ($code) => $code !== default_currency());

        $this->assertNotEmpty($vendor_currency_code);

        $vendor = Contact::factory()->vendor()->enabled()->create([
            'currency_code' => $vendor_currency_code,
        ]);
        $category = Category::factory()->expense()->enabled()->create();

        $request = [
            'tax_type' => 'INSS',
            'competence' => '2026-06',
            'issued_at' => '2026-06-29',
            'due_at' => '2026-07-20',
            'amount' => '1500',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
        ];

        $this->loginAs()
            ->post(route('tax-obligations.store'), $request)
            ->assertStatus(200);

        $tax_obligation = TaxObligation::first();

        $this->assertDatabaseHas('documents', [
            'id' => $tax_obligation->document_id,
            'type' => Document::BILL_TYPE,
            'currency_code' => default_currency(),
            'amount' => 1500,
        ]);
    }

    public function testItShouldCreateTaxObligationWithAttachment()
    {
        Storage::fake('uploads');
        Carbon::setTestNow(Carbon::create(2026, 6, 29));

        $vendor = Contact::factory()->vendor()->enabled()->create();
        $category = Category::factory()->expense()->enabled()->create();

        $file = new UploadedFile(
            base_path('public/img/empty_pages/bills.png'),
            'darf.png',
            'image/png',
            null,
            true
        );

        $request = [
            'tax_type' => 'DARF',
            'competence' => '2026-06',
            'issued_at' => '2026-06-29',
            'due_at' => '2026-07-20',
            'amount' => '110',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
            'attachment' => [$file],
        ];

        $this->loginAs()
            ->post(route('tax-obligations.store'), $request)
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        $tax_obligation = TaxObligation::first();

        $this->assertNotNull($tax_obligation);

        Storage::disk('uploads')->assertExists('2026/06/29/1/bills/darf.png');

        $this->assertDatabaseHas('mediables', [
            'mediable_type' => Document::class,
            'mediable_id'   => $tax_obligation->document_id,
            'tag'           => 'attachment',
        ]);

        $this->assertDatabaseHas('media', [
            'disk'           => 'uploads',
            'directory'      => '2026/06/29/1/bills',
            'filename'       => 'darf',
            'extension'      => 'png',
            'mime_type'      => 'image/png',
            'aggregate_type' => 'image',
        ]);

        Carbon::setTestNow();
    }

    public function testItShouldSeeTaxBadgeOnBillListWhenTaxObligationExists()
    {
        $vendor = Contact::factory()->vendor()->enabled()->create();
        $category = Category::factory()->expense()->enabled()->create();

        $request = [
            'tax_type' => 'FGTS',
            'competence' => '2026-06',
            'issued_at' => '2026-06-29',
            'due_at' => '2026-07-20',
            'amount' => '450',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
        ];

        $this->loginAs()
            ->post(route('tax-obligations.store'), $request)
            ->assertStatus(200);

        $this->loginAs()
            ->get(route('bills.index'))
            ->assertStatus(200)
            ->assertSeeText(trans('tax_obligations.badge'));
    }

    public function testItShouldSeeFiscalBlockOnBillShowPageWhenTaxObligationExists()
    {
        $vendor = Contact::factory()->vendor()->enabled()->create();
        $category = Category::factory()->expense()->enabled()->create();

        $request = [
            'tax_type' => 'ISS',
            'competence' => '2026-06',
            'issued_at' => '2026-06-29',
            'due_at' => '2026-07-20',
            'amount' => '600',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
            'revenue_code' => '9876',
        ];

        $this->loginAs()
            ->post(route('tax-obligations.store'), $request)
            ->assertStatus(200);

        $tax_obligation = TaxObligation::first();

        $this->loginAs()
            ->get(route('bills.show', $tax_obligation->document_id))
            ->assertStatus(200)
            ->assertSeeText(trans('tax_obligations.block_title'))
            ->assertSeeText('ISS')
            ->assertSeeText('9876');
    }

    public function testItShouldNotSeeFiscalBlockOnBillShowPageWithoutTaxObligation()
    {
        $request = $this->getRequest();

        $bill = $this->dispatch(new CreateDocument($request));

        $this->loginAs()
            ->get(route('bills.show', $bill->id))
            ->assertStatus(200)
            ->assertDontSeeText(trans('tax_obligations.block_title'));
    }

    public function testItShouldDeleteTaxObligationMetadataWhenBillIsDeleted()
    {
        $vendor = Contact::factory()->vendor()->enabled()->create();
        $category = Category::factory()->expense()->enabled()->create();

        $request = [
            'tax_type' => 'DAS',
            'competence' => '2026-06',
            'issued_at' => '2026-06-29',
            'due_at' => '2026-07-20',
            'amount' => '300',
            'contact_id' => $vendor->id,
            'category_id' => $category->id,
        ];

        $this->loginAs()
            ->post(route('tax-obligations.store'), $request)
            ->assertStatus(200);

        $tax_obligation = TaxObligation::first();

        $this->loginAs()
            ->delete(route('bills.destroy', $tax_obligation->document_id))
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        $this->assertSoftDeleted('documents', [
            'id' => $tax_obligation->document_id,
        ]);

        $this->assertSoftDeleted('tax_obligations', [
            'id' => $tax_obligation->id,
        ]);
    }

    public function testItShouldNotAllowTwoTaxObligationsForTheSameBill()
    {
        $request = $this->getRequest();

        $bill = $this->dispatch(new CreateDocument($request));

        TaxObligation::create([
            'company_id'  => $bill->company_id,
            'document_id' => $bill->id,
            'tax_type'    => 'DAS',
            'competence'  => '2026-06',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        TaxObligation::create([
            'company_id'  => $bill->company_id,
            'document_id' => $bill->id,
            'tax_type'    => 'INSS',
            'competence'  => '2026-07',
        ]);
    }

    public function testItShouldRejectTaxObligationWithoutDocument()
    {
        $this->expectException(\DomainException::class);

        TaxObligation::create([
            'company_id'  => company_id(),
            'document_id' => 999999999,
            'tax_type'    => 'DAS',
            'competence'  => '2026-06',
        ]);
    }

    public function testItShouldRejectTaxObligationForNonBillDocument()
    {
        $this->expectException(\DomainException::class);

        $invoice = Document::factory()->invoice()->create();

        TaxObligation::create([
            'company_id'  => $invoice->company_id,
            'document_id' => $invoice->id,
            'tax_type'    => 'DAS',
            'competence'  => '2026-06',
        ]);
    }

    public function testItShouldCreateBillWithAttachment()
    {
        Storage::fake('uploads');
        Carbon::setTestNow(Carbon::create(2021, 05, 15));

        $file = new UploadedFile(
            base_path('public/img/empty_pages/bills.png'),
            'bills.png',
            'image/png',
            null,
            true
        );

        $request = $this->getRequest();
        $request['attachment'] = [$file];

        $this->loginAs()
            ->post(route('bills.store'), $request)
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        Storage::disk('uploads')->assertExists('2021/05/15/1/bills/bills.png');

        $this->assertDatabaseHas('documents', [
            'document_number' => $request['document_number']
        ]);

        $this->assertDatabaseHas('mediables', [
            'mediable_type' => Document::class,
            'tag'           => 'attachment',
        ]);

        $this->assertDatabaseHas('media', [
            'disk'           => 'uploads',
            'directory'      => '2021/05/15/1/bills',
            'filename'       => 'bills',
            'extension'      => 'png',
            'mime_type'      => 'image/png',
            'aggregate_type' => 'image',
        ]);
    }

    public function testItShouldCreateBillWithRecurring()
    {
        $request = $this->getRequest(true);

        $this->loginAs()
            ->post(route('recurring-bills.store'), $request)
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        $this->assertDatabaseHas('documents', [
            'type' => Document::BILL_RECURRING_TYPE,
            'document_number' => $request['document_number'],
        ]);
    }

    public function testItShouldSeeBillUpdatePage()
    {
        $request = $this->getRequest();

        $bill = $this->dispatch(new CreateDocument($request));

        $this->loginAs()
            ->get(route('bills.edit', $bill->id))
            ->assertStatus(200)
            ->assertSee($bill->contact_email);
    }

    public function testItShouldUpdateBill()
    {
        $request = $this->getRequest();

        $bill = $this->dispatch(new CreateDocument($request));

        $request['contact_email'] = $this->faker->safeEmail;

        $this->loginAs()
            ->patch(route('bills.update', $bill->id), $request)
            ->assertStatus(200)
            ->assertSee($request['contact_email']);

        $this->assertFlashLevel('success');

        $this->assertDatabaseHas('documents', [
            'document_number' => $request['document_number'],
            'contact_email' => $request['contact_email'],
        ]);
    }

    public function testItShouldDeleteBill()
    {
        $request = $this->getRequest();

        $bill = $this->dispatch(new CreateDocument($request));

        $this->loginAs()
            ->delete(route('bills.destroy', $bill->id))
            ->assertStatus(200);

        $this->assertFlashLevel('success');

        $this->assertSoftDeleted('documents', [
            'document_number' => $request['document_number'],
        ]);
    }

    public function testItShouldExportBills()
    {
        $count = 5;
        Document::factory()->bill()->count($count)->create();

        Excel::fake();

        $this->loginAs()
            ->get(route('bills.export'))
            ->assertStatus(200);

        Excel::matchByRegex();

        Excel::assertDownloaded(
            '/' . str()->filename(trans_choice('general.bills', 2)) . '-\d{10}\.xlsx/',
            function (Export $export) use ($count) {
                // Assert that the correct export is downloaded.
                return $export->sheets()[0]->collection()->count() === $count;
            }
        );
    }

    public function testItShouldExportSelectedBills()
    {
        $create_count = 5;
        $select_count = 3;

        $bills = Document::factory()->bill()->count($create_count)->create();

        Excel::fake();

        $this->loginAs()
            ->post(
                route('bulk-actions.action', ['group' => 'purchases', 'type' => 'bills']),
                ['handle' => 'export', 'selected' => $bills->take($select_count)->pluck('id')->toArray()]
            )
            ->assertStatus(200);

        Excel::matchByRegex();

        Excel::assertDownloaded(
            '/' . str()->filename(trans_choice('general.bills', 2)) . '-\d{10}\.xlsx/',
            function (Export $export) use ($select_count) {
                return $export->sheets()[0]->collection()->count() === $select_count;
            }
        );
    }

    public function testItShouldImportBills()
    {
        Excel::fake();

        $this->loginAs()
            ->post(
                route('bills.import'),
                [
                    'import' => UploadedFile::fake()->createWithContent(
                        'bills.xlsx',
                        File::get(public_path('files/import/bills.xlsx'))
                    ),
                ]
            )
            ->assertStatus(200);

        Excel::assertImported('bills.xlsx');

        $this->assertFlashLevel('success');
    }

    public function testItShouldUpdateTransactionContactWhenBillVendorChanges()
    {
        $vendorA = Contact::factory()->vendor()->enabled()->create();
        $vendorB = Contact::factory()->vendor()->enabled()->create();

        $request = $this->getRequest();
        $request['status']        = 'draft';
        $request['contact_id']    = $vendorA->id;
        $request['contact_name']  = $vendorA->name;
        $request['contact_email'] = $vendorA->email;

        $bill = $this->dispatch(new CreateDocument($request));

        // Non-reconciled transaction — must follow the new contact
        $transaction = Transaction::factory()->expense()->create([
            'document_id' => $bill->id,
            'contact_id'  => $vendorA->id,
            'reconciled'  => 0,
        ]);

        $request['contact_id']    = $vendorB->id;
        $request['contact_name']  = $vendorB->name;
        $request['contact_email'] = $vendorB->email;

        $this->dispatch(new UpdateDocument($bill, $request));

        $transaction->refresh();

        $this->assertEquals($vendorB->id, $transaction->contact_id);
    }

    public function testItShouldThrowWhenChangingContactOnBillWithReconciledTransaction()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/reconciled/i');

        $vendorA = Contact::factory()->vendor()->enabled()->create();
        $vendorB = Contact::factory()->vendor()->enabled()->create();

        $request = $this->getRequest();
        $request['status']        = 'draft';
        $request['contact_id']    = $vendorA->id;
        $request['contact_name']  = $vendorA->name;
        $request['contact_email'] = $vendorA->email;

        $bill = $this->dispatch(new CreateDocument($request));

        // Any reconciled transaction on the bill must block the contact change
        Transaction::factory()->expense()->create([
            'document_id' => $bill->id,
            'contact_id'  => $vendorA->id,
            'reconciled'  => 1,
        ]);

        $request['contact_id']    = $vendorB->id;
        $request['contact_name']  = $vendorB->name;
        $request['contact_email'] = $vendorB->email;

        $this->dispatch(new UpdateDocument($bill, $request));
    }

    public function getRequest($recurring = false)
    {
        $factory = Document::factory();

        $factory = $recurring ? $factory->bill()->items()->recurring() : $factory->bill()->items();

        return $factory->raw();
    }
}
