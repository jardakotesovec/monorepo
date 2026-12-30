import {
	addPublisherIdField,
	addReviewerSuggestionsHelp,
} from '@/pages/settings/workflow/submissionForms.js';
import {addPaymentMethodFields} from '@/pages/settings/distribution/distributionForms.js';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {t} from '@/utils/i18n';
import {toOptions} from './onix/codeLists.js';

/**
 * What only presses have in the forms of the settings, as additions to those of the library: by the id
 * of the form a function that gets the functions of useForm() and the settings.
 */
export const settingsFields = {
	masthead(form, {codeTypes}) {
		const onix = {groupId: 'onix'};
		form.addGroup(
			'onix',
			{
				label: t('manager.settings.publisher.identity'),
				description: t('manager.settings.publisher.identity.description'),
			},
			{positionAfter: 'identity'},
		);
		form.addFieldText('publisher', {
			...onix,
			label: t('manager.settings.publisher'),
			size: 'large',
		});
		form.addFieldText('location', {
			...onix,
			label: t('manager.settings.location'),
		});
		form.addFieldSelect('codeType', {
			...onix,
			label: t('manager.settings.publisherCodeType'),
			options: toOptions(codeTypes, {isOptional: true}),
		});
		form.addFieldText('codeValue', {
			...onix,
			label: t('manager.settings.publisherCode'),
		});
	},

	'appearance-setup'(form) {
		form.addFieldOptions('displayFeaturedBooks', 'checkbox', {
			label: t('manager.setup.displayFeaturedBooks.label'),
			options: [{value: true, label: t('manager.setup.displayFeaturedBooks')}],
		});
		form.addFieldOptions('displayNewReleases', 'checkbox', {
			label: t('manager.setup.displayNewReleases.label'),
			options: [{value: true, label: t('manager.setup.displayNewReleases')}],
		});
		form.addFieldOptions('browseLists', 'checkbox', {
			label: t('plugins.block.browse.displayName'),
			description: t('plugins.block.browse.settings.title'),
			options: [
				{value: 'newReleases', label: t('plugins.block.browse.newReleases')},
				{value: 'categories', label: t('plugins.block.browse.category')},
				{value: 'series', label: t('plugins.block.browse.series')},
			],
		});
		form.addFieldOptions('catalogSortOption', 'radio', {
			label: t('catalog.sortBy'),
			description: t('catalog.sortBy.catalogDescription'),
			options: getCatalogOrders(),
		});
	},

	category(form) {
		form.getField('sortOption').options.push(
			{
				value: 'seriesPositionAsc',
				label: t('catalog.sortBy.seriesPositionAsc'),
			},
			{
				value: 'seriesPositionDesc',
				label: t('catalog.sortBy.seriesPositionDesc'),
			},
		);
	},

	advanced(form) {
		const addSize = (name, label) =>
			form.addFieldText(name, {
				label,
				description: t(
					'manager.setup.coverThumbnailsMaxWidthHeight.description',
				),
				inputType: 'number',
				size: 'small',
			});
		addSize(
			'coverThumbnailsMaxWidth',
			t('manager.setup.coverThumbnailsMaxWidth'),
		);
		addSize(
			'coverThumbnailsMaxHeight',
			t('manager.setup.coverThumbnailsMaxHeight'),
		);
	},

	instructions: addReviewerSuggestionsHelp,

	metadata(form) {
		addThemaField(form);
		addPublisherIdField(form, {
			publication: t('common.publications'),
			chapter: t('submission.chapters'),
			representation: t('monograph.publicationFormats'),
			file: t('submission.files'),
		});
	},

	reviewerGuidance(form) {
		form.addFieldRichTextArea(
			'internalReviewGuidelines',
			{
				...TEXT_EDITOR,
				label: t('manager.setup.internalReviewGuidelines'),
			},
			{positionBefore: 'reviewGuidelines'},
		);
	},

	userAccess(form) {
		form.addFieldOptions(
			'restrictWorkAccess',
			'checkbox',
			{
				label: t('manager.setup.siteAccess.viewContent'),
				options: [
					{value: true, label: t('manager.setup.restrictMonographAccess')},
				],
			},
			{positionAfter: 'restrictSiteAccess'},
		);
	},

	doisSetup(form) {
		const doiPattern = {groupId: 'doiPattern'};
		form.addFieldText(
			'doiChapterSuffixPattern',
			{...doiPattern, label: t('submission.chapters')},
			{positionAfter: 'doiPublicationSuffixPattern'},
		);
		form.addFieldText('doiFileSuffixPattern', {
			...doiPattern,
			label: t('doi.manager.settings.enableSubmissionFileDoi'),
		});
	},

	payments: addPaymentMethodFields,
};

/** Whether the subjects of books are those of Thema, which the book trade uses. */
function addThemaField(form) {
	form.addField(
		'thema',
		{
			component: 'field-metadata-setting',
			label: t('manager.setup.metadata.subjects.thema'),
			description: t('manager.setup.metadata.subjects.thema.description'),
			options: [
				{
					value: 'enabled',
					label: t('manager.setup.metadata.subjects.thema.enable'),
				},
			],
			submissionOptions: [
				{
					value: 'enabled',
					label: t('manager.setup.metadata.subjects.thema.allowFreeText'),
				},
				{
					value: 'required',
					label: t('manager.setup.metadata.subjects.thema.require'),
				},
			],
			value: 'off',
			showWhen: ['subjects', ['enabled', 'requested', 'required']],
		},
		{positionAfter: 'subjects'},
	);
}

/** How the books of the catalog, a series or a category can be sorted */
export const getCatalogOrders = () => [
	{value: 'title-ASC', label: t('catalog.sortBy.titleAsc')},
	{value: 'title-DESC', label: t('catalog.sortBy.titleDesc')},
	{value: 'datePublished-ASC', label: t('catalog.sortBy.datePublishedAsc')},
	{value: 'datePublished-DESC', label: t('catalog.sortBy.datePublishedDesc')},
	{value: 'seriesPosition-ASC', label: t('catalog.sortBy.seriesPositionAsc')},
	{value: 'seriesPosition-DESC', label: t('catalog.sortBy.seriesPositionDesc')},
];
