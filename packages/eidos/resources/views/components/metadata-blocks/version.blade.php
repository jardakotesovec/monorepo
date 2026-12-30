@props(['heading', 'publication', 'versions'])

<x-metadata-blocks.default slug="version" :$heading :title="__('admin.version')">
    <span>{{ $publication->versionName() }}</span>
    @if ($versions->isNotEmpty())
        <x-dropdown trigger-class="metadata-versions-trigger">
            <x-slot:trigger>
                {{ __('admin.versionHistory') }}
                <x-icons.chevron-down />
            </x-slot>
            <ul class="metadata-versions-list">
                @foreach ($versions as $version)
                    <li class="metadata-versions-item">
                        @if ($version->is($publication))
                            <a class="metadata-version metadata-version-current" href="{{ $version->url() }}" aria-current="page">
                                <x-icons.check />
                                {{ $version->versionName() }}
                                <x-date class="metadata-version-date" :value="$version->date_published" />
                            </a>
                        @else
                            <a class="metadata-version metadata-version-other" href="{{ $version->url() }}">
                                {{ $version->versionName() }}
                                <x-date class="metadata-version-date" :value="$version->date_published" />
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-dropdown>
    @endif
</x-metadata-blocks.default>
