<template>
	<h1 class="app__pageHeading">{{ message }}</h1>
</template>

<script setup>
import {computed} from 'vue';
import {useRoute} from 'vue-router';
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();
const route = useRoute();

/** Who comes for a submission as an author can perhaps still get the role. */
const message = computed(() =>
	route.name === 'dashboard.mySubmissions' && route.query.workflowSubmissionId
		? t('user.authorization.authorRoleMissing')
		: t('user.authorization.roleBasedAccessDenied'),
);
</script>
