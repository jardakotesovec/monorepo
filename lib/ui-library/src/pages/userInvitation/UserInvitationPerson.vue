<template>
	<div>
		<dl class="flex flex-col gap-y-2">
			<UserInvitationPersonItem :label="t('user.email')" :value="user.email" />
			<UserInvitationPersonItem :label="t('user.orcid')" :value="user.orcid">
				<Icon
					v-if="user.isOrcidVerified"
					icon="Orcid"
					class="ms-1 h-4 w-4"
					:inline="true"
				/>
			</UserInvitationPersonItem>
			<UserInvitationPersonItem
				:label="t('user.givenName')"
				:value="localize(user.givenName)"
			/>
			<UserInvitationPersonItem
				:label="t('user.familyName')"
				:value="localize(user.familyName)"
			/>
			<UserInvitationPersonItem
				:label="t('user.affiliation')"
				:value="localize(user.affiliation)"
			/>
		</dl>
		<ShowMore class="mt-2" :label="t('common.viewMoreDetails')">
			<dl class="mt-4 flex flex-col gap-y-2">
				<UserInvitationPersonItem :label="t('user.url')" :value="user.url" />
				<UserInvitationPersonItem
					:label="t('user.phone')"
					:value="user.phone"
				/>
				<UserInvitationPersonItem
					:label="t('user.workingLanguages')"
					:value="languages"
				/>
				<UserInvitationPersonItem
					:label="t('user.interests')"
					:value="user.interests.join(t('common.commaListSeparator'))"
				/>
				<UserInvitationPersonItem
					:label="t('user.bioStatement')"
					:html="localize(user.biography)"
				/>
				<UserInvitationPersonItem
					:label="t('user.mailingAddress')"
					:value="user.mailingAddress"
				/>
				<UserInvitationPersonItem
					:label="t('user.signature')"
					:html="localize(user.signature)"
				/>
			</dl>
		</ShowMore>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import ShowMore from '@/components/ShowMore/ShowMore.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import UserInvitationPersonItem from './UserInvitationPersonItem.vue';

const props = defineProps({user: {type: Object, required: true}});

const {t, localize} = useLocalize();
const {site} = useSessionStore().user;

const languages = computed(() =>
	site.locales
		.filter(({code}) => props.user.locales.includes(code))
		.map(({name}) => name)
		.join(t('common.commaListSeparator')),
);
</script>
