@props([
    /** @var Pkp\Core\Models\Announcement with its type */
    'announcement',
])

<span {{ $attributes }}><x-date :value="$announcement->date_posted" />@if ($announcement->type) · <x-text :value="$announcement->type->name" />@endif</span>
