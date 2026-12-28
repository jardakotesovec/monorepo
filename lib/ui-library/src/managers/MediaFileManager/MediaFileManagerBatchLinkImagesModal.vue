<template>
	<SideModalBody>
		<template #title>
			{{ t('publication.mediaFiles.batchLinkMedia') }}
		</template>
		<template #description>
			{{ t('publication.mediaFiles.batchLinkMedia.description') }}
		</template>
		<SideModalLayoutBasic>
			<PkpTable :aria-label="t('publication.mediaFiles.batchLinkMedia')">
				<TableHeader>
					<TableColumn>
						{{ t('publication.mediaFiles.selectedWebVersion') }}
					</TableColumn>
					<TableColumn>
						{{ t('publication.mediaFiles.linkHighResolutionVersion') }}
					</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow v-for="webFile in webFiles" :key="webFile.id">
						<TableCell :is-row-header="true">
							{{ localize(webFile.name) }}
						</TableCell>
						<TableCell>
							<SelectInput
								v-model="links[webFile.id]"
								:options="getOptions(webFile)"
								:aria-label="
									t('publication.mediaFiles.selectHighResolutionFor', {
										fileName: localize(webFile.name),
									})
								"
								size="large"
								variant="borderless"
							/>
						</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
			<ButtonRow class="mt-4">
				<PkpButton is-warnable :is-disabled="isSaving" @click="closeModal()">
					{{ t('common.cancel') }}
				</PkpButton>
				<PkpButton :is-disabled="isSaving" @click="save">
					{{ t('publication.mediaFiles.linkMedia') }}
				</PkpButton>
			</ButtonRow>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import SelectInput from '@/components/SelectInput/SelectInput.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useFetch} from '@/composables/useFetch';
import {useFormChanged} from '@/composables/useFormChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {
	getCandidates,
	getLinkChanges,
	getLinks,
	isWebVersion,
} from './mediaFileVariants.js';
import {useProgressStore} from '@/stores/progressStore';

const props = defineProps({
	/** Of the files of the submission in the API */
	path: {type: String, required: true},
	files: {type: Array, required: true},
	onSaved: {type: Function, required: true},
});

const {t, localize} = useLocalize();
const closeModal = inject('closeModal');
const {block} = useProgressStore();

const webFiles = props.files.filter(isWebVersion);

/** The id of the high resolution by that of the file for the web */
const links = ref(getLinks(props.files));
/** What the server has */
const savedLinks = getLinks(props.files);
const {setInitialState} = useFormChanged(ref({}), [links], {
	warnOnClose: true,
});

/** Without those that others have */
function getOptions(webFile) {
	const taken = Object.entries(links.value)
		.filter(([id]) => Number(id) !== webFile.id)
		.map(([, linkedId]) => Number(linkedId));

	return [
		...getCandidates(webFile, props.files)
			.filter(({id}) => !taken.includes(id))
			.map(({id, name}) => ({value: id, label: localize(name)})),
		{value: '', label: t('publication.mediaFiles.noHighResolutionFile')},
	];
}

const isSaving = ref(false);
async function save() {
	isSaving.value = true;
	for (const {id, variantFileId} of getLinkChanges(links.value, savedLinks)) {
		const {fetch, isSuccess} = useFetch(
			useUrl(`${props.path}/${id}/variant`).apiUrl,
			{method: 'PUT', body: {variantFileId}},
		);
		await fetch();
		if (!isSuccess.value) {
			// The other choices stay here, and the list shows what was saved so far.
			await props.onSaved();
			isSaving.value = false;
			return;
		}
		savedLinks[id] = variantFileId ?? '';
	}
	isSaving.value = false;
	setInitialState();
	closeModal();
	block(() => props.onSaved());
}
</script>
