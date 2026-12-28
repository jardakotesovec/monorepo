<template>
	<p v-if="html === ''" class="p-4 text-lg-normal">
		{{ t('publication.bodyText.none') }}
	</p>
	<iframe
		v-else-if="html"
		class="block min-h-[70vh] w-full border-0"
		sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
		:title="t('publication.bodyText')"
		:srcdoc="
			createPDFPreviewDocument(html, {
				locale,
				baseUrl,
				title: t('publication.bodyText'),
			})
		"
	></iframe>
</template>

<script setup>
import {ref} from 'vue';
import {bodyTextToHTML} from '@/components/BodyTextEditor/useBodyTextEditor.js';
import {useLocalize} from '@/composables/useLocalize';
import {loadData} from '@/utils/loadData.js';
import {createPDFPreviewDocument} from './bodyTextPdf.js';

/** The text of an article for those who cannot change it */
const props = defineProps({
	submissionId: {type: Number, required: true},
	publicationId: {type: Number, required: true},
	locale: {type: String, required: true},
});

const {t} = useLocalize();
const baseUrl = document.baseURI;

/** Null until it is known */
const html = ref(null);

async function load() {
	const bodyText = await loadData(
		`submissions/${props.submissionId}/publications/${props.publicationId}/bodyText`,
	);
	if (bodyText) {
		const text = bodyText.documents[props.locale];
		html.value = text ? await bodyTextToHTML(text) : '';
	}
}
load();
</script>
