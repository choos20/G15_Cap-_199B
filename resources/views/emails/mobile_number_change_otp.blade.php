@php
    $digits = str_split((string) $otp);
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
    <title>Confirm your contact number change</title>
    <style>
        @media only screen and (max-width: 620px) {
            .email-shell { width:100% !important; }
            .email-pad { padding:30px 20px 28px !important; }
            .email-header { padding:28px 20px 24px !important; }
            .email-heading { font-size:26px !important; }
            .code-digit { width:38px !important; height:48px !important; font-size:26px !important; }
            .code-cell { padding:6px 2px !important; }
            .info-cell { display:block !important; width:100% !important; padding:10px 14px !important; }
            .info-divider { display:none !important; }
        }

        @media (prefers-color-scheme: dark) {
            .email-body, .email-shell, .email-content, .email-footer { background:#f8fbf9 !important; color:#102b23 !important; }
            .email-header { background:#087c5b !important; }
            .email-muted { color:#475569 !important; }
            .code-panel { background:#ecfdf5 !important; border-color:#9de4bf !important; }
            .code-digit { background:#ffffff !important; color:#07533c !important; border-color:#b7e6c9 !important; }
            .security-note { background:#f0fdf4 !important; border-color:#49b97d !important; }
            .email-footer { border-color:#dce9e2 !important; }
        }
    </style>
</head>
<body class="email-body" style="margin:0; padding:0; background:#edf3f0; color:#102b23; font-family:Arial,Helvetica,sans-serif; -webkit-text-size-adjust:100%;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; border-collapse:collapse; background:#edf3f0;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" class="email-shell" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px; border-collapse:separate; border-spacing:0; overflow:hidden; border:1px solid #d9e9df; border-radius:18px; background:#ffffff; box-shadow:0 12px 30px rgba(15,81,50,.10);">
                    <tr>
                        <td class="email-header" align="center" style="padding:32px 24px 28px; background:#087c5b; background:linear-gradient(135deg,#07533c 0%,#0b8d63 55%,#35c979 100%); color:#ffffff;">
                            <div style="display:inline-block; padding:10px; border-radius:17px; background:#ffffff; box-shadow:0 8px 20px rgba(2,42,25,.18);">
                                <img src="{{ $projectLinkLogo }}" width="72" alt="ProjectLink logo" style="display:block; width:72px; height:auto; border:0;">
                            </div>
                            <div style="margin-top:12px; font-size:23px; font-weight:800; letter-spacing:-.02em;">ProjectLink</div>
                            <div style="margin-top:3px; color:#d9fbe7; font-size:12px; line-height:1.45;">Community Extension Project Monitoring</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-content email-pad" style="padding:36px 42px 32px; background:#ffffff; color:#102b23;">
                            <h1 class="email-heading" style="margin:0; color:#102b23; font-size:28px; line-height:1.2; letter-spacing:-.03em;">Confirm your contact number change</h1>
                            <p class="email-muted" style="margin:14px 0 0; color:#475569; font-size:16px; line-height:1.65;">Hi <strong style="color:#102b23; font-weight:800;">{{ $name }}</strong>, we received a request to update your ProjectLink contact number to <strong style="color:#102b23;">{{ $maskedMobile }}</strong>. Enter the verification code below to confirm this change.</p>

                            <div style="margin-top:28px; color:#183b31; font-size:13px; font-weight:800; letter-spacing:.02em;">Your verification code</div>
                            <table role="presentation" class="code-panel" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin-top:9px; border-collapse:separate; border-spacing:0; border:1px solid #9de4bf; border-radius:14px; background:#ecfdf5;">
                                <tr>
                                    <td align="center" style="padding:18px 8px 16px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto; border-collapse:separate; border-spacing:5px;">
                                            <tr>
                                                @foreach($digits as $digit)
                                                    <td class="code-cell" style="padding:4px;">
                                                        <span class="code-digit" style="display:block; width:42px; height:54px; box-sizing:border-box; border:1px solid #b7e6c9; border-radius:9px; background:#ffffff; color:#07533c; font-size:30px; font-weight:800; line-height:54px; text-align:center;">{{ $digit }}</span>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0 14px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; border-collapse:collapse; border-top:1px solid #b7e6c9; color:#315e49; font-size:12px;">
                                            <tr>
                                                <td class="info-cell" width="50%" style="width:50%; padding:12px 6px 13px 0;">Expires in <strong>{{ $expiresInMinutes }} minutes</strong></td>
                                                <td class="info-divider" width="1" style="width:1px; padding:0; background:#b7e6c9;"></td>
                                                <td class="info-cell" width="50%" align="right" style="width:50%; padding:12px 0 13px 6px;">Contact number update only</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" class="security-note" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin-top:25px; border-left:3px solid #0b8d63; border-radius:3px; background:#f0fdf4;">
                                <tr>
                                    <td style="padding:12px 14px; color:#315e49; font-size:13px; line-height:1.6;">
                                        <strong style="color:#07533c;">Didn't request this?</strong> Your contact number has not been changed. We recommend changing your password immediately.<br>
                                        <strong style="color:#07533c;">Keep this code private.</strong> ProjectLink staff will never ask you to share it.
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:28px 0 0; color:#334155; font-size:15px; line-height:1.6;">Best regards,<br><strong style="color:#102b23;">The ProjectLink Team</strong><br>Holy Name University</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-footer" align="center" style="padding:18px 20px 20px; border-top:1px solid #e2eee7; background:#f8fbf9; color:#71827a; font-size:11px; line-height:1.6;">
                            &copy; {{ now()->year }} ProjectLink. All rights reserved.<br>
                            Holy Name University<br><br>
                            This is an automated message from ProjectLink. Please do not reply to this email.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
