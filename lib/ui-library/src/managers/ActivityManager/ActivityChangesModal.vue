<template>
	<SideModalBody>
		<template #title>{{ t('common.viewChanges') }}</template>
		<template #description>{{ title }}</template>
		<SideModalLayoutBasic>
			<div v-if="!data" class="p-4"><Spinner /></div>
			<PkpTable
				v-for="(change, i) in data?.data ?? []"
				:key="i"
				class="mt-6 first:mt-0"
			>
				<template #label>{{ change.label }}</template>
				<TableHeader>
					<TableColumn>{{ t('submission.event.changes.before') }}</TableColumn>
					<TableColumn>{{ t('submission.event.changes.after') }}</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow>
						<TableCell
							v-for="(text, side) in [change.before, change.after]"
							:key="side"
							class="w-1/2 align-top"
						>
							<div
								v-if="text"
								v-strip-unsafe-html="text"
								dir="auto"
								class="semantic-defaults"
							/>
							<template v-else>{{ t('common.none') }}</template>
						</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

const props = defineProps({
	/** Of the changes in the API */
	path: {type: String, required: true},
	/** What happened */
	title: {type: String, required: true},
});

const {t} = useLocalize();
const {data, fetch} = useFetch(useUrl(props.path).apiUrl);
fetch();
</script>
