@extends('layouts.app')
@section('title','Configurações')
@section('content')<h1 class="display-6 fw-semibold mb-4">Configurações da loja</h1><form method="post" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')<div class="row g-4"><section class="col-lg-9"><div class="surface p-4"><h2 class="h4 mb-4">Identidade e atendimento</h2>@foreach(['store_name'=>'Nome da loja','store_phone'=>'Telefone','store_whatsapp'=>'WhatsApp com país e DDD, só números','store_email'=>'E-mail','personalization_price'=>'Adicional de personalização R$'] as $key=>$label)<x-field :name="$key" :label="$label" :value="$settings[$key] ?? ''" :required="in_array($key,['store_name','personalization_price'])"/>@if($key === 'store_name')
<fieldset class="mb-4">
    <legend class="form-label">Ícone da loja (favicon)</legend>
    <p class="small text-muted">Escolha um ícone monocromático. Ele usará a cor primária da loja.</p>
    <div class="d-flex flex-wrap gap-2">
        @foreach(config('favicon.options') as $emoji => $label)
            <input class="btn-check" type="radio" name="favicon_emoji" id="favicon-{{ $loop->index }}" value="{{ $emoji }}" @checked(old('favicon_emoji', $settings['favicon_emoji'] ?? config('favicon.default')) === $emoji) required>
            <label class="btn btn-outline-primary fs-4 px-3 py-2" for="favicon-{{ $loop->index }}" title="{{ $label }}"><x-store-icon :icon="$emoji"/><span class="visually-hidden">{{ $label }}</span></label>
        @endforeach
    </div>
</fieldset>
<div class="mb-4">
    <label for="primary_color" class="form-label">Cor primária do site</label>
    <input type="color" class="form-control form-control-color" id="primary_color" name="primary_color" value="{{ is_string(old('primary_color')) && preg_match('/^#[0-9a-fA-F]{6}$/D', old('primary_color')) ? old('primary_color') : ($settings['primary_color'] ?? '#174c41') }}" required aria-describedby="primary-color-help">
    <p id="primary-color-help" class="small text-muted mt-2">Aplicada ao favicon, botões, links e seleções após salvar.</p>
</div>
@endif @endforeach<label class="form-label" for="delivery_info">Informações importantes</label><textarea class="form-control" name="delivery_info" id="delivery_info" rows="10" maxlength="2000" aria-describedby="important-info-help" required>{{ is_string(old('delivery_info')) ? old('delivery_info') : ($settings['delivery_info'] ?? '') }}</textarea><p id="important-info-help" class="small text-muted mt-2 mb-0">Este texto aparece na página inicial, após os tipos de camisa. Separe os parágrafos com uma linha em branco.</p></div></section></div><button class="btn btn-primary mt-4">Salvar configurações</button></form>@endsection
