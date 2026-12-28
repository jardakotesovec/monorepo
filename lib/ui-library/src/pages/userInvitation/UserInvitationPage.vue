<template>
	<h1 class="mb-1 text-3xl-bold">{{ store.pageTitle }}</h1>
	<p class="mb-8 mt-1 text-lg-normal">{{ store.pageDescription }}</p>
	<Steps
		v-if="store.isReady"
		class="border-x border-t border-light bg-secondary"
		:current="store.currentStep.id"
		:started-steps="store.startedSteps"
		:label="t('invitation.wizard.completeSteps')"
		:progress-label="t('common.showingSteps')"
		:show-steps-label="t('common.showAllSteps')"
		@step:open="store.openStep"
	>
		<Step
			v-for="(step, index) in store.steps"
			:id="step.id"
			:key="step.id"
			:label="step.name"
		>
			<div v-if="store.currentStep.id === step.id">
				<div class="border-b border-light p-4">
					<h2 class="text-xl-bold text-heading">
						{{ step.getTitle({step: `${t('invitation.step')} ${index + 1}`}) }}
					</h2>
					<p
						v-if="store.searchResult && step.id === 'userDetails'"
						class="font-bold"
						:class="
							store.searchResult === 'found' ? 'text-success' : 'text-negative'
						"
						role="status"
					>
						{{
							store.searchResult === 'found'
								? t('userInvitation.search.userFound')
								: t('userInvitation.search.userNotFound')
						}}
					</p>
					<p class="mt-1 text-lg-normal">{{ step.description }}</p>
				</div>
				<div v-if="store.hasErrors" class="p-8 pb-0" role="alert">
					<Notification type="warning">
						{{ store.errorMessage ?? t('invitation.wizard.errors') }}
					</Notification>
				</div>
				<component :is="Components[step.component] || step.component" />
			</div>
		</Step>
		<div class="border-y border-light p-8">
			<ButtonRow>
				<PkpButton :is-warnable="true" @click="store.cancel">
					{{ t('common.cancel') }}
				</PkpButton>
				<PkpButton v-if="!store.isOnFirstStep" @click="store.openPreviousStep">
					{{ t('common.back') }}
				</PkpButton>
				<PkpButton
					:is-primary="true"
					:is-disabled="!store.canContinue || store.isBusy"
					@click="store.openNextStep"
				>
					{{ store.currentStep.nextLabel }}
				</PkpButton>
			</ButtonRow>
		</div>
	</Steps>
	<Spinner v-else-if="!store.isMissing" />
	<p v-else>
		{{
			userId
				? t('api.404.resourceNotFound')
				: t('invitation.unavailable.description')
		}}
	</p>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import Step from '@/components/Steps/Step.vue';
import Steps from '@/components/Steps/Steps.vue';
import {useLeaveGuard} from '@/composables/useLeaveGuard';
import {useLocalize} from '@/composables/useLocalize';
import UserInvitationDetailsStep from './UserInvitationDetailsStep.vue';
import UserInvitationEmailStep from './UserInvitationEmailStep.vue';
import UserInvitationSearchStep from './UserInvitationSearchStep.vue';
import {useUserInvitationPageStore} from './userInvitationPageStore.js';

const props = defineProps({
	/** An invitation to replace */
	invitationId: {type: String, default: null},
	/** A user of the journal whose roles are edited. Without both, somebody is invited. */
	userId: {type: String, default: null},
});

const Components = {
	UserInvitationSearchStep,
	UserInvitationDetailsStep,
	UserInvitationEmailStep,
};

const {t} = useLocalize();
const store = useUserInvitationPageStore(props);

useLeaveGuard(
	() => store.hasChanges(),
	props.userId
		? {}
		: {
				title: t('invitation.cancelInvite.title'),
				message: t('userInvitation.cancel.message'),
				leaveLabel: t('invitation.cancelInvite.actionName'),
				stayLabel: t('userInvitation.cancel.goBack'),
			},
);
</script>
