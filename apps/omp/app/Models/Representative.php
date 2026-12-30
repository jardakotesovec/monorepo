<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Casts\WebAddress;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;

/** Who sells a book for the press: an agent in some countries, or a supplier. The markets of its formats name them. */
final class Representative extends Model
{
    protected $primaryKey = 'representative_id';

    protected function casts(): array
    {
        return ['is_supplier' => 'boolean', 'url' => WebAddress::class];
    }

    /** @return HasMany<self, Submission> `$submission->representatives` */
    public static function of(Submission $submission): HasMany
    {
        return $submission->hasMany(self::class, 'submission_id')->orderBy('representative_id');
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** Whether it can only be deleted together with a market. */
    public function isInUse(): bool
    {
        return Market::query()->whereAny(['agent_id', 'supplier_id'], $this->id)->exists();
    }
}
