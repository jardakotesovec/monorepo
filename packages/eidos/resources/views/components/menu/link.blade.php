@use('Pkp\Core\Enums\NavigationMenuItemType')
@props([
    /** @var Pkp\Core\Website\MenuEntry */
    'item',
])

@if ($item->type === NavigationMenuItemType::Logout->value)
    {{-- A form, because no link may change something. --}}
    <form method="post" action="{{ $item->url }}">
        @csrf
        <button type="submit" {{ $attributes }}>{{ $item->title }}</button>
    </form>
@else
    <a href="{{ $item->url }}" {{ $attributes->merge(['aria-current' => $frame->isCurrent($item->url) ? 'page' : null]) }}>
        {{ $item->title }}
        {{-- The name of the reader can lead to the dashboard too. The number stands only beside the line in its menu. --}}
        @if ($item->type === NavigationMenuItemType::Dashboard->value && ! array_any($item->children, fn ($child) => $child->type === $item->type) && $frame->unreadNotifications > 0)
            <span class="task_count">
                {{ $frame->unreadNotifications }}
                <span class="sr-only">{{ __('notification.notifications') }}</span>
            </span>
        @endif
    </a>
@endif
