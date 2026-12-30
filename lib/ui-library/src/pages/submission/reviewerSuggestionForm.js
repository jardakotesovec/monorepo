import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';

/** Whom the author would like as a reviewer, and why */
export function buildReviewerSuggestionForm(
	form,
	path,
	{suggestion, publication},
) {
	form.initEmptyForm('reviewerSuggestion', {
		action: useUrl(suggestion ? `${path}/${suggestion.id}` : path).apiUrl.value,
		method: suggestion ? 'PATCH' : 'POST',
		locales: toFormLocales(publication.languages),
	});
	Object.assign(form.form.value, {
		primaryLocale: publication.locale,
		visibleLocales: [publication.locale],
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');

	form.addFieldText('givenName', {
		label: t('user.givenName'),
		isMultilingual: true,
		isRequired: true,
		value: {...suggestion?.givenName},
	});
	form.addFieldText('familyName', {
		label: t('user.familyName'),
		isMultilingual: true,
		value: {...suggestion?.familyName},
	});
	form.addFieldText('email', {
		label: t('user.email'),
		isRequired: true,
		value: suggestion?.email ?? '',
	});
	if (useSessionStore().context.features.orcid) {
		form.addFieldText('orcid', {
			label: t('user.orcid'),
			tooltip: t('orcid.about.orcidExplanation'),
			value: suggestion?.orcid ?? '',
		});
	}
	form.addFieldText('affiliation', {
		label: t('user.affiliation'),
		isMultilingual: true,
		isRequired: true,
		value: {...suggestion?.affiliation},
	});
	form.addFieldRichTextArea('suggestionReason', {
		label: t('reviewerSuggestion.suggestionReason'),
		description: t('reviewerSuggestion.suggestionReason.description'),
		isMultilingual: true,
		isRequired: true,
		value: {...suggestion?.suggestionReason},
	});
}
