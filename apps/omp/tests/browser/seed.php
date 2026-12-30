<?php

/* Called by the seed.php of the core: guidelines for its own reviewers, names for chapters, and a second book, that steps.mjs puts
   into the catalog, with a file that somebody wants to pay. */

use App\Enums\PaymentType;
use App\Models\PublicationFormat;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Payments\PaymentData;

return function (Press $press): void {
    $press->update([
        'internal_review_guidelines' => ['en' => '<p>Does it fit our list?</p>'], 'review_guidelines' => ['en' => '<p>Be fair to the moss.</p>'],
        'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication', 'chapter'], 'enable_publisher_id' => ['chapter'],
    ]);
    $second = Submission::factory()->create(['context_id' => $press->id, 'stage_id' => WorkflowStage::Production])->fresh();
    $second->currentPublication()->firstOrFail()->update(['title' => ['en' => 'On the growth of fern'], 'abstract' => ['en' => '<p>Fern is tall.</p>']]);
    Contributor::factory()->create(['publication_id' => $second->current_publication_id]);

    $format = PublicationFormat::create([
        'publication_id' => $second->current_publication_id, 'name' => ['en' => 'PDF'], 'physical_format' => false, 'entry_key' => PublicationFormat::DIGITAL,
        'is_available' => true, 'is_approved' => true, 'seq' => 1,
    ]);
    $file = SubmissionFile::factory()->for($second)->for($format, 'owner')->inStage(FileStage::Galley)->create(['name' => ['en' => 'Fern.pdf'], 'genre_id' => $press->genres()->firstOrFail()->id]);
    OpenPayment::factory()->create(['payment_data' => new PaymentData(PaymentType::PurchaseFile, $press->id, '9.90', 'CAD', $file->uploader_user_id, $file->id)]);
};
