import {computed, ref} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useForm} from '@/composables/useForm';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {readIds} from '../dashboardAddress';
import {toCategoryOptions} from '@/pages/workflow/publication/categoryOptions.js';

/** The filters whose choices come from the API: their name there and in the address. */
const Choices = {
	sectionIds: 'sections',
	editorIds: 'editors',
	categoryIds: 'categories',
	issueIds: 'issues',
};

const MAX_DAYS = 180;

/**
 * The filters of the lists of submissions. What is chosen is in the address,
 * the names for the ids come from the API when they are first needed.
 *
 * @param {ComputedRef<Object>} query - Of the address
 * @param {String} list - See DashboardPage
 */
export function useDashboardFilters(query, list) {
	const {t, localize} = useLocalize();
	const names = Object.keys(Choices).filter(
		(name) => name !== 'editorIds' || list === 'editorial',
	);
	/** Those of plugins have the name of the plugin in front, `funding:funder`. Reviewers have none: they could tell who the authors are. */
	const isOfPlugin = (name) =>
		list !== 'reviewAssignments' && name.includes(':');
	const choices = ref(null);
	let loading = null;

	/** Resolves when the choices are known. */
	function loadChoices() {
		const {data, fetch} = useFetch(useUrl('submissionFilters').apiUrl);
		return (loading ??= fetch().then(() => {
			choices.value = data.value?.data ?? {};
		}));
	}

	const labels = {
		sectionIds: () => t('section.section'),
		editorIds: () => t('editor.submissions.assignedTo'),
		categoryIds: () => t('category.category'),
		issueIds: () => t('issue.issues'),
		daysInactive: () => t('submission.list.daysSinceLastActivity'),
	};

	const ofPlugins = computed(() => choices.value?.plugins ?? []);
	const getLabel = (name) =>
		labels[name]?.() ??
		ofPlugins.value.find((filter) => filter.name === name)?.label ??
		'';
	/** `{value, label}` of what can be chosen, except for the days */
	const getOptions = (name) =>
		isOfPlugin(name)
			? (ofPlugins.value.find((filter) => filter.name === name)?.options ?? [])
			: (choices.value?.[Choices[name]] ?? []).map(({id, label}) => ({
					value: id,
					label,
				}));

	/** As the API takes them */
	const values = computed(() => {
		const chosen = {};
		for (const name of Object.keys(query.value).filter(isOfPlugin)) {
			chosen[name] = [query.value[name]].flat();
		}
		for (const name of names) {
			const ids = readIds(query.value[name]);
			if (ids.length) {
				chosen[name] = ids;
			}
		}
		const days = Number(query.value.daysInactive);
		if (days > 0) {
			chosen.daysInactive = Math.min(Math.round(days), MAX_DAYS);
		}
		return chosen;
	});

	/** One entry for each chosen value, to show them above the list. */
	const active = computed(() =>
		Object.entries(values.value).flatMap(([name, value]) =>
			[value].flat().map((single) => ({
				name,
				value: single,
				fieldLabel: getLabel(name),
				label:
					name === 'daysInactive'
						? String(single)
						: (getOptions(name).find(({value}) => value === single)?.label ??
							''),
			})),
		),
	);

	/** The chosen values without one of them, for the address. */
	function without(name, value) {
		const rest = [values.value[name]].flat().filter((other) => other !== value);
		return {[name]: rest.length ? rest : undefined};
	}

	/** For the address: takes away all that are not in the new ones. */
	function replaceAll(chosen = {}) {
		return Object.fromEntries(
			[
				...Object.keys(labels),
				...Object.keys({...values.value, ...chosen}).filter(isOfPlugin),
			].map((name) => {
				const value = chosen[name];
				return [name, value?.length === 0 || !value ? undefined : value];
			}),
		);
	}

	/** To choose from all of them, each below its parent. */
	const getCategoryWindow = () => [
		{
			addButtonLabel: t('manager.selectCategories'),
			modalTitleLabel: t('manager.selectCategories'),
			items: toCategoryOptions(choices.value.categories, localize).items,
		},
	];

	function buildForm() {
		const form = useForm();
		form.initEmptyForm('submissionFilters');
		form.addPage('default');
		form.addGroup('default');

		for (const name of [
			...names,
			...ofPlugins.value.map((filter) => filter.name).filter(isOfPlugin),
		]) {
			const options = getOptions(name);
			const value = values.value[name] ?? [];

			// Where there is only one section it says nothing about a submission.
			if (options.length < (name === 'sectionIds' ? 2 : 1)) {
				continue;
			}

			if (name === 'sectionIds' || isOfPlugin(name)) {
				form.addFieldOptions(name, 'checkbox', {
					label: getLabel(name),
					options,
					value,
				});
			} else {
				form.addField(name, {
					component: 'field-autosuggest-preset',
					label: getLabel(name),
					options,
					value,
					selected: options.filter((option) => value.includes(option.value)),
					selectedLabel: t('common.selectedPrefix'),
					vocabularies: name === 'categoryIds' ? getCategoryWindow() : [],
				});
			}
		}

		form.addField('daysInactive', {
			component: 'field-slider',
			label: labels.daysInactive(),
			min: 0,
			max: MAX_DAYS,
			value: values.value.daysInactive ?? 0,
		});

		return form;
	}

	return {values, active, without, replaceAll, loadChoices, buildForm};
}
