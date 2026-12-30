<x-layout.basic :$head :title="__('about.contact')" class="page_contact">
    <x-edit-link to="context#contact" :name="__('about.contact')" />
    <div class="contact_section">
        @if (filled($address))
            <div class="address">@foreach (preg_split('/\R/', $address) as $line){{ $line }}@unless ($loop->last)<br>@endunless @endforeach</div>
        @endif
        @foreach ($people as $title => $person)
            <div class="contact {{ $title === 'about.contact.principalContact' ? 'primary' : 'support' }}">
                <h2>{{ __($title) }}</h2>
                @foreach (['name', 'affiliation'] as $part)
                    @isset ($person[$part])
                        <div class="{{ $part }}">{{ $person[$part] }}</div>
                    @endisset
                @endforeach
                @isset ($person['phone'])
                    <div class="phone">
                        <span class="label">{{ __('about.contact.phone') }}</span>
                        <span class="value" dir="ltr">{{ $person['phone'] }}</span>
                    </div>
                @endisset
                @isset ($person['email'])
                    <div class="email"><a href="mailto:{{ $person['email'] }}">{{ $person['email'] }}</a></div>
                @endisset
            </div>
        @endforeach
    </div>
</x-layout.basic>
