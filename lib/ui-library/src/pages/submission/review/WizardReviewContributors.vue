<template>
	<WizardReviewList
		v-slot="{item: contributor}"
		:items="store.contributors"
		property="contributors"
		:empty-text="t('submission.wizard.noContributors')"
	>
		<span dir="auto" class="min-w-0 truncate">
			{{ getNameWithAffiliation(contributor) }}
		</span>
		<span class="flex flex-none gap-2">
			<Badge
				v-if="publication.primaryContactId === contributor.id"
				:is-primary="true"
			>
				{{ t('author.users.contributor.principalContact') }}
			</Badge>
			<Badge v-for="role in contributor.roles" :key="role.id">
				{{ localize(role.name) }}
			</Badge>
		</span>
	</WizardReviewList>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import {useLocalize} from '@/composables/useLocalize';
import WizardReviewList from './WizardReviewList.vue';
import {useWizardReviewStore} from './wizardReviewStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const store = useWizardReviewStore(props);

function getNameWithAffiliation({name, affiliations}) {
	return [name, ...affiliations.map(({displayName}) => displayName)]
		.filter(Boolean)
		.join(t('common.commaListSeparator'));
}
</script>
