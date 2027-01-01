<!DOCTYPE html>
<html lang="zh-Hant-TW">
<body style="margin:0;padding:32px 20px;background:#ffffff;color:#15171a;font-family:'PingFang TC','Microsoft JhengHei',sans-serif;font-size:16px;line-height:1.7">
<div style="max-width:520px;margin:0 auto">
    <p style="margin:0 0 24px;font-weight:bold;color:#d3261b">LaravelCV</p>
    @foreach ($lines as $line)
        <p style="margin:0 0 14px">{{ $line }}</p>
    @endforeach
    <p style="margin:28px 0"><a href="{{ $url }}" style="display:inline-block;padding:10px 20px;background:#d3261b;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:8px">查看訪談記錄</a></p>
    <p style="margin:0;padding-top:16px;border-top:1px solid #d9dbdc;color:#5b6066;font-size:14px">為了保護對方的隱私，信裡不列出公司、職缺與聯絡方式，請登入查看。這封信由系統發送，請勿回覆。</p>
</div>
</body>
</html>
