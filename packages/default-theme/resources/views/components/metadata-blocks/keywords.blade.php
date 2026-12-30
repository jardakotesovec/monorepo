@props(['heading', 'keywords'])

<section class="item keywords">
    <{{ $heading }} class="label">
        {{ __('semicolon', ['label' => __('article.subject')]) }}
    </{{ $heading }}>
    <span class="value">{{ implode(__('common.commaListSeparator'), $keywords) }}</span>
</section>
