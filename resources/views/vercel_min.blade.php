@php $t = microtime(true); @endphp
<form method="POST">@csrf</form>
csrf-min done in {{ round((microtime(true) - $t) * 1000) }}ms
