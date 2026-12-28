import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

export const useThemeSettingsStore = defineComponentStore(
	'themeSettings',
	() => {
		const {t} = useLocalize();

		const {data, fetch} = useFetch(useUrl('themes').apiUrl);
		const themes = computed(() => data.value?.data ?? []);
		const activeTheme = computed(() =>
			themes.value.find(({isActive}) => isActive),
		);
		const isReady = ref(false);
		fetch().then(() => (isReady.value = !!activeTheme.value));

		function buildChooser(form) {
			form.initEmptyForm('theme', {
				action: useUrl('theme').apiUrl.value,
				method: 'PUT',
			});
			form.addPage('default', {submitButton: {label: t('common.save')}});
			form.addGroup('default');
			form.addFieldOptions('name', 'radio', {
				label: t('manager.setup.theme'),
				options: themes.value.map(({name, title, description}) => ({
					value: name,
					label: [title, description]
						.filter(Boolean)
						.map(escapeHtml)
						.join('<br>'),
				})),
				value: activeTheme.value.name,
			});
		}

		return {
			isReady,
			activeTheme,
			buildChooser,
			/** The API answers with all themes. Each has options of its own. */
			onChosen: (changedThemes) => (data.value = {data: changedThemes}),
		};
	},
);
