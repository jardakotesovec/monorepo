<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Support\Html;
use Pkp\Core\Support\SearchPhrase;

final class ListEmailTemplatesRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'email' => ['string'],
            'isCustomized' => ['boolean'],
            'search' => ['string', 'max:255'],
        ];
    }

    /**
     * The list is made of files, defaults and changes, so it is filtered here and not in the database.
     *
     * @param  Collection<string, EmailTemplate>  $templates
     * @return LengthAwarePaginator<int, EmailTemplate>
     */
    public function filter(Collection $templates): LengthAwarePaginator
    {
        $found = $templates
            ->when($this->has('email'), fn ($all) => $all->filter(fn (EmailTemplate $template) => in_array($this->input('email'), [$template->email_key, $template->alternate_to], true)))
            ->when($this->has('isCustomized'), fn ($all) => $all->filter(fn (EmailTemplate $template) => $template->exists === $this->boolean('isCustomized')))
            ->when($this->filled('search'), fn ($all) => $all->filter($this->matches(...)))
            ->values();

        $page = Paginator::resolveCurrentPage();

        return new LengthAwarePaginator($found->forPage($page, $this->perPage())->values(), $found->count(), $this->perPage(), $page, ['path' => $this->url()])
            ->withQueryString();
    }

    /** All words are in the texts. */
    private function matches(EmailTemplate $template): bool
    {
        $texts = array_map(fn (string $field) => implode(' ', $template->text($field)->all()), ['name', 'subject', 'body']);
        $text = Html::text("$template->email_key ".implode(' ', $texts));

        return Str::containsAll($text, SearchPhrase::words($this->input('search')), ignoreCase: true);
    }
}
