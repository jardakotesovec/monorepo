<?php

namespace Pkp\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Context;
use Pkp\Core\Oai\OaiFormats;
use Pkp\Core\Oai\OaiRepository;
use Pkp\Core\Oai\OaiSource;
use Pkp\Core\Package;
use Pkp\Core\Routing\Page;
use Pkp\Core\Routing\UrlGenerator;

/** Lets other systems harvest the works with the OAI-PMH protocol. */
final readonly class OaiController
{
    public function __construct(private ApplicationDefinition $application, private OaiSource $source, private OaiFormats $formats, private UrlGenerator $urls) {}

    /** Harvesters are guests, so a context that is closed to guests is closed to them, too. */
    public function context(Request $request, Context $context): Response|RedirectResponse
    {
        if (! $context->enabled || $context->restrict_site_access) {
            return redirect()->to(Page::of($context, 'login'));
        }

        return $this->answer($request, $context);
    }

    public function site(Request $request): Response
    {
        return $this->answer($request, null);
    }

    /** Makes a page of an answer, for those who open it in a browser. */
    public function style(): Response
    {
        return new Response(File::get(Package::path('resources/oai2.xsl')), headers: ['Content-Type' => 'text/xsl; charset=utf-8']);
    }

    private function answer(Request $request, ?Context $context): Response
    {
        abort_unless(config('pkp.oai.enabled'), 404);

        $xml = $this->urls->forAnyLanguage(fn () => new OaiRepository(
            $this->application,
            $this->source,
            $this->formats,
            $context,
            $context ? route('oai', $context) : route('site.oai'),
        )->answer($request));

        return new Response($xml, headers: [
            'Content-Type' => 'text/xml; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            // A record can have the text of a work in it as it was uploaded, and no script in it may run in a
            // browser. The style sheet that makes a page of the answer counts as a script.
            'Content-Security-Policy' => "default-src 'none'; script-src ".route('site.oai.style')."; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'",
        ]);
    }
}
