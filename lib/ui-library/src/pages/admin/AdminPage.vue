<template>
	<h1 class="app__pageHeading">{{ t('navigation.admin') }}</h1>
	<SystemNotices />
	<div class="flex flex-col gap-4">
		<div
			v-for="panel in adminPageStore.panels"
			:key="panel.id"
			class="border border-light bg-secondary p-4"
		>
			<ActionPanel>
				<h2>{{ panel.title }}</h2>
				<p>{{ panel.description }}</p>
				<template #actions>
					<template v-for="action in panel.actions" :key="action.label">
						<PkpButton v-if="action.callback" @click="action.callback">
							{{ action.label }}
						</PkpButton>
						<RouterLink
							v-else
							v-slot="{href, navigate}"
							:to="{name: action.route}"
							custom
						>
							<PkpButton element="a" :href="href" @click="navigate">
								{{ action.label }}
							</PkpButton>
						</RouterLink>
					</template>
				</template>
			</ActionPanel>
		</div>
	</div>
</template>

<script setup>
import {RouterLink} from 'vue-router';
import ActionPanel from '@/components/ActionPanel/ActionPanel.vue';
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import SystemNotices from './SystemNotices.vue';
import {useAdminPageStore} from './adminPageStore.js';

const {t} = useLocalize();
const adminPageStore = useAdminPageStore();
</script>
