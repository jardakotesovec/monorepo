import {useUrl} from '@/composables/useUrl';
import {getMonthsLabel} from '@/managers/SubscriptionTypeManager/subscriptionTypes.js';
import {addPaymentMethodFields} from '@/pages/settings/distribution/distributionForms.js';
import {
	addPublisherIdField,
	addReviewerSuggestionsHelp,
} from '@/pages/settings/workflow/submissionForms.js';
import {t} from '@/utils/i18n';

const MAX_DELAY_IN_MONTHS = 60;

/**
 * The settings that only journals have, as additions to the forms of the library: by the id
 * of the form a function that gets the functions of useForm() and the settings.
 */
export const settingsFields = {
	masthead(form) {
		form.addFieldText(
			'abbreviation',
			{
				groupId: 'identity',
				label: t('manager.setup.journalAbbreviation'),
				isMultilingual: true,
			},
			{positionAfter: 'acronym'},
		);
		form.addFieldText('publisherInstitution', {
			groupId: 'publishing',
			label: t('manager.setup.publisher'),
		});
		form.addFieldText('publisherUrl', {
			groupId: 'publishing',
			label: t('common.url'),
		});
		form.addFieldText('onlineIssn', {
			groupId: 'publishing',
			label: t('manager.setup.onlineIssn'),
			size: 'small',
		});
		form.addFieldText('printIssn', {
			groupId: 'publishing',
			label: t('manager.setup.printIssn'),
			size: 'small',
		});
	},

	/** The form of the administration for a new journal, and in the settings wizard */
	context(form, {context}) {
		form.addFieldText(
			'abbreviation',
			{
				label: t('manager.setup.journalAbbreviation'),
				isMultilingual: true,
				value: {...context?.abbreviation},
			},
			{positionAfter: 'acronym'},
		);
	},

	instructions: addReviewerSuggestionsHelp,

	metadata(form) {
		addPublisherIdField(form, {
			publication: t('submission.publications'),
			galley: t('submission.layout.galleys'),
			issue: t('issue.issues'),
			issueGalley: t('editor.issues.galleys'),
		});
		form.addFieldOptions('enableArticleNumber', 'checkbox', {
			label: t('submission.articleNumber'),
			description: t('submission.articleNumber.description'),
			options: [
				{value: true, label: t('manager.setup.metadata.articleNumber.enable')},
			],
		});
	},

	userAccess(form) {
		form.addFieldOptions(
			'restrictWorkAccess',
			'checkbox',
			{
				label: t('manager.setup.siteAccess.viewContent'),
				options: [
					{value: true, label: t('manager.setup.restrictArticleAccess')},
				],
			},
			{positionAfter: 'restrictSiteAccess'},
		);
	},

	license(form) {
		form.addFieldOptions(
			'copyrightYearBasis',
			'radio',
			{
				label: t('submission.copyrightYear'),
				description: t('manager.distribution.copyrightYearBasis.description'),
				options: [
					{
						value: 'issue',
						label: t('manager.distribution.copyrightYearBasis.issue'),
					},
					{
						value: 'submission',
						label: t('manager.distribution.copyrightYearBasis.submission'),
					},
				],
			},
			{positionAfter: 'licenseUrl'},
		);
	},

	doisSetup(form) {
		const doiPattern = {groupId: 'doiPattern'};
		form.addFieldText('doiIssueSuffixPattern', {
			...doiPattern,
			label: t('issue.issues'),
		});
		form.addFieldHtml('peerReviewSuffix', {
			...doiPattern,
			label: t('submission.peerReview'),
			description: t('doi.manager.settings.doiSuffixUserDefine.notSupported'),
			isInert: true,
		});
	},

	access(form, {delayedOpenAccessDuration}) {
		form.getField('publishingMode').options.splice(1, 0, {
			value: 'subscription',
			label: t('manager.distribution.publishingMode.subscription'),
		});
		form.addFieldSelect(
			'delayedOpenAccessDuration',
			{
				label: t('about.delayedOpenAccess'),
				options: [
					{value: 0, label: t('common.disabled')},
					...Array.from({length: MAX_DELAY_IN_MONTHS}, (_, index) => ({
						value: index + 1,
						label: getMonthsLabel(index + 1),
					})),
				],
				showWhen: ['publishingMode', 'subscription'],
			},
			{positionAfter: 'publishingMode'},
		);

		return {delayedOpenAccessDuration: delayedOpenAccessDuration ?? 0};
	},

	payments: addPaymentMethodFields,
};

/** The form of a tab that only journals have */
export function addArchivingFields(
	{addFieldOptions, addFieldHtml},
	{isClosedToVisitors},
) {
	const {pageUrl: lockssUrl} = useUrl('gateway/lockss');
	const {pageUrl: clockssUrl} = useUrl('gateway/clockss');

	if (isClosedToVisitors) {
		addFieldHtml('isClosedToVisitors', {
			label: t('common.notice'),
			description: t('manager.setup.archiving.closedToVisitors'),
			isInert: true,
		});
	}
	addFieldOptions('enableLockss', 'checkbox', {
		label: t('manager.setup.lockssTitle'),
		options: [
			{
				value: true,
				label: t('manager.setup.lockssEnable', {lockssUrl: lockssUrl.value}),
			},
		],
	});
	addFieldOptions('enableClockss', 'checkbox', {
		label: t('manager.setup.clockssTitle'),
		options: [
			{
				value: true,
				label: t('manager.setup.clockssEnable', {clockssUrl: clockssUrl.value}),
			},
		],
	});
}
