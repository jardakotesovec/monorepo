import {useLocalize} from '@/composables/useLocalize';
import {
	collectRoleLimit,
	useRoleLimitFields,
} from '@/composables/useRoleLimitFields';
import {useUrl} from '@/composables/useUrl';

/**
 * The form to add a template to a stage, or to edit the given one
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {string} options.stage
 * @param {Object} [options.taskTemplate]
 * @param {Array} options.userGroups - Who can take part in the stage
 * @param {Array} options.preparedContent - The placeholders of the text
 */
export function buildTaskTemplateForm(
	form,
	{stage, taskTemplate, userGroups, preparedContent},
) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		taskTemplate ? `taskTemplates/${taskTemplate.id}` : 'taskTemplates',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addFieldCheckbox,
		addFieldPreparedContent,
	} = form;

	initEmptyForm('taskTemplate', {
		action: apiUrl.value,
		method: taskTemplate ? 'PATCH' : 'POST',
		toRequest,
	});
	addPage('default', {submitButton: {label: t('common.save')}});

	addGroup('details', {
		label: t('common.details'),
		description: t('discussion.form.detailsDescription'),
	});
	addFieldText('title', {
		groupId: 'details',
		label: t('common.name'),
		description: t('discussion.form.detailsNameDescription'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	useRoleLimitFields().addRoleLimitFields(form, {
		groupId: 'details',
		userGroups,
		template: taskTemplate,
		isRequired: true,
	});

	addGroup('taskInformation', {
		label: t('discussion.form.taskInformation'),
		description: t('discussion.form.taskInfoDescription'),
	});
	addFieldCheckbox('isTask', {
		groupId: 'taskInformation',
		label: t('discussion.form.taskInfoLabel'),
		value: taskTemplate?.type === 'task',
	});
	addFieldSelect('dueInterval', {
		groupId: 'taskInformation',
		label: t('common.dueDate'),
		options: getDueIntervals(),
		size: 'large',
		isRequired: true,
		showWhen: 'isTask',
		value: null,
	});

	addGroup('discussion', {
		label: t('discussion.name'),
		description: t('discussion.form.discussionDescription'),
	});
	addFieldPreparedContent('description', {
		groupId: 'discussion',
		label: t('common.description'),
		toolbar: 'bold italic underline bullist | pkpInsert',
		plugins: ['lists'],
		size: 'large',
		preparedContent,
		isMultilingual: true,
		isRequired: true,
		value: {},
	});

	addGroup('autoAddTemplate');
	addFieldCheckbox('isAddedAutomatically', {
		groupId: 'autoAddTemplate',
		label: t('taskTemplates.templateAutoAddInStage'),
	});

	if (taskTemplate) {
		setValues({...taskTemplate, userGroupIds: taskTemplate.userGroupIds ?? []});
	}

	function getDueIntervals() {
		return [
			{value: 'oneWeek', dueDate: t('common.oneWeek')},
			{value: 'twoWeeks', dueDate: `2 ${t('common.weeks')}`},
			{value: 'threeWeeks', dueDate: `3 ${t('common.weeks')}`},
			{value: 'fourWeeks', dueDate: `4 ${t('common.weeks')}`},
			{value: 'oneMonth', dueDate: t('common.oneMonth')},
			{value: 'oneAndAHalfMonths', dueDate: `1.5 ${t('common.months')}`},
			{value: 'twoMonths', dueDate: `2 ${t('common.months')}`},
			{value: 'twoAndAHalfMonths', dueDate: `2.5 ${t('common.months')}`},
			{value: 'threeMonths', dueDate: `3 ${t('common.months')}`},
		].map(({value, dueDate}) => ({
			value,
			label: t('taskTemplates.dueDateFromCreationDate', {dueDate}),
		}));
	}

	function toRequest({isTask, dueInterval, ...values}) {
		return {
			...collectRoleLimit(values),
			stage,
			type: isTask ? 'task' : 'discussion',
			...(isTask && {dueInterval}),
		};
	}
}
