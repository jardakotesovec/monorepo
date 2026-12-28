<template>
	<SideModalBody>
		<template #title>{{ email.name }}</template>
		<SideModalLayoutBasic>
			<p class="mb-4">{{ email.description }}</p>
			<p class="mb-4">{{ t('manager.mailables.addTemplates') }}</p>
			<ListPanel :items="manageEmailsStore.templates">
				<template #header>
					<PkpHeader>
						<h3>{{ t('manager.mailables.templates') }}</h3>
						<template #actions>
							<PkpButton @click="manageEmailsStore.templateAdd(email)">
								{{ t('manager.emails.addEmail') }}
							</PkpButton>
						</template>
					</PkpHeader>
				</template>
				<template #item-title="{item}">{{ localize(item.name) }}</template>
				<template #item-subtitle="{item}">
					{{ localize(item.subject) }}
				</template>
				<template #item-actions="{item}">
					<Badge v-if="item.key === email.key">
						{{ t('common.default') }}
					</Badge>
					<PkpButton
						v-for="action in manageEmailsStore.getTemplateActions(item)"
						:key="action.name"
						:is-warnable="action.isWarnable"
						:aria-label="`${action.label}: ${localize(item.name)}`"
						@click="manageEmailsStore[action.name](item, email)"
					>
						{{ action.label }}
					</PkpButton>
				</template>
			</ListPanel>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import PkpButton from '@/components/Button/Button.vue';
import PkpHeader from '@/components/Header/Header.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useManageEmailsStore} from './manageEmailsStore.js';

/** The texts to choose from when somebody sends the email */
defineProps({email: {type: Object, required: true}});

const {t, localize} = useLocalize();
const manageEmailsStore = useManageEmailsStore();
</script>
