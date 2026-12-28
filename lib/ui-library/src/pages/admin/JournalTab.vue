<template>
	<BuiltForm
		id="journal"
		:build="(form) => buildJournalForm(form, session.user.site, journal)"
		@success="onSaved"
	/>
</template>

<script setup>
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {buildJournalForm} from '@/managers/HostedJournalManager/journalForm.js';
import {getWizardUrl} from '@/managers/HostedJournalManager/journalUrls.js';
import {useSessionStore} from '@/stores/sessionStore';

const props = defineProps({
	/** From the API, `journals/{path}` */
	journal: {type: Object, required: true},
});

const session = useSessionStore();

function onSaved(saved) {
	if (saved.path === props.journal.path) {
		return session.reload();
	}
	// Every address on this page has the old path in it.
	window.location.replace(getWizardUrl(saved));
}
</script>
