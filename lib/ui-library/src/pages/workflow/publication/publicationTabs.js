import {app} from '@/app/app.js';
import {useLocalize} from '@/composables/useLocalize';

const {t, tk} = useLocalize();

/** Belongs to the production, so it is not for editors who do not work there. */
const isInProduction = (args) => args.isInProduction;
const isNotForOtherEditors = (args) => args.isInProduction || !args.isEditorial;

/**
 * The parts of a version on the workflow page by their names in the address. Which of
 * them an application has and in which order is in `app.publicationTabs`.
 *
 * - `components`: names from workflowComponents.js or `app.workflowComponents`, or a
 *   function of `{features}` that gives them
 * - `isShown`: gets `submission`, `features`, `isEditorial` and `isInProduction`
 */
const tabs = {
	titleAbstract: {
		labelKey: tk('publication.titleAbstract'),
		components: ['PublicationTitleAbstract'],
	},
	contributors: {
		labelKey: tk('publication.contributors'),
		components: ['ContributorManager'],
	},
	metadata: {
		labelKey: tk('article.metadata'),
		components: ['PublicationMetadata'],
	},
	citations: {
		labelKey: tk('submission.citations'),
		components: ['CitationManager'],
		isShown: ({features}) => features.citations,
	},
	dataAvailabilityAndCitation: {
		labelKey: tk('submission.dataAvailabilityAndCitation.data'),
		components: ({features}) => [
			features.dataCitations && 'DataCitationManager',
			features.dataAvailability && 'PublicationDataAvailability',
		],
		isShown: ({features}) =>
			features.dataCitations || features.dataAvailability,
	},
	funding: {
		labelKey: tk('submission.funding'),
		components: ({features}) => [
			features.funders && 'FunderManager',
			features.fundingStatement && 'PublicationFundingStatement',
		],
		isShown: ({features}) => features.funders || features.fundingStatement,
	},
	media: {
		labelKey: tk('publication.media'),
		components: ['MediaFileManager'],
		isShown: isNotForOtherEditors,
	},
	license: {
		labelKey: tk('publication.publicationLicense'),
		components: ['PublicationLicense'],
		isShown: isInProduction,
	},
	issue: {
		labelKey: tk('publication.publicationSettings'),
		components: ['PublicationIssue'],
		isShown: isInProduction,
	},
};

const allTabs = () =>
	app.publicationTabs.map((tab) => {
		if (typeof tab === 'string' && !tabs[tab]) {
			throw new Error(`There is no part "${tab}" of a version.`);
		}
		return typeof tab === 'string' ? {tab, ...tabs[tab]} : tab;
	});

/** Those that somebody sees: `[{tab, label}]` */
export const getPublicationTabs = (args) =>
	allTabs()
		.filter(({isShown}) => !isShown || isShown(args))
		.map(({tab, labelKey}) => ({tab, label: t(labelKey)}));

export const hasPublicationTab = (name) =>
	allTabs().some(({tab}) => tab === name);

/** What is in one of them, nothing in one of a plugin */
export function getPublicationComponents(name, args) {
	const {components = []} = allTabs().find(({tab}) => tab === name) ?? {};
	return (
		typeof components === 'function' ? components(args) : components
	).filter(Boolean);
}
