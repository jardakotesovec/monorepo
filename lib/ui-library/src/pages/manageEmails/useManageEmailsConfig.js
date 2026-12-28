import {useLocalize} from '@/composables/useLocalize';
import {SENT_BY_SYSTEM} from './filterEmails.js';

/** What plugins can change with useExtender(): the filters of emails and the actions of a template. */
export function useManageEmailsConfig() {
	const {t} = useLocalize();

	/** The `param` is a list that an email has. */
	function getFilters() {
		const editor = {value: 'sectionEditor', label: t('user.role.editor')};
		const reviewer = {value: 'reviewer', label: t('user.role.reviewer')};
		const assistant = {value: 'assistant', label: t('user.role.assistant')};
		const author = {value: 'author', label: t('user.role.author')};
		const reader = {value: 'reader', label: t('user.role.reader')};
		const subscriptionManager = {
			value: 'subscriptionManager',
			label: t('user.role.subscriptionManager'),
		};

		return [
			{
				param: 'groups',
				options: [
					{value: 'submission', label: t('submission.submission')},
					{value: 'review', label: t('submission.review')},
					{value: 'copyediting', label: t('submission.copyediting')},
					{value: 'production', label: t('submission.production')},
					{value: 'other', label: t('common.other')},
				],
			},
			{
				param: 'sentBy',
				title: t('manager.emails.sentFrom'),
				options: [
					editor,
					reviewer,
					assistant,
					reader,
					subscriptionManager,
					{value: SENT_BY_SYSTEM, label: t('mailable.system')},
				],
			},
			{
				param: 'sentTo',
				title: t('manager.emails.sentTo'),
				options: [
					editor,
					reviewer,
					assistant,
					author,
					reader,
					subscriptionManager,
				],
			},
		];
	}

	/** An email with one text only has no window with its templates, so its text is reset here. */
	function getEmailActions({allowsAdditionalTemplates, isCustomized}) {
		return [
			{name: 'emailEdit', label: t('common.edit')},
			isCustomized &&
				!allowsAdditionalTemplates && {
					name: 'emailReset',
					label: t('common.reset'),
					isWarnable: true,
				},
		].filter(Boolean);
	}

	function getTemplateActions({isCustomized, alternateTo}) {
		return [
			{name: 'templateEdit', label: t('common.edit')},
			isCustomized &&
				!alternateTo && {
					name: 'templateReset',
					label: t('common.reset'),
					isWarnable: true,
				},
			isCustomized &&
				alternateTo && {
					name: 'templateDelete',
					label: t('common.remove'),
					isWarnable: true,
				},
		].filter(Boolean);
	}

	return {getFilters, getEmailActions, getTemplateActions};
}
