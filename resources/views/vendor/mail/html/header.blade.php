@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ rtrim(config('app.url'), '/') }}/images/Logo_nobg.png" width="90" alt="ProjectLink logo" style="display:block; width:90px; max-width:100%; height:auto; border:0;">
</a>
</td>
</tr>
