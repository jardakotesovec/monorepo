<template>
	<SubmissionOutcome :title="t('submission.wizard.saved')" :has-links="false">
		<p>{{ t('submission.wizard.saved.description') }}</p>
		<p v-if="submission">
			<RouterLink
				:to="{name: 'submission', query: {id: submissionId}}"
				class="text-primary underline"
			>
				<template v-if="submission.authorsShort">
					{{ submission.authorsShort }} —
				</template>
				<span v-strip-unsafe-html="localize(submission.title)" dir="auto" />
			</RouterLink>
		</p>
		<p v-if="readers.length">
			{{
				readers.includes(session.user.email)
					? t('submission.wizard.saved.emailConfirmation', {
							email: session.user.email,
						})
					: t('submission.wizard.saved.emailToAuthor', {
							email: readers.join(t('common.commaListSeparator')),
						})
			}}
		</p>
	</SubmissionOutcome>
</template>

<script setup>
import {ref} from 'vue';
import {RouterLink} from 'vue-router';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {loadData} from '@/utils/loadData.js';
import SubmissionOutcome from './SubmissionOutcome.vue';

const props = defineProps({
	submissionId: {type: Number, required: true},
});

const {t, localize} = useLocalize();
const session = useSessionStore();

const submission = ref(null);
/** Who got the link: the author, also when somebody else has saved it */
const readers = ref([]);
loadData(`submissions/${props.submissionId}`).then(
	(loaded) => (submission.value = loaded),
);
loadData(`submissions/${props.submissionId}/wizard`).then(
	(loaded) => (readers.value = loaded?.savedLinkTo ?? []),
);
</script>
