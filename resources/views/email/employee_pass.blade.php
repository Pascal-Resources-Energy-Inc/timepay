@php
    $disapproved = $type === 'disapproved';
    $passDate = date('F j, Y', strtotime($pass->pass_date));
    $details = [
        'Employee' => $pass->name,
        'Department' => $pass->department,
        'Date' => $passDate,
        'Type' => ucfirst($pass->personal_or_business),
        'Destination' => $pass->location_or_destination,
        'Departure time' => $pass->departure_time ? date('g:i A', strtotime($pass->departure_time)) : '-',
        'Arrival time' => $pass->arrival_time ? date('g:i A', strtotime($pass->arrival_time)) : '-',
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Pass</title>
    <style>
        @media only screen and (max-width: 480px) {
            .outer-pad { padding: 8px 4px !important; }
            .card { padding: 16px 14px !important; }
            .details th, .details td { padding: 8px 10px !important; font-size: 12px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#f3f4f6;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f3f4f6">
        <tr>
            <td align="center" class="outer-pad" style="padding:16px 8px;">
                <!--[if mso]><table role="presentation" width="680" align="center"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:680px;">
                    <tr>
                        <td class="card" bgcolor="#ffffff" style="padding:24px; border:1px solid #e6e6e6; border-radius:8px; font:14px/1.6 Helvetica,Arial,sans-serif; color:#374151;">
                            <div style="margin-bottom:5px; font:500 17px 'Segoe UI',Arial,sans-serif; color:#111111;">PASCAL RESOURCES ENERGY INC.</div>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td width="50%" height="6" bgcolor="#59c2e5" style="font-size:0; line-height:6px;">&nbsp;</td>
                                    <td width="50%" height="6" bgcolor="#fe0001" style="font-size:0; line-height:6px;">&nbsp;</td>
                                </tr>
                            </table>
                            <div style="padding:7px 0 12px; border-bottom:1px solid #efefef; color:#666666; font-size:13px;">Employee Pass</div>
                            <p style="margin:24px 0 16px;">
                                Please review the details below.
                            </p>
                            @if ($disapproved && filled($pass->disapproval_reason))
                                <div style="padding:12px 16px; margin-bottom:16px; background-color:#f8fafc; border-left:4px solid #59c2e5;">
                                    <strong style="font-size:13px; color:#475569;">Reason for disapproval</strong>
                                    <div style="white-space:pre-line; word-break:break-word;">{{ $pass->disapproval_reason }}</div>
                                </div>
                            @endif
                            <table class="details" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; font:13px/1.5 Helvetica,Arial,sans-serif;">
                                @foreach ($details as $label => $value)
                                    <tr>
                                        <th scope="row" width="34%" align="left" valign="top" bgcolor="#f8fafc" style="padding:10px 14px; color:#475569; border:1px solid #e5e7eb;">{{ $label }}</th>
                                        <td valign="top" style="padding:10px 14px; color:#1f2937; border:1px solid #e5e7eb; word-break:break-word;">{{ $value }}</td>
                                    </tr>
                                @endforeach
                            </table>
                            <p style="margin:20px 0;">
                                <a href="{{ $url }}" style="display:inline-block; color:#0369a1; font-family:Helvetica, Arial, sans-serif; font-size:14px;">View this request</a>
                            </p>
                            <div style="border-top:1px solid #efefef; padding-top:16px; text-align:center; font-size:12px; color:#666666;">
                                This is an automated notification from the HERA system. Please do not reply to this email.
                            </div>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
