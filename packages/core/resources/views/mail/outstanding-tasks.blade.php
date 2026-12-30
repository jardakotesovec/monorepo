<ul>
@foreach ($waiting as ['submission' => $submission, 'task' => $task])
<li>
{{ $task }}<br>
<a href="{{ $url($submission) }}">{{ $submission->id }} — {{ $submission->currentPublication?->authorsShort() }} — {!! Pkp\Core\Support\Html::inline($submission->currentPublication?->fullTitle()) !!}</a>
</li>
@endforeach
</ul>
