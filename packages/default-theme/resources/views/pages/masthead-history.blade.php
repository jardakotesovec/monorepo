<x-layout.basic :$head :title="__('common.editorialHistory.page')" class="page_masthead">
    <x-slot:breadcrumbs><x-breadcrumbs :current="__('common.editorialHistory')" /></x-slot>
    <p>{{ __('common.editorialHistory.page.description') }}</p>
    @foreach ($roles as $role)
        <h2><x-text :value="$role->userGroup->name" /></h2>
        <ul class="user_listing" role="list">
            @foreach ($role->members as $member)
                <x-masthead-user :user="$member->user" :periods="$member->periods" />
            @endforeach
        </ul>
    @endforeach
    <x-edit-link to="context#masthead" :name="__('common.editorialHistory')" />
    <x-html :value="$text" trusted />
</x-layout.basic>
