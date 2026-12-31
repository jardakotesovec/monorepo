<template>
	<SideModalBody>
		<template #title>{{ t('submission.layout.viewGalley') }}</template>
		<SideModalLayoutBasic>
			<dl class="space-y-4">
				<div v-for="{label, value, link} in details" :key="label">
					<dt class="text-lg-bold">{{ label }}</dt>
					<dd dir="auto" class="text-lg-normal">
						<a
							v-if="link"
							:href="link"
							class="text-primary break-all hover:underline"
							target="_blank"
							rel="noopener"
						>
							{{ value }}
						</a>
						<template v-else>{{ value }}</template>
					</dd>
				</div>
			</dl>
			<DependentFileManager
				v-if="file?.supportsDependentFiles"
				class="mt-8"
				:submission="{id: file.submissionId}"
				:file="file"
				:read-only="true"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import DependentFileManager from '@/managers/FileManager/DependentFileManager.vue';
import {getLanguageName} from '@/utils/languages';

const {galley} = defineProps({galley: {type: Object, required: true}});

const {t, localize} = useLocalize();
const {label, locale, publisherId, remoteUrl, urlPath} = galley;
/** One that was there before the galley became a link comes back with it. */
const file = remoteUrl ? null : galley.file;

const details = [
	{label: t('submission.layout.galleyLabel'), value: label},
	{label: t('common.language'), value: getLanguageName(locale)},
	{label: t('submission.publisherId'), value: publisherId},
	{
		label: t('submission.layout.galley.remoteURL'),
		value: remoteUrl,
		link: remoteUrl,
	},
	{
		label: t('common.file'),
		value: file && localize(file.name),
		link: file?.url,
	},
	{label: t('publication.urlPath'), value: urlPath},
].filter(({value}) => value);
</script>
