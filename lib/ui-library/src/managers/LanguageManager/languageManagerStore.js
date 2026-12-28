import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {languageLabel} from './languageLabel';
import {buildAddLanguagesForm} from './addLanguagesForm.js';
import {useLanguageManagerConfig} from './useLanguageManagerConfig.js';

/** The languages of the website, and those of the submissions. */
export const useLanguageManagerStore = defineComponentStore(
	'languageManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const session = useSessionStore();
		const extender = useExtender();
		const fns = extender.addFns(useLanguageManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchLanguages,
		} = useFetch(useUrl('languages').apiUrl);
		fetchLanguages();

		const languages = computed(() => data.value?.data ?? []);
		const websiteLanguages = computed(() =>
			languages.value.filter(({isInstalled}) => isInstalled),
		);
		const submissionLanguages = computed(() =>
			languages.value.filter(
				({isOfferedForSubmissions}) => isOfferedForSubmissions,
			),
		);
		const websiteColumns = computed(() => fns.getWebsiteColumns());
		const submissionColumns = computed(() => fns.getSubmissionColumns());

		/** The API answers a change with the whole list. */
		function changed(
			changedLanguages,
			message = t('notification.localeSettingsSaved'),
		) {
			data.value = {data: changedLanguages};
			notify(message, 'success');
			// The forms and the menu of languages follow.
			return session.reload();
		}

		async function update({locale}, changes) {
			const {
				data: saved,
				fetch,
				isSuccess,
			} = useFetch(useUrl(`languages/${locale}`).apiUrl, {
				method: 'PATCH',
				body: changes,
			});
			await fetch();
			if (isSuccess.value) {
				await changed(saved.value.data);
			}
		}

		const toggle = (property) => (language) =>
			update(language, {[property]: !language[property]});

		function languageRestore(language) {
			const name = languageLabel(language);
			confirmRequest({
				title: `${t('manager.language.reloadLocalizedDefaultSettings')}: ${name}`,
				message: t('manager.language.confirmDefaultSettingsOverwrite'),
				path: `languages/${language.locale}/restore`,
				method: 'POST',
				onDone: (all) =>
					changed(
						all,
						t('notification.localeReloaded', {
							locale: name,
							contextName: session.journal.name,
						}),
					),
			});
		}

		function languageRemove(language) {
			confirmRequest({
				title: t('grid.action.remove'),
				message: t('manager.language.confirmRemoveSubmissionLanguage', {
					language: escapeHtml(languageLabel(language)),
				}),
				path: `languages/${language.locale}`,
				onDone: async () => {
					await fetchLanguages();
					await changed(languages.value, t('notification.submissionLocales'));
				},
			});
		}

		async function languagesAdd() {
			const {data: available, fetch} = useFetch(
				useUrl('languages/available').apiUrl,
			);
			await fetch();
			if (available.value) {
				openForm({
					id: 'addLanguages',
					title: t('manager.language.addSubmissionLanguages'),
					message: t('notification.submissionLocales'),
					build: (form) =>
						buildAddLanguagesForm(form, {
							languages: available.value.data,
							label: t('common.languages'),
						}),
					onSaved: async () => {
						await fetchLanguages();
						await session.reload();
					},
				});
			}
		}

		return {
			websiteLanguages,
			submissionLanguages,
			websiteColumns,
			submissionColumns,
			isLoading,
			extender,
			getWebsiteActions: (language) => fns.getWebsiteActions(language),
			getSubmissionActions: (language) => fns.getSubmissionActions(language),
			languageSetPrimary: (language) => update(language, {isPrimary: true}),
			languageToggleWebsite: toggle('isOnWebsite'),
			languageToggleForms: toggle('isInForms'),
			languageSetSubmissionDefault: (language) =>
				update(language, {isSubmissionDefault: true}),
			languageToggleSubmissions: toggle('isForSubmissions'),
			languageToggleSubmissionMetadata: toggle('isForSubmissionMetadata'),
			languageRestore,
			languageRemove,
			languagesAdd,
		};
	},
);
