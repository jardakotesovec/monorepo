<template>
	<TabbedPage
		v-if="settings"
		name="dois"
		:title="t('doi.manager.displayName')"
		:get-tabs="getTabs"
	>
		<template #notice>
			<Notification v-if="!settings.prefix" type="warning" class="mb-4">
				<span
					v-strip-unsafe-html="
						t('manager.dois.settings.prefixRequired', {doiSettingsUrl})
					"
				></span>
			</Notification>
			<Notification
				v-for="problem in settings.registrationAgency?.problems"
				:key="problem"
				type="warning"
				class="mb-4"
			>
				<strong>{{ settings.registrationAgency.title }}</strong>
				{{ problem }}
				<a :href="doiSettingsUrl">{{ t('navigation.settings') }}</a>
			</Notification>
		</template>
	</TabbedPage>
	<h1 v-else class="app__pageHeading">{{ t('doi.manager.displayName') }}</h1>
</template>

<script setup>
import {computed} from 'vue';
import {app} from '@/app/app.js';
import Notification from '@/components/Notification/Notification.vue';
import TabbedPage from '@/components/TabbedPage/TabbedPage.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import DoiManager from '@/managers/DoiManager/DoiManager.vue';

const {t} = useLocalize();
const {data, fetch} = useFetch(useUrl('dois').apiUrl);
fetch();

const settings = computed(() => data.value?.data);
const doiSettingsUrl = `${useUrl('management/settings/distribution').pageUrl.value}#dois`;

/** One for the submissions with everything in them, and one for each type that belongs to none */
function getTabs() {
	const used = app.doiTypes.filter(({type}) =>
		settings.value.types.includes(type),
	);

	return [
		used.some(({list}) => !list) && {
			id: 'submissions',
			label: t('common.publications'),
			component: DoiManager,
			props: {
				of: 'submissions',
				title: t('doi.manager.submissionDois'),
				settings: settings.value,
			},
		},
		...used
			.filter(({list}) => list)
			.map(({type, labelKey, list}) => ({
				id: list.path,
				label: t(labelKey),
				component: DoiManager,
				props: {
					of: list.path,
					title: t(list.titleKey),
					idsParam: `${type}Ids`,
					settings: settings.value,
				},
			})),
	].filter(Boolean);
}
</script>
