@props([
    /** "individual" or "institutional" */
    'kind',
    /** @var iterable<App\Models\SubscriptionType> */
    'types',
])

<h3>{{ __("about.subscriptions.$kind") }}</h3>
<p>{{ __("subscriptions.{$kind}Description") }}</p>
<table class="cmp_table">
    <tr>
        <th>{{ __('about.subscriptionTypes.name') }}</th>
        <th>{{ __('about.subscriptionTypes.format') }}</th>
        <th>{{ __('about.subscriptionTypes.duration') }}</th>
        <th>{{ __('about.subscriptionTypes.cost') }}</th>
    </tr>
    @foreach ($types as $type)
        <tr>
            <td>
                <div class="subscription_name"><x-text :value="$type->name" /></div>
                <div class="subscription_description"><x-html :value="$type->description" /></div>
            </td>
            <td>{{ $type->format->label() }}</td>
            <td>{{ $type->durationText() }}</td>
            <td>{{ $type->price()->amount }}&nbsp;({{ $type->price()->currency }})</td>
        </tr>
    @endforeach
</table>
