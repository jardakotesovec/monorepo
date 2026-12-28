<template>
	<component
		:is="isGroup ? 'span' : 'label'"
		v-if="label"
		:for="controlId"
		class="pkpFormFieldLabel"
	>
		<template v-if="localeLabel">
			<span aria-hidden="true">{{ localeLabel }}</span>
			<span class="-screenReader">{{ multilingualLabel }}</span>
		</template>
		<template v-else>
			{{ label }}
		</template>
		<span v-if="isRequired" class="pkpFormFieldLabel__required">
			<span aria-hidden="true">*</span>
			<span class="-screenReader">{{ t('common.required') }}</span>
		</span>
	</component>
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();

defineProps({
	controlId: {type: String, default: undefined},
	label: {type: String, default: ''},
	/** The name of the language, for those that stand beside the first one */
	localeLabel: {type: String, default: ''},
	/** The label with the language, for screen readers */
	multilingualLabel: {type: String, default: ''},
	isRequired: Boolean,
	/** For a legend, which has no single input */
	isGroup: Boolean,
});
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFormFieldLabel {
	font-weight: @bold;
}

.pkpFormFieldLabel__required {
	color: @no;
}
</style>
