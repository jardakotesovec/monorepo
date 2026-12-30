@php($numbers = array_filter([
    __('journal.issn') => $frame->context()?->print_issn,
    __('metadata.property.displayName.eissn') => $frame->context()?->online_issn,
    __('manager.dois.title') => $frame->context()?->doi_prefix,
]))
<div class="header-desktop-pubids">
    @foreach ($numbers as $name => $number)
        <span class="header-desktop-pubid">
            <span class="header-desktop-pubid-name">{{ $name }}</span>
            <bdi dir="ltr">{{ $number }}</bdi>
        </span>
    @endforeach
</div>
