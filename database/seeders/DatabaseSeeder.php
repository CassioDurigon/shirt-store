<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\OrderStatus;
use App\Models\ProductType;
use App\Models\Setting;
use App\Models\Size;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Camisa Torcedor', 'Camisa Player', 'Retrô', 'Kit Infantil', 'Shorts/Bermuda', 'Corta-vento/Casaco', 'NBA'] as $name) {
            ProductType::firstOrCreate(['name' => $name]);
        }
        foreach (['P', 'M', 'G', 'GG', '2XL', '3XL', '4XL', '16', '18', '20', '22', '24', '26', '28'] as $name) {
            Size::firstOrCreate(['name' => $name]);
        }
        foreach (['Pedido recebido', 'Aguardando contato', 'Aguardando pagamento', 'Pagamento confirmado', 'Pedido realizado ao fornecedor', 'Em produção/preparação', 'Enviado pelo fornecedor', 'Recebido no Brasil', 'Em preparação para entrega', 'Enviado ao cliente', 'Concluído', 'Cancelado'] as $i => $name) {
            OrderStatus::firstOrCreate(['name' => $name], ['is_initial' => $i === 0 && ! OrderStatus::where('is_initial', true)->exists()]);
        }
        foreach (['Clubes', 'Seleções', 'Clássicos', 'Infantil'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
        $settings = ['store_name' => 'Onze', 'store_phone' => '', 'store_whatsapp' => '', 'store_email' => '', 'personalization_price' => '0.00', 'yupoo_url' => config('shop.yupoo_url'), 'delivery_info' => 'Produtos sob encomenda. Prazo e frete serão combinados pelo WhatsApp antes do pagamento.', 'supplier_costs' => "Custos de referência em USD; não determinam o preço de venda.\nTorcedor: 1=15; 2=23; 3=32; 4=39; 5=45; a partir de 5: 9/unidade.\nRetrô 17; Player 15; Infantil 12; Shorts 9; Casaco 40; NBA 18.\nPersonalização +3; patch +1; 3XL +2; 4XL +2.\nFrete: 1 item +6; 2 +5; 3 +4; 4 +3; 5 ou mais grátis.", 'tax_estimates' => "Estimativas administrativas em BRL, sem cálculo tributário oficial.\n1 peça: 55–60; 2 peças: 80–90; 3–5: 95–135; 6–8: 140–180."];
        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
