<x-sidebar.block class="block_information" :title="__('plugins.block.information.link')">
    <ul>
        @foreach ($pages as $page => $name)
            <li><a href="{{ "$url/$page" }}">{{ $name }}</a></li>
        @endforeach
    </ul>
</x-sidebar.block>
