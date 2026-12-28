<template>
	<section
		v-if="suggestionStore.suggestions.length"
		class="border border-light"
		:aria-labelledby="headingId"
		data-cy="reviewer-suggestion-manager"
	>
		<h3
			:id="headingId"
			class="bg-default p-5 text-2xl-bold uppercase text-heading"
		>
			{{ t('editor.submission.reviewerSuggestions') }}
		</h3>
		<ul class="flex flex-col" role="list">
			<li
				v-for="suggestion in suggestionStore.suggestions"
				:key="suggestion.id"
				class="flex items-center justify-between border-t border-light p-4 text-base-normal even:bg-tertiary"
			>
				<div class="flex">
					<UserAvatar
						:user-id="suggestion.id"
						:initials="getInitials(suggestion)"
					/>
					<div class="ms-2 flex flex-col justify-center">
						<div class="text-base-bold">{{ suggestion.name }}</div>
						<div class="text-sm-normal text-secondary">
							{{ localize(suggestion.affiliation) }}
							<a
								v-if="suggestion.orcid"
								class="block"
								:href="suggestion.orcid"
								target="_blank"
							>
								{{ suggestion.orcid }}
							</a>
						</div>
						<div
							v-strip-unsafe-html="localize(suggestion.suggestionReason)"
							dir="auto"
							class="text-sm-normal text-secondary"
						></div>
					</div>
				</div>
				<DropdownActions
					v-if="suggestionStore.getItemActions({suggestion}).length"
					:actions="suggestionStore.getItemActions({suggestion})"
					:label="`${suggestion.name} ${t('common.moreActions')}`"
					button-variant="ellipsis"
					@action="(name) => suggestionStore[name]({suggestion})"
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
import {useReviewerSuggestionManagerStore} from './reviewerSuggestionManagerStore';

const props = defineProps({
	submission: {type: Object, required: true},
	stage: {type: String, required: true},
	/** From `submissions/{id}/reviewRounds`, in the review stage */
	reviewRound: {type: Object, default: null},
});

const {t, localize} = useLocalize();
const headingId = useId();
const suggestionStore = useReviewerSuggestionManagerStore(props);

function getInitials({givenName, familyName}) {
	return [givenName, familyName]
		.map((name) => localize(name)?.charAt(0) ?? '')
		.join('');
}
</script>
