@php($numbers = array_filter([
    __('journal.issn') => $frame->journal()?->print_issn,
    __('metadata.property.displayName.eissn') => $frame->journal()?->online_issn,
    __('manager.dois.title') => $frame->journal()?->doi_prefix,
]))
<div class="header-desktop-pubids">
    @foreach ($numbers as $name => $number)
        <span class="header-desktop-pubid">
            <span class="header-desktop-pubid-name">{{ $name }}</span>
            <bdi dir="ltr">{{ $number }}</bdi>
        </span>
    @endforeach
</div>
