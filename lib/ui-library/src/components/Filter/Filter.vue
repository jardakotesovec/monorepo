<template>
	<div class="pkpFilter" :class="{'pkpFilter--disabled': !isFilterActive}">
		<button
			class="pkpFilter__label"
			:class="{'-isActive': isFilterActive}"
			@click.prevent.stop="isFilterActive ? remove() : add()"
		>
			{{ title }}
		</button>
		<button
			v-if="isFilterActive"
			class="pkpFilter__remove"
			@click.prevent.stop="remove"
		>
			<Icon icon="Cancel" class="h-4 w-4 text-negative" />
			<span class="-screenReader">
				{{ t('common.filterRemove', {filterTitle: title}) }}
			</span>
		</button>
	</div>
</template>

<script setup>
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	/** Whether the filter is on now */
	isFilterActive: Boolean,
	/** The parameter in the API */
	param: {type: String, required: true},
	title: {type: String, required: true},
	/** The value of the parameter that the filter stands for */
	value: {type: [String, Number, Boolean, Array, Object], required: true},
});
const emit = defineEmits([
	/** `(param, value)` */
	'add-filter',
	/** `(param, value)` */
	'remove-filter',
]);
const {t} = useLocalize();

function add() {
	emit('add-filter', props.param, props.value);
}

function remove() {
	emit('remove-filter', props.param, props.value);
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFilter {
	position: relative;
	font-size: @font-sml;
}

.pkpFilter__label {
	padding: 0.5rem 1rem;
	background: transparent;
	border: none;
	color: @primary;
	line-height: 1.2em;
	text-decoration: none;
	text-align: start;
	cursor: pointer;
	word-break: break-all;

	&:hover,
	&:focus {
		box-shadow: inset 2px 0 0 @primary;
		outline: 0;
	}

	&.-isActive {
		font-weight: @bold;
	}
}

.pkpFilter__add,
.pkpFilter__remove {
	position: absolute;
	top: 50%;
	inset-inline-end: 0;
	padding: 0;
	margin: 0;
	width: 2rem;
	border: none;
	transform: translateY(-50%);
	background: transparent;
	font-size: @font-base;
	text-align: center;
	color: @text-light;
	cursor: pointer;
}

.pkpFilter__remove {
	color: @offset;

	&:hover,
	&:focus {
		color: @offset;
	}
}
</style>
