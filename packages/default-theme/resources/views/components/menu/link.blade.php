@use('Pkp\Core\Enums\NavigationMenuItemType')
@props([
    /** @var Pkp\Core\Website\MenuEntry */
    'item',
])

@if ($item->type === NavigationMenuItemType::Logout->value)
    {{-- A form, because no link may change something. --}}
    <form method="post" action="{{ $item->url }}">
        @csrf
        <button type="submit">{{ $item->title }}</button>
    </form>
@else
    <a href="{{ $item->url }}" @if ($frame->isCurrent($item->url)) aria-current="page" @endif>
        {{ $item->title }}
        {{-- Beside the name of the reader as well, which leads to the dashboard too. head.less shows one of the two. --}}
        @if ($item->type === NavigationMenuItemType::Dashboard->value && $frame->unreadNotifications !== null)
            <span class="task_count">{{ $frame->unreadNotifications }}</span>
        @endif
    </a>
@endif
