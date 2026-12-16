@component('mail::message')
# Account email changed

The sign-in email for your {{ $role }} account was changed to {{ $email }}.
If you did not expect this change, please contact the CELP office.

Best regards,<br>
The ProjectLink Team<br>
Holy Name University
@endcomponent
