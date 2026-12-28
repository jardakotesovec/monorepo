<template>
	<button class="expander" @click="emit('toggle')">
		<Icon
			:icon="isExpanded ? 'ChevronUp' : 'ChevronDown'"
			class="h-5 w-5"
			:inline="true"
		/>
		<span class="-screenReader">
			{{
				isExpanded
					? t('list.viewLess', {name: itemName})
					: t('list.viewMore', {name: itemName})
			}}
		</span>
	</button>
</template>

<script setup>
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	isExpanded: Boolean,
	/** For screen readers: what the button shows more or less of */
	itemName: {type: String, required: true},
});
const emit = defineEmits(['toggle']);
const {t} = useLocalize();
</script>

<style lang="less">
@import '../../styles/_import';

.expander {
	padding: 0 0.5em;
	background: transparent;
	border: @bg-border-light;
	border-radius: @radius;
	font-size: @font-sml;
	line-height: 2rem;
	color: @primary;
	box-shadow: 0 1px 0 @bg-border-color-light;
	cursor: pointer;

	&:hover,
	&:focus {
		color: @primary;
		border-color: @primary;
		outline: 0;
	}

	&:active {
		box-shadow: 0 0 2px;
	}
}
</style>
