<?php

namespace Tests\Feature\Business;

use App\Identifiers\KindsOfJournals;
use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\ExportFile;
use Pkp\Core\Extensions\Contracts\ChecksDeposits;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use RuntimeException;
use Throwable;

final class FakeAgency implements ChecksDeposits, DoiRegistrationAgency
{
    /** @var list<string> */
    public static array $problems = [];

    /** What it answers, the first one first. "Thank you" if there is none. @var list<DepositReceipt|Throwable> */
    public static array $answers = [];

    /** @var list<DoiDeposit> */
    public static array $deposits = [];

    public static ?string $failure = null;

    public static function reset(): void
    {
        self::$deposits = [];
        self::$failure = null;
        self::$problems = [];
        self::$answers = [];
    }

    public function name(): string
    {
        return 'fake';
    }

    public function title(): string
    {
        return 'Fake agency';
    }

    public function problems(Journal $journal): array
    {
        return self::$problems;
    }

    public function types(): array
    {
        return [IdentifiedKind::WORK, KindsOfJournals::ISSUE];
    }

    public function deposit(DoiDeposit $deposit): DepositReceipt
    {
        self::$deposits[] = $deposit;

        return self::$failure ? throw new RuntimeException(self::$failure) : $this->answer();
    }

    public function check(DoiDeposit $deposit, string $reference): DepositReceipt
    {
        return $this->answer();
    }

    public function recordUrl(Doi $doi, Journal $journal): string
    {
        return "https://fake.test/$doi->doi";
    }

    private function answer(): DepositReceipt
    {
        $answer = array_shift(self::$answers) ?? DepositReceipt::registered('Thank you');

        return $answer instanceof Throwable ? throw $answer : $answer;
    }

    public function export(array $deposits): ExportFile
    {
        return new ExportFile('dois.xml', 'application/xml', implode(' ', array_map(fn (DoiDeposit $deposit) => $deposit->dois->implode('doi', ' '), $deposits)));
    }
}
