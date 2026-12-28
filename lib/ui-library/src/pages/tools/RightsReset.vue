<template>
	<section class="max-w-4xl">
		<h2 class="mb-2 text-xl-bold">{{ t('manager.setup.resetPermissions') }}</h2>
		<p class="mb-4 text-base-normal">
			{{ t('manager.setup.resetPermissions.description') }}
		</p>
		<PkpButton is-warnable @click="reset">
			{{ t('manager.setup.resetPermissions') }}
		</PkpButton>
	</section>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';

/** Gives all published articles the copyright and licence that new ones get now */
const {t} = useLocalize();
const {notify} = useNotify();
const {confirmRequest} = useConfirmedRequest();

function reset() {
	confirmRequest({
		title: t('manager.setup.resetPermissions'),
		message: t('manager.setup.resetPermissions.confirm'),
		path: 'rights/reset',
		method: 'POST',
		onDone: () =>
			notify(t('manager.setup.resetPermissions.started'), 'success'),
	});
}
</script>
