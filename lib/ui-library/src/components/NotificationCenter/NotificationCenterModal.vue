<template>
	<SideModalBody>
		<template #title>{{ t('common.tasks') }}</template>
		<SideModalLayoutBasic>
			<PkpTable>
				<template #label>{{ t('notification.notifications') }}</template>
				<template #top-controls>
					<div class="flex gap-x-2">
						<PkpButton
							v-for="action in store.bulkActions"
							:key="action.name"
							:is-warnable="action.isWarnable"
							:is-disabled="!store.selectedIds.length || store.isBusy"
							@click="store[action.name]()"
						>
							{{ action.label }}
						</PkpButton>
					</div>
				</template>
				<TableHeader>
					<TableColumn>
						<input
							type="checkbox"
							:aria-label="t('common.selectAll')"
							:checked="store.areAllSelected"
							:disabled="!store.notifications.length"
							@change="store.toggleAll()"
						/>
					</TableColumn>
					<TableColumn>{{ t('notification.notification') }}</TableColumn>
					<TableColumn>{{ t('common.date') }}</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow
						v-for="notification in store.notifications"
						:key="notification.id"
					>
						<TableCell fit-content>
							<input
								v-model="store.selectedIds"
								type="checkbox"
								:value="notification.id"
								:aria-label="
									t('common.selectWithName', {name: toText(notification)})
								"
							/>
						</TableCell>
						<TableCell is-row-header>
							<div
								v-if="isJournalNamed(notification)"
								class="text-sm-normal text-secondary"
							>
								{{ notification.journal.name }}
							</div>
							<span v-if="!notification.isRead" class="-screenReader">
								{{ t('notification.unread') }}
							</span>
							<component
								:is="notification.url ? 'a' : 'button'"
								:href="notification.url"
								:type="notification.url ? undefined : 'button'"
								class="block w-full text-start text-primary hover:underline"
								:class="notification.isRead ? 'font-normal' : 'font-bold'"
								@click="(event) => store.open(notification, event)"
							>
								<span dir="auto">{{ notification.text }}</span>
								<span
									v-if="isTitleMissing(notification)"
									class="block text-secondary"
								>
									{{ notification.title }}
								</span>
							</component>
						</TableCell>
						<TableCell no-wrap>
							{{ formatShortDateTime(notification.createdAt) }}
						</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
			<TablePagination
				v-if="store.pagination.itemCount"
				:pagination="store.pagination"
				@set-page="store.setCurrentPage"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TablePagination from '@/components/Table/TablePagination.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {useNotificationCenterStore} from './notificationCenterStore.js';

const {t} = useLocalize();
const {formatShortDateTime} = useDate();
const session = useSessionStore();
const store = useNotificationCenterStore({closeModal: inject('closeModal')});

/** Whoever works with one journal only does not need its name. */
function isJournalNamed({journal}) {
	return (
		journal &&
		(session.user.journals.length > 1 || journal.id !== session.journal?.id)
	);
}

/** Some texts name the submission themselves. */
function isTitleMissing({title, text}) {
	return title && !text.includes(title);
}

function toText({text}) {
	return new DOMParser().parseFromString(text, 'text/html').body.textContent;
}
</script>
