<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>FormBuilder verification code</title>
</head>

<body style="margin:0; font-family: Arial, sans-serif; background:#f4f7fb; padding:40px 16px;">

    <div style="
        max-width:560px;
        margin:0 auto;
        background:#ffffff;
        border:1px solid #dbeafe;
        padding:0;
        border-radius:18px;
        text-align:center;
        overflow:hidden;
        box-shadow:0 18px 45px rgba(15,23,42,0.08);
    ">
        <div style="background:#eff6ff; padding:28px 30px 22px;">
            <img src="{{ asset('logo.png') }}" alt="FormBuilder Logo" style="width:190px; max-width:80%; margin:0 auto 18px; display:block;">
            <div style="font-size:12px; font-weight:bold; letter-spacing:2px; text-transform:uppercase; color:#2563eb;">
                Secure login
            </div>
            <h1 style="margin:10px 0 0; color:#0f172a; font-size:26px; line-height:1.25;">
                Verify your email
            </h1>
        </div>

        <div style="padding:30px;">
            <p style="color:#475569; text-align:center; margin:0 0 18px; font-size:15px; line-height:1.7;">
                Use this one-time code to continue signing in to your FormBuilder workspace.
            </p>

            <div style="
                display:inline-block;
                font-size:34px;
                font-weight:bold;
                letter-spacing:8px;
                margin:10px 0 24px;
                color:#1148ad;
                background:#f8fafc;
                border:1px solid #dbeafe;
                border-radius:16px;
                padding:18px 24px;
            ">
                {{ implode(' ', str_split($code)) }}
            </div>

            <p style="color:#64748b; text-align:center; margin:0; font-size:14px; line-height:1.7;">
                This code expires in a few minutes. If you did not request it, you can safely ignore this email.
            </p>
        </div>

        <div style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 30px;">
            <p style="font-size:12px; color:#94a3b8; margin:0;">
                FormBuilder security notification
            </p>
        </div>
    </div>
</body>
</html>
