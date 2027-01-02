import {defineAsyncComponent} from 'vue';
import {app} from '@/app/app.js';
import {useLocalize} from '@/composables/useLocalize';

const {tk} = useLocalize();

/** What the pages of a press have differently, see app.js of the library: chapters, publication formats, series and the catalog. */
export const press = {
	publicationTabs: [
		'titleAbstract',
		'contributors',
		{
			tab: 'chapters',
			labelKey: tk('submission.chapters'),
			components: ['ChapterManager'],
		},
		'metadata',
		{
			tab: 'publicationFormats',
			labelKey: tk('submission.publicationFormats'),
			components: ['PublicationFormatManager'],
			// As with other parts that belong to the production.
			isShown: ({isInProduction, isEditorial}) =>
				isInProduction || !isEditorial,
		},
		'media',
		'citations',
		'dataAvailabilityAndCitation',
		'funding',
		{
			tab: 'identifiers',
			labelKey: tk('submission.identifiers'),
			components: ['BookIdentifiers'],
			isShown: ({features, isEditorial}) => features.identifiers && isEditorial,
		},
		{
			tab: 'catalogEntry',
			labelKey: tk('publication.catalogEntry'),
			components: ['CatalogEntryForm'],
			isShown: ({isInProduction}) => isInProduction,
		},
		'license',
	],

	// A new book is not published at once, as an article can be.
	publishingStages: ['production'],

	settingsTabs: {
		context: [
			'masthead',
			'contact',
			{
				id: 'sections', // as in version 3, links lead here
				labelKey: tk('series.series'),
				component: defineAsyncComponent(
					() => import('./series/SeriesManager.vue'),
				),
			},
			'categories',
		],
		workflow: ['submission', 'review', 'library', 'emails', 'taskTemplates'],
		distribution: ['license', 'dois', 'indexing', 'payments', 'statistics'],
	},

	doiTypes: [
		{type: 'publication', labelKey: tk('common.publications')},
		{type: 'chapter', labelKey: tk('submission.chapters')},
		{type: 'representation', labelKey: tk('monograph.publicationFormats')},
		{
			type: 'file',
			labelKey: tk('doi.manager.settings.enableSubmissionFileDoi'),
		},
	],

	paymentTypes: [
		{type: 'purchaseFile', labelKey: tk('payment.type.purchaseFile')},
	],

	// Contracts are only made for books.
	libraryFileTypes: ['contract', ...app.libraryFileTypes],

	// Many books are in no series, so that one is enough to choose from.
	submissionFilters: {
		...app.submissionFilters,
		sectionIds: {...app.submissionFilters.sectionIds, isOptional: true},
	},
	statisticsFilters: {
		sectionIds: {...app.statisticsFilters.sectionIds, isOptional: true},
	},

	// Loaded when they are shown: many modules of the library read window.pkp, which is not there yet.
	workflowComponents: {
		BookIdentifiers: defineAsyncComponent(
			() => import('./identifiers/BookIdentifiers.vue'),
		),
		AudienceForm: defineAsyncComponent(
			() => import('./marketing/AudienceForm.vue'),
		),
		CatalogEntryForm: defineAsyncComponent(
			() => import('./catalogEntry/CatalogEntryForm.vue'),
		),
		ChapterManager: defineAsyncComponent(
			() => import('./chapters/ChapterManager.vue'),
		),
		PublicationFormatManager: defineAsyncComponent(
			() => import('./formats/PublicationFormatManager.vue'),
		),
		RepresentativeManager: defineAsyncComponent(
			() => import('./marketing/RepresentativeManager.vue'),
		),
		WorkTypeButton: defineAsyncComponent(
			() => import('./workflow/WorkTypeButton.vue'),
		),
	},
};
