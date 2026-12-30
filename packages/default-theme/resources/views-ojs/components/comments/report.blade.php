@use('Pkp\Core\Http\Requests\ReportCommentRequest')
@props(['comment', 'action'])
@php
    $id = "report-$comment->id";
    $name = e($comment->user->name());
    $affiliation = e($comment->user->affiliation->best());
    $error = $errors->getBag(ReportCommentRequest::bagOf($comment->id))->first();
    $isReported = $comment->reports->isNotEmpty();
@endphp

<x-dialog :$id size="default" :title="__('userComment.reportComment')">
    <div class="PkpCommentReportDialog">
        <span class="PkpCommentReportDialogAuthor"><x-html trusted :value="$affiliation === ''
            ? __('userComment.reportCommentBy', ['name' => $name])
            : __('userComment.reportCommentByUserWithAffiliation', ['name' => $name, 'affiliation' => $affiliation])" /></span>
        <p class="PkpCommentReportDialog__commentText"><x-html inline :value="$comment->comment_text" /></p>
        @if ($isReported)
            <p>{{ __('userComment.alreadyReported') }}</p>
        @else
            <form method="post" action="{{ $action }}" id="{{ $id }}-form">
                @csrf
                <div class="PkpTextarea PkpCommentReportDialogReasonInput">
                    <label for="{{ $id }}-reason" class="PkpTextarea__label">{{ __('userComment.report.reason') }}</label>
                    <textarea id="{{ $id }}-reason" name="note" class="PkpTextarea__element" maxlength="2000" required @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif></textarea>
                </div>
                @if ($error)
                    <div class="pkp_form_error" id="{{ $id }}-error">{{ $error }}</div>
                @endif
            </form>
        @endif
    </div>
    <x-slot:actions>
        @unless ($isReported)
            <button class="PkpButton" form="{{ $id }}-form">{{ __('form.submit') }}</button>
        @endunless
        <form method="dialog"><button class="PkpButton">{{ __('common.cancel') }}</button></form>
    </x-slot>
</x-dialog>
