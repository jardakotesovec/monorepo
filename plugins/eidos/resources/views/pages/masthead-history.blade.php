<x-layout.basic :$head :title="__('common.editorialHistory')">
    <div class="html-text">
        <p>{{ __('common.editorialHistory.page.description') }}</p>
        @foreach ($roles as $role)
            <h2><x-text :value="$role->userGroup->name" /></h2>
            <ul class="plain-list">
                @foreach ($role->members as $member)
                    <li><x-masthead-user :user="$member->user" :periods="$member->periods" /></li>
                @endforeach
            </ul>
        @endforeach
        <x-edit-link to="context#masthead" :name="__('common.editorialHistory')" />
        @if (! $text->isEmpty())
            @if ($roles->isNotEmpty())
                <h2>{{ __('common.details') }}</h2>
            @endif
            <x-html :value="$text" trusted />
        @endif
    </div>
</x-layout.basic>
