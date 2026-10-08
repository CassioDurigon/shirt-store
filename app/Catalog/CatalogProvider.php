<?php

namespace App\Catalog;

interface CatalogProvider
{
    public function getAlbums(): array;

    public function getAlbum(string $id): array;
}
