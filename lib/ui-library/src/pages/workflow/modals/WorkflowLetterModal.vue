<template>
	<SideModalBody>
		<template #title>{{ letter.subject }}</template>
		<template #description>{{ formatLongDateTime(letter.sentAt) }}</template>
		<SideModalLayoutBasic>
			<div
				v-strip-unsafe-html="letter.body"
				dir="auto"
				class="semantic-defaults text-lg-normal"
			></div>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useDate} from '@/composables/useDate';

defineProps({
	/** From `submissions/{id}/letters` */
	letter: {type: Object, required: true},
});

const {formatLongDateTime} = useDate();
</script>
