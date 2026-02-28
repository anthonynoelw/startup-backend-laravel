{{-- blade-formatter-disable --}}
<x-mail::message>
# Account Deleted

Hello {{ $userName }},

Your account has been successfully deleted. We're sorry to see you go!

**Important Information:**

- Your account ({{ $userEmail }}) has been soft-deleted
- You have **{{ $retentionDays }} days** to restore your account if you change your mind
- After {{ $restoreDeadline }}, your account and all associated data will be **permanently deleted**

## Want to Restore Your Account?

If this was a mistake or you've changed your mind, you can restore your account within the grace period.

<x-mail::button :url="route('account.restore')">
Restore My Account
</x-mail::button>

## What Happens Next?

- **Within {{ $retentionDays }} days:** Your account can be restored
- **After {{ $retentionDays }} days:** Your account and all data will be permanently deleted and cannot be recovered

If you did not request this deletion, please contact support immediately.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
