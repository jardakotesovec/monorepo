<x-layout.basic :$head :title="__('about.contact')">
    <x-edit-link to="context#contact" :name="__('about.contact')" />
    <div class="html-text">
        @if (filled($address))
            <h2>{{ __('common.mailingAddress') }}</h2>
            <address class="page-contact-address">{{ $address }}</address>
        @endif
        @foreach ($people as $title => $person)
            <h2>{{ __($title) }}</h2>
            <ul class="plain-list page-contact-person">
                @isset ($person['name'])
                    <li>{{ $person['name'] }}</li>
                @endisset
                @isset ($person['affiliation'])
                    <li>{{ $person['affiliation'] }}</li>
                @endisset
                @isset ($person['phone'])
                    <li>{{ __('semicolon', ['label' => __('about.contact.phone')]) }} <span dir="ltr">{{ $person['phone'] }}</span></li>
                @endisset
                @isset ($person['email'])
                    <li><a href="mailto:{{ $person['email'] }}">{{ $person['email'] }}</a></li>
                @endisset
            </ul>
        @endforeach
    </div>
</x-layout.basic>
