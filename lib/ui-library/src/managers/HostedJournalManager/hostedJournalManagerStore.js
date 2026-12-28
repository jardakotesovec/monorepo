import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useRouteList} from '@/composables/useRouteList';
import {useSessionStore} from '@/stores/sessionStore';
import {fetchAllJournals} from './fetchAllJournals.js';
import {buildJournalForm} from './journalForm.js';
import {getJournalApiUrl, getWizardUrl} from './journalUrls.js';
import {useHostedJournalManagerConfig} from './useHostedJournalManagerConfig.js';

/**
 * The journals of the site, for its administrators. All of them are in one list,
 * because their order can be changed.
 */
export const useHostedJournalManagerStore = defineComponentStore(
	'hostedJournalManager',
	() => {
		const {t, localize} = useLocalize();
		const {openForm} = useFormModal();
		const {confirmRequest} = useConfirmedRequest();
		const session = useSessionStore();
		const extender = useExtender();
		const fns = extender.addFns(useHostedJournalManagerConfig());
		const {searchPhrase, setSearchPhrase} = useRouteList();

		const journals = ref([]);
		const isLoading = ref(false);
		const columns = computed(() => fns.getColumns());
		const shownJournals = computed(() => {
			const phrase = searchPhrase.value.trim().toLocaleLowerCase();

			return journals.value.filter(({name, path}) =>
				[...Object.values(name), path].some((text) =>
					text?.toLocaleLowerCase().includes(phrase),
				),
			);
		});

		async function fetchJournals() {
			isLoading.value = true;
			journals.value = (await fetchAllJournals()) ?? journals.value;
			isLoading.value = false;
		}
		fetchJournals();

		/** The menu of journals in the header has them too. */
		async function reload() {
			await fetchJournals();
			await session.reload();
		}

		const ordering = useSavedOrdering({
			items: journals,
			apiUrl: `${getJournalApiUrl()}/order`,
			name: 'journalIds',
			onSaved: reload,
		});

		function journalAdd() {
			openForm({
				id: 'journal',
				title: t('admin.contexts.create'),
				description: t('admin.journals.createInstructions'),
				build: (form) => buildJournalForm(form, session.user.site),
				message: t('common.changesSaved'),
				onSaved: (journal) => window.location.assign(getWizardUrl(journal)),
			});
		}

		function journalEdit(journal) {
			openForm({
				id: 'journal',
				title: t('common.editItem', {name: localize(journal.name)}),
				build: (form) => buildJournalForm(form, session.user.site, journal),
				message: t('common.changesSaved'),
				onSaved: reload,
			});
		}

		function journalSetUp(journal) {
			window.location.assign(getWizardUrl(journal));
		}

		/** It goes offline at once. The rest is done in the background. */
		function journalDelete({path, name}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('admin.contexts.confirmDelete', {
					contextName: escapeHtml(localize(name)),
				}),
				path: getJournalApiUrl(path),
				confirmLabel: t('common.delete'),
				onDone: reload,
			});
		}

		return {
			shownJournals,
			columns,
			isLoading,
			ordering,
			searchPhrase,
			setSearchPhrase,
			extender,
			getItemActions: (journal) => fns.getItemActions(journal),
			journalAdd,
			journalEdit,
			journalSetUp,
			journalDelete,
		};
	},
);
