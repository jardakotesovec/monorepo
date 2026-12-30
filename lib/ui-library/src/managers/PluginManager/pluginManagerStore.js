import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {usePluginManagerConfig} from './usePluginManagerConfig.js';
import {buildPluginSettingsForm} from './pluginSettingsForm.js';

export const usePluginManagerStore = defineComponentStore(
	'pluginManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(usePluginManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchPlugins,
		} = useFetch(useUrl('plugins').apiUrl);
		fetchPlugins();

		const searchPhrase = ref('');
		function setSearchPhrase(phrase) {
			searchPhrase.value = phrase;
		}

		const plugins = computed(() => {
			const phrase = searchPhrase.value.trim().toLowerCase();

			return (data.value?.data ?? []).filter(({title, description}) =>
				`${title} ${description ?? ''}`.toLowerCase().includes(phrase),
			);
		});
		const unreadable = computed(() => data.value?.meta.unreadable.join(', '));
		const columns = computed(() => fns.getColumns());

		async function pluginEnable({name, title}) {
			const {fetch, isSuccess} = useFetch(useUrl(`plugins/${name}`).apiUrl, {
				method: 'PATCH',
				body: {isEnabled: true},
			});
			await fetch();
			if (isSuccess.value) {
				notify(
					`${t('common.pluginEnabled', {pluginName: title})} ${t('manager.plugins.enabledTakesEffect')}`,
					'success',
				);
				await fetchPlugins();
			}
		}

		function pluginDisable({name, title}) {
			confirmRequest({
				title: t('manager.plugins.disable'),
				message: t('grid.plugin.disable'),
				path: `plugins/${name}`,
				method: 'PATCH',
				body: {isEnabled: false},
				onDone: () => {
					notify(t('common.pluginDisabled', {pluginName: title}), 'success');
					return fetchPlugins();
				},
			});
		}

		async function pluginSettings(plugin) {
			const {data: settings, fetch} = useFetch(
				useUrl(`plugins/${plugin.name}/settings`).apiUrl,
			);
			await fetch();
			if (settings.value) {
				openForm({
					id: `pluginSettings_${plugin.name}`,
					title: `${plugin.title}: ${t('manager.plugins.settings')}`,
					build: (form) =>
						buildPluginSettingsForm(form, {plugin, ...settings.value.data}),
				});
			}
		}

		return {
			plugins,
			unreadable,
			columns,
			isLoading,
			searchPhrase,
			setSearchPhrase,
			extender,
			getItemActions: (plugin) => fns.getItemActions(plugin),
			pluginToggle: (plugin) =>
				plugin.isEnabled ? pluginDisable(plugin) : pluginEnable(plugin),
			pluginSettings,
		};
	},
);
