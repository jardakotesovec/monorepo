<template>
	<div v-if="isShown" class="mb-8 border-b border-light pb-8">
		<h2 class="text-xl-bold text-heading">{{ t('orcid.fieldset') }}</h2>
		<p v-if="orcid" class="my-2 flex items-center gap-1">
			<Icon
				:icon="isOrcidVerified ? 'Orcid' : 'OrcidUnauthenticated'"
				class="h-5 w-5"
				:inline="true"
			/>
			<a :href="orcid" target="_blank" rel="noopener">{{ orcid }}</a>
			<span v-if="!isOrcidVerified">{{ t('orcid.unauthenticated') }}</span>
		</p>
		<div v-if="isOwner" class="mt-4 flex flex-wrap items-center gap-4">
			<PkpButton
				v-if="!isOrcidVerified"
				element="a"
				icon="Orcid"
				:href="orcidConnectUrl"
			>
				{{ orcid ? t('orcid.authorise') : t('orcid.connect') }}
			</PkpButton>
			<a v-if="!isOrcidVerified" :href="aboutUrl" target="_blank">
				{{ t('orcid.about.title') }}
			</a>
			<PkpButton v-if="orcid" :is-warnable="true" @click="deleteOrcid">
				{{ t('common.delete') }}
			</PkpButton>
		</div>
	</div>
	<ProfileForm id="identity" :build="store.forms.buildIdentity" />
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import ProfileForm from './ProfileForm.vue';
import {useProfilePageStore} from './profilePageStore.js';

const {t} = useLocalize();
const {confirmRequest} = useConfirmedRequest();
const session = useSessionStore();
const store = useProfilePageStore();
const {pageUrl: aboutUrl} = useUrl('orcid/about');

const orcid = computed(() => store.profile.orcid);
const isOrcidVerified = computed(() => store.profile.isOrcidVerified);
/** An address of this site, which leads to ORCID. Null if the journal does not use it. */
const orcidConnectUrl = computed(() => store.profile.orcidConnectUrl);
const isShown = computed(() => !!orcidConnectUrl.value);
// Whoever works as this person cannot say at ORCID who they are.
const isOwner = computed(() => !session.user.impersonator);

function deleteOrcid() {
	confirmRequest({
		title: t('orcid.field.deleteOrcidModal.title'),
		message: t('orcid.field.deleteOrcidModal.message'),
		path: 'me/profile/orcid',
		confirmLabel: t('common.ok'),
		// The form keeps what was typed.
		onDone: store.load,
	});
}
</script>
