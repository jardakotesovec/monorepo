{{-- A menu with all its levels below each other. --}}
@props([
    /** @var list<Pkp\Core\Website\MenuEntry> */
    'items',
])

@if ($items !== [])
    <ul {{ $attributes->class('menu') }}>
        @foreach ($items as $item)
            <li class="menu-item">
                <x-menu.link :$item class="menu-button" />
                @if ($item->children !== [])
                    <x-menu :items="$item->children" class="menu-submenu" />
                @endif
            </li>
        @endforeach
    </ul>
@endif
