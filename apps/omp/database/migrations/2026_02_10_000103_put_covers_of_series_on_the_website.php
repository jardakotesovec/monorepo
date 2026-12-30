<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Version 3 kept the covers of series among the private files and sent them itself. Now they are where all other pictures of
 * the website are. The old files stay, so that a copy of the old database still finds them.
 *
 * In the old description `name` is the file and `uploadName` what it was called on the computer of the editor.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('series')->whereNotNull('image')->get(['series_id', 'press_id', 'image']) as $series) {
            $image = json_decode($series->image, true);

            if (! isset($image['name'], $image['thumbnailName'])) {
                continue;
            }

            $file = basename($image['name']);
            $path = "presses/$series->press_id/series/$file";

            if (Storage::disk('local')->exists($path)) {
                Storage::disk('public')->put($path, Storage::disk('local')->readStream($path));
            }

            DB::table('series')->where('series_id', $series->series_id)->update(['image' => json_encode([
                'name' => $image['uploadName'] ?? $file,
                'uploadName' => $file,
                'width' => $image['width'] ?? null,
                'height' => $image['height'] ?? null,
                'dateUploaded' => $image['dateUploaded'] ?? null,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
        }
    }
};
