<template>
	<PkpTable :aria-label="slots.label ? null : label" :show-spinner="isLoading">
		<template v-if="slots.label" #label><slot name="label" /></template>
		<template v-if="slots['top-controls']" #top-controls>
			<slot name="top-controls" />
		</template>
		<TableHeader>
			<TableColumn>
				<span class="sr-only">{{ t('editor.submission.selectFiles') }}</span>
			</TableColumn>
			<TableColumn>{{ t('common.fileName') }}</TableColumn>
			<TableColumn>{{ t('common.dateUploaded') }}</TableColumn>
			<TableColumn>{{ t('common.type') }}</TableColumn>
			<TableColumn v-if="slots.actions">
				<span class="sr-only">{{ t('common.moreActions') }}</span>
			</TableColumn>
		</TableHeader>
		<TableBody :empty-text="isLoading ? t('common.loading') : ''">
			<template v-for="group in filledGroups" :key="group.key">
				<tr v-if="group.title">
					<TableRowGroup>{{ group.title }}</TableRowGroup>
				</tr>
				<TableRow v-for="file in group.files" :key="file.id">
					<TableCellSelect
						:checked="isFixed(file) || modelValue.includes(file.id)"
						:disabled="isFixed(file)"
						:labelled-by="`${name}-${file.id}`"
						@change="toggle(file)"
					/>
					<TableCell :id="`${name}-${file.id}`" :is-row-header="true">
						<File
							:name="localize(file.name)"
							:mime-type="file.mimeType"
							:url="file.url"
						/>
						<span
							v-if="file.uploader"
							class="block text-sm-normal text-secondary"
						>
							{{ t('common.uploadedBy', {name: file.uploader.name}) }}
						</span>
					</TableCell>
					<TableCell>
						{{ formatShortDate(file.createdAt) }}
					</TableCell>
					<TableCell>
						<Badge v-if="file.genre">{{ localize(file.genre.name) }}</Badge>
					</TableCell>
					<TableCell v-if="slots.actions">
						<slot name="actions" :file="file" />
					</TableCell>
				</TableRow>
			</template>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import {computed, useId, useSlots} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import File from '@/components/File/File.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableCellSelect from '@/components/Table/TableCellSelect.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import TableRowGroup from '@/components/Table/TableRowGroup.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

/** Files with boxes to choose some of them */
const props = defineProps({
	/** What is chosen, for screen readers. Without it use the slot `label`. */
	label: {type: String, default: ''},
	/** `[{key, title, files}]`, the files as the API gives them. A group without a title has no heading. */
	groups: {type: Array, required: true},
	/** The ids of the chosen files */
	modelValue: {type: Array, required: true},
	/** The ids of files that are chosen for good */
	fixedIds: {type: Array, default: () => []},
	isLoading: {type: Boolean, default: false},
});

const emit = defineEmits(['update:modelValue']);

const slots = useSlots();
const name = useId();
const {t, localize} = useLocalize();
const {formatShortDate} = useDate();

const filledGroups = computed(() =>
	props.groups.filter(({files}) => files.length),
);

const isFixed = ({id}) => props.fixedIds.includes(id);

function toggle({id}) {
	const {modelValue} = props;

	emit(
		'update:modelValue',
		modelValue.includes(id)
			? modelValue.filter((other) => other !== id)
			: [...modelValue, id],
	);
}
</script>
