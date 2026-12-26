<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <h2 style="color: #0F172B; margin-bottom: 8px;">{{ $heading }}</h2>
    <p style="margin-top: 0;">{{ $messageText }}</p>

    <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold; width: 30%;">Name</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $contactMessage->name }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Email</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $contactMessage->email }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Subject</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $contactMessage->subject }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold; vertical-align: top;">Message</td>
            <td style="padding: 8px; border: 1px solid #ddd; white-space: pre-line;">{{ $contactMessage->message }}</td>
        </tr>
    </table>

    <p style="font-size: 13px; color: #666;">Sent via {{ config('app.name', 'Laravel') }}.</p>
</body>
</html>
