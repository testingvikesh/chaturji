<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Opening payment - {{ config('app.name', 'Gses Chaturji') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: Outfit, ui-sans-serif, system-ui, sans-serif; background: #f8fafc; color: #1a367c; }
        .box { text-align: center; padding: 24px; }
        button { margin-top: 16px; background: #d4af37; color: #1a367c; border: 0; border-radius: 12px; padding: 12px 18px; font-weight: 800; cursor: pointer; }
    </style>
</head>
<body>
    <div class="box">
        <p>Opening the CCAvenue ICICI payment page for ₹{{ number_format((float) $amount, 0) }}.</p>
        <form id="ccavenue-pay" method="post" action="{{ $gatewayUrl }}">
            <input type="hidden" name="encRequest" value="{{ $encRequest }}">
            <input type="hidden" name="access_code" value="{{ $accessCode }}">
            <noscript><button type="submit">Continue to payment</button></noscript>
        </form>
    </div>
    <script>document.getElementById('ccavenue-pay').submit();</script>
</body>
</html>
