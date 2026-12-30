<template>
	<p v-if="!isLoading && !items.length" class="text-base-normal p-4">
		{{ t('plugins.funding.grants.empty') }}
	</p>
	<ul v-else role="list">
		<li
			v-for="{id, funder, number} in items"
			:key="id"
			dir="auto"
			class="text-base-normal px-4 py-2"
		>
			{{ [funder, number].filter(Boolean).join(' – ') }}
		</li>
	</ul>
</template>

<script setup>
const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t} = pkp.modules.useLocalize.useLocalize();
const {items, isLoading} = pkp.modules.useSubmissionParts.useSubmissionParts(
	`plugins/funding/submissions/${props.submission.id}/grants`,
);
</script>
