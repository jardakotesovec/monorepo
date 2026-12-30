{{-- How many there are, beside the work. --}}
@props(['count'])

<div class="item comments">
    <section class="sub_item">
        <h2 class="label">{{ __('manager.userComment.comments') }}</h2>
        <div class="PkpScrollToComments">
            <a class="PkpScrollToCommentsAllComments" href="#public-comments">{{ __('userComment.allComments', ['commentCount' => $count]) }}</a>
            @guest
                <x-comments.login class="PkpScrollToCommentsLogInto" />
            @endguest
        </div>
    </section>
</div>
