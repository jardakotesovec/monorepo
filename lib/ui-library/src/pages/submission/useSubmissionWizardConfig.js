import {hasField} from '@/pages/workflow/publication/publicationFields.js';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {escapeHtml} from '@/utils/html';
import {getLanguageName} from '@/utils/languages';
import {
	buildCitationsForm,
	buildCommentsForm,
	buildDataAvailabilityForm,
	buildDetailsForm,
	buildForTheEditorsForm,
	buildFundingStatementForm,
	hasForTheEditorsFields,
	hasSectionChoice,
	MetadataForTheEditors,
} from './wizardForms.js';

/**
 * What the steps of the wizard ask for, and what is shown of it at the end.
 * Plugins can change both with useExtender().
 */
export function useSubmissionWizardConfig() {
	const {t, localize} = useLocalize();
	const session = useSessionStore();
	const isAsked = (publication, name) =>
		hasField(publication, name, {isWizard: true});

	/** Above the first one of those that belong together and are asked for */
	function withHeading(heading, sections) {
		const [first, ...others] = sections.filter(Boolean);
		return first ? [{...heading, ...first}, ...others] : [];
	}

	/**
	 * A section is a form whose values are saved while somebody types,
	 * `{id, target, build}`, or a `{id, component, props}` that saves by itself.
	 * `property` is what the API calls it when something is missing.
	 * With a `title` and a `description` it has a heading of its own.
	 *
	 * @param {Object} args - `step`, the `submission`, its `publication` and the `wizard`, all from the API
	 * @return {Array}
	 */
	function getStepSections({step, publication, wizard}) {
		const asked = (name, section) => isAsked(publication, name) && section;

		return (
			{
				files: [{id: 'files', component: 'WizardFiles', property: 'files'}],
				details: [
					{
						id: 'wizardDetails',
						target: 'publication',
						build: buildDetailsForm,
					},
					asked('citations', {
						id: 'wizardCitations',
						target: 'citations',
						build: buildCitationsForm,
						property: 'citations',
					}),
					...withHeading(
						{
							title: t('submission.dataAvailabilityAndCitation.data'),
							description: t(
								'submission.dataAvailabilityAndCitation.data.description',
							),
						},
						[
							asked('dataCitations', {
								id: 'dataCitations',
								component: 'DataCitationManager',
								property: 'dataCitations',
							}),
							asked('dataAvailability', {
								id: 'wizardDataAvailability',
								target: 'publication',
								build: buildDataAvailabilityForm,
							}),
						],
					),
					...withHeading({title: t('submission.funding')}, [
						asked('funders', {
							id: 'funders',
							component: 'FunderManager',
							property: 'funders',
						}),
						asked('fundingStatement', {
							id: 'wizardFundingStatement',
							target: 'publication',
							build: buildFundingStatementForm,
						}),
					]),
				],
				contributors: [
					{
						id: 'contributors',
						component: 'ContributorManager',
						property: 'contributors',
					},
				],
				editors: [
					hasForTheEditorsFields(publication, wizard) && {
						id: 'wizardForTheEditors',
						target: 'publication',
						build: buildForTheEditorsForm,
					},
					{
						id: 'wizardComments',
						target: 'submission',
						build: buildCommentsForm,
					},
				],
				reviewerSuggestions: [
					{
						id: 'reviewerSuggestions',
						component: 'WizardReviewerSuggestions',
						property: 'reviewerSuggestions',
					},
				],
				review: [{id: 'review', component: 'WizardReview'}],
			}[step] ?? []
		).filter(Boolean);
	}

	/**
	 * What the author reads again before submitting. `properties` are those whose
	 * problems the panel shows. With a `property` they are shown above the component,
	 * else the component does it.
	 *
	 * @param {Object} args - `step` with its name and label, the `publication` and the `wizard`
	 * @return {Array} `{id, title, component, props, property, properties}`
	 */
	function getReviewPanels({step: {step, label}, publication, wizard}) {
		const {languages, locale} = publication;
		const getValuePanels = (getNames) =>
			languages
				.map((language) => ({
					language,
					properties: getNames(language === locale).filter(Boolean),
				}))
				.filter(({properties}) => properties.length)
				.map(({language, properties}) => ({
					id: `${step}-${language}`,
					title:
						languages.length > 1
							? t('common.withParenthesis', {
									item: label,
									inParenthesis: getLanguageName(language),
								})
							: label,
					component: 'WizardReviewValues',
					props: {names: properties, language},
					properties,
				}));
		const asked = (name) => isAsked(publication, name) && name;

		switch (step) {
			case 'files':
				return [
					{
						id: step,
						title: t('submission.files'),
						component: 'WizardReviewFiles',
						properties: ['files'],
					},
				];
			case 'details':
				return getValuePanels((isMain) => [
					'title',
					asked('keywords'),
					'abstract',
					asked('plainLanguageSummary'),
					isMain && asked('dataCitations'),
					asked('dataAvailability'),
					isMain && asked('citations'),
					isMain && asked('funders'),
					asked('fundingStatement'),
				]);
			case 'contributors':
				return [
					{
						id: step,
						title: label,
						component: 'WizardReviewContributors',
						properties: ['contributors'],
					},
				];
			case 'editors':
				return getValuePanels((isMain) => [
					...MetadataForTheEditors.map(asked),
					isMain && wizard.categories?.length && 'categoryIds',
					isMain && 'commentsForTheEditors',
				]);
			case 'reviewerSuggestions':
				return [
					{
						id: step,
						title: label,
						component: 'WizardReviewSuggestions',
						properties: ['reviewerSuggestions'],
					},
				];
			default:
				return [];
		}
	}

	/**
	 * What the author chose at the start, as HTML: section and language, if there was a choice
	 *
	 * @param {Object} args - the `submission`, its `publication` and the `wizard`, all from the API
	 */
	function getStartText({submission, publication, wizard}) {
		const section =
			hasSectionChoice(wizard, publication.sectionId) &&
			escapeHtml(localize(submission.section?.title));
		const language =
			wizard.locales.length > 1 &&
			escapeHtml(getLanguageName(submission.locale));

		if (section) {
			return language
				? t('submission.wizard.submittingToSectionInLanguage', {
						section,
						language,
					})
				: t('submission.wizard.submittingToSection', {section});
		}
		return language
			? t('submission.wizard.submittingInLanguage', {language})
			: '';
	}

	/** What the author is asked before it is submitted, as HTML */
	function getConfirmation({publication}) {
		return t('submission.wizard.confirmSubmit', {
			title: localize(publication.title, publication.locale),
			context: escapeHtml(session.context.name),
		});
	}

	/**
	 * What is said when it was submitted
	 *
	 * @param {Object} args - the `publication`, whether a confirmation was sent (`isConfirmed`) and where the submission is (`submissionUrl`)
	 * @return {Object} `{text, hasLinks}`: HTML, and whether what can be done next is listed below it
	 */
	function getOutcome({isConfirmed}) {
		return {
			text: isConfirmed
				? t('submission.submit.whatNext.description')
				: t('submission.submit.whatNext.descriptionWithoutEmail'),
			hasLinks: true,
		};
	}

	return {
		getStepSections,
		getReviewPanels,
		getStartText,
		getConfirmation,
		getOutcome,
	};
}
