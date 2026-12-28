import {TEXT_EDITOR} from '@/components/Form/editors';
import {toPreparedContent} from '@/utils/preparedContent';
import {useLocalize} from '@/composables/useLocalize';

/** The subject and the text of an email that somebody writes in a form. */
export function useMessageFields() {
	const {t} = useLocalize();

	/**
	 * @param {Object} form - The functions of useForm()
	 * @param {Object} [options] - For both fields, e.g. `groupId`
	 * @param {Array} [options.variables] - What can be inserted, `[{name, description}]`
	 */
	function addMessageFields(
		form,
		{variables = [], bodyLabel = t('email.body'), ...options} = {},
	) {
		form.addFieldText('subject', {
			label: t('email.subject'),
			isRequired: true,
			size: 'large',
			value: '',
			...options,
		});
		form.addFieldPreparedContent('body', {
			label: bodyLabel,
			isRequired: true,
			size: 'large',
			...TEXT_EDITOR,
			isMultilingual: false,
			// The placeholder itself: it is filled in for every recipient.
			preparedContent: toPreparedContent(variables),
			value: '',
			...options,
		});
	}

	return {addMessageFields};
}
