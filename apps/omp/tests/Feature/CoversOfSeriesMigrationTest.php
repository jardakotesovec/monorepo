<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Models\Section as Series;
use Tests\TestCase;

/** An upgraded press shows the covers that its series had. */
final class CoversOfSeriesMigrationTest extends TestCase
{
    public function test_covers_of_version_3_become_public(): void
    {
        $series = Series::create(['press_id' => $this->press->id, 'path' => 'plants', 'seq' => 1, 'title' => ['en' => 'Plants'], 'image' => [
            'name' => '1-series.jpg', 'width' => 200, 'height' => 300, 'thumbnailName' => '1-series-thumbnail.jpg', 'thumbnailWidth' => 67, 'thumbnailHeight' => 100,
            'uploadName' => 'meadow.jpg', 'dateUploaded' => '2020-01-01 10:00:00',
        ]]);
        $none = Series::create(['press_id' => $this->press->id, 'path' => 'animals', 'seq' => 2, 'title' => ['en' => 'Animals'], 'image' => []]);
        Storage::disk('local')->put("presses/{$this->press->id}/series/1-series.jpg", UploadedFile::fake()->image('a.jpg', 200, 300)->getContent());

        $migration = require database_path('migrations/2026_02_10_000103_put_covers_of_series_on_the_website.php');
        $migration->up();
        // A second time changes nothing.
        $migration->up();

        $this->as($this->manager)->getJson($this->url("sections/$series->id"))->assertJsonPath('data.image.name', 'meadow.jpg')->assertJsonPath('data.image.width', 200);
        $this->getJson($this->url("sections/$none->id"))->assertJsonPath('data.image', null);
        $this->guest()->get("/moss/catalog/fullSize?type=series&id=$series->id")->assertRedirectContains("presses/{$this->press->id}/series/1-series.jpg");
        Storage::disk('public')->assertExists("presses/{$this->press->id}/series/1-series.jpg");
    }
}
