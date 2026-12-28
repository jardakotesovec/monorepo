<template>
	<Notification v-for="message in messages" :key="message" type="warning">
		<Icon icon="Error" class="h-5 w-5" :inline="true" />
		<span v-strip-unsafe-html="message" class="ms-1" />
	</Notification>
</template>

<script setup>
import Icon from '@/components/Icon/Icon.vue';
import Notification from '@/components/Notification/Notification.vue';

defineProps({
	messages: {type: Array, required: true},
});
</script>
