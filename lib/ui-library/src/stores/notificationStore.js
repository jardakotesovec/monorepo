import {defineStore} from 'pinia';
import {ref, watch} from 'vue';
import {useRoute} from 'vue-router';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/** How many notifications the user has not read. The bell is in the header and in every side panel. */
export const useNotificationStore = defineStore('notifications', () => {
	const unread = ref(0);
	const isCenterOpen = ref(false);
	const route = useRoute();

	async function refresh() {
		const {data, fetch} = useFetch(
			useUrl('me/notifications/unreadCount').apiUrl,
			{
				// A number in the corner is not worth a message about an error.
				onError: () => true,
			},
		);
		await fetch();
		if (data.value) {
			unread.value = data.value.data.unread;
		}
	}

	/** Something may have happened since the last page. */
	watch(
		// The first address is still unknown when the application starts.
		() => route.matched.length > 0 && route.path,
		(path) => path && refresh(),
		{immediate: true},
	);

	function setUnread(count) {
		unread.value = count;
	}

	return {unread, isCenterOpen, refresh, setUnread};
});
