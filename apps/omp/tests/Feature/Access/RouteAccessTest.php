<?php

namespace Tests\Feature\Access;

use App\Enums\PaymentType;
use App\Models\PublicationFormat;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentData;
use Pkp\Core\Testing\ChecksRouteAccess;
use Pkp\Core\Testing\TestCase;

/** Who opens which address of the API. Those that are not of presses alone are listed in ChecksRouteAccess. */
final class RouteAccessTest extends TestCase
{
    use ChecksRouteAccess;

    private static function ofThisApplication(): array
    {
        return [
            'signedIn' => [
                // The names of ONIX.
                '' => 'codeLists',
            ],
            'management' => [
                'catalog' => 'index order',
                'identifiers' => 'show',
                'openPayments' => 'confirm destroy index',
                'payments' => 'index show',
            ],
        ];
    }

    private function openWithoutTheContext(): array
    {
        return ['codeLists'];
    }

    private function settings(): array
    {
        return ['enabled_doi_types' => ['publication'], 'payments_enabled' => true, 'currency' => 'EUR', 'payment_plugin_name' => 'ManualPayment'];
    }

    private function thingsOf(Press $press, Submission $book, User $stranger): array
    {
        $this->enablePlugin('urn', $press);
        $format = PublicationFormat::create(['publication_id' => $book->current_publication_id, 'name' => ['en' => 'PDF'], 'entry_key' => PublicationFormat::DIGITAL, 'seq' => 1]);
        $file = SubmissionFile::factory()->create(['submission_id' => $book->id, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id]);
        $payment = ['type' => PaymentType::PurchaseFile, 'contextId' => $press->id, 'amount' => '50.00', 'currency' => 'EUR', 'userId' => $stranger->id, 'itemId' => $file->id];

        return [
            'completedPayment' => CompletedPayment::factory()->create(['context_id' => $press->id, 'payment_type' => PaymentType::PurchaseFile, 'assoc_id' => $file->id])->getKey(),
            'doiItem' => $book->current_publication_id,
            'doiType' => IdentifiedKind::WORK,
            'identifiedItem' => $book->current_publication_id,
            'identifiedKind' => IdentifiedKind::WORK,
            'openPayment' => OpenPayment::factory()->create(['payment_data' => new PaymentData(...$payment)])->getKey(),
            'operation' => 'monographs',
            'section' => Series::create(['press_id' => $press->id, 'path' => 'plants', 'seq' => 1, 'title' => ['en' => 'Plants']])->id,
        ];
    }
}
