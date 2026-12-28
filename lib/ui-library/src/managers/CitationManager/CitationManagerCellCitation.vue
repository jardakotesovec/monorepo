<template>
	<TableCell :is-row-header="true">
		<div v-if="store.isStructured" class="flex flex-wrap gap-x-3">
			<a
				v-for="{url, label} in links"
				:key="url"
				:href="url"
				class="break-all text-primary hover:underline"
				target="_blank"
				rel="noopener"
			>
				{{ label }}
			</a>
			<span v-if="item.urn">urn: {{ item.urn }}</span>
		</div>
		<template v-if="store.structuredIds.includes(item.id)">
			<PkpButton
				is-link
				class="text-start"
				:aria-expanded="isExpanded"
				@click="store.toggle(item)"
			>
				{{ item.title }}
			</PkpButton>
			<div v-if="isExpanded" class="space-y-2">
				<ul class="flex flex-wrap gap-x-3">
					<li v-for="(author, i) in item.authors" :key="i">
						{{
							[author.familyName, author.givenName].filter(Boolean).join(' ')
						}}
						<a
							v-if="author.orcid"
							:href="author.orcid"
							target="_blank"
							rel="noopener"
						>
							<Icon
								icon="OrcidUnauthenticated"
								class="w-4"
								:inline="true"
								aria-hidden="true"
							/>
							<span class="sr-only">
								{{
									t('common.orcidProfileFor', {
										givenName: author.givenName,
										familyName: author.familyName,
									})
								}}
							</span>
						</a>
					</li>
				</ul>
				<div v-if="item.sourceName" class="text-sm-normal">
					{{ item.sourceName }}
				</div>
				<dl class="flex flex-wrap gap-x-3 text-sm-normal">
					<div v-for="{label, value} in details" :key="label">
						<dt class="inline text-secondary">{{ t('semicolon', {label}) }}</dt>
						<dd class="inline">{{ value }}</dd>
					</div>
				</dl>
				<div class="text-sm-normal">{{ item.rawCitation }}</div>
			</div>
		</template>
		<div v-else>{{ item.rawCitation }}</div>
		<div v-if="store.isStructured" class="mt-2 flex gap-2 empty:hidden">
			<Badge
				v-if="item.processingStatus === 'failed'"
				color-variant="attention"
				size-variant="compact"
			>
				{{ t('submission.citations.structured.lookupFailed') }}
			</Badge>
			<Badge
				v-else-if="item.processingStatus === 'processed' && !item.isStructured"
				size-variant="compact"
			>
				{{ t('submission.citations.structured.noStructuredInformationFound') }}
			</Badge>
			<a v-if="item.wikidata" :href="item.wikidata" target="_blank">
				<Badge color-variant="primary" size-variant="compact">
					{{ t('submission.citations.structured.label.wikidata') }}
				</Badge>
			</a>
			<a v-if="item.openAlex" :href="item.openAlex" target="_blank">
				<Badge color-variant="primary" size-variant="compact">
					{{ t('submission.citations.structured.label.openAlex') }}
				</Badge>
			</a>
		</div>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {getCitationLinks} from './citations.js';
import {useCitationManagerStore} from './citationManagerStore.js';

const props = defineProps({item: {type: Object, required: true}});

const {t} = useLocalize();
const {formatShortDate} = useDate();
const store = useCitationManagerStore();

const isExpanded = computed(() => store.expandedIds.includes(props.item.id));
const links = computed(() => getCitationLinks(props.item));
const details = computed(() =>
	[
		{
			label: t('submission.citations.structured.label.date'),
			value:
				props.item.publicationDate &&
				formatShortDate(props.item.publicationDate),
		},
		{
			label: t('submission.citations.structured.label.volume'),
			value: props.item.volume,
		},
		{
			label: t('submission.citations.structured.label.issueNumber'),
			value: props.item.issue,
		},
		{
			label: t('submission.citations.structured.label.pages'),
			value: [props.item.firstPage, props.item.lastPage]
				.filter(Boolean)
				.join(' - '),
		},
	].filter(({value}) => value),
);
</script>
