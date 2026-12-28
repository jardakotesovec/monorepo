<template>
	<div class="p-4">
		<h2 class="mb-2 text-2xl-bold">
			{{ t('reviewer.submission.reviewerGuidelines') }}
		</h2>
		<div
			v-if="store.guidelines"
			v-strip-unsafe-html="store.guidelines"
			dir="auto"
			class="semantic-defaults text-lg-normal"
		></div>
		<p v-else class="text-lg-normal">
			{{ t('reviewer.submission.noGuidelines') }}
		</p>
		<ButtonRow class="mt-6">
			<PkpButton is-warnable @click="store.goTo(1)">
				{{ t('navigation.goBack') }}
			</PkpButton>
			<PkpButton
				v-if="store.review.can.write"
				is-primary
				:is-disabled="isSaving"
				@click="goOn"
			>
				{{ t('reviewer.submission.continueToStepThree') }}
			</PkpButton>
		</ButtonRow>
	</div>
</template>

<script setup>
import {ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useReviewerSubmissionPageStore} from './reviewerSubmissionPageStore';

const {t} = useLocalize();
const store = useReviewerSubmissionPageStore();
const isSaving = ref(false);

async function goOn() {
	if (store.review.step >= 3) {
		return store.goTo(3);
	}
	isSaving.value = true;
	const {data} = await store.save({step: 3});
	isSaving.value = false;
	if (data) {
		store.update(data, 3);
	}
}
</script>
