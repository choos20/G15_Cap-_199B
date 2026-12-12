<a {{ $attributes->merge(['href' => route('logout')]) }}
   data-confirm data-confirm-logout
   data-confirm-title="Log out of ProjectLink?"
   data-confirm-body="You will need to sign in again to access your account."
   data-confirm-tone="danger" data-confirm-variant="leave-page"
   data-confirm-ok="Log out" data-confirm-cancel="Stay signed in">{{ $slot }}</a>
