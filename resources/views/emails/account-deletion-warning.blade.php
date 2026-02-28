{{-- blade-formatter-disable --}}
<x-mail::message>
# Final Warning: Your Account Will Be Permanently Deleted

Hello {{ $userName }},

This is a **final reminder** that your account will be permanently deleted soon.

**Your account ({{ $userEmail }}) will be permanently deleted in {{ $daysRemaining }} days on
{{ $deletionDate }}.**

## Action Required

If you want to keep your account, you must restore it **before {{ $deletionDate }}**.

<x-mail::button :url="route('account.restore')">
    Restore My Account Now
</x-mail::button>

## What Happens After {{ $deletionDate }}?

- Your account will be **permanently deleted**
- All your data will be **removed from our systems**
- **You will NOT be able to restore your account** after this date
- This action is **irreversible**

## If You Want to Keep Your Account

Click the button above or contact support before {{ $deletionDate }}.

## If You Want Your Account Deleted

No action is needed. Your account will be automatically deleted on {{ $deletionDate }}.

If you have any questions, please contact our support team.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
