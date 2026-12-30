<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\Model;

/** The part of a subscription that only those of institutions have: who it is and how its readers are recognised. */
final class InstitutionalSubscription extends Model
{
    use HasFactory;

    protected $primaryKey = 'institutional_subscription_id';

    /** The domain is the given host or one above it: example.org covers www.example.org. */
    #[Scope]
    protected function coveringHost(Builder $query, string $host): void
    {
        $labels = explode('.', strtolower(trim($host, '.')));
        $domains = array_map(fn (int $i) => implode('.', array_slice($labels, $i)), array_keys($labels));

        $query->where('domain', '!=', '')->whereIn($query->raw('lower(domain)'), $domains);
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    /** @return BelongsTo<Institution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id')->withTrashed();
    }
}
