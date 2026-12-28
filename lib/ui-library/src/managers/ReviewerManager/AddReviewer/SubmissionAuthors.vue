<template>
	<section v-if="authors.length" class="mb-6">
		<h3 class="text-lg-bold">{{ t('submission.author.list') }}</h3>
		<div class="mt-2 border border-light">
			<ol class="max-h-72 list-decimal overflow-y-auto py-2 pe-4 ps-10">
				<li
					v-for="{id, name, affiliation} in shownAuthors"
					:key="id"
					class="text-base-normal"
				>
					<strong>{{ name }}</strong>
					<template v-if="affiliation">– {{ affiliation }}</template>
				</li>
			</ol>
			<div v-if="authors.length > FEW" class="px-4 pb-2">
				<PkpButton
					is-link
					:aria-expanded="showsAll ? 'true' : 'false'"
					@click="showsAll = !showsAll"
				>
					{{
						showsAll
							? t('showLess')
							: `${t('showAll')} ${authors.length} ${t('submission.authors')}`
					}}
				</PkpButton>
			</div>
		</div>
	</section>
</template>

<script setup>
import {computed, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

const props = defineProps({
	submissionId: {type: Number, required: true},
	publicationId: {type: Number, required: true},
});

const FEW = 4;

const {t, localize} = useLocalize();
const showsAll = ref(false);

// Who must not know the authors gets no list of them.
const {data, fetch} = useFetch(
	useUrl(
		`submissions/${props.submissionId}/publications/${props.publicationId}/contributors`,
	).apiUrl,
	{onError: ({status}) => status === 403},
);
fetch();

const authors = computed(() =>
	(data.value?.data ?? []).map(({id, name, affiliations}) => ({
		id,
		name,
		affiliation: (affiliations ?? [])
			.map((affiliation) => localize(affiliation.displayName))
			.join(t('common.commaListSeparator')),
	})),
);
const shownAuthors = computed(() =>
	showsAll.value ? authors.value : authors.value.slice(0, FEW),
);
</script>
