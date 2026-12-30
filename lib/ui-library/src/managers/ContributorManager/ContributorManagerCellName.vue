<template>
	<TableCell :is-row-header="true">
		<div class="flex flex-wrap items-center gap-2">
			<span class="text-lg-semibold">{{ item.name }}</span>
			<Badge v-for="role in item.roles" :key="role.id" size-variant="compact">
				{{ localize(role.name) }}
			</Badge>
		</div>
		<div v-if="affiliations" class="text-sm-normal">{{ affiliations }}</div>
		<div
			v-if="features.orcid && item.orcid"
			class="flex items-center gap-1 text-sm-normal"
		>
			<Icon
				:icon="item.isOrcidVerified ? 'Orcid' : 'OrcidUnauthenticated'"
				class="h-4 w-4"
				:inline="true"
			/>
			<a :href="item.orcid" target="_blank" rel="noopener">{{ item.orcid }}</a>
			<span v-if="!item.isOrcidVerified" class="sr-only">
				{{ t('orcid.unauthenticated') }}
			</span>
		</div>
		<div
			v-else-if="features.orcid && item.orcidVerificationRequested"
			class="text-sm-normal text-secondary"
		>
			{{ t('orcid.field.verification.requested') }}
		</div>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import Icon from '@/components/Icon/Icon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';

const props = defineProps({item: {type: Object, required: true}});

const {t, localize} = useLocalize();
const features = computed(() => useSessionStore().context.features);
const affiliations = computed(() =>
	props.item.affiliations
		.map(({displayName}) => displayName)
		.filter(Boolean)
		.join(t('common.semicolonListSeparator')),
);
</script>
