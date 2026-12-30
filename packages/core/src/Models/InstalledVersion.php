<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Pkp\Core\Application\ApplicationDefinition;

/**
 * A version of the application or of a plugin that is or was installed. The
 * application itself has the type "core" and the name that the ApplicationDefinition says.
 */
final class InstalledVersion extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_installed';

    public const UPDATED_AT = null;

    public $timestamps = true;

    protected $table = 'versions';

    protected $primaryKey = 'version_id';

    protected function casts(): array
    {
        return [
            'major' => 'integer',
            'minor' => 'integer',
            'revision' => 'integer',
            'build' => 'integer',
            'current' => 'boolean',
            'lazy_load' => 'boolean',
            'sitewide' => 'boolean',
            'date_installed' => 'datetime',
        ];
    }

    #[Scope]
    protected function ofApplication(Builder $query): void
    {
        $query->where('product_type', 'core')->where('product', ApplicationDefinition::current()->product());
    }

    /** The version of the application that the database belongs to. */
    public static function current(): ?self
    {
        return self::query()->ofApplication()->where('current', true)->first();
    }

    /** The first one from this version on that was here, whether it was installed or upgraded to. */
    public static function firstSince(int $major, int $minor): ?self
    {
        return self::query()->ofApplication()
            ->where(fn (Builder $query) => $query->where('major', '>', $major)->orWhere(fn (Builder $query) => $query->where('major', $major)->where('minor', '>=', $minor)))
            ->orderBy('major')->orderBy('minor')->orderBy('revision')->orderBy('build')->orderBy('date_installed')
            ->first();
    }

    /** "3.6.0.1", to show and for version_compare(). */
    public function number(): string
    {
        return "{$this->major}.{$this->minor}.{$this->revision}.{$this->build}";
    }
}
