<?php

namespace Tests\Feature\Site;

use Pkp\Core\Localization\DateFormats;
use Pkp\Core\Localization\Dates;

final class DateFormatsTest extends PageTestCase
{
    public function test_every_language_has_the_formats_chosen_for_it(): void
    {
        $this->journal->update(['date_format_short' => ['en' => 'm/d/Y', 'fr_CA' => 'd.m.Y'], 'date_format_long' => ['en' => 'F j Y']]);
        $day = now()->setDate(2026, 9, 24);

        $this->assertSame(['09/24/2026', 'September 24 2026'], [Dates::short($day, $this->journal), Dates::long($day, $this->journal)]);

        app()->setLocale('fr_CA');
        $this->assertSame(['24.09.2026', '24 septembre 2026'], [Dates::short($day, $this->journal), Dates::long($day, $this->journal)]);
        $this->assertSame('24 septembre 2026', Dates::long($day, null));
    }

    public function test_the_order_of_the_usual_formats_is_that_of_the_language(): void
    {
        $this->assertSame(['F j, Y', 'F j, Y - h:i A'], [DateFormats::usual('en')['date_long'], DateFormats::usual('en')['datetime_long']]);
        $this->assertSame(['j F Y', 'j F Y - h:i A'], [DateFormats::usual('de')['date_long'], DateFormats::usual('de')['datetime_long']]);
        $this->assertSame('Y F j', DateFormats::usual('zh_Hans')['date_long']);

        // What the installation has instead is for all.
        config(['pkp.date_formats.date_long' => 'Y/m/d']);
        $this->assertSame('Y/m/d', DateFormats::usual('de')['date_long']);
    }
}
