<template>
	<section class="border border-light">
		<h2 class="border-b border-light px-6 py-4 font-bold text-heading">
			{{ heading }}
		</h2>
		<div class="space-y-4 px-6 py-4">
			<div class="text-sm-light text-secondary">
				{{ formatShortDateTime(createdAt) }}
			</div>
			<div
				v-strip-unsafe-html="text"
				dir="auto"
				class="whitespace-pre-line text-lg-normal"
			></div>
			<div class="pt-2">
				<div class="text-base-bold">{{ user.name }}</div>
				<div v-if="user.orcid" class="mb-1 flex items-center">
					<Icon
						class="me-0.5 h-6 w-6"
						:icon="user.isOrcidVerified ? 'Orcid' : 'OrcidUnauthenticated'"
					/>
					<a
						class="text-sm-light text-secondary"
						target="_blank"
						rel="noopener"
						:href="user.orcid"
					>
						{{ user.orcid }}
						<template v-if="!user.isOrcidVerified">
							{{ t('orcid.unauthenticated') }}
						</template>
					</a>
				</div>
				<div v-if="user.affiliation" class="text-base-normal">
					{{ localize(user.affiliation) }}
				</div>
			</div>
		</div>
	</section>
</template>

<script setup>
import Icon from '@/components/Icon/Icon.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** What somebody wrote, with who and when: a comment or a report */
defineProps({
	heading: {type: String, required: true},
	text: {type: String, required: true},
	createdAt: {type: String, required: true},
	/** `{name, orcid, isOrcidVerified, affiliation}` */
	user: {type: Object, required: true},
});

const {formatShortDateTime} = useDate();
const {t, localize} = useLocalize();
</script>
