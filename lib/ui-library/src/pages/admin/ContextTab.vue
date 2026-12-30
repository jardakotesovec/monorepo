<template>
	<BuiltForm
		id="context"
		:context="{context}"
		:build="(form) => buildContextForm(form, session.user.site, context)"
		@success="onSaved"
	/>
</template>

<script setup>
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {buildContextForm} from '@/managers/HostedContextManager/contextForm.js';
import {getWizardUrl} from '@/managers/HostedContextManager/contextUrls.js';
import {useSessionStore} from '@/stores/sessionStore';

const props = defineProps({
	/** From the API, `contexts/{path}` */
	context: {type: Object, required: true},
});

const session = useSessionStore();

function onSaved(saved) {
	if (saved.path === props.context.path) {
		return session.reload();
	}
	// Every address on this page has the old path in it.
	window.location.replace(getWizardUrl(saved));
}
</script>
