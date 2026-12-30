<x-layout.system :title="__('notification.unsubscribeNotifications')">
    {{-- The address is signed, so the form needs no token. --}}
    <form class="system-form" method="post">
        <p>{{ __('notification.unsubscribeNotifications.pageMessage', ['email' => $email, 'contextName' => $journalName]) }}</p>
        <div class="system-form-checkboxes">
            @foreach ($types as $type)
                <x-system.checkbox name="types[]" :value="$type->value" :checked="$type === $selected">{{ $type->label() }}</x-system.checkbox>
            @endforeach
        </div>
        <x-system.button>{{ __('notification.unsubscribeNotifications') }}</x-system.button>
        <p class="system-desc"><x-html :value="__('notification.unsubscribeNotifications.resubscribe', ['profileNotificationUrl' => e($profileUrl)])" /></p>
    </form>
</x-layout.system>
