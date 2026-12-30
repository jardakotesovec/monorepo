{{-- What a reviewer advised, as an icon next to its name. --}}
@use('Pkp\Core\Enums\RecommendationType')
@props(['type'])

<x-dynamic-component :component="match ($type) {
    RecommendationType::Approved => 'icons.check',
    RecommendationType::NotApproved => 'icons.close',
    RecommendationType::RevisionsRequested => 'icons.review-revisions-requested',
    default => 'icons.review-comments',
}" />
