<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Package;
use Pkp\Core\Testing\TestCase;
use ReflectionClass;

/** An email that is missing in one of the lists is never sent, and nobody hears of it. */
final class EmailTextsTest extends TestCase
{
    public function test_every_email_of_the_core_is_in_its_lists(): void
    {
        $mails = array_filter($this->mailsOfTheCore(), fn (string $mail) => MailType::of($mail)->key !== null);
        $keys = array_map(fn (string $mail) => MailType::of($mail)->key, $mails);

        $this->assertNotSame([], $mails);
        $this->assertSame([], array_values(array_diff($mails, new ReflectionClass(Mailables::class)->getConstant('CORE'))), 'Name them in Mailables.');
        $this->assertSame([], array_values(array_diff($keys, array_keys($this->textsOfTheCore()))), 'They have no text in email_templates.php of the core.');
        $this->assertSame([], array_values(array_diff(array_keys($this->textsOfTheCore()), $keys)), 'Texts of no email.');
    }

    /** It takes the list of the core, and names what it leaves out. */
    public function test_the_application_has_every_email_of_the_core_or_names_it(): void
    {
        $own = DefaultText::data('email_templates');
        preg_match_all("/'([A-Z][A-Z_]+)'/", (string) file_get_contents(database_path('data/email_templates.php')), $named);

        $this->assertSame([], array_values(array_diff(array_keys($this->textsOfTheCore()), array_keys($own), $named[1])), 'Emails of the core that are forgotten');
        $this->assertSame([], array_values(array_diff($named[1], array_keys($this->textsOfTheCore()), array_keys($own))), 'Emails that the core does not have');
    }

    /** @return array<string, array{string, string, string}> */
    private function textsOfTheCore(): array
    {
        return require Package::path('database/data/email_templates.php');
    }

    /** @return list<class-string<TemplateMail>> */
    private function mailsOfTheCore(): array
    {
        return collect(File::allFiles(Package::path('src/Mail')))
            ->map(fn ($file) => 'Pkp\\Core\\Mail\\'.Str::of($file->getRelativePathname())->beforeLast('.php')->replace('/', '\\'))
            ->filter(fn (string $class) => is_subclass_of($class, TemplateMail::class) && ! new ReflectionClass($class)->isAbstract())
            ->values()->all();
    }
}
