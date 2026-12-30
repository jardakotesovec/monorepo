<template>
	<h1 class="mb-8 text-center text-3xl-bold">
		{{ obstacle ? obstacle.title : t('submission.wizard.title') }}
	</h1>
	<div v-if="!options" class="text-center">
		<template v-if="isLoading">
			<Spinner />
			<span class="-screenReader">{{ t('common.loading') }}</span>
		</template>
	</div>
	<div
		v-else-if="obstacle"
		v-strip-unsafe-html="obstacle.message"
		class="semantic-defaults mx-auto max-w-[35rem] border border-light bg-secondary p-8 text-lg-normal"
	/>
	<div v-else class="mx-auto max-w-[35rem] border border-light bg-secondary">
		<BuiltForm
			id="submissionStart"
			:context="{options}"
			:build="
				(form) => buildStartForm(form, options, Number(route.query.sectionId))
			"
			@success="openWizard"
		/>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import {buildStartForm} from './startForm.js';

const {t} = useLocalize();
const route = useRoute();
const router = useRouter();
const session = useSessionStore();
const submissionViews = useSubmissionViewsStore();

const {data, isLoading, fetch} = useFetch(useUrl('submissionOptions').apiUrl);
fetch();
const options = computed(() => data.value?.data);

/** Why this user cannot submit anything */
const obstacle = computed(() => {
	const {code, message} = options.value?.obstacle ?? {};
	return code
		? {
				title:
					code === 'submissions_closed'
						? t('submission.wizard.title')
						: t('submission.wizard.notAllowed'),
				message,
			}
		: null;
});

function openWizard({id}) {
	if (!session.hasRole('author')) {
		// They are one now, and get a menu for it.
		session.reload();
	}
	submissionViews.reload();
	router.push({name: 'submission', query: {id}});
}
</script>
