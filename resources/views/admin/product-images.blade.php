@php
    $originalImages = $product->imageUrls();
    $previewImages = collect($originalImages)->mapWithKeys(fn ($url) => [$url => \App\Support\SupplierImageUrl::display($url)]);
@endphp
<fieldset data-image-editor data-previews="{{ $previewImages->toJson() }}">
    <legend class="h5">Fotos e vídeos</legend>
    <p class="form-text">Arraste para ordenar. A primeira foto será a capa. Use + para adicionar um link e salve o produto.</p>
    <div class="d-flex flex-wrap gap-3 mb-3" data-image-list></div>
    <div hidden data-media-add class="surface p-3 mb-3">
        <label for="additional-media-url" class="form-label">Link da foto ou vídeo</label>
        <input type="url" id="additional-media-url" data-media-url class="form-control" placeholder="https://...">
        <p class="form-text">Use o link direto do arquivo de imagem ou vídeo MP4, WebM ou OGV, acessível publicamente.</p>
        <p data-media-error class="text-danger small" role="alert"></p>
        <button type="button" class="btn btn-primary btn-sm" data-media-confirm>Adicionar</button>
        <button type="button" class="btn btn-light btn-sm" data-media-cancel>Cancelar</button>
    </div>
    <textarea hidden id="image_urls" name="image_urls">{{ old('image_urls', implode("\n", $originalImages)) }}</textarea>
</fieldset>
