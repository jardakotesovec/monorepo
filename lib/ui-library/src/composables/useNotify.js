import {useToastStore} from '@/stores/toastStore';

/**
 * Composable for showing notification messages to the user
 *
 * @returns {Object} The notify function
 */
export function useNotify() {
	/**
	 * Display a notification message
	 *
	 * @param {String} message - The message to display
	 * @param {String} level - The notification level `success`, `warning` or `notice`
	 */
	function notify(message, level = 'notice') {
		useToastStore().add(message, level);
	}

	return {notify};
}
