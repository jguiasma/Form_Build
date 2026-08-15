<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>FormBuilder secure biometric access</title>
</head>
<body style="margin:0; font-family: Arial, sans-serif; background:#f4f7fb; padding:40px 16px;">
    <div style="
        max-width:560px;
        margin:0 auto;
        background:#ffffff;
        border:1px solid #dbeafe;
        border-radius:18px;
        overflow:hidden;
        text-align:center;
        box-shadow:0 18px 45px rgba(15,23,42,0.08);
    ">
        <div style="background:#eff6ff; padding:28px 30px 22px;">
            <img src="{{ asset('logo.png') }}" alt="FormBuilder Logo" style="width:190px; max-width:80%; margin:0 auto 18px; display:block;">
            <div style="font-size:12px; font-weight:bold; letter-spacing:2px; text-transform:uppercase; color:#2563eb;">
                Biometric access
            </div>
            <h1 style="margin:10px 0 0; color:#0f172a; font-size:26px; line-height:1.25;">
                Open your secure form
            </h1>
        </div>

        <div style="padding:30px;">
            <p style="color:#475569; margin:0 0 12px; font-size:15px; line-height:1.7;">
                You requested access to:
            </p>

            <div style="
                margin:0 auto 24px;
                padding:14px 18px;
                background:#f8fafc;
                border:1px solid #e2e8f0;
                border-radius:14px;
                color:#0f172a;
                font-size:16px;
                font-weight:bold;
            ">
                {{ $formTitle }}
            </div>

            <p style="color:#64748b; margin:0 0 26px; font-size:14px; line-height:1.7;">
                This temporary link opens the face verification step before the form is displayed.
            </p>

            <a href="{{ $link }}" style="
                display:inline-block;
                background:#1148ad;
                color:#ffffff;
                text-decoration:none;
                font-size:14px;
                font-weight:bold;
                padding:14px 26px;
                border-radius:14px;
            ">
                Open secure form
            </a>

            <p style="color:#94a3b8; margin:26px 0 0; font-size:12px; line-height:1.7;">
                If the button does not work, copy and paste this link into your browser:<br>
                <span style="word-break:break-all; color:#64748b;">{{ $link }}</span>
            </p>
        </div>

        <div style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 30px;">
            <p style="font-size:12px; color:#94a3b8; margin:0;">
                If you did not request this access link, you can ignore this email.
            </p>
        </div>
    </div>
</body>
</html>
