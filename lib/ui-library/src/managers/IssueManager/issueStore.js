import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {useProgressStore} from '@/stores/progressStore';
import {t} from '@/utils/i18n';
import {buildIssueAccessForm, buildIssueForm} from './issueForm.js';

/**
 * The panel of one issue
 *
 * Plugins add a tab with
 * `storeExtend('issue', ({store}) => store.extender.extendFn('getTabs', (tabs, {issue}) => [...tabs, {id, label, component}]))`.
 * The component gets the `issue`, and emits `changed` when it has changed something.
 */
export const useIssueStore = defineComponentStore('issue', (props) => {
	const extender = useExtender();
	const fns = extender.addFns({getTabs});
	const {block} = useProgressStore();

	const issue = ref(props.issue);
	const tabs = computed(() => fns.getTabs({issue: issue.value}));

	const {fetch, data} = useFetch(useUrl(`issues/${props.issue.id}`).apiUrl);
	/** The list opens the panel with what it has, so nobody goes on before it is there again. */
	function changed() {
		return block(async () => {
			await fetch();
			issue.value = data.value?.data ?? issue.value;
			await props.onChanged();
		});
	}

	return {issue, tabs, changed, extender};
});

function getTabs({issue: {requirements, can}}) {
	return [
		{
			id: 'contents',
			label: t('issue.toc'),
			component: 'IssueContentsManager',
		},
		can.update && {
			id: 'issue',
			label: t('editor.issues.issueData'),
			component: 'IssueForm',
			props: {id: 'issue', build: buildIssueForm},
		},
		{
			id: 'galleys',
			label: t('editor.issues.galleys'),
			component: 'IssueGalleyManager',
		},
		(requirements.publisherId || requirements.identifiers) && {
			id: 'identifiers',
			label: t('editor.issues.identifiers'),
			component: 'IssueIdentifiers',
		},
		can.setAccess && {
			id: 'access',
			label: t('editor.issues.access'),
			component: 'IssueForm',
			props: {id: 'issueAccess', build: buildIssueAccessForm},
		},
	].filter(Boolean);
}
