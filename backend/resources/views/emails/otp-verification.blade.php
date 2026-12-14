<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f9;padding:40px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background-color:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">
                    {{-- Header --}}
                    <tr>
                        <td style="background:linear-gradient(135deg,#0C2136 0%,#1A3A5C 100%);padding:32px 24px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:26px;font-weight:700;letter-spacing:0.5px;">ATHAR</h1>
                            <p style="margin:8px 0 0;color:#D9B76D;font-size:14px;font-weight:500;">Accessibility Mapping</p>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:36px 32px 24px;">
                            <p style="margin:0 0 8px;color:#1A3A5C;font-size:18px;font-weight:600;">Hello {{ $userName }},</p>
                            <p style="margin:0 0 24px;color:#555;font-size:15px;line-height:1.6;">
                                Use the verification code below to complete your Athar account registration. This code is valid for <strong>{{ $expiresInMinutes }} minutes</strong>.
                            </p>

                            {{-- OTP Code --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding:16px 0 28px;">
                                        <div style="display:inline-block;background-color:#f0f4fa;border:2px dashed #1A3A5C;border-radius:12px;padding:18px 40px;letter-spacing:12px;font-size:36px;font-weight:700;color:#0C2136;">
                                            {{ $otpCode }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px;color:#555;font-size:14px;line-height:1.5;">
                                If you did not request this code, you can safely ignore this email.
                            </p>
                            <p style="margin:0;color:#999;font-size:13px;">
                                Do not share this code with anyone. Athar staff will never ask for your verification code.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8f9fb;padding:20px 32px;text-align:center;border-top:1px solid #eee;">
                            <p style="margin:0;color:#aaa;font-size:12px;">&copy; {{ date('Y') }} Athar. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
