<template>
	<Notification
		v-if="shown?.isUpdateAvailable"
		class="mb-8"
		data-cy="upgrade-notice"
	>
		<span
			v-strip-unsafe-html="
				t('site.upgradeAvailable.admin', {
					currentVersion: shown.version,
					latestVersion: shown.latestVersion.version,
				})
			"
		></span>
	</Notification>
	<Notification
		v-for="warning in shown?.warnings"
		:key="warning"
		type="warning"
		class="mb-8"
	>
		{{ warning }}
	</Notification>
</template>

<script setup>
import {computed} from 'vue';
import Notification from '@/components/Notification/Notification.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** On the pages of the administration: a newer version of the software, background work that does not run. */
const props = defineProps({
	/** What `site/system` answers, if the page has it already */
	system: {type: Object, default: undefined},
});

const {t} = useLocalize();
const {data, fetch} = useFetch(useUrl('system').apiUrl);
const shown = computed(() => props.system ?? data.value?.data);

if (!props.system) {
	fetch();
}
</script>
