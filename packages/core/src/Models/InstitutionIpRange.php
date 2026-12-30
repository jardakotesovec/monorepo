<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * IPv4 addresses of an institution, as entered (`ip_string`) and as numbers to
 * search by. `ip_end` is null for a single address.
 */
final class InstitutionIpRange extends Model
{
    use HasFactory;

    protected $table = 'institution_ip';

    protected $primaryKey = 'institution_ip_id';

    protected function casts(): array
    {
        return ['ip_start' => 'integer', 'ip_end' => 'integer'];
    }

    #[Scope]
    protected function containing(Builder $query, string $ip): void
    {
        // Readers with an IPv6 address belong to no institution.
        $number = ip2long($ip);

        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $range) => $range->where('ip_start', '<=', $number)->where('ip_end', '>=', $number))
            ->orWhere(fn (Builder $single) => $single->where('ip_start', $number)->whereNull('ip_end')))
            ->when($number === false, fn (Builder $query) => $query->whereRaw('1 = 0'));
    }

    /** @return BelongsTo<Institution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    /**
     * From "10.0.0.1", "10.0.*.*", "10.0.0.1 - 10.0.0.9" or "10.0.0.0/8".
     *
     * @throws InvalidArgumentException if it is none of these
     */
    public static function fromText(string $text): self
    {
        $text = trim($text);

        if (preg_match('/^([\d.]+)\/(\d{1,2})$/', $text, $cidr) && $cidr[2] <= 32) {
            $hosts = (1 << (32 - (int) $cidr[2])) - 1;
            $start = self::toNumber($cidr[1]) & ~$hosts;
            $end = $start | $hosts;
        } else {
            $ends = explode('-', $text, 2);
            $start = self::toNumber(str_replace('*', '0', $ends[0]));
            $end = self::toNumber(str_replace('*', '255', $ends[1] ?? $ends[0]));
        }

        if ($end < $start) {
            throw new InvalidArgumentException("The IP range [$text] ends before it starts.");
        }

        return new self(['ip_string' => $text, 'ip_start' => $start, 'ip_end' => $end === $start ? null : $end]);
    }

    private static function toNumber(string $ip): int
    {
        // Without zeros in front: some systems read 010 as 8.
        $address = filter_var(trim($ip), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);

        return $address === false ? throw new InvalidArgumentException("[$ip] is not an IPv4 address.") : (int) ip2long($address);
    }
}
