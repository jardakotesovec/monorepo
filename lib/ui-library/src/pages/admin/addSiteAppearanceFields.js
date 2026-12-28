import {t} from '@/utils/i18n';
import {FULL_EDITOR} from '@/components/Form/editors';
import {addSidebarField} from '../settings/website/addSidebarField.js';

export async function addSiteAppearanceFields(form, site) {
	const {addFieldUpload, addFieldUploadImage, addFieldRichTextArea} = form;

	addFieldUploadImage('pageHeaderTitleImage', {
		label: t('manager.setup.logo'),
		isMultilingual: true,
	});
	addFieldRichTextArea('pageFooter', {
		...FULL_EDITOR,
		label: t('manager.setup.pageFooter'),
		description: t('manager.setup.pageFooter.description'),
	});
	await addSidebarField(form, site);
	addFieldUpload('styleSheet', {
		label: t('admin.settings.siteStyleSheet'),
		acceptedFiles: '.css',
	});
}
