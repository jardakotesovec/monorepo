<template>
	<div class="pkpStep" :hidden="!isActive">
		<slot />
	</div>
</template>

<script setup>
import {useRegistered} from '@/composables/useSlotRegister';

const props = defineProps({
	/** Unique on the page */
	id: {type: String, required: true},
	/** The text of the button */
	label: {type: String, default: ''},
});

const {isActive} = useRegistered('steps', props);
</script>
