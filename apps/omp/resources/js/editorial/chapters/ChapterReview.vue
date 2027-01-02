<template>
	<p v-if="chapters && !chapters.length" class="text-base-normal p-4">
		{{ t('common.noItemsFound') }}
	</p>
	<ul v-if="chapters?.length" role="list">
		<li
			v-for="{id, fullTitle, authors} in chapters"
			:key="id"
			class="text-base-normal px-4 py-2"
		>
			<div
				v-strip-unsafe-html="localize(fullTitle)"
				dir="auto"
				class="text-base-bold"
			></div>
			<div v-if="authors.length" dir="auto">
				{{ authors.map(({name}) => name).join(t('common.commaListSeparator')) }}
			</div>
		</li>
	</ul>
</template>

<script setup>
import {computed} from 'vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** The chapters at the end of the wizard, only to read */
const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const {data, fetch} = useFetch(
	useUrl(
		`submissions/${props.submission.id}/publications/${props.publication.id}/chapters`,
	).apiUrl,
);
fetch();
useDataChanged(fetch);
const chapters = computed(() => data.value?.data ?? null);
</script>
