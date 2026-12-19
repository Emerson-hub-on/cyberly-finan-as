@props(['action', 'confirmacao', 'titulo' => 'Excluir'])

<form method="POST" action="{{ $action }}" x-data x-on:submit="confirm(@js($confirmacao)) || $event.preventDefault()" {{ $attributes }}>
    @csrf
    @method('DELETE')
    <x-botao-icone icone="trash" :titulo="$titulo" perigo />
</form>
