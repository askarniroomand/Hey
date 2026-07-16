<?php
/**
 * صفحه اصلی دامنه — هدایت به مستندات/پنل
 */
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hey API | DevDasht</title>
  <style>
    body{font-family:Tahoma,sans-serif;background:#f4f6fb;display:grid;place-items:center;min-height:100vh;margin:0}
    .card{background:#fff;padding:2rem 2.5rem;border-radius:20px;box-shadow:0 12px 40px rgba(124,77,255,.12);max-width:480px}
    h1{color:#7C4DFF;margin:0 0 .5rem}
    a{color:#5E35B1;display:block;margin:.4rem 0}
  </style>
</head>
<body>
  <div class="card">
    <h1>Hey · DevDasht</h1>
    <p>سرویس API و پنل مدیریت فعال است.</p>
    <a href="/api/v1/health">تست سلامت API</a>
    <a href="/api/swagger.html">مستندات Swagger</a>
    <a href="/admin/">ورود به پنل مدیریت</a>
  </div>
</body>
</html>
