import {defineAsyncComponent} from 'vue';
import {useLocalize} from '@/composables/useLocalize';
import {addAccessFields} from '@/pages/settings/distribution/accessForm.js';
import {addPostingFields} from './settingsFields.js';

const {tk} = useLocalize();

/** What the pages of a preprint server have differently, see app.js of the library: galleys, for authors too. */
export const server = {
	publicationTabs: [
		'titleAbstract',
		'contributors',
		'metadata',
		'citations',
		'dataAvailabilityAndCitation',
		'funding',
		{
			tab: 'galleys',
			labelKey: tk('submission.layout.galleys'),
			components: ['GalleyManager'],
		},
		'media',
		{
			tab: 'relation',
			labelKey: tk('publication.relation.label'),
			components: ['RelationForm'],
		},
		'license',
		{
			tab: 'preprintEntry',
			labelKey: tk('preprint.entry'),
			components: ['PreprintEntryForm'],
			isShown: ({isInProduction}) => isInProduction,
		},
	],

	hasWorkflowFiles: false,

	settingsTabs: {
		context: [
			'masthead',
			'contact',
			{
				id: 'sections',
				labelKey: tk('section.sections'),
				component: defineAsyncComponent(
					() => import('./sections/SectionManager.vue'),
				),
			},
			'categories',
		],
		workflow: [
			'submission',
			{
				id: 'posting',
				labelKey: tk('manager.posting.title'),
				form: {group: 'posting', addFields: addPostingFields},
			},
			'library',
			'emails',
			'taskTemplates',
		],
		distribution: [
			'license',
			'dois',
			'indexing',
			{
				id: 'access',
				labelKey: tk('manager.distribution.access'),
				form: {group: 'access', addFields: addAccessFields},
			},
			'statistics',
		],
	},

	categoryPath: 'preprints/category',

	doiTypes: [
		{type: 'publication', labelKey: tk('common.publications')},
		{
			type: 'representation',
			labelKey: tk('doi.manager.settings.galleysWithDescription'),
		},
	],

	// Loaded when they are shown: many modules of the library read window.pkp, which is not there yet.
	workflowComponents: {
		GalleyManager: defineAsyncComponent(
			() => import('@/managers/GalleyManager/GalleyManager.vue'),
		),
		PreprintEntryForm: defineAsyncComponent(
			() => import('./preprintEntry/PreprintEntryForm.vue'),
		),
		RelationForm: defineAsyncComponent(
			() => import('./relation/RelationForm.vue'),
		),
	},
};
