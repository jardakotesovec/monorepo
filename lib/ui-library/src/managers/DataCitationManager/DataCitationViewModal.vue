<template>
	<SideModalBody>
		<template #title>
			{{ t('submission.dataCitations.viewModal.title') }}
		</template>
		<SideModalLayoutBasic>
			<dl class="space-y-4">
				<div v-for="{label, value, link} in details" :key="label">
					<dt class="text-lg-bold">{{ label }}</dt>
					<dd class="text-lg-normal">
						<a
							v-if="link"
							:href="link"
							class="break-all text-primary hover:underline"
							target="_blank"
							rel="noopener"
						>
							{{ value }}
						</a>
						<template v-else>{{ value }}</template>
					</dd>
				</div>
			</dl>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getRelationshipLabels, identifierLabels} from './dataCitationLabels.js';

const props = defineProps({dataCitation: {type: Object, required: true}});

const {t} = useLocalize();
const {
	title,
	relationshipType,
	identifierType,
	identifier,
	repository,
	url,
	year,
	authors,
} = props.dataCitation;

const details = [
	{label: t('submission.dataCitations.label.title'), value: title},
	{
		label: t('submission.dataCitations.label.relationshipType'),
		value: getRelationshipLabels()[relationshipType],
	},
	{
		label: t('submission.dataCitations.label.identifierType'),
		value: identifierLabels[identifierType],
	},
	{label: t('submission.dataCitations.label.identifier'), value: identifier},
	{label: t('submission.dataCitations.label.repository'), value: repository},
	{label: t('submission.dataCitations.label.url'), value: url, link: url},
	{label: t('submission.dataCitations.label.year'), value: year},
	{
		label: t('submission.dataCitations.label.creators'),
		value: (authors ?? [])
			.map(({givenName, familyName, orcid}) =>
				[givenName, familyName, orcid && `(${orcid})`]
					.filter(Boolean)
					.join(' '),
			)
			.join(t('common.semicolonListSeparator')),
	},
].filter(({value}) => value);
</script>
