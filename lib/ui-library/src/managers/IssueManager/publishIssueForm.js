import {escapeHtml} from '@/utils/html';
import {t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData';
import {sendForm} from '@/utils/sendForm';

/** What happens when an issue goes online: who hears of it, and which numbers it gets. */
export async function buildPublishIssueForm(form, issue) {
	const {initEmptyForm, addPage, addGroup, addFieldOptions, addFieldHtml} =
		form;
	const identifiers = (await loadData(`identifiers/issue/${issue.id}`)) ?? [];
	const missing = identifiers.filter(
		({value, suggestion, can}) => !value && suggestion && can.update,
	);

	initEmptyForm('publishIssue', {customSubmit: submit});
	addPage('default', {submitButton: {label: t('grid.action.publish')}});
	addGroup('default');

	if (issue.can.notifyReaders) {
		addFieldOptions('notifyReaders', 'checkbox', {
			label: t('notification.notifications'),
			options: [
				{value: true, label: t('notification.sendNotificationConfirmation')},
			],
			value: true,
		});
	}
	addFieldOptions('makeCurrent', 'checkbox', {
		label: t('editor.issues.currentIssue'),
		options: [{value: true, label: t('editor.issues.publish.makeCurrent')}],
		value: true,
	});
	if (missing.length) {
		addFieldOptions('identifiers', 'checkbox', {
			label: t('editor.issues.identifiers'),
			options: missing.map(({name, title, suggestion}) => ({
				value: name,
				label: escapeHtml(
					t('editor.issues.publish.assignIdentifier', {
						title,
						value: suggestion,
					}),
				),
			})),
			value: missing.map(({name}) => name),
		});
	}
	identifiers
		.filter(({value}) => value)
		.forEach(({name, title, value}) =>
			addFieldHtml(`identifier-${name}`, {
				label: title,
				description: escapeHtml(value),
				isInert: true,
			}),
		);

	/** First the numbers, so that they are there when readers and other services hear of the issue. */
	const assignedNames = new Set();
	async function submit({identifiers: chosen = [], ...values}) {
		for (const name of chosen.filter((name) => !assignedNames.has(name))) {
			const assigned = await sendForm(
				`identifiers/issue/${issue.id}/${name}/assign`,
				'POST',
			);
			if (!assigned.data) {
				return assigned;
			}
			assignedNames.add(name);
		}

		return sendForm(`issues/${issue.id}/publish`, 'POST', values);
	}
}
