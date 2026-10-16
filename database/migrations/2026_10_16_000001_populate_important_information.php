<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->updateOrInsert(['key' => 'delivery_info'], [
            'value' => <<<'TEXT'
Escolha suas camisas no catálogo, selecione o tamanho e, se quiser, personalize com nome e número. Adicione os itens ao carrinho e confira seu pedido.

Para finalizar, informe apenas seu nome e número do WhatsApp com DDD. Não é necessário fazer cadastro nem pagar no site.

Após o envio, entraremos em contato pelo WhatsApp para confirmar os itens e combinar a forma de entrega, os prazos, eventuais custos e a forma de pagamento.

Guarde o link de acompanhamento exibido ao finalizar para consultar as etapas do seu pedido.
TEXT,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve the store's editable information when rolling back.
    }
};
