<template>
	<SubmissionWizardSteps v-if="store.state === 'draft'" />
	<SubmissionComplete
		v-else-if="store.state === 'submitted'"
		:submission="store.submission"
		:is-confirmed="!!store.wizard?.confirmationTo.includes(session.user.email)"
	/>
	<div v-else-if="store.state === 'loading'">
		<Spinner />
		<span class="-screenReader">{{ t('common.loading') }}</span>
	</div>
	<p v-else-if="store.state === 'missing'">
		{{ t('api.404.resourceNotFound') }}
	</p>
</template>

<script setup>
import {onBeforeRouteLeave} from 'vue-router';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLeaveGuard} from '@/composables/useLeaveGuard';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import SubmissionComplete from './SubmissionComplete.vue';
import SubmissionWizardSteps from './SubmissionWizardSteps.vue';
import {useSubmissionWizardPageStore} from './submissionWizardPageStore.js';

const props = defineProps({
	submissionId: {type: Number, required: true},
});

const {t} = useLocalize();
const session = useSessionStore();
const store = useSubmissionWizardPageStore(props);

// What was typed a moment ago is saved first. Only if that fails there is something to lose.
onBeforeRouteLeave(async () => {
	if (store.hasUnsaved()) {
		await store.flush();
	}
});
useLeaveGuard(() => store.hasUnsaved());
</script>
