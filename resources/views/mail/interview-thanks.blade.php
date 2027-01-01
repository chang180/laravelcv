<!DOCTYPE html>
<html lang="zh-Hant-TW">
<body style="margin:0;padding:32px 20px;background:#ffffff;color:#15171a;font-family:'PingFang TC','Microsoft JhengHei',sans-serif;font-size:16px;line-height:1.7">
<div style="max-width:520px;margin:0 auto">
    <p style="margin:0 0 14px">{{ $greeting }}</p>
    @foreach ($lines as $line)
        <p style="margin:0 0 14px">{{ $line }}</p>
    @endforeach
    <p style="margin:28px 0 0;padding-top:16px;border-top:1px solid #d9dbdc;color:#5b6066;font-size:14px">{{ $notice }}</p>
</div>
</body>
</html>
