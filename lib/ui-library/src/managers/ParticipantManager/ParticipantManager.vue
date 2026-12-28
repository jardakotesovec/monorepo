<template>
	<section
		class="border border-light"
		data-cy="participant-manager"
		:aria-labelledby="titleId"
	>
		<div
			class="flex flex-wrap items-center justify-between gap-2 bg-default p-5"
		>
			<h3 :id="titleId" class="text-2xl-bold uppercase text-heading">
				{{ t('editor.submission.stageParticipants') }}
			</h3>
			<div class="flex gap-x-2">
				<component
					:is="Components[action.component] || action.component"
					v-for="(action, i) in participantManagerStore.topItems"
					v-bind="action.props || {}"
					:key="i"
				/>
			</div>
		</div>
		<ul class="flex flex-col" role="list">
			<li
				v-for="participant in participantManagerStore.participants"
				:key="participant.id"
				class="flex items-center justify-between border-t border-light p-4 text-base-normal even:bg-tertiary"
			>
				<div class="flex min-w-0 flex-1">
					<div>
						<UserAvatar
							:user-id="participant.userId"
							:initials="participant.initials"
						/>
					</div>
					<div class="ms-2 flex min-w-0 flex-1 flex-col justify-center">
						<component
							:is="Components[item.component] || item.component"
							v-for="(item, i) in participantManagerStore.getItemInfoItems({
								participant,
							})"
							v-bind="item.props || {}"
							:key="i"
							:participant="participant"
						/>
					</div>
				</div>
				<DropdownActions
					v-if="participantManagerStore.getItemActions({participant}).length"
					class="ms-2"
					:actions="participantManagerStore.getItemActions({participant})"
					:label="`${participant.name} ${t('common.moreActions')}`"
					button-variant="ellipsis"
					@action="(name) => participantManagerStore[name]({participant})"
				/>
			</li>
		</ul>
	</section>
</template>

<script setup>
import {useId} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import UserAvatar from '@/components/UserAvatar/UserAvatar.vue';
import {useLocalize} from '@/composables/useLocalize';
import ParticipantManagerActionButton from './ParticipantManagerActionButton.vue';
import ParticipantManagerItemInfoName from './ParticipantManagerItemInfoName.vue';
import ParticipantManagerItemInfoRecommendOnly from './ParticipantManagerItemInfoRecommendOnly.vue';
import ParticipantManagerItemInfoRole from './ParticipantManagerItemInfoRole.vue';
import {useParticipantManagerStore} from './participantManagerStore.js';

const props = defineProps({
	/** From the API, at least `id` */
	submission: {type: Object, required: true},
	/** The stage of the workflow in which the list is shown */
	stage: {type: String, required: true},
});

const Components = {
	ParticipantManagerActionButton,
	ParticipantManagerItemInfoName,
	ParticipantManagerItemInfoRole,
	ParticipantManagerItemInfoRecommendOnly,
};

const {t} = useLocalize();
const titleId = useId();
const participantManagerStore = useParticipantManagerStore(props);
</script>
