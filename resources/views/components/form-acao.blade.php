@props(['action', 'metodo' => 'POST', 'confirmacao' => null])

<form method="POST" action="{{ $action }}" @if ($confirmacao) x-on:submit="confirm(@js($confirmacao)) || $event.preventDefault()" @endif>
    @csrf
    @method($metodo)
    {{ $slot }}
</form>
