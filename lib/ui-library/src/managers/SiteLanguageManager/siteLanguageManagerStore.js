import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {buildAddLanguagesForm} from '@/managers/LanguageManager/addLanguagesForm';
import {languageLabel} from '@/managers/LanguageManager/languageLabel';
import {useSiteLanguageManagerConfig} from './useSiteLanguageManagerConfig.js';

/** The languages that the site and its journals can use. */
export const useSiteLanguageManagerStore = defineComponentStore(
	'siteLanguageManager',
	() => {
		const {t} = useLocalize();
		const {notify} = useNotify();
		const {openForm} = useFormModal();
		const {confirmRequest} = useConfirmedRequest();
		const session = useSessionStore();
		const extender = useExtender();
		const fns = extender.addFns(useSiteLanguageManagerConfig());

		const {data, isLoading, fetch} = useFetch(useUrl('languages').apiUrl);
		fetch();

		const all = computed(() => data.value?.data ?? []);
		const languages = computed(() =>
			all.value.filter(({isInstalled}) => isInstalled),
		);
		const available = computed(() =>
			all.value.filter(({isInstalled}) => !isInstalled),
		);
		const hasIncomplete = computed(() =>
			languages.value.some(({isComplete}) => !isComplete),
		);
		const columns = computed(() => fns.getColumns());

		/** The API answers a change with the whole list. */
		function changed(changedLanguages, message) {
			data.value = {data: changedLanguages};
			notify(message, 'success');
			// The forms and the menu of languages follow.
			return session.reload();
		}

		function languageSetPrimary(language) {
			const name = languageLabel(language);
			confirmRequest({
				title: `${t('locale.primary')}: ${name}`,
				message: t('admin.languages.confirmPrimary'),
				path: `languages/${language.locale}`,
				method: 'PATCH',
				body: {isPrimary: true},
				modalStyle: 'primary',
				onDone: (all) =>
					changed(all, t('notification.primaryLocaleDefined', {locale: name})),
			});
		}

		async function languageToggle(language) {
			if (language.isEnabled) {
				confirmRequest({
					title: `${t('common.disable')}: ${languageLabel(language)}`,
					message: t('admin.languages.confirmDisable'),
					path: `languages/${language.locale}`,
					method: 'PATCH',
					body: {isEnabled: false},
					onDone: (all) => changed(all, t('notification.localeDisabled')),
				});
				return;
			}

			const {data: saved, fetch} = useFetch(
				useUrl(`languages/${language.locale}`).apiUrl,
				{method: 'PATCH', body: {isEnabled: true}},
			);
			await fetch();
			if (saved.value) {
				await changed(saved.value.data, t('notification.localeEnabled'));
			}
		}

		function languageUninstall(language) {
			const name = languageLabel(language);
			confirmRequest({
				title: `${t('grid.action.remove')}: ${name}`,
				message: t('admin.languages.confirmUninstall'),
				path: `languages/${language.locale}`,
				onDone: async () => {
					await fetch();
					await changed(
						all.value,
						t('notification.localeUninstalled', {locale: name}),
					);
				},
			});
		}

		function languagesInstall() {
			openForm({
				id: 'installLanguages',
				title: t('admin.languages.installLocale'),
				message: t('notification.localeInstalled'),
				build: (form) =>
					buildAddLanguagesForm(form, {
						languages: available.value,
						submitLabel: t('admin.languages.installLocales'),
						label: t('admin.languages.availableLocales'),
						description: available.value.length
							? t('admin.languages.installNewLocalesInstructions')
							: t('admin.languages.noLocalesAvailable'),
					}),
				onSaved: async () => {
					await fetch();
					await session.reload();
				},
			});
		}

		return {
			languages,
			hasIncomplete,
			columns,
			isLoading,
			extender,
			getItemActions: (language) => fns.getItemActions(language),
			languageSetPrimary,
			languageToggle,
			languageUninstall,
			languagesInstall,
		};
	},
);
