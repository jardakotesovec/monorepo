<template>
	<div class="flex flex-col gap-8">
		<div>
			<ItemTable
				:label="t('manager.language.websiteLanguages')"
				item-key="locale"
				:items="languageManagerStore.websiteLanguages"
				:columns="languageManagerStore.websiteColumns"
				:cells="cells"
				:get-item-actions="languageManagerStore.getWebsiteActions"
				:is-loading="languageManagerStore.isLoading"
				@action="(name, language) => languageManagerStore[name](language)"
			/>
		</div>
		<div>
			<ItemTable
				:label="t('manager.language.submissionLanguages')"
				item-key="locale"
				:items="languageManagerStore.submissionLanguages"
				:columns="languageManagerStore.submissionColumns"
				:cells="cells"
				:get-item-actions="languageManagerStore.getSubmissionActions"
				:is-loading="languageManagerStore.isLoading"
				@action="(name, language) => languageManagerStore[name](language)"
			>
				<template #top-controls>
					<PkpButton @click="languageManagerStore.languagesAdd()">
						{{ t('manager.language.addSubmissionLanguages') }}
					</PkpButton>
				</template>
			</ItemTable>
		</div>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import LanguageManagerCellChoice from './LanguageManagerCellChoice.vue';
import {useLanguageManagerStore} from './languageManagerStore.js';

const {t} = useLocalize();
const languageManagerStore = useLanguageManagerStore();
const cells = {LanguageManagerCellChoice};
</script>
