import {computed, ref, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useRouteList} from '@/composables/useRouteList';
import {useUrl} from '@/composables/useUrl';
import UserCommentDetailModal from './UserCommentDetailModal.vue';
import UserCommentReportDetailModal from './UserCommentReportDetailModal.vue';
import {useUserCommentsConfig} from './useUserCommentsConfig.js';

/**
 * What readers wrote about articles, for moderators
 *
 * The address has the tab, the page, and the open comment and report, so that it can be shared:
 * `?commentId=2&reportId=1#reported`
 */
export const useUserCommentStore = defineComponentStore('userComments', () => {
	const {t} = useLocalize();
	const route = useRoute();
	const router = useRouter();
	const {openSideModal, closeSideModal} = useModal();
	const {notify} = useNotify();
	const {confirmRequest} = useConfirmedRequest();
	const {currentPage, setCurrentPage} = useRouteList();
	const extender = useExtender();
	const fns = extender.addFns(useUserCommentsConfig());

	const tabs = computed(() => fns.getCommentTabs());
	const openTab = computed(
		() => tabs.value.find(({id}) => `#${id}` === route.hash) ?? tabs.value[0],
	);
	const activeTab = computed({
		get: () => openTab.value.id,
		set: (id) => {
			if (id !== openTab.value.id) {
				pageOfTab[openTab.value.id] = route.query.page;
				router.push({hash: `#${id}`, query: {page: pageOfTab[id]}});
			}
		},
	});
	/** To come back to where somebody was */
	const pageOfTab = {};

	const {
		items: comments,
		pagination,
		isLoading,
		fetch: fetchComments,
	} = useFetchPaginated(useUrl('comments').apiUrl, {
		currentPage,
		setCurrentPage,
		pageSize: 30,
		query: computed(() => openTab.value.query),
	});
	watch([activeTab, currentPage], () => fetchComments({clearData: true}), {
		immediate: true,
	});

	function setInAddress(changes) {
		return router.replace({
			hash: route.hash,
			query: {...route.query, ...changes},
		});
	}

	/** The reports of the open comment */
	const comment = ref(null);
	/** Whether it is the one of the address: a task can lead to another one from here. */
	let openId = null;
	const {
		data: reportsData,
		isLoading: isReportsLoading,
		fetch: fetchReports,
	} = useFetch(
		computed(() => useUrl(`comments/${comment.value.id}/reports`).apiUrl.value),
	);
	const reports = computed(() => reportsData.value?.data ?? []);

	async function commentView(viewed) {
		comment.value = viewed;
		openId = viewed.id;
		await setInAddress({commentId: viewed.id});
		openSideModal(
			UserCommentDetailModal,
			{comment: viewed},
			{
				onClose: () => {
					openId = null;
					return setInAddress({commentId: undefined});
				},
			},
		);
		await fetchReports({clearData: true});
	}

	async function reportView(report) {
		await setInAddress({reportId: report.id});
		openSideModal(
			UserCommentReportDetailModal,
			{report},
			{onClose: () => setInAddress({reportId: undefined})},
		);
	}

	/** What was shown in the panel is not true any more. */
	function commentChanged(message) {
		closeSideModal(UserCommentDetailModal);
		notify(message, 'success');
		return fetchComments();
	}

	async function moderate({id}, action) {
		const {fetch, isSuccess} = useFetch(
			useUrl(`comments/${id}/${action}`).apiUrl,
			{method: 'POST'},
		);
		await fetch();

		if (isSuccess.value) {
			await commentChanged(t('manager.userComment.commentUpdated'));
		}
	}

	function commentDelete({id}) {
		confirmRequest({
			title: t('manager.userComment.deleteComment'),
			message: t('manager.userComment.deleteComment.confirm'),
			path: `comments/${id}`,
			confirmLabel: t('common.delete'),
			onDone: () =>
				commentChanged(t('manager.userComment.deleteComment.success')),
		});
	}

	function reportDelete({id}) {
		confirmRequest({
			title: t('manager.userComment.deleteReport'),
			message: t('manager.userComment.deleteReport.confirm'),
			path: `comments/${comment.value.id}/reports/${id}`,
			confirmLabel: t('common.delete'),
			onDone: () => {
				closeSideModal(UserCommentReportDetailModal);
				notify(t('manager.userComment.deleteReport.success'), 'success');
				return Promise.all([fetchReports(), fetchComments()]);
			},
		});
	}

	async function openFromAddress({commentId, reportId}) {
		const {data, fetch} = useFetch(useUrl(`comments/${commentId}`).apiUrl);
		await fetch();

		if (!data.value) {
			return;
		}
		await commentView(data.value.data);

		const report = reports.value.find(({id}) => id === Number(reportId));
		if (report) {
			await reportView(report);
		}
	}
	watch(
		() => route.query.commentId,
		(id) => id && Number(id) !== openId && openFromAddress(route.query),
		{immediate: true},
	);

	return {
		tabs,
		activeTab,
		comments,
		commentColumns: computed(() => fns.getCommentColumns()),
		getCommentItemActions: (item) => fns.getCommentItemActions(item),
		pagination,
		isLoading,
		setCurrentPage,
		commentView,
		commentApprove: (item) => moderate(item, 'approve'),
		commentHide: (item) => moderate(item, 'hide'),
		commentDelete,
		reports,
		reportColumns: computed(() => fns.getReportColumns()),
		getReportItemActions: (item) => fns.getReportItemActions(item),
		isReportsLoading,
		reportView,
		reportDelete,
		extender,
	};
});
