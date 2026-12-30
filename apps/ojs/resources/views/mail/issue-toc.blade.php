@if ($doi)
<p>{{ __('semicolon', ['label' => __('metadata.property.displayName.doi')]) }}<a href="{{ $doi }}">{{ $doi }}</a></p>
@endif
@foreach ($identifiers as $identifier)
<p>{{ __('semicolon', ['label' => $identifier->title]) }}@if ($identifier->url)<a href="{{ $identifier->url }}">{{ $identifier->url }}</a>@else{{ $identifier->value }}@endif</p>
@endforeach
@foreach ($sections as $section)
@if (! $section->section->hide_title)
<h3>{{ $section->section->title }}</h3>
@endif
<ul>
@foreach ($section->articles as $publication)
<li>
<a href="{{ $url($publication) }}">{!! Pkp\Core\Support\Html::inline($publication->fullTitle()) !!}</a>
@if ($section->showsAuthorsOf($publication))
<br>{{ $publication->authorNames() }}
@endif
</li>
@endforeach
</ul>
@endforeach
