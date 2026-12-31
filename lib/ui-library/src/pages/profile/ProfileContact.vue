<template>
	<div class="mb-8 border-b border-light pb-8">
		<h2 class="text-xl-bold text-heading">{{ t('user.email') }}</h2>
		<p class="my-2">{{ store.profile.email }}</p>
		<Notification v-if="store.profile.pendingEmail" class="my-4">
			<p>
				{{
					t('account.pendingEmail', {
						email: store.profile.pendingEmail,
						present: store.profile.email,
					})
				}}
			</p>
			<PkpButton v-if="isOwner" class="mt-2" @click="keepEmail">
				{{ t('account.keepEmail') }}
			</PkpButton>
		</Notification>
		<PkpButton v-if="isOwner" @click="changeEmail">
			{{ t('account.changeEmail') }}
		</PkpButton>
	</div>
	<ProfileForm id="contact" :build="store.forms.buildContact" />
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Notification from '@/components/Notification/Notification.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSessionStore} from '@/stores/sessionStore';
import ProfileForm from './ProfileForm.vue';
import {useProfilePageStore} from './profilePageStore.js';

const {t} = useLocalize();
const {openForm} = useFormModal();
const {confirmRequest} = useConfirmedRequest();
const {notify} = useNotify();
const session = useSessionStore();
const store = useProfilePageStore();
const isOwner = computed(() => !session.user.impersonator);

function changeEmail() {
	openForm({
		id: 'profile_email',
		title: t('account.changeEmail'),
		message: t('account.changeEmail.sent'),
		build: store.forms.buildEmail,
		onSaved: store.load,
	});
}

function keepEmail() {
	confirmRequest({
		title: t('account.keepEmail'),
		message: t('account.keepEmail.confirm'),
		path: 'me/email',
		confirmLabel: t('account.keepEmail'),
		onDone: () => {
			notify(t('common.changesSaved'), 'success');
			return store.load();
		},
	});
}
</script>
