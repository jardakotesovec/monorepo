import {useLocalize} from '@/composables/useLocalize';

const {tk} = useLocalize();

/**
 * What applications have differently, as the running one has it. It says its own with
 * defineApp() before it starts. Without that it is what they all have, also in the
 * stories and tests of this library.
 *
 * Only what the interface alone decides is here. The stages of a submission and what
 * a context uses come from the server, see utils/stages.js and `context.features`.
 * What an application only adds to a page it adds as a plugin does, with the registry.
 *
 * Read it when it is needed, `app.publicationTabs`, not when a module is loaded.
 */
export const app = {
	/**
	 * The parts of a version on the workflow page, in this order: names from
	 * publicationTabs.js, or definitions like those there for parts that only this
	 * application has.
	 */
	publicationTabs: [
		'titleAbstract',
		'contributors',
		'metadata',
		'citations',
		'dataAvailabilityAndCitation',
		'funding',
		'media',
		'license',
		'issue',
	],

	/** Whether the stages have lists of files to work with, beside what readers get. */
	hasWorkflowFiles: true,

	/** The stages with a button that leads to the publication, for those who may publish */
	publishingStages: ['submission', 'production'],

	/** Components for them by name, beside those of workflowComponents.js */
	workflowComponents: {},

	/**
	 * Where a version appears: asked before it is published, and among its settings.
	 * `options` are for each of the fields.
	 */
	addPublishingFields: async (form, publication, options) => {},

	/** Their values for the API. `publishing` is what it told before, null among the settings. */
	toPublishingRequest: (values, publishing) => values,

	/**
	 * The tabs of the pages of settings: names from contextTabs.js, workflowTabs.js and
	 * distributionTabs.js, or definitions as settingsTabs.js describes them. The website and
	 * the users have the same tabs everywhere. A field that only this application has is
	 * added to a form with `registry.extendForm()`.
	 */
	settingsTabs: {
		context: ['masthead', 'contact', 'categories'],
		workflow: ['submission', 'library', 'emails', 'taskTemplates'],
		distribution: ['license', 'dois', 'indexing', 'statistics'],
	},

	/** What a file of the library can be for, see libraryFileTypes.js */
	libraryFileTypes: ['marketing', 'permission', 'report', 'other'],

	/** Where readers find the page of a category, before its own path */
	categoryPath: 'catalog/category',

	/**
	 * What can have a DOI: `{type, labelKey}`, with the type as the API has it. One that belongs to
	 * no submission has a tab of its own on the page of the DOIs: `list: {path, titleKey}`, with the
	 * last part of `dois/{path}` in the API.
	 */
	doiTypes: [{type: 'publication', labelKey: tk('common.publications')}],

	/**
	 * What users pay for: `{type, labelKey}`, with the type as the API has it. One that is
	 * only in the history of old installations has `isPast`.
	 */
	paymentTypes: [],

	/** Further permission levels of roles: `{role, labelKey}` */
	roleLevels: [],

	/**
	 * The filters of the lists of submissions: their name in the address and that of their choices in
	 * the API. One with a single section is not shown, unless `isOptional` says that some works have none.
	 */
	submissionFilters: {
		sectionIds: {choices: 'sections', labelKey: tk('section.section')},
		editorIds: {
			choices: 'editors',
			labelKey: tk('editor.submissions.assignedTo'),
		},
		categoryIds: {choices: 'categories', labelKey: tk('category.category')},
	},

	/**
	 * The filters of the statistics of works, as in submissionFilters. One with a single choice is not
	 * shown, unless `isOptional` says that some works have none.
	 */
	statisticsFilters: {
		sectionIds: {choices: 'sections', labelKey: tk('section.sections')},
	},

	/** The same for the list of DOIs, which has its own for their state */
	doiFilters: {},
};

const known = Object.keys(app);

/** A part that nobody asks for would only be missed on the page, so a wrong name stops the start. */
export function defineApp(parts) {
	const unknown = Object.keys(parts).filter((name) => !known.includes(name));
	if (unknown.length) {
		throw new Error(`An application has no ${unknown.join(', ')}.`);
	}
	Object.assign(app, parts);
}
