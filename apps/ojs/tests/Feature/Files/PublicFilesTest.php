<?php

namespace Tests\Feature\Files;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Tests\ActsAsSiteAdmin;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class PublicFilesTest extends TestCase
{
    use ActsAsSiteAdmin;
    use RefreshDatabase;

    private Journal $journal;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->user = $this->userWithRole(Role::Reviewer, $this->journal);
    }

    public function test_an_image_for_a_text_can_be_read_by_everybody_and_does_not_name_the_user(): void
    {
        $url = $this->send(UploadedFile::fake()->image('Rita Reviewer.jpeg'))->assertCreated()->json('data.url');

        $this->assertMatchesRegularExpression('~^http://localhost/public/site/images/\w{32}/\w{26}\.jpg$~', $url);
        $this->app->make('auth')->forgetGuards();
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_only_images_without_scripts_are_taken(): void
    {
        $this->send(UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))->assertUnprocessable();
        $this->send(UploadedFile::fake()->createWithContent('a.bmp', $this->bitmap()))
            ->assertJsonPath('errors.file.0', 'You can only upload the following types of files: gif, jpg, png, webp.');
        $this->send(UploadedFile::fake()->createWithContent('a.png', '<html><script>x()</script></html>'))
            ->assertJsonPath('errors.file.0', 'The image you uploaded is not valid.');
        $image = UploadedFile::fake()->image('a.png', 60, 60);
        $this->send(UploadedFile::fake()->createWithContent('a.png', substr($image->getContent(), 0, 100)))
            ->assertJsonPath('errors.file.0', 'The image you uploaded is not valid.');
        $this->post("/api/v2/journals/{$this->journal->path}/publicImages", ['file' => 'text'], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->send(new UploadedFile(__FILE__, 'big.png', error: UPLOAD_ERR_INI_SIZE, test: true))
            ->assertJsonPath('errors.file.0', 'Files larger than '.ini_get('upload_max_filesize').' can not be uploaded.');
        $this->postJson("/api/v2/journals/{$this->journal->path}/publicImages")->assertUnprocessable();
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->app->make('auth')->forgetGuards();
        $this->postJson("/api/v2/journals/{$this->journal->path}/publicImages")->assertUnauthorized();
    }

    public function test_the_texts_of_the_site_can_have_images_too(): void
    {
        $this->actAsSiteAdmin();

        $this->post('/api/v2/site/publicImages', ['file' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])->assertCreated();
    }

    public function test_every_user_has_limited_space(): void
    {
        config(['pkp.public_image_quota' => 10]);
        $this->send(UploadedFile::fake()->image('a.png')->size(8))->assertCreated();
        $path = Storage::disk('public')->allFiles()[0];
        Storage::disk('public')->put($path, str_repeat('x', 8 * 1024));

        $this->send(UploadedFile::fake()->image('b.png')->size(3))->assertStatus(413)
            ->assertJsonPath('detail', 'You do not have enough space in your user directory. The file you are uploading is 3kb and you have 2kb remaining.');

        $this->actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->send(UploadedFile::fake()->image('b.png')->size(3), null)->assertCreated();
    }

    public function test_old_addresses_work_and_nothing_can_run(): void
    {
        $disk = Storage::disk('public');
        $disk->put('journals/1/logo.svg', '<svg onload="x()"/>');
        $disk->put('journals/1/page.html', '<script>x()</script>');
        $disk->put('site/style.css', 'a{}');
        $disk->put('site/.htaccess', 'secret');
        $disk->put('secret.txt', 'secret');

        $this->get('/public/journals/1/logo.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox")
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertCookieMissing(config('session.cookie'));
        $this->get('/public/journals/1/%0D%0AX-Evil:1.svg')->assertNotFound();
        $this->get('/public/journals/1/%00logo.svg')->assertNotFound();
        $this->get('/public/journals/1/page.html')->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('Content-Disposition', 'attachment');
        $this->assertStringStartsWith('text/css', $this->get('/public/site/style.css')->assertOk()->headers->get('Content-Type'));

        foreach (['site/.htaccess', 'site/../secret.txt', 'site/%2e%2e/secret.txt', 'secret.txt', 'site', 'journals/1', 'site/none.png', 'site/..%5csecret.txt'] as $path) {
            $this->get("/public/$path")->assertNotFound();
        }
    }

    public function test_a_browser_asks_again_only_for_changes(): void
    {
        Storage::disk('public')->put('site/a.png', 'x');
        $modified = $this->get('/public/site/a.png')->assertOk()->headers->get('Last-Modified');

        $this->get('/public/site/a.png', ['If-Modified-Since' => $modified])->assertStatus(304);
    }

    public function test_a_journal_with_its_own_address_has_them_too(): void
    {
        config(['pkp.journal_urls' => [$this->journal->path => 'https://journal.example.org']]);
        Storage::disk('public')->put('site/a.png', 'x');

        $this->get('https://journal.example.org/public/site/a.png')->assertOk();
    }

    public function test_files_of_a_journal(): void
    {
        $files = app(PublicFiles::class);
        $upload = app(Uploads::class)->add(UploadedFile::fake()->image('My logo.png', 20, 10), $this->user);

        $image = $files->add($this->journal, $upload, 'cover');
        $this->assertSame(['My logo.png', 20, 10], [$image['name'], $image['width'], $image['height']]);
        Storage::disk('public')->assertExists("journals/{$this->journal->id}/{$image['uploadName']}");
        $this->assertSame("http://localhost/public/journals/{$this->journal->id}/{$image['uploadName']}", $files->url($this->journal, $image));

        // A name with a path comes from an import or a restored backup. It leads nowhere else.
        Storage::disk('public')->put('site/a.png', 'x');
        $files->delete($this->journal, ['uploadName' => '../../site/a.png']);
        Storage::disk('public')->assertExists('site/a.png');

        $files->delete($this->journal, $image);
        $this->assertSame(['site/a.png'], Storage::disk('public')->allFiles());
    }

    private function bitmap(): string
    {
        ob_start();
        imagebmp(imagecreatetruecolor(2, 2));

        return ob_get_clean();
    }

    private function send(UploadedFile $file, ?User $user = null)
    {
        if (func_num_args() === 1) {
            $this->actingAs($this->user);
        }

        return $this->post("/api/v2/journals/{$this->journal->path}/publicImages", ['file' => $file], ['Accept' => 'application/json']);
    }
}
