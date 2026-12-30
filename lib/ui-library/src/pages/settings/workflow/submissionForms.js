import {t} from '@/utils/i18n';
import {useUrl} from '@/composables/useUrl';
import {TEXT_EDITOR} from '@/components/Form/editors';

const IN_USE = ['enabled', 'requested', 'required'];

export function addDisableSubmissionsFields({addFieldOptions}) {
	const {pageUrl} = useUrl('management/settings/context#sections');

	addFieldOptions('disableSubmissions', 'checkbox', {
		label: t('manager.setup.disableSubmissions'),
		description: t('manager.setup.disableSubmissions.description', {
			url: pageUrl.value,
		}),
		options: [{value: true, label: t('manager.setup.disableSubmissions')}],
	});
}

export function addSubmissionGuidanceFields({addFieldRichTextArea}) {
	const {pageUrl} = useUrl('about/submissions');
	const add = (name, label, description) =>
		addFieldRichTextArea(name, {...TEXT_EDITOR, label, description});

	add(
		'authorGuidelines',
		t('manager.setup.authorGuidelines'),
		t('manager.setup.authorGuidelines.description', {url: pageUrl.value}),
	);
	add(
		'beginSubmissionHelp',
		t('submission.wizard.beforeStart'),
		t('manager.setup.workflow.beginSubmissionHelp.description'),
	);
	add(
		'submissionChecklist',
		t('manager.setup.submissionPreparationChecklist'),
		t('manager.setup.submissionPreparationChecklistDescription'),
	);
	add(
		'uploadFilesHelp',
		t('submission.upload.uploadFiles'),
		t('manager.setup.workflow.uploadFilesHelp.description'),
	);
	add(
		'contributorsHelp',
		t('publication.contributors'),
		t('manager.setup.workflow.contributorsHelp.description'),
	);
	add(
		'detailsHelp',
		t('common.details'),
		t('manager.setup.workflow.detailsHelp.description'),
	);
	add(
		'forTheEditorsHelp',
		t('submission.forTheEditors'),
		t('manager.setup.workflow.forTheEditorsHelp.description'),
	);
	add(
		'reviewHelp',
		t('submission.reviewAndSubmit'),
		t('manager.setup.workflow.reviewHelp.description'),
	);
	add(
		'copyrightNotice',
		t('manager.setup.copyrightNotice'),
		t('manager.setup.copyrightNotice.description', {url: pageUrl.value}),
	);
}

/** For an application with a review: authors can suggest who does it. */
export function addReviewerSuggestionsHelp({addFieldRichTextArea}) {
	addFieldRichTextArea('reviewerSuggestionsHelp', {
		...TEXT_EDITOR,
		label: t('submission.forReviewerSuggestion'),
		description: t(
			'manager.setup.workflow.reviewerSuggestionsHelp.description',
		),
	});
}

