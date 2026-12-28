<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Oai\OaiFormats;
use App\Oai\OaiRepository;
use App\Routing\Page;
use App\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Lets other systems harvest the articles with the OAI-PMH protocol. */
final readonly class OaiController
{
    public function __construct(private OaiFormats $formats, private UrlGenerator $urls) {}

    /** Harvesters are guests, so a journal that is closed to guests is closed to them, too. */
    public function journal(Request $request, Journal $journal): Response|RedirectResponse
    {
        if (! $journal->enabled || $journal->restrict_site_access) {
            return redirect()->to(Page::of($journal, 'login'));
        }

        return $this->answer($request, $journal);
    }

    public function site(Request $request): Response
    {
        return $this->answer($request, null);
    }

    private function answer(Request $request, ?Journal $journal): Response
    {
        abort_unless(config('ojs.oai.enabled'), 404);

        $xml = $this->urls->forAnyLanguage(fn () => new OaiRepository(
            $this->formats,
            $journal,
            $journal ? route('oai', $journal) : route('site.oai'),
        )->answer($request));

        return new Response($xml, headers: [
            'Content-Type' => 'text/xml; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            // A record can have the text of an article in it as it was uploaded, and no script in it may run in a
            // browser. The style sheet that makes a page of the answer counts as a script.
            'Content-Security-Policy' => "default-src 'none'; script-src ".asset('oai2.xsl')."; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'",
        ]);
    }
}
