@extends('layouts.app')
@section('title', 'Mensagem pronta')
@section('content')
<a href="{{ route('admin.orders') }}" class="btn btn-outline-primary btn-sm mb-3"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Voltar aos pedidos</a>
<h1 class="h2">Mensagem pronta para o fornecedor</h1>
<p class="text-muted">Confira o texto, copie e cole na conversa do fornecedor. O envio é feito por você no WhatsApp.</p>
<section class="surface p-4" data-supplier-message>
    <label class="form-label" for="supplier-message">Mensagem</label>
    <textarea class="form-control mb-3" id="supplier-message" rows="20" readonly>{{ $message }}</textarea>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary" data-copy-supplier-message>Copiar mensagem</button>
        <a class="btn btn-outline-primary" href="https://wa.me/?text={{ rawurlencode($message) }}" target="_blank" rel="noopener noreferrer">Abrir no WhatsApp</a>
    </div>
    <p class="small text-muted mt-3 mb-0" data-copy-feedback role="status">Para mensagens longas, prefira copiar e colar diretamente na conversa.</p>
</section>
@endsection
