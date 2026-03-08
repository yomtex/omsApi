<?php namespace App\Http\Requests\Order;
use Illuminate\Foundation\Http\FormRequest;
class StoreOrderRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'product_id'        => 'required|uuid|exists:products,id',
            'seller_id'         => 'required|uuid|exists:users,id',
            'amount'            => 'required|numeric|min:0',
            'payment_reference' => 'nullable|string|max:255',
        ];
    }
}
