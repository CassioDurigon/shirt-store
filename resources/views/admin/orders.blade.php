@extends('layouts.app')
@section('title', 'Pedidos')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h1 class="display-6 fw-semibold mb-0">Pedidos</h1>
    <a class="btn btn-primary" href="{{ route('admin.orders.create') }}">Novo pedido manual</a>
</div>
<form class="row g-2 mb-4">
    <div class="col-md-4"><label class="form-label" for="q">Buscar pedidos</label><input class="form-control" id="q" name="q" value="{{ request('q') }}" placeholder="Número, destinatário ou e-mail"></div>
    <div class="col-md-3"><label class="form-label" for="scope">Situação</label><select class="form-select" id="scope" name="scope">@foreach(['open' => 'Em aberto', 'closed' => 'Fechados', 'all' => 'Todos'] as $key => $label)<option value="{{ $key }}" @selected($scope === $key)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="status">Etapa</label><select class="form-select" id="status" name="status"><option value="">Todas as etapas</option>@foreach($statuses as $status)<option value="{{ $status->id }}" @selected(request('status') == $status->id)>{{ $status->name }}</option>@endforeach</select></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Buscar</button></div>
</form>
<form method="post" action="{{ route('admin.orders.bulk') }}" data-order-selection>
    @csrf
    <section class="surface p-3 mb-3" aria-label="Ações dos pedidos selecionados">
        <p class="mb-2"><strong data-selection-count aria-live="polite">0 pedidos selecionados</strong> <span class="small text-muted">· A seleção vale para esta página.</span></p>
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label" for="bulk-status">Mudar para a etapa</label><select class="form-select" id="bulk-status" name="status"><option value="">Selecione uma etapa</option>@foreach($statuses->where('active', true) as $status)<option value="{{ $status->id }}">{{ $status->name }}{{ $status->is_closed ? ' (fecha o pedido)' : '' }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="bulk-note">Observação interna · opcional</label><input class="form-control" id="bulk-note" name="note" maxlength="2000"></div>
            <div class="col-md-auto"><button class="btn btn-primary" type="submit" name="action" value="status" data-selection-action>Alterar status</button></div>
            <div class="col-md-auto"><button class="btn btn-outline-primary" type="submit" name="action" value="supplier" data-selection-action>Montar mensagem ao fornecedor</button></div>
        </div>
    </section>
    <div class="surface table-responsive"><table class="table mb-0 align-middle">
        <thead><tr><th><input class="form-check-input" type="checkbox" data-select-all aria-label="Selecionar todos os pedidos desta página"></th><th>Pedido</th><th>Destinatário</th><th>Etapa</th><th>Total</th><th>Recebido</th></tr></thead>
        <tbody>@forelse($orders as $order)<tr>
            <td><input class="form-check-input" type="checkbox" name="orders[]" value="{{ $order->id }}" data-select-order aria-label="Selecionar pedido {{ $order->number }}"><input type="hidden" name="expected[{{ $order->id }}]" value="{{ $order->order_status_id }}"></td>
            <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a></td><td>{{ $order->recipient }}</td>
            <td>{{ $order->status->name }}@if($order->status->is_closed)<span class="badge text-bg-secondary ms-1">Fechado</span>@endif</td>
            <td><x-price :cents="\App\Support\Money::cents($order->total)"/></td><td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
        </tr>@empty<tr><td colspan="6">Nenhum pedido encontrado.</td></tr>@endforelse</tbody>
    </table></div>
</form>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
