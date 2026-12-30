<x-layout.basic :$head :$title>
    <div class="html-text" lang="en" dir="ltr">
        <h2>Archive of Published Issues</h2>
        <ul>
            @foreach ($contexts as $context)
                <li><a href="{{ url("$context->path/gateway/$network->value") }}"><bdi>{{ $context->name }}</bdi></a></li>
            @endforeach
        </ul>

        <p>{{ $network->permission() }}</p>
        <p><a href="{{ $network->url() }}">{{ $network->name() }}</a></p>
        <p>Open Journal Systems was developed by the <a href="https://pkp.sfu.ca/">Public Knowledge Project</a>.</p>
    </div>
</x-layout.basic>
