import {escapeHtml} from '@/utils/html';
import {useLocalize} from '@/composables/useLocalize';

const PREFIX = 'editorsOfGroup';

/**
 * Fields to choose who gets the submissions to a section or category: checkboxes
 * for each role, while the API takes one list.
 */
export function useEditorFields() {
	const {t, localize} = useLocalize();

	/**
	 * @param {Object} form - The functions of useForm()
	 * @param {Object} options
	 * @param {Array} options.assignableEditors - From the API, `assignableEditors`
	 * @param {Array} options.editors - Those who are chosen now
	 * @param {string} options.label
	 * @param {string} options.description
	 */
	function addEditorFields(
		{addGroup, addFieldOptions},
		{assignableEditors, editors, label, description},
	) {
		if (!assignableEditors.length) {
			return;
		}
		addGroup('editors', {label, description});

		const groups = Object.groupBy(
			assignableEditors,
			({userGroupId}) => userGroupId,
		);
		Object.entries(groups).forEach(([userGroupId, people]) => {
			const role = localize(people[0].userGroupName);
			addFieldOptions(`${PREFIX}${userGroupId}`, 'checkbox', {
				groupId: 'editors',
				label: role,
				options: people.map(({userId, name}) => ({
					value: userId,
					label: escapeHtml(
						t('manager.sections.form.assignEditorAs', {name, role}),
					),
				})),
				value: editors
					.filter((editor) => editor.userGroupId === Number(userGroupId))
					.map(({userId}) => userId),
			});
		});
	}

	return {addEditorFields};
}

/** Turns the values of the fields into `editors` of the API, for `toRequest` of a form. */
export function collectEditors(values) {
	const request = {editors: []};

	Object.entries(values).forEach(([name, value]) => {
		if (name.startsWith(PREFIX)) {
			const userGroupId = Number(name.slice(PREFIX.length));
			value.forEach((userId) => request.editors.push({userId, userGroupId}));
		} else {
			request[name] = value;
		}
	});

	return request;
}
