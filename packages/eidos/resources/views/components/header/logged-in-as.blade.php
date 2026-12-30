{{-- Who is signed in, and the way out: of the account, or back to the own one. --}}
<div class="logged-in-as">
    <x-html :value="__('plugins.themes.eidos.loggedInAs', ['username' => e($frame->reader->username)])" inline />
    <form method="post" action="{{ Pkp\Core\Routing\Page::here($frame->isImpersonated ? 'impersonation.stop' : 'logout') }}">
        @csrf
        <button class="link" type="submit">{{ $frame->isImpersonated ? __('user.logOutAs', ['username' => $frame->reader->username]) : __('user.logOut') }}</button>
    </form>
</div>
