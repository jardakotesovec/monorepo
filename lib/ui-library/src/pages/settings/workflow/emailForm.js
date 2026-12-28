import {t} from '@/utils/i18n';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {toPreparedContent} from '@/utils/preparedContent';

const ACKNOWLEDGED = [
	'submissionAcknowledgement',
	['allAuthors', 'submittingAuthor'],
];

export async function addEmailFields(
	{
		addGroup,
		addFieldHtml,
		addFieldPreparedContent,
		addFieldOptions,
		addFieldText,
	},
	settings,
) {
	const {pageUrl: manageEmailsUrl} = useUrl('management/settings/manageEmails');
	const {pageUrl: contactPageUrl} = useUrl(
		'management/settings/context#contact',
	);
	const {apiUrl: contactUrl} = useUrl('settings/contact');
	const {data: contact, fetch} = useFetch(contactUrl);
	await fetch();
	const contactEmail = contact.value?.data.contactEmail;

	addGroup('emailTemplates', {
		label: t('manager.manageEmails'),
		description: t('manager.manageEmails.description'),
	});
	addFieldHtml('emailTemplates', {
		groupId: 'emailTemplates',
		label: t('manager.emails.emailTemplates'),
		description: t('manager.manageEmailTemplates.description', {
			url: manageEmailsUrl.value,
		}),
		isInert: true,
	});
	addFieldPreparedContent('emailSignature', {
		groupId: 'emailTemplates',
		label: t('manager.setup.emailSignature'),
		description: t('manager.setup.emailSignature.description'),
		toolbar: 'bold italic superscript subscript | link',
		plugins: ['link'],
		preparedContent: toPreparedContent(settings.signatureVariables),
		value: '',
	});

	addGroup('newSubmission', {
		label: t('manager.newSubmission'),
		description: t('manager.newSubmission.description'),
	});
	addFieldOptions('submissionAcknowledgement', 'radio', {
		groupId: 'newSubmission',
		label: t('mailable.submissionAck.name'),
		description: t('manager.submissionAck.description'),
		options: [
			{value: 'allAuthors', label: t('manager.submissionAck.allAuthors')},
			{
				value: 'submittingAuthor',
				label: t('manager.submissionAck.submittingAuthor'),
			},
			{value: 'off', label: t('manager.submissionAck.off')},
		],
	});
	const primaryContact = {
		groupId: 'newSubmission',
		label: t('manager.setup.notifications.copySubmissionAckPrimaryContact'),
		showWhen: ACKNOWLEDGED,
	};
	if (contactEmail) {
		addFieldOptions('copySubmissionAckPrimaryContact', 'radio', {
			...primaryContact,
			description: t(
				'manager.setup.notifications.copySubmissionAckPrimaryContact.description',
			),
			options: [
				{
					value: true,
					label: t(
						'manager.setup.notifications.copySubmissionAckPrimaryContact.enabled',
						{email: contactEmail},
					),
				},
				{
					value: false,
					label: t(
						'manager.setup.notifications.copySubmissionAckPrimaryContact.disabled',
					),
				},
			],
		});
	} else {
		addFieldHtml('copySubmissionAckPrimaryContact', {
			...primaryContact,
			description: t(
				'manager.setup.notifications.copySubmissionAckPrimaryContact.disabled.description',
				{
					url: contactPageUrl.value,
				},
			),
			isInert: true,
		});
	}
	addFieldText('copySubmissionAckAddress', {
		groupId: 'newSubmission',
		label: t('manager.setup.notifications.copySubmissionAckAddress'),
		description: t(
			'manager.setup.notifications.copySubmissionAckAddress.description',
		),
		size: 'large',
		showWhen: ACKNOWLEDGED,
	});

	addGroup('editorialDecisions', {
		label: t('manager.editorialDecisions'),
		description: t('manager.editorialDecisions.description'),
	});
	addFieldOptions('notifyAllAuthors', 'radio', {
		groupId: 'editorialDecisions',
		label: t('manager.setup.notifyAllAuthors'),
		description: t('manager.setup.notifyAllAuthors.description'),
		options: [
			{value: true, label: t('manager.setup.notifyAllAuthors.allAuthors')},
			{
				value: false,
				label: t('manager.setup.notifyAllAuthors.assignedAuthors'),
			},
		],
	});

	addGroup('editors', {
		label: t('manager.forEditors'),
		description: t('manager.forEditors.description'),
	});
	addFieldOptions('editorialStatsEmail', 'radio', {
		groupId: 'editors',
		label: t('manager.editorialStatistics'),
		description: t('manager.editorialStatistics.description'),
		options: [
			{value: true, label: t('manager.editorialStatistics.on')},
			{value: false, label: t('manager.editorialStatistics.off')},
		],
	});

	addGroup('advanced', {label: t('manager.setup.advanced')});
	if (settings.canSetEnvelopeSender) {
		addFieldText('envelopeSender', {
			groupId: 'advanced',
			label: t('manager.setup.emailBounceAddress'),
			tooltip: t('manager.setup.emailBounceAddress.description'),
		});
	} else {
		addFieldHtml('envelopeSender', {
			groupId: 'advanced',
			label: t('manager.setup.emailBounceAddress'),
			description: t('manager.setup.emailBounceAddress.disabled'),
			isInert: true,
		});
	}
}
