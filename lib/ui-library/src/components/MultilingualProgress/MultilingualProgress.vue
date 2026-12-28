<template>
	<span :class="`multilingualProgress multilingualProgress--${state}`">
		<button
			v-tooltip="{
				content: tooltip,
				theme: 'pkp-tooltip',
			}"
			type="button"
			:aria-label="tooltip"
			@click.prevent
		>
			<Icon icon="Globe" class="h-5 w-5" />
		</button>
	</span>
</template>

<script setup>
import {computed} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	/** In how many languages there is something */
	count: {type: Number, required: true},
	/** The number of all languages */
	total: {type: Number, required: true},
});
const {t} = useLocalize();

const state = computed(() => {
	if (props.count === props.total) {
		return 'isComplete';
	}
	return props.count ? 'isIncomplete' : 'isEmpty';
});
const tooltip = computed(() =>
	t('form.multilingualProgress', {count: props.count, total: props.total}),
);
</script>

<style lang="less">
@import '../../styles/_import';

.multilingualProgress {
	display: inline-block;
	line-height: @line-sml;
	vertical-align: middle;

	button {
		border: none;
		background: none;
		padding: 0;
		cursor: pointer;
	}

	span {
		font-size: @line-sml;
	}
}

.multilingualProgress--isEmpty span {
	color: @text-light;
}

.multilingualProgress--isIncomplete span {
	color: @no;
}

.multilingualProgress--isComplete span {
	color: @yes;
}
</style>
