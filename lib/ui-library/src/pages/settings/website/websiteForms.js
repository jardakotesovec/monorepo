import {escapeHtml} from '@/utils/html';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {localize, t} from '@/utils/i18n';
import {getStages} from '@/utils/stages.js';
import {FULL_EDITOR} from '@/components/Form/editors';
import {addSidebarField} from './addSidebarField.js';
import {sortByIds} from './sortByIds.js';

export async function addAppearanceFields(form, settings) {
	const {addFieldUploadImage, addFieldRichTextArea} = form;

	addFieldUploadImage('pageHeaderLogoImage', {
		label: t('manager.setup.logo'),
		isMultilingual: true,
	});
	addFieldUploadImage('contextThumbnail', {
		label: t('manager.setup.contextThumbnail'),
		tooltip: t('manager.setup.contextThumbnail.description'),
		isMultilingual: true,
	});
	addFieldUploadImage('homepageImage', {
		label: t('manager.setup.homepageImage'),
		tooltip: t('manager.setup.homepageImage.description'),
		isMultilingual: true,
	});
	addFieldRichTextArea('pageFooter', {
		...FULL_EDITOR,
		label: t('manager.setup.pageFooter'),
		tooltip: t('manager.setup.pageFooter.description'),
	});
	await addSidebarField(form, settings);
}

export function addAdvancedFields({
	addFieldUpload,
	addFieldUploadImage,
	addFieldRichTextArea,
}) {
	addFieldUpload('styleSheet', {
		label: t('manager.setup.useStyleSheet'),
		acceptedFiles: '.css',
	});
	addFieldUploadImage('favicon', {
		label: t('manager.setup.favicon'),
		acceptedFiles: 'image/x-icon,image/vnd.microsoft.icon,image/png,image/gif',
		isMultilingual: true,
	});
	addFieldRichTextArea('additionalHomeContent', {
		...FULL_EDITOR,
		label: t('manager.setup.additionalContent'),
		description: t('manager.setup.additionalContent.description'),
	});
}

export async function addEditorialMastheadFields({addFieldOptions}, settings) {
	const {data, fetch} = useFetch(useUrl('userGroups').apiUrl);
	await fetch();
	const roles = sortByIds(
		(data.value?.data ?? []).filter(
			({isOnMasthead, role}) => isOnMasthead && role !== 'reviewer',
		),
		settings.mastheadUserGroupIds,
	);

	addFieldOptions('enableEnrollmentMasthead', 'checkbox', {
		label: t('manager.setup.enableEnrollmentMasthead'),
		description: t('manager.setup.enableEnrollmentMasthead.description'),
		options: [
			{value: true, label: t('manager.setup.enableEnrollmentMasthead.enable')},
		],
	});
	addFieldOptions('mastheadUserGroupIds', 'checkbox', {
		label: t('common.editorialMasthead'),
		description: t('manager.setup.editorialMasthead.order.description'),
		options: roles.map(({id, name}) => ({
			value: id,
			label: escapeHtml(localize(name)),
		})),
		isOrderable: true,
		allowOnlySorting: true,
		showWhen: 'enableEnrollmentMasthead',
	});
	if (getStages().some(({isReview}) => isReview)) {
		addFieldOptions('enableEnrollmentMastheadReviewers', 'checkbox', {
			label: t('user.role.reviewers'),
			description: t(
				'manager.setup.editorialMasthead.order.reviewers.description',
			),
			options: [
				{
					value: true,
					label: t('manager.setup.enableEnrollmentMastheadReviewers.enable'),
				},
			],
			showWhen: 'enableEnrollmentMasthead',
		});
	}

	return {mastheadUserGroupIds: roles.map(({id}) => id)};
}

export function addInformationFields({addGroup, addFieldRichTextArea}) {
	const information = {...FULL_EDITOR, groupId: 'information'};

	addGroup('information', {
		label: t('manager.setup.information.descriptionTitle'),
		description: t('manager.setup.information.description'),
	});
	addFieldRichTextArea('readerInformation', {
		...information,
		label: t('manager.setup.information.forReaders'),
	});
	addFieldRichTextArea('authorInformation', {
		...information,
		label: t('manager.setup.information.forAuthors'),
	});
	addFieldRichTextArea('librarianInformation', {
		...information,
		label: t('manager.setup.information.forLibrarians'),
	});
}

export function addAnnouncementFields({
	addFieldOptions,
	addFieldRichTextArea,
	addFieldText,
}) {
	addFieldOptions('enableAnnouncements', 'checkbox', {
		label: t('manager.setup.announcements'),
		description: t('manager.setup.enableAnnouncements.description'),
		options: [
			{value: true, label: t('manager.setup.enableAnnouncements.enable')},
		],
	});
	addFieldRichTextArea('announcementsIntroduction', {
		label: t('manager.setup.announcementsIntroduction'),
		tooltip: t('manager.setup.announcementsIntroduction.description'),
		isMultilingual: true,
		showWhen: 'enableAnnouncements',
	});
	addFieldText('numAnnouncementsHomepage', {
		label: t('manager.setup.numAnnouncementsHomepage'),
		description: t('manager.setup.numAnnouncementsHomepage.description'),
		inputType: 'number',
		size: 'small',
		showWhen: 'enableAnnouncements',
	});
}

export function addListFields({addFieldText}) {
	addFieldText('itemsPerPage', {
		label: t('common.itemsPerPage'),
		description: t('manager.setup.itemsPerPage.description'),
		inputType: 'number',
		size: 'small',
		isRequired: true,
	});
}

export function addPrivacyFields({addFieldRichTextArea}) {
	addFieldRichTextArea('privacyStatement', {
		...FULL_EDITOR,
		label: t('manager.setup.privacyStatement'),
		description: t('manager.setup.privacyStatement.description'),
	});
}

export function addCommentFields({addFieldOptions}) {
	addFieldOptions('enablePublicComments', 'checkbox', {
		label: t('manager.userComment.comments'),
		options: [{value: true, label: t('manager.userComment.enableComments')}],
	});
}
