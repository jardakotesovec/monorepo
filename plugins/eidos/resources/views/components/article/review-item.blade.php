{{-- A line that opens: a review, or what the authors answered. --}}
@props(['title', 'subtitle', 'openLabel', 'closeLabel', 'type' => null])

<details {{ $attributes->class('peer-reviews-item') }}>
    <summary class="peer-review-trigger">
        <span class="peer-review-trigger-left">
            <h4 class="peer-review-trigger-title">
                <x-article.recommendation-icon :$type />
                <span class="peer-review-trigger-title-text">{{ $title }}</span>
            </h4>
            <span class="peer-review-trigger-subtitle">{{ $subtitle }}</span>
        </span>
        <span class="peer-review-trigger-toggle">
            <span class="peer-review-trigger-toggle-text peer-review-trigger-toggle-text-open">{{ $closeLabel }}</span>
            <span class="peer-review-trigger-toggle-text peer-review-trigger-toggle-text-closed">{{ $openLabel }}</span>
            <x-icons.chevron-down class="peer-review-trigger-toggle-icon" />
        </span>
    </summary>
    <div class="peer-review-content">{{ $slot }}</div>
</details>
