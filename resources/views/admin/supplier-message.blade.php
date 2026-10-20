@extends('layouts.app')
@section('title', 'Mensagem ao fornecedor')
@section('content')
@php($value = fn ($key, $default = '') => is_scalar(old($key, $default)) ? old($key, $default) : '')
<a href="{{ route('admin.orders') }}" class="btn btn-outline-primary btn-sm mb-3"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Voltar aos pedidos</a>
<h1 class="h2">Mensagem ao fornecedor</h1>
<p class="text-muted">Confira os links dos itens e informe o destinatário. Todos os pedidos selecionados irão na mesma mensagem, com um único endereço de entrega.</p>
<form method="post" action="{{ route('admin.orders.supplier.store') }}">
    @csrf
    <section class="surface p-4 mb-4">
        <h2 class="h4 mb-3">Itens selecionados</h2>
        @foreach($orders as $order)
            <input type="hidden" name="orders[]" value="{{ $order->id }}">
            <h3 class="h6 mt-3">Pedido {{ $order->number }} · {{ $order->recipient }}</h3>
            @foreach($order->items as $item)
                <div class="border-bottom pb-3 mb-3">
                    <p class="mb-1">{{ $item->name }} · Tamanho {{ $item->size }} · {{ $item->quantity }} peça(s)</p>
                    @if(filled($item->custom_name) || filled($item->custom_number))<p class="small mb-2">Personalização: {{ $item->custom_name }} {{ $item->custom_number }}</p>@endif
                    <label class="form-label small" for="link-{{ $item->id }}">Link do Yupoo</label>
                    <input class="form-control" type="url" id="link-{{ $item->id }}" name="links[{{ $item->id }}]" value="{{ $value('links.'.$item->id, $links[$item->id] ?? $item->supplier_url ?? $item->product?->supplier?->url ?? '') }}" required maxlength="2048" placeholder="https://fornecedor.x.yupoo.com/albums/123456">
                </div>
            @endforeach
        @endforeach
    </section>
    <section class="surface p-4 mb-4" data-supplier-recipient>
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><h2 class="h4 mb-0">Destinatário da remessa</h2><button class="btn btn-sm btn-outline-secondary" type="button" data-clear-recipient>Usar outro destinatário</button></div>
        @if($recipient && !$errors->any())<p class="small text-muted">Preenchemos os últimos dados salvos por você. Confira antes de gerar a mensagem.</p>@endif
        <div class="row g-3">
            @foreach($fields as $field => $label)
                <div class="{{ $field === 'address' ? 'col-12' : 'col-md-6' }}">
                    <label class="form-label" for="recipient-{{ $field }}">{{ ucfirst($label) }}</label>
                    <input class="form-control" id="recipient-{{ $field }}" name="recipient[{{ $field }}]" value="{{ $value('recipient.'.$field, $recipient[$field] ?? '') }}" type="{{ $field === 'email' ? 'email' : ($field === 'phone' ? 'tel' : 'text') }}" required maxlength="{{ ['name' => 150, 'state' => 100, 'city' => 150, 'address' => 500, 'phone' => 25, 'postal_code' => 9, 'cpf' => 14, 'email' => 255][$field] }}" @if(in_array($field, ['cpf', 'postal_code'])) inputmode="numeric" @endif @if($field === 'address') placeholder="Rua, número, bairro e complemento" @endif>
                </div>
            @endforeach
        </div>
        <input type="hidden" name="save_recipient" value="0">
        <div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="save_recipient" id="save-recipient" value="1" @checked($value('save_recipient', $saveRecipient ?? '1') === '1')><label class="form-check-label" for="save-recipient">Salvar estes dados para os próximos pedidos</label></div>
    </section>
    <button class="btn btn-primary" type="submit">Gerar mensagem do WhatsApp</button>
</form>
@endsection
