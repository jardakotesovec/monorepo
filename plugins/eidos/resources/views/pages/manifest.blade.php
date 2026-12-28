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
            <li><a href="{{ url("$journal->path/about") }}">About the Journal</a></li>
            <li><a href="{{ url("$journal->path/about/submissions") }}">Submission Guidelines</a></li>
            <li><a href="{{ url("$journal->path/about/contact") }}">Contact Information</a></li>
        </ul>

        <h2>Metadata</h2>
        <p>Metadata associated with this Archival Unit includes:</p>
        <dl>
            <dt>Journal URL</dt>
            <dd><a href="{{ url($journal->path) }}">{{ url($journal->path) }}</a></dd>
            <dt>Title</dt>
            <dd><bdi>{{ $journal->name }}</bdi></dd>
            @if (filled($journal->publisher_institution))
                <dt>Publisher</dt>
                <dd>{{ $journal->publisher_institution }}</dd>
            @endif
            @if (filled($journal->search_description->best()))
                <dt>Description</dt>
                <dd>{{ $journal->search_description }}</dd>
            @endif
            @if (filled($journal->online_issn ?: $journal->print_issn))
                <dt>ISSN</dt>
                <dd>{{ $journal->online_issn ?: $journal->print_issn }}</dd>
            @endif
            <dt>Language(s)</dt>
            @foreach ($journal->locales() as $locale)
                <dd>{{ App\Localization\Languages::name($locale, app()->getLocale()) }} ({{ $locale }})</dd>
            @endforeach
            @if (filled($journal->contact_email))
                <dt>Publisher Email</dt>
                <dd><a href="mailto:{{ $journal->contact_email }}">{{ $journal->contact_email }}</a></dd>
            @endif
            @if (filled($journal->license_terms->best()))
                <dt>Copyright</dt>
                <dd><x-html :value="$journal->license_terms" trusted /></dd>
            @endif
        </dl>

        <p>{{ $network->permission() }}</p>
        <p><a href="{{ $network->url() }}">{{ $network->name() }}</a></p>
        <p>Open Journal Systems was developed by the <a href="https://pkp.sfu.ca/">Public Knowledge Project</a>.</p>
    </div>
</x-layout.basic>
