import {addPublisherIdField} from '@/pages/settings/workflow/submissionForms.js';
import {escapeHtml} from '@/utils/html';
import {t} from '@/utils/i18n';

/**
 * The settings that only preprint servers have, as additions to the forms of the library: by
 * the id of the form a function that gets the functions of useForm() and the settings.
 */
export const settingsFields = {
	masthead(form) {
		form.addFieldText('abbreviation', {
			groupId: 'identity',
			label: t('manager.setup.serverAbbreviation'),
			isMultilingual: true,
		});
		form.addFieldText('sponsoringOrganization', {
			groupId: 'identity',
			label: t('manager.setup.sponsoringOrganization'),
		});
	},

	/** The form of the administration for a new server, and in the settings wizard */
	context(form, {context}) {
		form.addFieldText(
			'abbreviation',
			{
				label: t('manager.setup.serverAbbreviation'),
				isMultilingual: true,
				value: {...context?.abbreviation},
			},
			{positionAfter: 'acronym'},
		);
	},

	metadata(form) {
		addPublisherIdField(form, {
			publication: t('submission.publications'),
			galley: t('submission.layout.galleys'),
		});
	},
};

/** A tab of its own: who posts, moderators or authors by themselves, and whether authors hear of it */
export function addPostingFields(form, {screeningRules}) {
	form.addFieldOptions('authorsCanPost', 'checkbox', {
		label: t('manager.posting.title'),
		options: [{value: true, label: t('manager.posting.authorsCanPost')}],
	});
	form.addFieldHtml('screeningRules', {
		label: t('manager.setup.authorScreening'),
		description: describeRules(screeningRules),
		isInert: true,
	});
	form.addFieldOptions('postedAcknowledgement', 'checkbox', {
		label: t('manager.posting.acknowledgement'),
		options: [{value: true, label: t('manager.posting.postedAcknowledgement')}],
	});
}

/** What plugins ask of authors who post by themselves */
function describeRules(rules) {
	const items = rules.map(
		({title, description}) =>
			`<li><strong>${escapeHtml(title)}</strong><br>${escapeHtml(description)}</li>`,
	);
	return items.length
		? `<ul>${items.join('')}</ul>`
		: `<p>${t('manager.posting.noScreening')}</p>`;
}
