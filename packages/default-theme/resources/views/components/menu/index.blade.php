{{-- A menu with the entries below them. menus.js opens these. --}}
@props([
    /** @var list<Pkp\Core\Website\MenuEntry> */
    'items',
    'itemClass' => '',
])

@if ($items !== [])
    <ul {{ $attributes }}>
        @foreach ($items as $item)
            <li class="{{ $itemClass }}">
                <x-menu.link :$item />
                @if ($item->children !== [])
                    <ul>
                        @foreach ($item->children as $child)
                            <li class="{{ $itemClass }}"><x-menu.link :item="$child" shows-count /></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
@endif
