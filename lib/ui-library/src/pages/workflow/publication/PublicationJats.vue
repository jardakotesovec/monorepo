<template>
	<section :aria-labelledby="headingId">
		<div
			class="flex flex-wrap items-center justify-between gap-2 border border-light bg-tertiary p-4"
		>
			<h3 :id="headingId" class="text-lg-bold text-heading">
				{{ t('publication.jats') }}
			</h3>
			<div class="flex flex-wrap items-center gap-2">
				<PkpButton v-if="publication.can.manageFullText" @click="upload">
					{{ t('common.upload') }}
				</PkpButton>
				<PkpButton v-if="file?.can.viewHistory" @click="showInformation">
					{{ t('grid.action.moreInformation') }}
				</PkpButton>
				<PkpButton
					v-if="file && publication.can.manageFullText"
					is-warnable
					@click="remove"
				>
					{{ t('common.delete') }}
				</PkpButton>
				<PkpButton v-if="!error" element="a" :href="xmlUrl" download>
					{{ t('common.download') }}
				</PkpButton>
				<label v-if="!error" class="flex items-center gap-2 text-lg-normal">
					<input
						type="checkbox"
						:checked="publication.jatsPublicVisibility"
						:disabled="!publication.can.manage"
						@click.prevent="changeVisibility"
					/>
					{{ t('publication.jats.makePublic') }}
				</label>
			</div>
		</div>
		<div class="border-x border-b border-light p-4">
			<Spinner v-if="isLoading" />
			<p v-else-if="error" class="text-lg-normal" role="alert">{{ error }}</p>
			<template v-else>
				<!-- Long lines scroll here and do not make the page wider. -->
				<div
					class="w-0 min-w-full overflow-x-auto"
					tabindex="0"
					role="region"
					:aria-label="t('publication.jats')"
				>
					<CodeHighlighter :code="xml" language="xml" />
				</div>
				<p class="mt-4 text-sm-normal">
					{{
						!file
							? t('publication.jats.autoCreatedMessage')
							: t('publication.jats.lastModified', {
									modificationDate: formatShortDateTime(file.updatedAt),
									username: file.uploader?.name ?? '',
								})
					}}
				</p>
			</template>
		</div>
	</section>
</template>

<script setup>
import {ref, useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import CodeHighlighter from '@/components/CodeHighlighter/CodeHighlighter.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useDate} from '@/composables/useDate';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useFileManagerActions} from '@/managers/FileManager/useFileManagerActions.js';
import {loadData} from '@/utils/loadData.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const {formatShortDateTime} = useDate();
const {openForm} = useFormModal();
const {confirmRequest} = useConfirmedRequest();
const {fileSeeNotes} = useFileManagerActions();
const {triggerDataChange} = useDataChanged();

const headingId = useId();
const publicationPath = `submissions/${props.publication.submissionId}/publications/${props.publication.id}`;
const path = `${publicationPath}/jats`;
const xmlUrl = useUrl(`${path}/xml`).apiUrl;

/** What was uploaded. Without it the XML is made from the metadata. */
const file = ref(null);
const xml = ref('');
/** Why there is no XML */
const error = ref('');
const isLoading = ref(true);

async function load() {
	file.value = await loadData(path);
	const answer = await fetch(xmlUrl.value);
	const text = await answer.text();
	xml.value = answer.ok ? text : '';
	error.value = answer.ok ? '' : getReason(text);
	isLoading.value = false;
}
load();

function getReason(answer) {
	try {
		return JSON.parse(answer).detail ?? t('common.error');
	} catch {
		return t('common.error');
	}
}

async function changed() {
	await load();
	triggerDataChange();
}

function upload() {
	openForm({
		id: 'jatsFile',
		title: t('publication.jats'),
		message: t('submission.uploadSuccessful'),
		build: ({initEmptyForm, addPage, addGroup, addFieldUpload}) => {
			initEmptyForm('jatsFile', {
				action: useUrl(path).apiUrl.value,
				method: 'PUT',
				toRequest: ({uploadId}) => ({uploadId: uploadId?.uploadId}),
			});
			addPage('default', {submitButton: {label: t('common.save')}});
			addGroup('default');
			// Named as in the API, so that its messages are shown here.
			addFieldUpload('uploadId', {
				label: t('common.file'),
				isRequired: true,
				value: null,
				options: {acceptedFiles: '.xml,text/xml,application/xml'},
			});
		},
		onSaved: changed,
	});
}

function remove() {
	confirmRequest({
		title: t('publication.jats.confirmDeleteFileTitle'),
		message: t('publication.jats.confirmDeleteFileMessage'),
		confirmLabel: t('publication.jats.confirmDeleteFileButton'),
		path,
		onDone: changed,
	});
}

function showInformation() {
	fileSeeNotes({submission: props.submission, file: file.value});
}

/** Readers get the file or lose it, so it is asked first. */
function changeVisibility() {
	const isPublic = !props.publication.jatsPublicVisibility;
	confirmRequest({
		title: isPublic
			? t('publication.jats.enableVisibilityTitle')
			: t('publication.jats.disableVisibilityTitle'),
		message: isPublic
			? t('publication.jats.enableVisibilityMessage')
			: t('publication.jats.disableVisibilityMessage'),
		confirmLabel: t('common.confirm'),
		modalStyle: 'primary',
		path: publicationPath,
		method: 'PATCH',
		body: {jatsPublicVisibility: isPublic},
		onDone: triggerDataChange,
	});
}
</script>
