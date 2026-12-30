<x-layout.basic :$head :$title>
    <div class="html-text" lang="en" dir="ltr">
        <h2>Archive of Published Issues: {{ $year }}</h2>
        <nav aria-label="Years">
            @if ($newer !== null)<a href="{{ $newer }}">&lt;&lt; Previous</a>@else<span>&lt;&lt; Previous</span>@endif
            |
            @if ($older !== null)<a href="{{ $older }}">Next &gt;&gt;</a>@else<span>Next &gt;&gt;</span>@endif
        </nav>
        <ul>
            @foreach ($issues as $issue)
                <li><a href="{{ $issue->url() }}"><bdi>{{ $issue->identification() }}</bdi></a></li>
            @endforeach
        </ul>

        <h2>Front Matter</h2>
        <p>Front Matter associated with this Archival Unit includes:</p>
        <ul>
            <li><a href="{{ url("$context->path/about") }}">About the Journal</a></li>
            <li><a href="{{ url("$context->path/about/submissions") }}">Submission Guidelines</a></li>
            <li><a href="{{ url("$context->path/about/contact") }}">Contact Information</a></li>
        </ul>

        <h2>Metadata</h2>
        <p>Metadata associated with this Archival Unit includes:</p>
        <dl>
            <dt>Journal URL</dt>
            <dd><a href="{{ url($context->path) }}">{{ url($context->path) }}</a></dd>
            <dt>Title</dt>
            <dd><bdi>{{ $context->name }}</bdi></dd>
            @if (filled($context->publisher_institution))
                <dt>Publisher</dt>
                <dd>{{ $context->publisher_institution }}</dd>
            @endif
            @if (filled($context->search_description->best()))
                <dt>Description</dt>
                <dd>{{ $context->search_description }}</dd>
            @endif
            @if (filled($context->online_issn ?: $context->print_issn))
                <dt>ISSN</dt>
                <dd>{{ $context->online_issn ?: $context->print_issn }}</dd>
            @endif
            <dt>Language(s)</dt>
            @foreach ($context->locales() as $locale)
                <dd>{{ Pkp\Core\Localization\Languages::name($locale, app()->getLocale()) }} ({{ $locale }})</dd>
            @endforeach
            @if (filled($context->contact_email))
                <dt>Publisher Email</dt>
                <dd><a href="mailto:{{ $context->contact_email }}">{{ $context->contact_email }}</a></dd>
            @endif
            @if (filled($context->license_terms->best()))
                <dt>Copyright</dt>
                <dd><x-html :value="$context->license_terms" trusted /></dd>
            @endif
        </dl>

        <p>{{ $network->permission() }}</p>
        <p><a href="{{ $network->url() }}">{{ $network->name() }}</a></p>
        <p>Open Journal Systems was developed by the <a href="https://pkp.sfu.ca/">Public Knowledge Project</a>.</p>
    </div>
</x-layout.basic>
