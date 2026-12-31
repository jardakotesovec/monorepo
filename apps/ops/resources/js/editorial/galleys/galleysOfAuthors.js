import {useModal} from '@/composables/useModal';
import {t} from '@/utils/i18n';
import GalleyViewModal from './GalleyViewModal.vue';

/**
 * On a server authors have the galleys in their hands, until the preprint is posted or
 * unless they cannot edit it. Then they still find there what they have entered.
 */
export const galleysOfAuthors = {
	getItemActions: (actions, {publication}) =>
		publication.can.manageGalleys
			? actions
			: [
					{label: t('common.view'), icon: 'View', name: 'galleyView'},
					...actions,
				],
};

export function viewGalley({galley}) {
	useModal().openSideModal(GalleyViewModal, {galley});
}
