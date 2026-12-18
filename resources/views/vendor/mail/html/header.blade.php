@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ rtrim(config('app.url'), '/') }}/app/icons/finwise-512.png" class="logo" alt="finWise">
</a>
</td>
</tr>