export function addMetadataFields({addField, addFieldOptions}) {
	/** Whether the context uses one kind of metadata, and whether it asks authors for it. */
	const addMetadata = (
		name,
		{label, description, enable, noRequest, request, require},
	) =>
		addField(name, {
			component: 'field-metadata-setting',
			label,
			description,
			options: [{value: 'enabled', label: enable}],
			submissionOptions: [
				{value: 'enabled', label: noRequest},
				{value: 'requested', label: request},
				{value: 'required', label: require},
			],
			value: 'off',
		});

	addMetadata('plainLanguageSummary', {
		label: t('manager.setup.metadata.plainLanguageSummary'),
		description: t('manager.setup.metadata.plainLanguageSummary.description'),
		enable: t('manager.setup.metadata.plainLanguageSummary.enable'),
		noRequest: t('manager.setup.metadata.plainLanguageSummary.noRequest'),
		request: t('manager.setup.metadata.plainLanguageSummary.request'),
		require: t('manager.setup.metadata.plainLanguageSummary.require'),
	});
	addMetadata('keywords', {
		label: t('common.keywords'),
		description: t('manager.setup.metadata.keywords.description'),
		enable: t('manager.setup.metadata.keywords.enable'),
		noRequest: t('manager.setup.metadata.keywords.noRequest'),
		request: t('manager.setup.metadata.keywords.request'),
		require: t('manager.setup.metadata.keywords.require'),
	});
	addMetadata('subjects', {
		label: t('common.subjects'),
		description: t('manager.setup.metadata.subjects.description'),
		enable: t('manager.setup.metadata.subjects.enable'),
		noRequest: t('manager.setup.metadata.subjects.noRequest'),
		request: t('manager.setup.metadata.subjects.request'),
		require: t('manager.setup.metadata.subjects.require'),
	});
	addMetadata('disciplines', {
		label: t('search.discipline'),
		description: t('manager.setup.metadata.disciplines.description'),
		enable: t('manager.setup.metadata.disciplines.enable'),
		noRequest: t('manager.setup.metadata.disciplines.noRequest'),
		request: t('manager.setup.metadata.disciplines.request'),
		require: t('manager.setup.metadata.disciplines.require'),
	});
	addMetadata('agencies', {
		label: t('submission.supportingAgencies'),
		description: t('manager.setup.metadata.agencies.description'),
		enable: t('manager.setup.metadata.agencies.enable'),
		noRequest: t('manager.setup.metadata.agencies.noRequest'),
		request: t('manager.setup.metadata.agencies.request'),
		require: t('manager.setup.metadata.agencies.require'),
	});
	addMetadata('coverage', {
		label: t('manager.setup.metadata.coverage'),
		description: t('manager.setup.metadata.coverage.description'),
		enable: t('manager.setup.metadata.coverage.enable'),
		noRequest: t('manager.setup.metadata.coverage.noRequest'),
		request: t('manager.setup.metadata.coverage.request'),
		require: t('manager.setup.metadata.coverage.require'),
	});
	addMetadata('rights', {
		label: t('submission.rights'),
		description: t('manager.setup.metadata.rights.description'),
		enable: t('manager.setup.metadata.rights.enable'),
		noRequest: t('manager.setup.metadata.rights.noRequest'),
		request: t('manager.setup.metadata.rights.request'),
		require: t('manager.setup.metadata.rights.require'),
	});
	addMetadata('source', {
		label: t('submission.source'),
		description: t('manager.setup.metadata.source.description'),
		enable: t('manager.setup.metadata.source.enable'),
		noRequest: t('manager.setup.metadata.source.noRequest'),
		request: t('manager.setup.metadata.source.request'),
		require: t('manager.setup.metadata.source.require'),
	});
	addMetadata('type', {
		label: t('common.type'),
		description: t('manager.setup.metadata.type.description'),
		enable: t('manager.setup.metadata.type.enable'),
		noRequest: t('manager.setup.metadata.type.noRequest'),
		request: t('manager.setup.metadata.type.request'),
		require: t('manager.setup.metadata.type.require'),
	});
	addFieldOptions('requireAuthorCompetingInterests', 'checkbox', {
		label: t('manager.setup.competingInterests'),
		options: [
			{
				value: true,
				label: t('manager.setup.competingInterests.requireAuthors'),
			},
		],
	});
	addMetadata('citations', {
		label: t('submission.citations'),
		description: t('manager.setup.metadata.citations.description'),
		enable: t('manager.setup.metadata.citations.enable'),
		noRequest: t('manager.setup.metadata.citations.noRequest'),
		request: t('manager.setup.metadata.citations.request'),
		require: t('manager.setup.metadata.citations.require'),
	});
	addFieldOptions('citationsMetadataLookup', 'checkbox', {
		label: t('submission.citations.structured.citationsMetadataLookup'),
		options: [
			{
				value: true,
				label: t('manager.setup.metadata.citationsMetadataLookup.enable'),
			},
		],
		showWhen: ['citations', IN_USE],
	});
	addMetadata('fundingStatement', {
		label: t('submission.fundingStatement'),
		description: t('manager.setup.metadata.fundingStatement.description'),
		enable: t('manager.setup.metadata.fundingStatement.enable'),
		noRequest: t('manager.setup.metadata.fundingStatement.noRequest'),
		request: t('manager.setup.metadata.fundingStatement.request'),
		require: t('manager.setup.metadata.fundingStatement.require'),
	});
	addMetadata('funders', {
		label: t('manager.setup.metadata.funders'),
		description: t('manager.setup.metadata.funders.description'),
		enable: t('manager.setup.metadata.funders.enable'),
		noRequest: t('manager.setup.metadata.funders.noRequest'),
		request: t('manager.setup.metadata.funders.request'),
		require: t('manager.setup.metadata.funders.require'),
	});
	addFieldOptions('funderGrantValidation', 'checkbox', {
		label: t('manager.setup.metadata.funders.funderGrantValidation'),
		description: t(
			'manager.setup.metadata.funders.funderGrantValidation.description',
		),
		options: [
			{
				value: true,
				label: t('manager.setup.metadata.funders.funderGrantValidation.enable'),
			},
		],
		showWhen: ['funders', IN_USE],
	});
	addMetadata('dataAvailability', {
		label: t('submission.dataAvailability'),
		description: t('manager.setup.metadata.dataAvailability.description'),
		enable: t('manager.setup.metadata.dataAvailability.enable'),
		noRequest: t('manager.setup.metadata.dataAvailability.noRequest'),
		request: t('manager.setup.metadata.dataAvailability.request'),
		require: t('manager.setup.metadata.dataAvailability.require'),
	});
	addMetadata('dataCitations', {
		label: t('manager.setup.metadata.dataCitations'),
		description: t('manager.setup.metadata.dataCitations.description'),
		enable: t('manager.setup.metadata.dataCitations.enable'),
		noRequest: t('manager.setup.metadata.dataCitations.noRequest'),
		request: t('manager.setup.metadata.dataCitations.request'),
		require: t('manager.setup.metadata.dataCitations.require'),
	});
	addFieldOptions('submitWithCategories', 'radio', {
		label: t('category.category'),
		description: t('manager.submitWithCategories.description'),
		options: [
			{value: true, label: t('manager.submitWithCategories.yes')},
			{value: false, label: t('manager.submitWithCategories.no')},
		],
	});
}

/**
 * Whether there is an identifier of the publisher, and for what
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} kinds - What can have one in this application, `{publication: 'Publications'}`
 */
export function addPublisherIdField({addFieldOptions}, kinds) {
	addFieldOptions('enablePublisherId', 'checkbox', {
		label: t('submission.publisherId'),
		description: t('submission.publisherId.description'),
		options: Object.entries(kinds).map(([value, objects]) => ({
			value,
			label: t('submission.publisherId.enable', {objects}),
		})),
	});
}
