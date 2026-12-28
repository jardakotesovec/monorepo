<template>
	<!-- The editor stays behind the preview, with what was not saved yet. -->
	<div v-show="!isPreviewing">
		<BodyTextLocaleSwitcher
			v-if="!canEdit"
			:locales="locales"
			:active-locale="activeLocale"
			@select="activeLocale = $event"
		/>
		<BodyTextView
			v-if="!canEdit"
			:key="`view:${activeLocale}`"
			:submission-id="submission.id"
			:publication-id="publication.id"
			:locale="activeLocale"
		/>
		<BodyTextEditor
			v-else-if="citations"
			:key="activeLocale"
			ref="editorRef"
			:submission-id="submission.id"
			:publication-id="publication.id"
			:citations="citations"
			:locale="activeLocale"
			:import-file="importFile"
			@import-finished="forgetImport"
		>
			<template #content-language>
				<BodyTextLocaleSwitcher
					:locales="locales"
					:active-locale="activeLocale"
					:disabled="isExporting || editorRef?.isSaving"
					@select="requestLocale"
				/>
			</template>
			<template
				v-if="publication.can.manageGalleys"
				#document-actions="{canConvert}"
			>
				<DropdownActions
					ref="exportDropdownRef"
					class="body-text-export"
					direction="right"
					:label="t('common.export')"
					:actions="[
						{
							name: 'exportHTML',
							label: t('publication.bodyText.exportToHTML'),
							disabled: !canConvert || isExporting,
							actionFn: exportHTML,
						},
						{
							name: 'previewPDF',
							label: `${t('common.preview')}: PDF`,
							disabled: !canConvert || isExporting,
							actionFn: openPreview,
						},
					]"
				/>
				<p role="status" aria-live="polite">{{ exportStatus }}</p>
			</template>
		</BodyTextEditor>
	</div>
	<BodyTextPreview
		v-if="isPreviewing"
		:html="previewHTML"
		:locale="previewLocale"
		:may-add="mayAddPDF"
		:save-pdf="savePDF"
		@edit="closePreview"
	/>
</template>

<script setup>
/**
 * The text of an article, written in the browser. References come from the
 * list of the version, pictures are attached to the text, and what readers get
 * is a galley that is made of it. `importFileId` in the address, which "Send to
 * Text Editor" of the files puts there, replaces the text with that of a file.
 */
import {computed, nextTick, onBeforeUnmount, ref, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import BodyTextEditor from '@/components/BodyTextEditor/BodyTextEditor.vue';
import BodyTextLocaleSwitcher from '@/components/BodyTextEditor/BodyTextLocaleSwitcher.vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {usePanelLeaveGuard} from '@/composables/useLeaveGuard';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useWorkflowStore} from '@/pages/workflow/workflowStore';
import {getLanguageName} from '@/utils/languages';
import {loadData} from '@/utils/loadData.js';
import BodyTextPreview from './BodyTextPreview.vue';
import BodyTextView from './BodyTextView.vue';
import {useBodyTextExport} from './useBodyTextExport.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const {openDialog} = useModal();
const workflowStore = useWorkflowStore();
const route = useRoute();
const router = useRouter();

const canEdit = computed(() => props.publication.can.manageFullText);
const editorRef = ref(null);
const submissionPath = `submissions/${props.submission.id}`;
const path = `${submissionPath}/publications/${props.publication.id}`;

/** What the editor needs before it starts */
const citations = ref(null);
const importFile = ref(null);

async function load() {
	const fileId = Number(route.query.importFileId);
	const [loadedCitations, file] = await Promise.all([
		loadData(`${path}/citations`),
		fileId ? loadData(`${submissionPath}/files/${fileId}`) : null,
	]);
	importFile.value = file && {url: file.url, fileName: localize(file.name)};
	citations.value = loadedCitations ?? [];
}
if (canEdit.value) {
	load();
}
const {triggerDataChange} = useDataChanged(async () => {
	if (canEdit.value) {
		citations.value =
			(await loadData(`${path}/citations`)) ?? citations.value ?? [];
	}
});

/** So that the same file is not imported again, e.g. in another language. */
function forgetImport() {
	importFile.value = null;
	router.replace({query: {...route.query, importFileId: undefined}});
}

/**
 * Languages
 */
const activeLocale = ref(props.publication.locale);
const locales = computed(() =>
	Object.fromEntries(
		props.publication.languages.map((locale) => [
			locale,
			getLanguageName(locale),
		]),
	),
);

function requestLocale(locale) {
	const editor = editorRef.value;
	if (locale === activeLocale.value) {
		return;
	}
	if (!editor?.isDirty) {
		activeLocale.value = locale;
		return;
	}
	openDialog({
		title: t('publication.bodyText.saveChangesTitle'),
		message: t('publication.bodyText.switchLanguage', {
			from: locales.value[activeLocale.value],
			to: locales.value[locale],
		}),
		actions: [
			{
				label: t('publication.bodyText.saveAndSwitch'),
				callback: async (close) => {
					close();
					if ((await editor.saveDocument()) && !editor.isDirty) {
						activeLocale.value = locale;
					}
				},
			},
			{
				label: t('common.cancel'),
				isWarnable: true,
				callback: (close) => close(),
			},
		],
	});
}

/**
 * Galleys
 */
const exportDropdownRef = ref(null);
const {
	isPreviewing,
	previewHTML,
	previewLocale,
	isExporting,
	exportStatus,
	previewPDF,
	mayAddPDF,
	savePDF,
	exportHTML,
} = useBodyTextExport({
	path,
	getHTML: () => editorRef.value.getHTML(),
	getLocale: () => activeLocale.value,
	onGalleySaved: triggerDataChange,
});

watch(isPreviewing, (value) => (workflowStore.isFocusedContent = value));
onBeforeUnmount(() => (workflowStore.isFocusedContent = false));

async function openPreview() {
	// Release the fullscreen focus trap before displaying a separate preview.
	editorRef.value.exitFullscreen();
	await previewPDF();
}

async function closePreview() {
	isPreviewing.value = false;
	await nextTick();
	exportDropdownRef.value?.$el?.querySelector('button')?.focus();
}

usePanelLeaveGuard(
	() => !!editorRef.value?.isDirty,
	(to, from) =>
		to.path === from.path &&
		['workflowSubmissionId', 'workflowMenuKey'].every(
			(name) => to.query[name] === from.query[name],
		),
);
</script>

<style scoped>
.body-text-export :deep([aria-haspopup='menu']) {
	@apply text-lg-semibold text-primary;
	padding-block: 0.4375rem;
}

.body-text-export :deep([role='menu']) {
	margin-top: 0.25rem;
}
</style>
