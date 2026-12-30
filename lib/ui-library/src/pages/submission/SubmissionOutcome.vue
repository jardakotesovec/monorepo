<template>
	<h1 class="mb-8 text-center text-3xl-bold">{{ title }}</h1>
	<div
		class="mx-auto max-w-[35rem] space-y-4 border border-light bg-secondary p-8 text-lg-normal"
	>
		<slot />
		<template v-if="links.length">
			<p>{{ t('submission.submit.whatNext.forNow') }}</p>
			<ul class="list-disc ps-6">
				<li v-for="{label, to} in links" :key="label">
					<RouterLink :to="to" class="text-primary underline">
						{{ label }}
					</RouterLink>
				</li>
			</ul>
		</template>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {RouterLink} from 'vue-router';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';

/** What comes after a submission was sent, put aside or given up */
const props = defineProps({
	title: {type: String, required: true},
	/** The way to the submission, if it can be opened now */
	submissionLink: {type: Object, default: null},
	/** Whether there is something else to go on with */
	hasLinks: {type: Boolean, default: true},
});

const {t} = useLocalize();
const session = useSessionStore();

const links = computed(() =>
	props.hasLinks
		? [
				props.submissionLink && {
					label: t('submission.submit.whatNext.review'),
					to: props.submissionLink,
				},
				session.context.features.submissions && {
					label: t('submission.submit.whatNext.create'),
					to: {name: 'submission.start'},
				},
				{
					label: t('submission.submit.whatNext.return'),
					to: {name: 'start'},
				},
			].filter(Boolean)
		: [],
);
</script>
