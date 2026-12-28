<template>
	<div
		:id="id"
		class="pkpTab min-w-0"
		:class="{'pkpTab--isActive': isActive, 'pkpTab--isDisabled': isDisabled}"
		role="tabpanel"
		:aria-labelledby="id + '-button'"
		:hidden="!isActive"
	>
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
	/** Is shown instead of the label, which screen readers still read */
	icon: {type: String, default: ''},
	/** Is shown after the label */
	badge: {type: [String, Number], default: ''},
	/** Can be seen but not opened yet */
	isDisabled: Boolean,
});

const {isActive} = useRegistered('tabs', props);
</script>
