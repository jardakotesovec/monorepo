<template>
	<SideModalBody>
		<template #title>{{ t('submission.metadata') }}</template>
		<template #description>{{ localize(format.name) }}</template>
		<SideModalLayoutBasic>
			<div v-if="productManagerStore.isReady" class="flex flex-col gap-y-8">
				<ItemTable
					v-for="part in productManagerStore.parts"
					:key="part.name"
					:label="part.label"
					:items="productManagerStore.product[part.name]"
					:columns="part.columns"
					:get-item-actions="productManagerStore.getItemActions(part)"
					@action="(name, entry) => productManagerStore[name]({part, entry})"
				>
					<template #top-controls>
						<PkpButton @click="productManagerStore.entryAdd({part})">
							{{ part.addLabel }}
						</PkpButton>
					</template>
				</ItemTable>
				<BuiltForm
					id="product"
					class="-mx-4"
					:build="productManagerStore.buildForm"
					:context="{submission, publication, format}"
					warn-on-close
					@success="productManagerStore.productSaved"
				/>
			</div>
			<Spinner v-else />
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useProductManagerStore} from './productManagerStore.js';

/** What the book trade has to know about a publication format: lists with forms of their own, and the form for the rest */
const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
	format: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const productManagerStore = useProductManagerStore(props);
</script>
