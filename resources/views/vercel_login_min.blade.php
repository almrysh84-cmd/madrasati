<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>login min</title></head>
<body>
<form method="POST" action="{{ route('login') }}">
@csrf
<input type="hidden" name="type" value="{{ $type }}">
<input type="email" name="email" placeholder="email">
<input type="password" name="password" placeholder="password">
<button type="submit">دخول</button>
</form>
</body></html>
