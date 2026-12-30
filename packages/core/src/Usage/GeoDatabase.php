<?php

namespace Pkp\Core\Usage;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use MaxMind\Db\Reader\InvalidDatabaseException;
use Pkp\Core\Models\Context;

/** Where a reader is, as exactly as site and context want to know it. */
final class GeoDatabase
{
    public const string FILE = UsageFiles::ROOT.'/IPGeoDB.mmdb';

    private const array LEVELS = ['disabled', 'country', 'country+region', 'country+region+city'];

    private ?Reader $reader = null;

    public function __construct(private readonly UsageFiles $files) {}

    public function locate(string $ip, Context $context): Location
    {
        $level = self::levelOf($context);

        if ($level === 0 || ! $this->files->disk()->exists(self::FILE)) {
            return new Location;
        }

        try {
            $this->reader ??= new Reader($this->files->disk()->path(self::FILE));
            $place = $this->reader->city($ip);
        } catch (AddressNotFoundException) {
            return new Location;
        } catch (InvalidDatabaseException $exception) {
            report($exception);

            return new Location;
        }

        return new Location(
            $place->country->isoCode,
            $level >= 2 ? $place->mostSpecificSubdivision->isoCode : null,
            $level >= 3 ? $place->city->name : null,
        );
    }

    /** 0 if places are not recorded, 1 for countries, 2 also regions, 3 also cities. */
    public static function levelOf(Context $context): int
    {
        return (int) array_search($context->geoLevel(), self::LEVELS, true);
    }
}
