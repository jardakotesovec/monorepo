<x-layout.system :title="__('notification.unsubscribeNotifications.success')">
    <x-system.message>
        <p><x-html :value="__('notification.unsubscribeNotifications.successMessage', ['email' => e($email), 'profileNotificationUrl' => e($profileUrl)])" /></p>
    </x-system.message>
</x-layout.system>
