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

    @if ($details !== [])
        <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
            @foreach ($details as $label => $value)
                <tr>
                    <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold; width: 35%;">{{ $label }}</td>
                    <td style="padding: 8px; border: 1px solid #ddd;">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <p style="font-size: 13px; color: #666;">Thank you for using {{ config('app.name', 'Laravel') }}.</p>
</body>
</html>
