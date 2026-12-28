<template>
	<div class="mb-6">
		<h3 class="text-lg-bold">{{ t('discussion.form.templatesLabel') }}</h3>
		<Search
			class="mt-2"
			:search-label="t('common.findTemplate')"
			:search-phrase="searchPhrase"
			@search-phrase-changed="search"
		/>
		<ul
			v-if="templates.length"
			class="mt-2 max-h-80 overflow-y-auto"
			:aria-label="t('search.searchResults')"
		>
			<li v-for="template in templates" :key="template.id">
				<button
					type="button"
					class="mt-2 w-full border border-light p-4 text-start hover:border-hover disabled:cursor-not-allowed disabled:bg-disabled"
					:disabled="isDisabled(template)"
					@click="onChoose(template)"
				>
					<span
						class="block text-lg-medium"
						:class="isDisabled(template) ? 'text-disabled' : 'text-primary'"
					>
						<span class="uppercase">
							{{
								isTask(template)
									? t('submission.query.task')
									: t('discussion.name')
							}}
						</span>
						- {{ template.title }}
					</span>
					<span class="mt-1 block text-base-normal text-secondary">
						{{
							isTask(template)
								? t('discussion.template.taskDescription')
								: t('discussion.template.discussionDescription')
						}}
					</span>
				</button>
			</li>
		</ul>
		<p v-else class="mt-1 text-base-normal text-secondary" role="status">
			{{ isLoading ? t('common.loading') : t('common.noItemsFound') }}
		</p>
	</div>
</template>

<script setup>
import {computed, ref} from 'vue';
import Search from '@/components/Search/Search.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {isTask} from './discussions.js';

/** The prepared tasks and discussions with which one can begin */
const props = defineProps({
	submissionId: {type: Number, required: true},
	stage: {type: String, required: true},
	/** A task does not become a discussion again. */
	onlyTasks: {type: Boolean, default: false},
	onChoose: {type: Function, required: true},
});

const {t} = useLocalize();

const searchPhrase = ref('');
const {data, isLoading, fetch} = useFetch(
	useUrl(`submissions/${props.submissionId}/taskTemplates`).apiUrl,
	{
		query: computed(() => ({
			stage: props.stage,
			...(searchPhrase.value && {search: searchPhrase.value}),
		})),
	},
);
const templates = computed(() => data.value?.data ?? []);

function search(phrase) {
	searchPhrase.value = phrase;
	fetch();
}
fetch();

const isDisabled = (template) => props.onlyTasks && !isTask(template);
</script>
