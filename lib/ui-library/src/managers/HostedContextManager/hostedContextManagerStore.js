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
import {fetchAllContexts} from './fetchAllContexts.js';
import {buildContextForm} from './contextForm.js';
import {getContextApiUrl, getWizardUrl} from './contextUrls.js';
import {useHostedContextManagerConfig} from './useHostedContextManagerConfig.js';

/**
 * The contexts of the site, for its administrators. All of them are in one list,
 * because their order can be changed.
 */
export const useHostedContextManagerStore = defineComponentStore(
	'hostedContextManager',
	() => {
		const {t, localize} = useLocalize();
		const {openForm} = useFormModal();
		const {confirmRequest} = useConfirmedRequest();
		const session = useSessionStore();
		const extender = useExtender();
		const fns = extender.addFns(useHostedContextManagerConfig());
		const {searchPhrase, setSearchPhrase} = useRouteList();

		const contexts = ref([]);
		const isLoading = ref(false);
		const columns = computed(() => fns.getColumns());
		const shownContexts = computed(() => {
			const phrase = searchPhrase.value.trim().toLocaleLowerCase();

			return contexts.value.filter(({name, path}) =>
				[...Object.values(name), path].some((text) =>
					text?.toLocaleLowerCase().includes(phrase),
				),
			);
		});

		async function fetchContexts() {
			isLoading.value = true;
			contexts.value = (await fetchAllContexts()) ?? contexts.value;
			isLoading.value = false;
		}
		fetchContexts();

		/** The menu of contexts in the header has them too. */
		async function reload() {
			await fetchContexts();
			await session.reload();
		}

		const ordering = useSavedOrdering({
			items: contexts,
			apiUrl: `${getContextApiUrl()}/order`,
			name: 'contextIds',
			onSaved: reload,
		});

		function contextAdd() {
			openForm({
				id: 'context',
				title: t('admin.contexts.create'),
				description: t('admin.contexts.createInstructions'),
				build: (form) => buildContextForm(form, session.user.site),
				message: t('common.changesSaved'),
				onSaved: (context) => window.location.assign(getWizardUrl(context)),
			});
		}

		function contextEdit(context) {
			openForm({
				id: 'context',
				title: t('common.editItem', {name: localize(context.name)}),
				context: {context},
				build: (form) => buildContextForm(form, session.user.site, context),
				message: t('common.changesSaved'),
				onSaved: reload,
			});
		}

		function contextSetUp(context) {
			window.location.assign(getWizardUrl(context));
		}

		/** It goes offline at once. The rest is done in the background. */
		function contextDelete({path, name}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('admin.contexts.confirmDelete', {
					contextName: escapeHtml(localize(name)),
				}),
				path: getContextApiUrl(path),
				confirmLabel: t('common.delete'),
				onDone: reload,
			});
		}

		return {
			shownContexts,
			columns,
			isLoading,
			ordering,
			searchPhrase,
			setSearchPhrase,
			extender,
			getItemActions: (context) => fns.getItemActions(context),
			contextAdd,
			contextEdit,
			contextSetUp,
			contextDelete,
		};
	},
);
