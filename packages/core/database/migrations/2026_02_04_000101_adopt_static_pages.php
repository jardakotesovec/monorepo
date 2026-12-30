<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The static pages plugin had pages of its own beside the custom pages of the
 * menus. They become custom pages at the same address. Its tables stay, in case
 * somebody needs them.
 */
return new class extends Migration
{
    private const string TYPE = 'NMI_TYPE_CUSTOM';

    public function up(): void
    {
        if (! Schema::hasTable('static_pages') || ! Schema::hasTable('static_page_settings')) {
            return;
        }

        $pages = DB::table('static_pages')
            // Those of other journals were not to be seen.
            ->whereIn('context_id', DB::table('plugin_settings')
                ->whereRaw('lower(plugin_name) = ?', ['staticpagesplugin'])
                ->where('setting_name', 'enabled')
                ->where('setting_value', '1')
                ->whereNotNull('context_id')
                ->select('context_id'))
            ->orderBy('static_page_id')
            ->get();

        foreach ($pages as $page) {
            $path = trim($page->path, '/');
            $isTaken = DB::table('navigation_menu_items')
                ->where('context_id', $page->context_id)
                ->where('type', self::TYPE)
                ->where('path', $path)
                ->exists();

            if ($path === '' || $isTaken) {
                continue;
            }

            DB::transaction(function () use ($page, $path) {
                $id = DB::table('navigation_menu_items')->insertGetId(
                    ['context_id' => $page->context_id, 'type' => self::TYPE, 'path' => $path],
                    'navigation_menu_item_id',
                );

                DB::table('navigation_menu_item_settings')->insert(DB::table('static_page_settings')
                    ->where('static_page_id', $page->static_page_id)
                    ->whereIn('setting_name', ['title', 'content'])
                    ->get()
                    ->map(fn (object $row) => [
                        'navigation_menu_item_id' => $id,
                        'locale' => $row->locale,
                        'setting_name' => $row->setting_name,
                        'setting_value' => $row->setting_value,
                    ])
                    ->all());
            });
        }
    }
};
