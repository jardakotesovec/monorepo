<template>
	<SideModalBody>
		<template #title>{{ t('submission.event.viewEmail') }}</template>
		<SideModalLayoutBasic>
			<div v-if="!email" class="p-4"><Spinner /></div>
			<template v-else>
				<Notification v-if="email.failedAt" type="warning" class="mb-4">
					{{ t('submission.event.emailFailed') }}
				</Notification>
				<dl class="border-b border-light pb-4 text-base-normal">
					<div v-for="{label, text} in details" :key="label" class="mt-1">
						<dt class="inline font-bold">{{ label }}:</dt>
						{{ ' ' }}
						<dd class="inline">{{ text }}</dd>
					</div>
				</dl>
				<div
					v-strip-unsafe-html="email.body"
					dir="auto"
					class="semantic-defaults mt-4 text-base-normal"
				/>
			</template>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed} from 'vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

const props = defineProps({
	/** Of the email in the API */
	path: {type: String, required: true},
});

const {t} = useLocalize();
const {formatShortDateTime} = useDate();

const {data, fetch} = useFetch(useUrl(props.path).apiUrl);
fetch();

const email = computed(() => data.value?.data);
const details = computed(() =>
	[
		{label: t('common.date'), text: formatShortDateTime(email.value.sentAt)},
		{label: t('email.from'), text: email.value.from},
		{label: t('email.to'), text: email.value.to},
		{label: t('email.cc'), text: email.value.cc},
		{label: t('email.bcc'), text: email.value.bcc},
		{label: t('email.subject'), text: email.value.subject},
	].filter(({text}) => text),
);
</script>
