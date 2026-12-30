@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props(['heading', 'publication', 'versions'])

@if ($versions->isNotEmpty())
    <section class="sub_item versions">
        <{{ $heading }} class="label">{{ __('submission.versions') }}</{{ $heading }}>
        <ul class="value">
            @foreach ($versions as $version)
                @php($name = __('submission.versionIdentity', [
                    'datePublished' => Dates::short($version->date_published, app(CurrentContext::class)->get()),
                    'version' => $version->versionName(),
                ]))
                <li>@if ($version->is($publication)){{ $name }}@else<a href="{{ $version->url() }}">{{ $name }}</a>@endif</li>
            @endforeach
        </ul>
    </section>
@endif
