import {PAGE_EDITOR} from '@/components/Form/editors';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

export const CUSTOM_BLOCK_FORM = 'customBlock';

/** The form to add a block for the sidebar, or to edit the given one */
export function buildCustomBlockForm(form, block) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(block ? `customBlocks/${block.key}` : 'customBlocks');
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldRichTextArea,
		addFieldOptions,
	} = form;

	initEmptyForm(CUSTOM_BLOCK_FORM, {
		action: apiUrl.value,
		method: block ? 'PATCH' : 'POST',
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('plugins.generic.customBlockManager.blockName'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldRichTextArea('content', {
		...PAGE_EDITOR,
		label: t('plugins.generic.customBlock.content'),
		value: {},
	});
	addFieldOptions('showTitle', 'checkbox', {
		label: t('plugins.generic.customBlock.showName'),
		options: [
			{
				value: true,
				label: t('plugins.generic.customBlock.showName.description'),
			},
		],
		value: false,
	});

	if (block) {
		setValues(block);
	}
}
