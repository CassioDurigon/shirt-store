@php($field = fn ($key, $default = '') => is_scalar($row[$key] ?? $default) ? ($row[$key] ?? $default) : $default)
<fieldset class="border rounded p-3 mb-3" data-order-item>
    <legend class="float-none w-auto px-2 h6">Item <span data-item-number>{{ is_numeric($index) ? $index + 1 : '' }}</span></legend>
    <div class="row g-3">
        <div class="col-12"><label class="form-label" for="item-{{ $index }}-supplier-url">Link do Yupoo</label><input class="form-control" id="item-{{ $index }}-supplier-url" name="items[{{ $index }}][supplier_url]" value="{{ $field('supplier_url') }}" type="url" required maxlength="2048" placeholder="https://fornecedor.x.yupoo.com/albums/123456"></div>
        <div class="col-md-6"><label class="form-label" for="item-{{ $index }}-name">Descrição da camisa</label><input class="form-control" id="item-{{ $index }}-name" name="items[{{ $index }}][name]" value="{{ $field('name') }}" required maxlength="255" placeholder="Ex.: Brasil 2026, modelo torcedor"></div>
        <div class="col-md-2"><label class="form-label" for="item-{{ $index }}-size">Tamanho</label><input class="form-control" id="item-{{ $index }}-size" name="items[{{ $index }}][size]" value="{{ $field('size') }}" required maxlength="50" placeholder="Ex.: G"></div>
        <div class="col-md-2"><label class="form-label" for="item-{{ $index }}-quantity">Quantidade</label><input class="form-control" id="item-{{ $index }}-quantity" name="items[{{ $index }}][quantity]" value="{{ $field('quantity', 1) }}" type="number" required min="1" max="999" step="1" data-item-quantity></div>
        <div class="col-md-2"><label class="form-label" for="item-{{ $index }}-price">Valor unitário (R$)</label><input class="form-control" id="item-{{ $index }}-price" name="items[{{ $index }}][unit_price]" value="{{ $field('unit_price') }}" inputmode="decimal" required pattern="[0-9]{1,5}([.,][0-9]{1,2})?" placeholder="149,90" data-item-price></div>
        <div class="col-md-5"><label class="form-label" for="item-{{ $index }}-custom-name">Nome personalizado · opcional</label><input class="form-control" id="item-{{ $index }}-custom-name" name="items[{{ $index }}][custom_name]" value="{{ $field('custom_name') }}" maxlength="30"></div>
        <div class="col-md-4"><label class="form-label" for="item-{{ $index }}-custom-number">Número personalizado · opcional</label><input class="form-control" id="item-{{ $index }}-custom-number" name="items[{{ $index }}][custom_number]" value="{{ $field('custom_number') }}" maxlength="3" inputmode="numeric" pattern="[0-9]{1,3}"></div>
        <div class="col-md-3 d-flex align-items-end"><button type="button" class="btn btn-outline-danger" data-remove-order-item>Remover item</button></div>
    </div>
</fieldset>
