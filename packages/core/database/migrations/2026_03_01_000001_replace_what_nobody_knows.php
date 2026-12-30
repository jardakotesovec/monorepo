<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;

/** Values that version 3 passed over in silence, and gaps. Here a page that meets one of them would not open. */
return new class extends Migration
{
    /** The lists of standards that versions before 3.3 brought with them. */
    private const array LISTS_OF_STANDARDS = ['mods34-%', 'nlm30-%', 'openurl10-%'];

    public function up(): void
    {
        // Whoever has a role that is gone could do nothing with it. A reader can do the least.
        DB::table('user_groups')->whereNotIn('role_id', array_column(Role::cases(), 'value'))->update(['role_id' => Role::Reader->value]);

        // Nobody can say who was to know whom, so nobody learns more than before.
        DB::table('review_assignments')->whereNotIn('review_method', array_column(ReviewMethod::cases(), 'value'))->update(['review_method' => ReviewMethod::DoubleAnonymous->value]);

        // What is published was published on a day. The best guess is the one on which it was made.
        DB::table('publications')->where('status', PublicationStatus::Published->value)->whereNull('date_published')->update(['date_published' => DB::raw('created_at')]);

        foreach (self::LISTS_OF_STANDARDS as $name) {
            DB::table('controlled_vocabs')->where('symbolic', 'like', $name)->delete();
        }
    }
};
