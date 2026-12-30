import {computed} from 'vue';
import {useDownload} from '@/composables/useDownload';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {
	toFormField,
	toFormValues,
	toSettings,
} from '@/managers/PluginManager/pluginFields';

/** The reports that the user may have, as the application and its plugins offer them */
export function useReports() {
	const {t} = useLocalize();
	const {openForm} = useFormModal();
	const {submitDownload} = useDownload();
	const {data, isLoading, fetch} = useFetch(
		useUrl('statistics/reports').apiUrl,
		// The plugin with the only report for this user can be switched off.
		{onError: ({status}) => status === 403},
	);
	fetch();

	const reports = computed(() => data.value?.data ?? []);

	/** Asks for the options of a report, and downloads it. */
	function openReport({name, title, description, options, values}) {
		openForm({
			id: `report_${name}`,
			title,
			description,
			message: null,
			build: ({initEmptyForm, addPage, addGroup, addField, setValues}) => {
				initEmptyForm(`report_${name}`, {
					customSubmit: (chosen) =>
						submitDownload(`statistics/reports/${name}`, {
							query: toQuery(toSettings(options, chosen, values)),
						}),
				});
				addPage('default', {submitButton: {label: t('common.download')}});
				addGroup('default');
				options.forEach((option) => {
					const field = toFormField(option);
					if (field) {
						addField(option.name, field);
					}
				});
				setValues(toFormValues(options, values));
			},
		});
	}

	return {reports, isLoading, openReport};
}

/** In an address, true and false are numbers, and what is not chosen is not there. */
function toQuery(values) {
	return Object.fromEntries(
		Object.entries(values)
			.filter(([, value]) => value !== null)
			.map(([name, value]) => [
				name,
				typeof value === 'boolean' ? Number(value) : value,
			]),
	);
}
