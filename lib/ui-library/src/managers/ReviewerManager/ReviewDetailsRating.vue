<template>
	<div
		role="radiogroup"
		class="flex flex-col items-start gap-y-1"
		:aria-label="t('editor.review.rateReviewer')"
	>
		<label
			v-for="option in options"
			:key="option.stars"
			class="flex cursor-pointer items-center gap-x-2 text-lg-normal"
			:class="isSaving && 'text-disabled'"
		>
			<input
				type="radio"
				name="rating"
				:value="option.stars"
				:checked="option.stars === (rating ?? 0)"
				:disabled="isSaving"
				@change="emit('change', option.stars || null)"
			/>
			<span v-if="!option.stars">{{ option.label }}</span>
			<span v-else class="flex items-center">
				<span class="sr-only">{{ option.label }}</span>
				<Icon
					v-for="star in option.stars"
					:key="star"
					icon="StarTicked"
					class="h-4 w-4 text-stage-in-review"
					aria-hidden="true"
				/>
			</span>
		</label>
	</div>
</template>

<script setup>
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** 1 to 5, or null */
	rating: {type: Number, default: null},
	isSaving: {type: Boolean, default: false},
});

const emit = defineEmits([
	/** With the number of stars, or null for no rating */
	'change',
]);

const {t} = useLocalize();

const options = [
	{label: t('editor.review.reviewerRating.none'), stars: 0},
	...[5, 4, 3, 2, 1].map((stars) => ({
		label: t('editor.review.reviewerRating.stars', {count: stars}),
		stars,
	})),
];
</script>
