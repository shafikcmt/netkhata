<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SmsLog;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CorrectionsAndImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('phone', '01700000001')->firstOrFail();
        app(Tenant::class)->set($this->admin->company);
        // Has one unpaid bill of 500 taka.
        $this->customer = Customer::where('phone', '01800000001')->firstOrFail();
    }

    public function test_a_wrong_payment_can_be_voided_and_its_trx_id_used_again(): void
    {
        $pay = fn () => $this->actingAs($this->admin)->post("/admin/customers/{$this->customer->id}/payments",
            ['amount' => '500', 'method' => 'bkash', 'trx_id' => 'ABC123']);
        $pay()->assertSessionHasNoErrors();
        $this->assertSame(0, $this->customer->due());
        $this->assertTrue(SmsLog::where('phone', $this->customer->phone)->exists());

        $payment = Payment::where('trx_id', 'ABC123')->firstOrFail();
        $this->actingAs($this->admin)->post("/admin/payments/{$payment->id}/void")->assertSessionHas('success');
        $this->assertSame(50000, $this->customer->due());
        $this->assertSame('voided', $payment->refresh()->status);
        $this->actingAs($this->admin)->post("/admin/payments/{$payment->id}/void")->assertSessionHas('error');

        $pay()->assertSessionHasNoErrors();
        $this->assertSame(0, $this->customer->due());
    }

    public function test_a_bill_can_be_discounted_and_extra_money_stays_as_advance(): void
    {
        $invoice = $this->customer->invoices()->firstOrFail();
        $this->actingAs($this->admin)->post("/admin/customers/{$this->customer->id}/payments", ['amount' => '500', 'method' => 'cash']);
        $this->actingAs($this->admin)->put("/admin/invoices/{$invoice->id}", ['amount' => '300'])->assertSessionHas('success');

        $this->assertSame(0, $this->customer->due());
        $this->assertSame(20000, $this->customer->credit());
    }

    public function test_deactivating_switches_the_line_off_and_reactivating_restores_it(): void
    {
        $form = fn (bool $active) => [...$this->customer->only('name', 'phone', 'package_id', 'zone_id', 'router_id', 'pppoe_username', 'billing_day'), 'active' => $active];

        $this->actingAs($this->admin)->put("/admin/customers/{$this->customer->id}", $form(false))->assertSessionHasNoErrors();
        $this->assertSame('suspended', $this->customer->refresh()->line_status);

        $this->actingAs($this->admin)->put("/admin/customers/{$this->customer->id}", $form(true))->assertSessionHasNoErrors();
        $this->assertSame('active', $this->customer->refresh()->line_status);
    }

    private function upload(string $csv)
    {
        return $this->actingAs($this->admin)->post('/admin/customers/import',
            ['file' => UploadedFile::fake()->createWithContent('c.csv', $csv), 'bill_now' => false]);
    }

    public function test_import_adds_customers_with_old_dues_and_login(): void
    {
        $this->upload("\xEF\xBB\xBFname,phone,package,zone,previous_due,password\nকরিম,1912345678,বেসিক,নতুন জোন,750.50,secret123\n\n")
            ->assertSessionHasNoErrors();

        $added = Customer::where('phone', '01912345678')->firstOrFail();
        $this->assertSame(75050, $added->due());
        $this->assertSame('নতুন জোন', $added->zone->name);
        $this->assertNotNull($added->user_id);
    }

    public function test_one_bad_row_stops_the_whole_import(): void
    {
        $count = Customer::count();
        $invoices = Invoice::count();

        $this->upload("name,phone,package\nকরিম,01912345678,বেসিক\nরহিম,01800000001,বেসিক\nসেলিম,01912345679,নেই\n")
            ->assertSessionHasErrors('file');

        $this->assertSame($count, Customer::count());
        $this->assertSame($invoices, Invoice::count());
    }

    public function test_export_is_a_csv_of_this_company_without_formulas(): void
    {
        $this->customer->update(['address' => '=1+1']);

        $body = $this->actingAs($this->admin)->get('/admin/customers/export.csv')->assertOk()->getContent();

        $this->assertStringContainsString('01800000001', $body);
        $this->assertStringContainsString("'=1+1", $body);
    }
}
