<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f7f3ed;font-family:Arial,Helvetica,sans-serif;color:#3d4137;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;padding:32px;">
        <h1 style="font-size:22px;margin:0 0 16px;color:#2c3226;">Hi {{ $name }},</h1>
        <p style="font-size:16px;line-height:1.6;">This is the check-in reminder you asked for. A one-minute check-in is a gentle way to notice how you are doing today.</p>
        <p style="margin:24px 0;"><a href="{{ $checkinUrl }}" style="background:#636a55;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:999px;display:inline-block;">Start a check-in</a></p>
        <p style="font-size:13px;line-height:1.6;color:#6b7060;">InnerSpace Global is an AI wellness companion. It is not therapy or emergency support. If you are in immediate danger, call 112 in India.</p>
        <hr style="border:none;border-top:1px solid #e3e6dc;margin:24px 0;">
        <p style="font-size:12px;line-height:1.6;color:#6b7060;">You get this because you turned on reminders. <a href="{{ $settingsUrl }}">Change the time</a> or <a href="{{ $unsubscribeUrl }}">turn reminders off</a>.</p>
    </div>
</body>
</html>
