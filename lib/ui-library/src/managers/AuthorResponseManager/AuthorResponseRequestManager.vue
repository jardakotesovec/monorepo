<template>
	<PkpTable data-cy="author-response-request-manager">
		<template #label>
			<h3>{{ t('submission.reviewRound.authorResponse') }}</h3>
		</template>
		<template #description>
			{{ t('editor.submission.reviewRound.RequestAuthorResponse.description') }}
		</template>
		<template #top-controls>
			<div class="flex gap-x-2">
				<component
					:is="Components[action.component] || action.component"
					v-bind="action.props || {}"
					v-for="(action, i) in requestStore.topItems"
					:key="i"
				></component>
			</div>
		</template>
		<TableHeader>
			<TableColumn v-for="(column, i) in requestStore.columns" :key="i">
				<span :class="column.headerSrOnly ? 'sr-only' : ''">
					{{ column.header }}
				</span>
			</TableColumn>
		</TableHeader>
		<TableBody
			:empty-text="
				requestStore.hasNoAuthors
					? t('editor.submission.reviewRound.authorResponse.noActiveAuthors')
					: ''
			"
		>
			<TableRow v-for="author in requestStore.authorRows" :key="author.id">
				<component
					:is="Components[column.component] || column.component"
					v-for="(column, i) in requestStore.columns"
					:key="i"
					v-bind="column.props"
					:author="author"
					:review-round="reviewRound"
				></component>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import AuthorResponseRequestManagerActionButton from './AuthorResponseRequestManagerActionButton.vue';
import AuthorResponseRequestManagerCellAuthor from './AuthorResponseRequestManagerCellAuthor.vue';
import AuthorResponseRequestManagerCellMoreActions from './AuthorResponseRequestManagerCellMoreActions.vue';
import AuthorResponseRequestManagerCellPrimaryActions from './AuthorResponseRequestManagerCellPrimaryActions.vue';
import AuthorResponseRequestManagerCellStatus from './AuthorResponseRequestManagerCellStatus.vue';
import {useAuthorResponseRequestManagerStore} from './authorResponseRequestManagerStore';

/** Whether the authors have answered the reviews of a round: for the editors */
const props = defineProps({
	submission: {type: Object, required: true},
	stage: {type: String, required: true},
	/** From `submissions/{id}/reviewRounds` */
	reviewRound: {type: Object, required: true},
});

const {t} = useLocalize();
const requestStore = useAuthorResponseRequestManagerStore(props);

const Components = {
	AuthorResponseRequestManagerActionButton,
	AuthorResponseRequestManagerCellAuthor,
	AuthorResponseRequestManagerCellMoreActions,
	AuthorResponseRequestManagerCellPrimaryActions,
	AuthorResponseRequestManagerCellStatus,
};
</script>
