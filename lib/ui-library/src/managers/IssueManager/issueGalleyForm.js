import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {getLanguageName} from '@/utils/languages';
import {useSessionStore} from '@/stores/sessionStore';

/** The form to add a file with the whole issue, or to edit the given one */
export function buildIssueGalleyForm(form, {issue, path, galley}) {
	const {
		initEmptyForm,
		addPage,
		addGroup,
		addFieldSelect,
		addFieldText,
		addFieldUpload,
	} = form;
	const {context: journal} = useSessionStore();
	const languages = [...new Set([...issue.languages, galley?.locale])].filter(
		Boolean,
	);

	initEmptyForm('issueGalley', {
		action: useUrl(galley ? `${path}/${galley.id}` : path).apiUrl.value,
		method: galley ? 'PATCH' : 'POST',
		toRequest: ({file, ...values}) => ({
			...values,
			...(file?.uploadId && {uploadId: file.uploadId}),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldUpload('file', {
		label: t('editor.issues.galley'),
		isRequired: true,
		value: galley?.file ?? null,
	});
	addFieldText('label', {
		label: t('submission.layout.galleyLabel'),
		description: t('submission.layout.galleyLabelInstructions'),
		isRequired: true,
		value: galley?.label ?? '',
	});
	if (issue.requirements.galleyPublisherId) {
		addFieldText('publisherId', {
			label: t('submission.publisherId'),
			description: t('submission.publisherId.description'),
			value: galley?.publisherId ?? '',
		});
	}
	addFieldSelect('locale', {
		label: t('common.language'),
		options: languages.map((code) => ({
			value: code,
			label: getLanguageName(code),
		})),
		isRequired: true,
		value:
			galley?.locale ??
			(languages.includes(journal.primaryLocale)
				? journal.primaryLocale
				: languages[0]),
	});
	addFieldText('urlPath', {
		label: t('publication.urlPath'),
		description: t('publication.urlPath.description'),
		value: galley?.urlPath ?? '',
	});
}
