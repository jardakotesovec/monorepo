import {onUnmounted, watch} from 'vue';

const INTERVAL = 2000;

/**
 * Asks again and again as long as there is something to wait for
 *
 * @param {Function} isWaiting - A getter
 * @param {Function} load - Is called some time after the last answer
 */
export function usePolling(isWaiting, load) {
	let timer = null;

	function plan() {
		clearTimeout(timer);
		timer = isWaiting()
			? setTimeout(async () => {
					await load();
					plan();
				}, INTERVAL)
			: null;
	}

	watch(isWaiting, plan, {immediate: true});
	onUnmounted(() => {
		isWaiting = () => false;
		clearTimeout(timer);
	});
}
