<template>
	<ListPanel :items="items">
		<template #header>
			<PkpHeader>
				<h2>{{ title }}</h2>
				<Spinner v-if="isLoading" />
			</PkpHeader>
		</template>
		<template #itemsEmpty>
			{{ isLoading ? t('common.loading') : t('common.noItemsFound') }}
		</template>
		<template #item-title="{item}">{{ item.title }}</template>
		<template #item-subtitle="{item}">{{ item.description }}</template>
		<template #item-actions="{item}">
			<PkpButton
				:aria-label="`${t('common.download')}: ${item.title}`"
				@click="emit('open', item)"
			>
				{{ t('common.download') }}
			</PkpButton>
		</template>
	</ListPanel>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import PkpHeader from '@/components/Header/Header.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';

/** Tables that can be downloaded, each with a form for its options */
defineProps({
	title: {type: String, required: true},
	/** `[{id, title, description}]` */
	items: {type: Array, required: true},
	isLoading: {type: Boolean, default: false},
});
const emit = defineEmits(['open']);

const {t} = useLocalize();
</script>
