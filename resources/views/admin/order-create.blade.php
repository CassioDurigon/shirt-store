@extends('layouts.app')
@section('title', 'Novo pedido manual')
@section('content')
@php
    $value = fn ($key, $default = '') => is_scalar(old($key, $default)) ? old($key, $default) : $default;
    $rows = old('items', [[]]);
    $rows = is_array($rows) ? array_slice(array_values($rows), 0, 50) : [[]];
@endphp
<a href="{{ route('admin.orders') }}" class="d-inline-block mb-3">Voltar aos pedidos</a>
<h1 class="display-6 fw-semibold">Novo pedido manual</h1>
<p class="text-muted mb-4">Registre uma venda direta. Descreva os itens e informe os valores combinados com o cliente.</p>
<form method="post" action="{{ route('admin.orders.store') }}" data-manual-order data-once>
    @csrf
    <input type="hidden" name="submission_key" value="{{ $value('submission_key', (string) \Illuminate\Support\Str::uuid()) }}">
    <section class="surface p-4 mb-4">
        <h2 class="h4 mb-3">Cliente</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="recipient">Nome do cliente</label><input class="form-control" id="recipient" name="recipient" value="{{ $value('recipient') }}" required minlength="3" maxlength="150" autocomplete="name"></div>
            <div class="col-md-6"><label class="form-label" for="phone">Telefone com DDD</label><input class="form-control" id="phone" name="phone" value="{{ $value('phone') }}" required maxlength="20" type="tel" autocomplete="tel" placeholder="(11) 99999-9999"></div>
            <div class="col-md-6"><label class="form-label" for="email">E-mail · opcional</label><input class="form-control" id="email" name="email" value="{{ $value('email') }}" type="email" maxlength="255" autocomplete="email"></div>
            <div class="col-md-6"><label class="form-label" for="status">Etapa do pedido</label><select class="form-select" id="status" name="status" required><option value="">Selecione uma etapa</option>@foreach($statuses as $status)<option value="{{ $status->id }}" @selected((string) $value('status', $statuses->firstWhere('is_initial', true)?->id ?? '') === (string) $status->id)>{{ $status->name }}</option>@endforeach</select></div>
        </div>
    </section>
    <section class="surface p-4 mb-4">
        <h2 class="h4">Itens da venda</h2>
        <p class="small text-muted">Não é necessário cadastrar o produto no catálogo. O valor unitário deve incluir personalização e outros adicionais combinados.</p>
        <div data-order-items>
            @foreach($rows ?: [[]] as $index => $row)
                @include('admin.partials.manual-order-item', ['index' => $index, 'row' => is_array($row) ? $row : []])
            @endforeach
        </div>
        <button type="button" class="btn btn-outline-primary" data-add-order-item>Adicionar item</button>
        <p class="text-end fw-semibold mt-3 mb-0">Total: <output data-order-total aria-live="polite">R$ 0,00</output></p>
    </section>
    <section class="surface p-4 mb-4">
        <label class="form-label" for="note">Observação interna · opcional</label>
        <textarea class="form-control" id="note" name="note" rows="3" maxlength="2000" placeholder="Forma de pagamento, entrega combinada ou outros detalhes da venda">{{ $value('note') }}</textarea>
        <p class="small text-muted mt-2 mb-0">A observação ficará no histórico, junto com o administrador responsável pelo cadastro.</p>
    </section>
    <button type="submit" class="btn btn-primary" @disabled($statuses->isEmpty())>Cadastrar pedido</button>
    <a href="{{ route('admin.orders') }}" class="btn btn-light">Cancelar</a>
    @if($statuses->isEmpty())<p class="text-danger mt-3">Cadastre uma etapa ativa em Status antes de registrar o pedido.</p>@endif
</form>
<template id="manual-order-item-template">@include('admin.partials.manual-order-item', ['index' => '__INDEX__', 'row' => []])</template>
@endsection
