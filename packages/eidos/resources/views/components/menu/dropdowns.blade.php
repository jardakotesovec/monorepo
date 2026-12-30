{{-- A menu in one line. What is below its entries opens under them, without a script. --}}
@props([
    /** @var list<Pkp\Core\Website\MenuEntry> */
    'items',
])

@if ($items !== [])
    <ul class="menu-dropdowns menu-dropdowns-list">
        @foreach ($items as $item)
            <li class="menu-dropdowns-item">
                @if ($item->children === [])
                    <x-menu.link :$item class="menu-dropdowns-button" />
                @else
                    <details name="header-desktop" data-closes-outside>
                        <summary class="menu-dropdowns-button">{{ $item->title }}</summary>
                        <div class="menu-dropdowns-content dropdown-content">
                            <x-menu :items="$item->children" class="menu-submenu" />
                        </div>
                    </details>
                @endif
            </li>
        @endforeach
    </ul>
@endif
