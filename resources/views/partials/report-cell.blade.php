{{-- One App\Reports\Cell ($cell). --}}
@if ($cell['v'] === null || $cell['v'] === '')
@elseif ($cell['t'] === 'money')<x-amount :stored="$cell['v']" />
@elseif ($cell['t'] === 'pct')<span dir="ltr">{{ $cell['v'] }}%</span>
@elseif ($cell['url'])<a class="link" href="{{ $cell['url'] }}">@if ($cell['t'] === 'text')<bdi>{{ $cell['v'] }}</bdi>@else{{ $cell['v'] }}@endif</a>
@else{{ $cell['v'] }}
@endif
