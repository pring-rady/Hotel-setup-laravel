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
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Booking ID</td>
            <td style="padding: 8px; border: 1px solid #ddd;">#{{ $booking->id }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Guest</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $booking->user?->name }} ({{ $booking->user?->email }})</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Room Type</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $booking->roomType?->title }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Check-in</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $booking->check_in->format('Y-m-d') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Check-out</td>
            <td style="padding: 8px; border: 1px solid #ddd;">{{ $booking->check_out->format('Y-m-d') }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Total Price</td>
            <td style="padding: 8px; border: 1px solid #ddd;">${{ number_format((float) $booking->total_price, 2) }}</td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Status</td>
            <td style="padding: 8px; border: 1px solid #ddd; text-transform: uppercase;">{{ $booking->status }}</td>
        </tr>
    </table>

    <p style="font-size: 13px; color: #666;">Thank you for using {{ config('app.name', 'Laravel') }}.</p>
</body>
</html>
