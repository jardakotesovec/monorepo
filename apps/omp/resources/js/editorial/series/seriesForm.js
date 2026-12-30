import {TEXT_EDITOR} from '@/components/Form/editors';
import {collectEditors, useEditorFields} from '@/composables/useEditorFields';
import {useUrl} from '@/composables/useUrl';
import {addCategoriesField} from '@/pages/workflow/publication/publicationForms.js';
import {localize, t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';
import {getCatalogOrders} from '../settingsFields.js';

/** What can be ticked. In the API each is a property of its own. */
const Switches = ['isInactive', 'isEditorRestricted', 'isFeatured'];

export const toSeriesRequest = ({switches, ...values}) => ({
	...collectEditors(values),
	...Object.fromEntries(
		Switches.map((name) => [name, switches.includes(name)]),
	),
});

/** The form to add a series, or to edit the given one */
export async function buildSeriesForm(form, {series}) {
	const [editors, reviewForms, categories] = await Promise.all([
		loadData('assignableEditors'),
		loadData('reviewForms'),
		loadData('categories'),
	]);
	const {pageUrl} = useUrl(`catalog/series/${series?.path ?? 'path'}`);

	form.initEmptyForm('series', {
		action: useUrl(series ? `sections/${series.id}` : 'sections').apiUrl.value,
		method: series ? 'PATCH' : 'POST',
		toRequest: toSeriesRequest,
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');

	form.addFieldText('prefix', {
		label: t('common.prefix'),
		isMultilingual: true,
		size: 'small',
		value: {},
	});
	form.addFieldText('title', {
		label: t('common.title'),
		isMultilingual: true,
		isRequired: true,
		size: 'large',
		value: {},
	});
	form.addFieldText('subtitle', {
		label: t('common.subtitle'),
		isMultilingual: true,
		size: 'large',
		value: {},
	});
	form.addFieldPreparedContent('description', {
		label: t('common.description'),
		...TEXT_EDITOR,
		value: {},
	});
	form.addFieldUploadImage('image', {label: t('monograph.coverImage')});
	form.addFieldText('path', {
		label: t('series.path'),
		description: `${t('grid.series.urlWillBe', {sampleUrl: pageUrl.value})} ${t('grid.category.path.format')}`,
		isRequired: true,
		value: '',
	});
	addCategoriesField(form, series ?? {categoryIds: []}, categories ?? []);
	form.addFieldText('onlineIssn', {
		label: t('catalog.manage.series.onlineIssn'),
		size: 'small',
	});
	form.addFieldText('printIssn', {
		label: t('catalog.manage.series.printIssn'),
		size: 'small',
	});
	form.addFieldSelect('sortOption', {
		label: t('catalog.sortBy'),
		description: t('catalog.sortBy.seriesDescription'),
		options: [
			{value: null, label: t('catalog.sortBy.asCatalog')},
			...getCatalogOrders(),
		],
		value: null,
	});
	addReviewFormField(form, series, reviewForms ?? []);
	form.addFieldOptions('switches', 'checkbox', {
		label: t('manager.series.options'),
		options: [
			{value: 'isInactive', label: t('manager.series.form.deactivateSeries')},
			{
				value: 'isEditorRestricted',
				label: t('manager.series.editorRestriction'),
			},
			{value: 'isFeatured', label: t('series.featured.description')},
		],
		value: Switches.filter((name) => series?.[name]),
	});
	useEditorFields().addEditorFields(form, {
		assignableEditors: editors ?? [],
		editors: series?.editors ?? [],
		label: t('manager.series.assigned'),
		description: t('manager.series.form.assignEditors.description'),
	});

	if (series) {
		form.setValues(series);
	}
}

/** One that is not used any more is offered only where it was chosen before. */
function addReviewFormField(form, series, reviewForms) {
	const choices = reviewForms.filter(
		({id, isActive}) => isActive || id === series?.reviewFormId,
	);
	if (!choices.length) {
		return;
	}
	form.addFieldSelect('reviewFormId', {
		label: t('submission.reviewForm'),
		options: [
			{value: null, label: t('manager.reviewForms.noneChosen')},
			...choices.map(({id, title}) => ({value: id, label: localize(title)})),
		],
		value: null,
	});
}
