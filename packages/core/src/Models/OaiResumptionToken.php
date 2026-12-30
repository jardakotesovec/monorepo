<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;

/** Lets a harvester continue a long list where the last answer ended. */
final class OaiResumptionToken extends Model
{
    use HasFactory, MassPrunable;

    protected $primaryKey = 'oai_resumption_token_id';

    /** The column holds a Unix timestamp. */
    protected $dateFormat = 'U';

    protected function casts(): array
    {
        return [
            'expire' => 'datetime',
            'record_offset' => 'integer',
            'params' => 'array',
        ];
    }

    #[Scope]
    protected function valid(Builder $query): void
    {
        $query->where('expire', '>=', now()->getTimestamp());
    }

    public function prunable(): Builder
    {
        return self::query()->where('expire', '<', now()->getTimestamp());
    }
}
