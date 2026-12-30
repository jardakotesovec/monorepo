<?php

namespace Tests\Feature;

use App\Enums\PaymentType;
use App\Sales\FileAccess;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\SubmissionFile;
use Tests\TestCase;

/** Payments as version 3 has written them. */
final class PaymentsMigrationTest extends TestCase
{
    public function test_a_press_that_sold_files_goes_on_with_it(): void
    {
        $this->press->update(['currency' => 'CAD']);
        $file = SubmissionFile::factory()->for($this->submission)->create(['sales_type' => 'directSales', 'direct_sales_price' => '9.99']);
        DB::table('press_settings')->where('press_id', $this->press->id)->where('setting_name', 'paymentsEnabled')->delete();
        DB::table('press_settings')->insert(['press_id' => $this->press->id, 'locale' => '', 'setting_name' => 'paymentsEnabled', 'setting_value' => '0']);
        DB::table('plugin_settings')->insert(['plugin_name' => 'manualpayment', 'context_id' => $this->press->id, 'setting_name' => 'manualInstructions', 'setting_value' => 'Send the money to Moss Street.']);
        $payment = 'O:25:"PKP\payment\QueuedPayment":6:{s:6:"amount";s:4:"9.99";s:12:"currencyCode";s:3:"CAD";s:6:"userId";i:'.$this->author->id
            .';s:7:"assocId";i:'.$file->id.';s:9:"contextId";i:'.$this->press->id.';s:4:"type";i:1;}';
        DB::table('queued_payments')->insert(['date_created' => now(), 'date_modified' => now(), 'payment_data' => $payment]);
        DB::table('queued_payments')->insert(['date_created' => now(), 'date_modified' => now(), 'payment_data' => 'O:3:"broken']);
        // One for each time that somebody opened the link.
        DB::table('queued_payments')->insert(['date_created' => now()->subYear(), 'date_modified' => now(), 'payment_data' => $payment]);

        // The second time nothing is left to do.
        foreach ([1, 2] as $time) {
            (require database_path('migrations/2026_02_18_000101_complete_payments.php'))->up();
            $open = $this->press->openPayments()->open()->sole();

            $this->assertSame([$this->press->id, $this->author->id, PaymentType::PurchaseFile, $file->id], [$open->context_id, $open->user_id, $open->payment_type, $open->assoc_id], "run $time");
            $this->assertSame('9.99 CAD', (string) $open->price());
            $this->assertEquals(today()->addDays(30), $open->expiry_date);
            $this->assertSame('Send the money to Moss Street.', $this->press->fresh()->manual_payment_instructions);
            $this->assertTrue(app(FileAccess::class)->canSell($this->press->fresh()));
        }
    }
}
