import {app} from '@/app/app.js';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {collectEditors, useEditorFields} from '@/composables/useEditorFields';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {toCategoryOptions} from '@/pages/workflow/publication/categoryOptions.js';
import {idsOfBranch} from './categoryTree.js';

/**
 * The form to add or edit a category
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object|undefined} options.category - The category to edit, from the tree; none adds a new one
 * @param {number|undefined} options.parentId - Where a new category belongs
 * @param {Array} options.categories - All of them, from the API
 * @param {Array} options.assignableEditors - From the API, `assignableEditors`
 */
export function buildCategoryForm(
	form,
	{category, parentId, categories, assignableEditors},
) {
	const {t, localize} = useLocalize();
	const {apiUrl} = useUrl(
		category ? `categories/${category.id}` : 'categories',
	);
	const {pageUrl} = useUrl(`${app.categoryPath}/${category?.path ?? 'path'}`);

	const ownBranch = category ? idsOfBranch(category) : [];

	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldPreparedContent,
		addFieldSelect,
		addFieldUploadImage,
	} = form;

	initEmptyForm('category', {
		action: apiUrl.value,
		method: category ? 'PATCH' : 'POST',
		toRequest: collectEditors,
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('grid.category.name'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldText('path', {
		label: t('grid.category.path'),
		description: t('grid.category.urlWillBe', {sampleUrl: pageUrl.value}),
		isRequired: true,
		value: '',
	});
	addFieldSelect('parentId', {
		label: t('grid.category.parentCategory'),
		options: [
			{value: null, label: t('common.none')},
			...toCategoryOptions(categories, localize).options.filter(
				({value}) => !ownBranch.includes(value),
			),
		],
		value: parentId ?? null,
	});
	addFieldPreparedContent('description', {
		label: t('grid.category.description'),
		...TEXT_EDITOR,
		value: {},
	});
	addFieldSelect('sortOption', {
		label: t('catalog.sortBy'),
		description: t('catalog.sortBy.categoryDescription'),
		options: [
			{value: 'titleAsc', label: t('catalog.sortBy.titleAsc')},
			{value: 'titleDesc', label: t('catalog.sortBy.titleDesc')},
			{
				value: 'publicationDateAsc',
				label: t('catalog.sortBy.datePublishedAsc'),
			},
			{
				value: 'publicationDateDesc',
				label: t('catalog.sortBy.datePublishedDesc'),
			},
		],
		value: 'publicationDateDesc',
	});
	addFieldUploadImage('image', {label: t('category.coverImage')});

	useEditorFields().addEditorFields(form, {
		assignableEditors,
		editors: category?.editors ?? [],
		label: t('manager.category.form.assignEditors'),
		description: t('manager.categories.form.assignEditors.description'),
	});

	if (category) {
		setValues(category);
	}
}
