<?php

namespace App\Http\Requests;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FlashSaleItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    public function rules(): array
    {
        /** @var FlashSale $campana */
        $campana = $this->route('oferta');

        return [
            'product_id' => [
                'required',
                Rule::exists('products', 'id'),
                Rule::unique('flash_sale_items')->where('flash_sale_id', $campana->id),
            ],
            'type' => ['required', Rule::in([FlashSaleItem::FIJO, FlashSaleItem::PORCENTAJE])],
            'value' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var FlashSale $campana */
            $campana = $this->route('oferta');
            $producto = Product::find($this->input('product_id'));

            if ($this->input('type') === FlashSaleItem::PORCENTAJE && $this->input('value') >= 100) {
                $validator->errors()->add('value', 'El descuento debe ser menor que 100 %.');
            }

            if ($this->input('type') === FlashSaleItem::FIJO && $this->input('value') >= $producto->price) {
                $validator->errors()->add('value', "El precio de oferta debe ser menor que el precio normal ({$producto->price}).");
            }

            if ($this->input('quantity') > $producto->stock) {
                $validator->errors()->add('quantity', "Solo hay {$producto->stock} unidades en stock.");
            }

            if ($this->input('per_customer_limit') > $this->input('quantity')) {
                $validator->errors()->add('per_customer_limit', 'El límite por cliente no puede superar las unidades en oferta.');
            }

            // Un producto no puede estar en dos campañas que se solapan.
            $choque = FlashSaleItem::where('product_id', $producto->id)
                ->where('flash_sale_id', '!=', $campana->id)
                ->whereHas('flashSale', fn ($q) => $q->solapanCon($campana->starts_at, $campana->ends_at))
                ->with('flashSale')
                ->first();

            if ($choque) {
                $validator->errors()->add('product_id', "Este producto ya está en la campaña «{$choque->flashSale->name}», que coincide en fechas.");
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'product_id' => 'producto',
            'type' => 'tipo',
            'value' => 'valor',
            'quantity' => 'unidades en oferta',
            'per_customer_limit' => 'límite por cliente',
        ];
    }

    public function messages(): array
    {
        return ['product_id.unique' => 'Este producto ya está en la campaña.'];
    }
}
