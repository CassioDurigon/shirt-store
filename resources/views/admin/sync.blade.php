@extends('layouts.app')
@section('title','Importação')
@section('content')
<p class="eyebrow">Catálogo do fornecedor</p>
<h1 class="display-6 fw-semibold">Importação</h1>
<p class="text-muted">Importe produtos do Yupoo para revisar antes de publicar. Dados comerciais existentes são preservados.</p>
<div class="glass-card p-4 my-4">
    <form method="post" action="{{ route('admin.sync.store') }}" data-once>
        @csrf
        <x-field name="yupoo_url" label="URL do catálogo Yupoo" type="url" :value="$parameters['yupoo_url']" required/>
        <div class="row g-3">
            @foreach(['sync_albums'=>['Quantidade de produtos por lote',1,10000,'Máximo de álbuns processados nesta execução.'], 'sync_pages'=>['Limite de páginas do catálogo',1,100,'Precisa abranger todo o catálogo. Para o catálogo atual, utilize 100.'], 'sync_delay_ms'=>['Intervalo entre consultas (ms)',0,5000,'0 ms remove a espera entre consultas. Intervalos menores podem aumentar falhas por limite do fornecedor.']] as $name=>$field)
            <div class="col-md-4">
                <label class="form-label" for="{{ $name }}">{{ $field[0] }}</label>
                <input class="form-control @error($name) is-invalid @enderror" type="number" id="{{ $name }}" name="{{ $name }}" min="{{ $field[1] }}" max="{{ $field[2] }}" step="1" value="{{ old($name,$parameters[$name]) }}" required>
                @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
                <p class="form-text">{{ $field[3] }}</p>
            </div>
            @endforeach
        </div>
        <p class="small text-muted">A importação continua em segundo plano mesmo ao fechar esta página. Os parâmetros ficam salvos para a próxima visita. Produtos já importados são contabilizados e ignorados; o limite do lote vale apenas para novos produtos.</p>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-primary" type="submit"><i class="bi bi-arrow-repeat me-2"></i>Importar agora</button>
            <a class="btn btn-outline-primary" href="{{ route('admin.products',['published'=>0]) }}">Revisar pendências</a>
        </div>
    </form>
</div>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h4 mb-0">Histórico de importações</h2>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.sync') }}">Atualizar histórico</a>
</div>
@forelse($logs as $log)
<section class="surface p-4 mb-3">
    <div class="d-flex justify-content-between"><strong>{{ $log->created_at->format('d/m/Y H:i') }}</strong><span class="badge badge-soft">{{ ['queued'=>'Na fila','running'=>'Em andamento','success'=>'Concluída','partial'=>'Parcial','failed'=>'Falhou'][$log->status] ?? $log->status }}</span></div>
    @if(in_array($log->status,['queued','running']))
        <p class="small text-muted mt-3">Processamento em segundo plano. Atualize o histórico para acompanhar os contadores.</p>
    @endif
        <div class="row g-3 my-2">@foreach(['found'=>'Encontrados','skipped'=>'Já importados (ignorados)','added'=>'Novos nesta execução','updated'=>'Atualizados','unchanged'=>'Sem alterações','missing'=>'Não encontrados','errors'=>'Erros'] as $f=>$label)<div class="col-6 col-md-2"><div class="fs-4 fw-semibold">{{ $log->$f }}</div><small class="text-muted">{{ $label }}</small></div>@endforeach</div>
    <p class="small text-muted">Dos encontrados: {{ $log->skipped + $log->added }} importados; {{ max(0, $log->found - $log->skipped - $log->added) }} ainda não importados.</p>
    @foreach($log->messages ?? [] as $message)<p class="small mb-1">{{ $message }}</p>@endforeach
</section>
@empty
<x-empty title="Nenhuma importação" text="Configure os parâmetros acima e execute a primeira importação."/>
@endforelse
{{ $logs->links() }}
@endsection