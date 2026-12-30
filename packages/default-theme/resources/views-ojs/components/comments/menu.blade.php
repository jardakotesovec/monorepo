{{-- The three dots, and what one can choose there: buttons with the role "menuitem". --}}
@props(['label'])

<div class="PkpDropdownMenu">
    <button type="button" class="PkpDropdownMenu__trigger" aria-haspopup="menu" aria-expanded="false" aria-label="{{ $label }}"><x-icons.more-options class="PkpDropdownMenu__triggerIcon" /></button>
    <div class="PkpDropdownMenu__items" role="menu" tabindex="-1" aria-label="{{ $label }}" hidden>{{ $slot }}</div>
</div>
