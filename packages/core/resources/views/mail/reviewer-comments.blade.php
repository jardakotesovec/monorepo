@php use Pkp\Core\Enums\ReviewMethod; use Pkp\Core\Support\Html; @endphp
@foreach ($reviews as $review)
<p>
<strong>{{ $review->review_method === ReviewMethod::Open ? $review->reviewer->name() : __('submission.comments.importPeerReviews.reviewerLetter', ['reviewerLetter' => $loop->iteration]) }}</strong><br>
{{ __('submission.recommendation', ['recommendation' => $review->recommendation?->title ?: __('common.none')]) }}
</p>
@foreach ($review->comments as $comment)
{!! Html::clean($comment->comments) !!}
@endforeach
@foreach ($review->answersForAuthor() as $response)
{!! Html::clean($response->element->question->best()) !!}
@if ($response->element->element_type->hasOptions())
<ul>
@foreach ($response->element->chosen($response->response_value) as $option)
<li>{{ $option }}</li>
@endforeach
</ul>
@else
<p>{!! nl2br(e($response->response_value)) !!}</p>
@endif
@endforeach
@endforeach
