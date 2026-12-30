import {app} from '@/app/app.js';
import {useLocalize} from '@/composables/useLocalize';
import {getStages} from '@/utils/stages';
import {hasEmails, SENT_BY_SYSTEM} from './filterEmails.js';

/** What plugins can change with useExtender(): the filters of emails and the actions of a template. */
export function useManageEmailsConfig() {
	const {t} = useLocalize();

	/**
	 * The `param` is a list that an email has. Left out are choices without an email, and those that this
	 * application does not know: some emails are for reviewers and assistants too, but a server has neither.
	 */
	function getFilters({emails}) {
		const stages = getStages();
		const hasReview = stages.some(({isReview}) => isReview);
		const hasCopyediting = stages.some(({stage}) => stage === 'copyediting');
		const editor = {value: 'sectionEditor', label: t('user.role.editor')};
		const reviewer = hasReview && {
			value: 'reviewer',
			label: t('user.role.reviewer'),
		};
		const assistant = hasCopyediting && {
			value: 'assistant',
			label: t('user.role.assistant'),
		};
		const author = {value: 'author', label: t('user.role.author')};
		const reader = {value: 'reader', label: t('user.role.reader')};
		const furtherRoles = app.roleLevels.map(({role, labelKey}) => ({
			value: role,
			label: t(labelKey),
		}));

		return [
			{
				param: 'groups',
				options: [
					{value: 'submission', label: t('submission.submission')},
					hasReview && {value: 'review', label: t('submission.review')},
					hasCopyediting && {
						value: 'copyediting',
						label: t('submission.copyediting'),
					},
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
					...furtherRoles,
					{value: SENT_BY_SYSTEM, label: t('mailable.system')},
				],
			},
			{
				param: 'sentTo',
				title: t('manager.emails.sentTo'),
				options: [editor, reviewer, assistant, author, reader, ...furtherRoles],
			},
		].map(({options, ...filter}) => ({
			...filter,
			options: options.filter(
				(option) => option && hasEmails(emails, filter.param, option.value),
			),
		}));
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
