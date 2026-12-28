<template>
	<SideModalBody>
		<template #title>{{ title || shown.operation }}</template>
		<template v-if="shown.sourceName" #description>
			{{ shown.sourceName }}
		</template>
		<SideModalLayoutBasic>
			<div class="space-y-6 text-base-normal">
				<div aria-live="polite">
					<p class="text-lg-bold">{{ getStatusLabel(shown.status) }}</p>
					<p v-if="!isFinished(shown)" class="mt-1">
						{{ t('manager.importExport.status.description') }}
					</p>
					<p v-if="shown.isOverdue" class="mt-1">
						{{ t('manager.importExport.status.overdue') }}
					</p>
				</div>
				<ProgressBar
					v-if="shown.progress?.total"
					:value="shown.progress.done"
					:max="shown.progress.total"
					:aria-label="t('manager.importExport.status.running')"
				/>
				<PkpButton
					v-if="shown.result"
					element="a"
					:href="shown.result.url"
					is-primary
				>
					{{ t('common.download') }} {{ shown.result.name }}
				</PkpButton>
				<section v-for="group in messages" :key="group.level">
					<h3 class="mb-2 text-lg-bold">
						{{ group.title }} ({{ group.count }})
					</h3>
					<ul class="space-y-2">
						<li v-for="({text, place}, i) in group.messages" :key="i">
							<strong v-if="place" class="block">{{ place }}</strong>
							{{ text }}
						</li>
					</ul>
				</section>
				<section v-for="{kind, count, titles} in groupItems(shown)" :key="kind">
					<h3 class="mb-2 text-lg-bold">{{ kind }} ({{ count }})</h3>
					<ul class="ms-6 list-disc space-y-1">
						<li v-for="(itemTitle, i) in titles" :key="i">{{ itemTitle }}</li>
						<li v-if="titles.length < count" aria-hidden="true">…</li>
					</ul>
				</section>
			</div>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import ProgressBar from '@/components/ProgressBar/ProgressBar.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {getStatusLabel, groupItems, isFinished} from './toolRunStatuses.js';
import {usePolling} from './usePolling.js';

/** How far an import or export is, and what came of it */
const props = defineProps({
	/** From the API, as it was when the panel was opened */
	run: {type: Object, required: true},
	title: {type: String, default: ''},
});

const {t} = useLocalize();
const {data, fetch} = useFetch(useUrl(`toolRuns/${props.run.id}`).apiUrl);
const shown = computed(() => data.value?.data ?? props.run);
usePolling(() => !isFinished(shown.value), fetch);

const messages = computed(() =>
	[
		{
			level: 'error',
			title: t('manager.importExport.errors'),
			count: shown.value.errorCount,
		},
		{
			level: 'warning',
			title: t('manager.importExport.warnings'),
			count: shown.value.warningCount,
		},
	]
		.filter(({count}) => count)
		.map((group) => ({
			...group,
			messages: shown.value.messages.filter(({level}) => level === group.level),
		})),
);
</script>
