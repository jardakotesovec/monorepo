<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/**
 * An organisation whose readers are recognised by their IP address, for
 * subscriptions and usage statistics.
 */
final class Institution extends Model
{
    use HasFactory, HasSettings, SoftDeletes;

    protected $primaryKey = 'institution_id';

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required'),
        ];
    }

    /**
     * Institutions that this IP address belongs to.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withIp(Builder $query, string $ip): void
    {
        $query->whereHas('ipRanges', fn ($ranges) => $ranges->containing($ip));
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return HasMany<InstitutionIpRange, $this> in the order in which they were entered */
    public function ipRanges(): HasMany
    {
        return $this->hasMany(InstitutionIpRange::class, 'institution_id')->orderBy('institution_ip_id');
    }
}
