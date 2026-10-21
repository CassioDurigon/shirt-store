<div class="mb-3">
    <label class="form-label" for="previous_price">Valor anterior (R$)<span class="text-muted fw-normal"> · opcional</span></label>
    <input class="form-control @error('previous_price') is-invalid @enderror" id="previous_price" name="previous_price" type="number" min="0.01" max="999999.99" step="0.01" value="{{ is_scalar(old('previous_price', $product->previous_price)) ? old('previous_price', $product->previous_price) : '' }}" aria-describedby="previous-price-help">
    @error('previous_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <p class="small text-muted mt-2" id="previous-price-help">Se preenchido, aparece riscado acima do valor atual nos destaques e no catálogo. Deixe em branco para ocultar.</p>
</div>
