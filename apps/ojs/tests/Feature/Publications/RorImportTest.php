<?php

namespace Tests\Feature\Publications;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Jobs\UpdateRorOrganizations;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Publications\RorDump;
use RuntimeException;
use Tests\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** The registry as a whole. Single organisations are in PublicationPartsApiTest. */
final class RorImportTest extends TestCase
{
    use RefreshDatabase;

    private const string RECORD = 'https://zenodo.org/api/records/6347574';

    private const string FILE = 'https://zenodo.org/api/records/1/files/v1.zip/content';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    public function test_all_organisations_are_added_and_brought_up_to_date(): void
    {
        $this->publish([
            $this->organization('01', ['Masaryk University' => ['en', 'label', 'ror_display'], 'Masarykova univerzita' => ['cs', 'label'], 'MU' => [null, 'acronym']]),
            $this->organization('02', ['Institute of "{Braces}" \\ and Ünïcode' => [null, 'ror_display']], 'inactive'),
            ['id' => 'https://ror.org/03', 'status' => 'active', 'names' => []],
        ]);
        dispatch_sync(new UpdateRorOrganizations);

        $masaryk = RorOrganization::query()->active()->search('masarykova')->sole();
        $this->assertEqualsCanonicalizing(['en' => 'Masaryk University', 'cs' => 'Masarykova univerzita'], $masaryk->name->all());
        $this->assertSame('Masarykova univerzita', $masaryk->displayName('cs'));
        $other = RorOrganization::query()->firstWhere('ror', 'https://ror.org/02');
        $this->assertSame('Institute of "{Braces}" \\ and Ünïcode', $other->displayName());
        $this->assertFalse($other->is_active);
        $this->assertSame(2, RorOrganization::query()->count());

        // A month later. What is not in the file any more stays, because articles name it.
        $this->publish([$this->organization('01', ['Masaryk Univ.' => ['en', 'ror_display']])]);
        dispatch_sync(new UpdateRorOrganizations);
        $this->assertSame(['en' => 'Masaryk Univ.'], $masaryk->fresh()->name->all());
        $this->assertSame($masaryk->id, RorOrganization::query()->firstWhere('ror', 'https://ror.org/01')->id);
        $this->assertSame(2, RorOrganization::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_records_are_read_across_the_parts_of_the_file(): void
    {
        $path = $this->archive(array_map(fn (int $i) => $this->organization((string) $i, [str_repeat("a\\\"}{$i}", 400) => ['en', 'ror_display']]), range(1, 200)));
        $records = iterator_to_array(new RorDump($path)->records(), false);

        $this->assertCount(200, $records);
        $this->assertSame(str_repeat('a\\"}200', 400), $records[199]['names'][0]['value']);
    }

    public function test_a_file_that_is_damaged_or_something_else_changes_nothing(): void
    {
        $this->publish([$this->organization('01', ['A' => ['en', 'ror_display']])], 'md5:'.str_repeat('0', 32));
        $this->assertThrows(fn () => dispatch_sync(new UpdateRorOrganizations), RuntimeException::class, 'checksum');

        $this->publish([['id' => 'https://ror.org/01', 'name' => 'Version 1 of the schema']]);
        $this->assertThrows(fn () => dispatch_sync(new UpdateRorOrganizations), RuntimeException::class, 'schema version 2');

        Http::swap(new Factory);
        Http::fake([self::RECORD => Http::response(['files' => [['links' => ['self' => 'https://evil.example/x.zip'], 'checksum' => 'md5:1']]])]);
        $this->assertThrows(fn () => dispatch_sync(new UpdateRorOrganizations), RuntimeException::class, 'No download file');
        $this->assertSame(0, DB::table('rors')->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_command(): void
    {
        Queue::fake();
        $this->artisan('ojs:ror:update')->assertSuccessful();
        Queue::assertPushed(UpdateRorOrganizations::class);

        $this->artisan('ojs:ror:update', ['file' => $this->archive([$this->organization('01', ['A' => ['en', 'ror_display']])])])
            ->expectsOutputToContain('1 organisations')->assertSuccessful();
        $this->artisan('ojs:ror:update', ['file' => '/nowhere'])->assertFailed();
    }

    /**
     * @param  array<string, list<string|null>>  $names  language and types by name
     * @return array<string, mixed>
     */
    private function organization(string $id, array $names, string $status = 'active'): array
    {
        return [
            'id' => "https://ror.org/$id", 'status' => $status, 'admin' => ['last_modified' => ['schema_version' => '2.1']],
            'names' => array_map(fn (string $name, array $about) => ['value' => $name, 'lang' => $about[0], 'types' => array_slice($about, 1)], array_keys($names), $names),
        ];
    }

    /** @param list<array<string, mixed>> $records */
    private function archive(array $records): string
    {
        $path = sys_get_temp_dir().'/ror-test-'.getmypid().'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('v1-ror-data.csv', 'id');
        $zip->addFromString('v1-ror-data.json', json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $zip->close();
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }

    /** @param list<array<string, mixed>> $records */
    private function publish(array $records, ?string $checksum = null): void
    {
        $content = (string) file_get_contents($this->archive($records));
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            self::RECORD => Http::response(['files' => [['links' => ['self' => self::FILE], 'checksum' => $checksum ?? 'md5:'.md5($content)]]]),
            self::FILE => Http::response($content),
        ]);
    }
}
