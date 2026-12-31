<template>
	<div>
		<ItemTable
			:label="t('common.languages')"
			item-key="locale"
			:items="siteLanguageManagerStore.languages"
			:columns="siteLanguageManagerStore.columns"
			:cells="cells"
			:get-item-title="(language) => language.name"
			:get-item-actions="siteLanguageManagerStore.getItemActions"
			:is-loading="siteLanguageManagerStore.isLoading"
			@action="(name, language) => siteLanguageManagerStore[name](language)"
		>
			<template #top-controls>
				<PkpButton
					:is-disabled="siteLanguageManagerStore.isLoading"
					@click="siteLanguageManagerStore.languagesInstall()"
				>
					{{ t('admin.languages.installLocale') }}
				</PkpButton>
			</template>
		</ItemTable>
		<p
			v-if="siteLanguageManagerStore.hasIncomplete"
			class="mt-2 text-base-normal"
		>
			* {{ t('admin.locale.maybeIncomplete') }}
		</p>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import LanguageManagerCellChoice from '@/managers/LanguageManager/LanguageManagerCellChoice.vue';
import {useSiteLanguageManagerStore} from './siteLanguageManagerStore.js';

const {t} = useLocalize();
const siteLanguageManagerStore = useSiteLanguageManagerStore();
const cells = {LanguageManagerCellChoice};
</script>
