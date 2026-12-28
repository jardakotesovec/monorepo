<template>
	<TabbedPage
		name="issues"
		:title="t('editor.navigation.issues')"
		:get-tabs="getTabs"
	/>
</template>

<script setup>
import TabbedPage from '@/components/TabbedPage/TabbedPage.vue';
import {useLocalize} from '@/composables/useLocalize';
import IssueManager from '@/managers/IssueManager/IssueManager.vue';

const {t} = useLocalize();

function getTabs() {
	return [
		{
			id: 'future',
			label: t('editor.navigation.futureIssues'),
			component: IssueManager,
			props: {isPublished: false},
		},
		{
			id: 'back',
			label: t('editor.navigation.issueArchive'),
			component: IssueManager,
			props: {isPublished: true},
		},
	];
}
</script>
