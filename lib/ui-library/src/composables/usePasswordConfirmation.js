import {watch} from 'vue';
import {useModalStore} from '@/stores/modalStore';
import {t} from '@/utils/i18n';
import PasswordConfirmationDialogBody from '@/components/PasswordConfirmation/PasswordConfirmationDialogBody.vue';

let openQuestion = null;

/**
 * For what a browser that somebody left open must not be enough for: the API
 * answers 423 until the password was typed once more. useFetch() asks for it
 * here and sends the request again, so no page has to think of it.
 *
 * Requests that need it at the same time share one question.
 *
 * @returns {Promise<boolean>} whether the user gave the password
 */
export function confirmPassword() {
	openQuestion ??= ask().finally(() => (openQuestion = null));

	return openQuestion;
}

function ask() {
	const modalStore = useModalStore();

	return new Promise((resolve) => {
		modalStore.openDialog({
			title: t('user.confirmAccess'),
			bodyComponent: PasswordConfirmationDialogBody,
			bodyProps: {onConfirmed: () => resolve(true)},
			modalStyle: 'primary',
			showCloseButton: false,
		});

		// Closed in whatever way, or replaced by another dialog. After the password this has no effect.
		watch(
			() => modalStore.dialog?.id,
			() => resolve(false),
			{once: true, flush: 'sync'},
		);
	});
}
