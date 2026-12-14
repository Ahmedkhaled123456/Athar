<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmation</title>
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
                            <p style="margin:8px 0 0;color:#D9B76D;font-size:14px;font-weight:500;">Payment Confirmation</p>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:36px 32px 24px;">
                            <p style="margin:0 0 8px;color:#1A3A5C;font-size:18px;font-weight:600;">Hello {{ $userName }},</p>
                            <p style="margin:0 0 24px;color:#555;font-size:15px;line-height:1.6;">
                                Your payment has been processed successfully. Here are the details:
                            </p>

                            {{-- Payment Details --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8f9fb;border-radius:12px;overflow:hidden;margin-bottom:24px;">
                                <tr>
                                    <td style="padding:20px 24px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="padding:8px 0;color:#777;font-size:14px;width:140px;">Amount</td>
                                                <td style="padding:8px 0;color:#0C2136;font-size:16px;font-weight:700;">{{ $amountFormatted }} {{ $currency }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0;color:#777;font-size:14px;border-top:1px solid #eee;">Payment Method</td>
                                                <td style="padding:8px 0;color:#0C2136;font-size:14px;font-weight:600;border-top:1px solid #eee;">{{ $paymentMethod }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0;color:#777;font-size:14px;border-top:1px solid #eee;">Reference</td>
                                                <td style="padding:8px 0;color:#0C2136;font-size:13px;font-weight:500;border-top:1px solid #eee;word-break:break-all;">{{ $orderReference }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0;color:#777;font-size:14px;border-top:1px solid #eee;">Date</td>
                                                <td style="padding:8px 0;color:#0C2136;font-size:14px;font-weight:500;border-top:1px solid #eee;">{{ $paidAt }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Status Badge --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding:0 0 24px;">
                                        <div style="display:inline-block;background-color:#e7f8ee;border:1px solid #34d399;border-radius:24px;padding:10px 28px;color:#166534;font-size:14px;font-weight:600;">
                                            &#10003; Payment Successful
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px;color:#555;font-size:14px;line-height:1.5;">
                                Thank you for using Athar. If you have any questions about this payment, please contact our support team.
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
