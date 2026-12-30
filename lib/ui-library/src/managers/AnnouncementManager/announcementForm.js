import {escapeHtml} from '@/utils/html';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {FULL_EDITOR} from '@/components/Form/editors';

/**
 * The form to add or edit an announcement
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object|undefined} options.announcement - The one to edit; none adds a new one
 * @param {Array} options.types - The types of announcements, from the API
 */
export function buildAnnouncementForm(form, {announcement, types}) {
	const {t, localize} = useLocalize();
	const {apiUrl} = useUrl(
		announcement ? `announcements/${announcement.id}` : 'announcements',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldRichTextArea,
		addFieldUploadImage,
		addFieldDate,
		addFieldOptions,
	} = form;

	initEmptyForm('announcement', {
		action: apiUrl.value,
		method: announcement ? 'PATCH' : 'POST',
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('common.title'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldRichTextArea('descriptionShort', {
		...FULL_EDITOR,
		size: 'default',
		label: t('manager.announcements.form.descriptionShort'),
		description: t('manager.announcements.form.descriptionShortInstructions'),
		value: {},
	});
	addFieldRichTextArea('description', {
		...FULL_EDITOR,
		label: t('manager.announcements.form.description'),
		description: t('manager.announcements.form.descriptionInstructions'),
		value: {},
	});
	addFieldUploadImage('image', {
		label: t('manager.image'),
		acceptedFiles:
			'image/jpeg,image/png,image/gif,image/webp,image/x-icon,image/vnd.microsoft.icon',
	});
	addFieldDate('expiryDate', {
		label: t('manager.announcements.form.dateExpire'),
		description: t('manager.announcements.form.dateExpireInstructions'),
		size: 'small',
		value: null,
	});
	if (types.length) {
		addFieldOptions('typeId', 'radio', {
			label: t('manager.announcementTypes.typeName'),
			options: [
				{value: null, label: t('common.none')},
				...types.map(({id, name}) => ({
					value: id,
					label: escapeHtml(localize(name)),
				})),
			],
			value: null,
		});
	}
	// The site has no readers of its own who could be told, and while announcements
	// are switched off the email would lead to a page that is not there.
	if (useSessionStore().context?.features.announcements) {
		addFieldOptions('notifyReaders', 'checkbox', {
			label: t('common.sendEmail'),
			options: [
				{value: true, label: t('notification.sendNotificationConfirmation')},
			],
			value: false,
		});
	}

	if (announcement) {
		setValues(announcement);
	}
}
