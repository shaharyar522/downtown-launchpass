<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; color: #141414; text-align: center; }
        .top { background: #e30326; color: #fff; padding: 46px 40px 40px; }
        .brand { font-size: 54px; font-weight: bold; }
        .title { font-size: 40px; font-weight: bold; margin-top: 10px; }
        .sub { font-size: 17px; margin-top: 10px; }
        .qr { margin: 46px auto 18px; }
        .scan { font-size: 26px; font-weight: bold; }
        .url { font-size: 13px; color: #6b6b6b; margin-top: 8px; }
        .foot { position: absolute; bottom: 36px; left: 0; right: 0; font-size: 13px; color: #6b6b6b; }
    </style>
</head>
<body>
    <div class="top">
        @if ($logo)
            <div style="background:#fff;display:inline-block;padding:10px 18px;border-radius:12px;"><img src="{{ $logo }}" style="height:70px;" alt=""></div>
        @else
            <div class="brand">{{ setting('restaurant_name') }}</div>
        @endif
        <div class="title">{{ setting('form_heading') }}</div>
        <div class="sub">Opening {{ opening_date_label() }}</div>
    </div>
    <div class="qr"><img src="{{ $svg }}" style="width:330px;height:330px;" alt="QR code"></div>
    <div class="scan">Scan to register &amp; claim your launch voucher</div>
    <div class="url">{{ $url }}</div>
    <div class="foot">{{ setting('restaurant_address') }}</div>
</body>
</html>
