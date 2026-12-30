<?php

namespace Pkp\Core\Actions\Mail;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Queries\EmailTemplateList;

/** Saves a text that the context has added, or its version of an installed one. */
final readonly class SaveEmailTemplate
{
    public function __construct(private EmailTemplateList $templates) {}

    /** @param array<string, mixed> $changes attributes, and `user_group_ids`: null for everybody who can use templates */
    public function handle(Context $context, EmailTemplate $template, array $changes): EmailTemplate
    {
        $template->email_key ??= $this->newKey($context, $changes['name'][$context->primary_locale]);
        $groups = Arr::pull($changes, 'user_group_ids', false);

        // Without a text of the context the installed one would come back.
        if ($template->defaults->isNotEmpty()) {
            $changes = array_map(fn (mixed $value) => is_array($value) ? array_map(fn (mixed $text) => $text ?? '', $value) : $value, $changes);
        }

        DB::transaction(function () use ($template, $changes, $groups) {
            $template->patch($changes);

            if ($groups !== false) {
                $template->restrict_to_user_groups = $groups !== null;
            }

            $template->save();

            if ($groups !== false) {
                $template->userGroups()->sync($groups ?? []);
            }
        });

        return $this->templates->all($context)[$template->email_key];
    }

    /** E.g. DECLINE_KINDLY. */
    private function newKey(Context $context, string $name): string
    {
        $base = Str::limit(Str::upper(Str::slug($name, '_')), 60, '') ?: 'TEMPLATE';
        $taken = $this->templates->all($context)->keys()->merge($context->emailTemplates()->pluck('email_key'))->flip();

        for ($key = $base, $i = 2; $taken->has($key); $i++) {
            $key = "{$base}_$i";
        }

        return $key;
    }
}
