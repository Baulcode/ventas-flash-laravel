<?php

namespace App\Http\Requests;

use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FlashSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('name', '')),
            'active' => $this->boolean('active'),
        ]);
    }

    public function rules(): array
    {
        $campana = $this->route('oferta');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('flash_sales', 'slug')->ignore($campana)],
            'description' => ['nullable', 'string', 'max:500'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'active' => ['boolean'],
        ];
    }

    /** Al mover las fechas, los productos de la campaña no pueden chocar con otra campaña. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $campana = $this->route('oferta');

            if (! $campana instanceof FlashSale || $validator->errors()->isNotEmpty()) {
                return;
            }

            $choque = FlashSaleItem::whereIn('product_id', $campana->items()->pluck('product_id'))
                ->where('flash_sale_id', '!=', $campana->id)
                ->whereHas('flashSale', fn ($q) => $q->solapanCon(Carbon::parse($this->input('starts_at')), Carbon::parse($this->input('ends_at'))))
                ->with('flashSale', 'product')
                ->first();

            if ($choque) {
                $validator->errors()->add('starts_at', "Con esas fechas, «{$choque->product->name}» coincidiría con la campaña «{$choque->flashSale->name}».");
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'starts_at' => 'inicio',
            'ends_at' => 'fin',
        ];
    }

    public function messages(): array
    {
        return ['ends_at.after' => 'La fecha de fin debe ser posterior a la de inicio.'];
    }
}
