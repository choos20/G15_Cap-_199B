@php
    $logoFile = public_path('images/Logo_nobg.png');
    $projectLinkLogo = (isset($message) && is_file($logoFile))
        ? $message->embed($logoFile)
        : asset('images/Logo_nobg.png');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>Your contact number was updated</title>
</head>
<body style="margin:0; padding:0; background:#edf3f0; color:#102b23; font-family:Arial,Helvetica,sans-serif; -webkit-text-size-adjust:100%;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; border-collapse:collapse; background:#edf3f0;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px; border-collapse:separate; border-spacing:0; overflow:hidden; border:1px solid #d9e9df; border-radius:18px; background:#ffffff; box-shadow:0 12px 30px rgba(15,81,50,.10);">
                    <tr>
                        <td align="center" style="padding:30px 24px 26px; background:#087c5b; background:linear-gradient(135deg,#07533c 0%,#0b8d63 55%,#35c979 100%); color:#ffffff;">
                            <div style="display:inline-block; padding:10px; border-radius:17px; background:#ffffff;">
                                <img src="{{ $projectLinkLogo }}" width="68" alt="ProjectLink logo" style="display:block; width:68px; height:auto; border:0;">
                            </div>
                            <div style="margin-top:12px; font-size:22px; font-weight:800;">ProjectLink</div>
                            <div style="margin-top:3px; color:#d9fbe7; font-size:12px;">Community Extension Project Monitoring</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:34px 40px 30px; background:#ffffff; color:#102b23;">
                            <h1 style="margin:0; color:#102b23; font-size:26px; line-height:1.25;">Contact number updated</h1>
                            <p style="margin:14px 0 0; color:#475569; font-size:15px; line-height:1.65;">Hi <strong style="color:#102b23;">{{ $name }}</strong>, your ProjectLink account contact number has been updated.</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin-top:20px; border:1px solid #d9e9df; border-radius:12px; background:#f8fbf9;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:14px; color:#315e49; line-height:1.6;">
                                        <div><strong>New contact number:</strong> {{ $maskedMobile }}</div>
                                        <div><strong>Status:</strong> {{ $isVerified ? 'SMS verified' : 'Saved (unverified via SMS)' }}</div>
                                        <div><strong>Updated on:</strong> {{ $changedAt }}</div>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin-top:22px; border-left:3px solid #d97706; border-radius:3px; background:#fffbeb;">
                                <tr>
                                    <td style="padding:12px 14px; color:#78350f; font-size:13px; line-height:1.6;">
                                        <strong>Didn't make this change?</strong> Please change your ProjectLink password immediately and notify your CELP/system administrator.
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:26px 0 0; color:#334155; font-size:15px; line-height:1.6;">Best regards,<br><strong style="color:#102b23;">The ProjectLink Team</strong><br>Holy Name University</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:18px 20px 20px; border-top:1px solid #e2eee7; background:#f8fbf9; color:#71827a; font-size:11px; line-height:1.6;">
                            &copy; {{ now()->year }} ProjectLink. All rights reserved.<br>
                            Holy Name University
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
