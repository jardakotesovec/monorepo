import {defineAsyncComponent} from 'vue';
import {app} from '@/app/app.js';
import {useLocalize} from '@/composables/useLocalize';
import {addAccessFields} from '@/pages/settings/distribution/accessForm.js';
import {addIssueFields, toIssueRequest} from './issueFields.js';
import {addArchivingFields} from './settingsFields.js';

const {tk} = useLocalize();

/** An article can be published without an issue. */
const issueFilter = {
	choices: 'issues',
	labelKey: tk('issue.issues'),
	isOptional: true,
};

/** What the pages of a journal have differently, see app.js of the library: issues, galleys and the text of an article. */
export const journal = {
	publicationTabs: [
		'titleAbstract',
		'contributors',
		'metadata',
		'citations',
		'dataAvailabilityAndCitation',
		'funding',
		{
			tab: 'identifiers',
			labelKey: tk('submission.identifiers'),
			components: ['PublicationIdentifiers'],
			isShown: ({features, isEditorial}) => features.identifiers && isEditorial,
		},
		{
			tab: 'jats',
			labelKey: tk('publication.jats'),
			components: ['PublicationJats'],
			isShown: ({isEditorial}) => isEditorial,
		},
		{
			tab: 'bodyText',
			labelKey: tk('publication.bodyText'),
			components: ['PublicationBodyText'],
			isShown: ({isInProduction}) => isInProduction,
		},
		{
			tab: 'galleys',
			labelKey: tk('submission.layout.galleys'),
			components: ['GalleyManager'],
			// As with other parts that belong to the production.
			isShown: ({isInProduction, isEditorial}) =>
				isInProduction || !isEditorial,
		},
		'media',
		'license',
		'issue',
	],

	settingsTabs: {
		context: [
			'masthead',
			'contact',
			{
				id: 'sections',
				labelKey: tk('section.sections'),
				component: defineAsyncComponent(
					() => import('@/managers/SectionManager/SectionManager.vue'),
				),
			},
			'categories',
		],
		workflow: ['submission', 'review', 'library', 'emails', 'taskTemplates'],
		distribution: [
			'license',
			'dois',
			'indexing',
			{
				id: 'access',
				labelKey: tk('manager.distribution.access'),
				form: {group: 'access', addFields: addAccessFields},
			},
			'payments',
			'statistics',
			{
				id: 'archive',
				labelKey: tk('manager.website.archiving'),
				form: {group: 'archiving', addFields: addArchivingFields},
			},
		],
	},

	doiTypes: [
		{type: 'publication', labelKey: tk('article.articles')},
		{
			type: 'issue',
			labelKey: tk('issue.issues'),
			list: {path: 'issues', titleKey: tk('doi.manager.issueDois')},
		},
		{
			type: 'representation',
			labelKey: tk('doi.manager.settings.galleysWithDescription'),
		},
		{type: 'peerReview', labelKey: tk('submission.peerReview')},
	],

	paymentTypes: [
		{type: 'publication', labelKey: tk('payment.type.publication')},
		{type: 'purchaseArticle', labelKey: tk('payment.type.purchaseArticle')},
		{type: 'purchaseIssue', labelKey: tk('payment.type.purchaseIssue')},
		{type: 'purchaseSubscription', labelKey: tk('payment.type.subscription')},
		{type: 'renewSubscription', labelKey: tk('payment.type.renewSubscription')},
		{type: 'membership', labelKey: tk('payment.type.membership'), isPast: true},
		{type: 'donation', labelKey: tk('payment.type.donation'), isPast: true},
		{type: 'submission', labelKey: tk('payment.type.submission'), isPast: true},
		{type: 'fastTrack', labelKey: tk('payment.type.fastTrack'), isPast: true},
		{type: 'gift', labelKey: tk('payment.type.gift'), isPast: true},
	],

	roleLevels: [
		{
			role: 'subscriptionManager',
			labelKey: tk('user.role.subscriptionManager'),
		},
	],

	// Loaded when they are shown: many modules of the library read window.pkp, which is not there yet.
	workflowComponents: {
		GalleyManager: defineAsyncComponent(
			() => import('@/managers/GalleyManager/GalleyManager.vue'),
		),
		PublicationBodyText: defineAsyncComponent(
			() => import('@/pages/workflow/publication/PublicationBodyText.vue'),
		),
		PublicationIdentifiers: defineAsyncComponent(
			() => import('@/pages/workflow/publication/PublicationIdentifiers.vue'),
		),
		PublicationJats: defineAsyncComponent(
			() => import('@/pages/workflow/publication/PublicationJats.vue'),
		),
	},

	addPublishingFields: addIssueFields,
	toPublishingRequest: toIssueRequest,

	submissionFilters: {
		...app.submissionFilters,
		issueIds: issueFilter,
	},
	statisticsFilters: {...app.statisticsFilters, issueIds: issueFilter},
	doiFilters: {issueIds: issueFilter},
};
