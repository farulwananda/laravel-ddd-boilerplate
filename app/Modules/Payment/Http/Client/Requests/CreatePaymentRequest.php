<?php

namespace App\Modules\Payment\Http\Client\Requests;

use App\Modules\Payment\Domain\Enums\PaymentMethod;
use App\Modules\Payment\Domain\Enums\VirtualAccountBank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreatePaymentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'bank' => [
                Rule::requiredIf($this->input('method') === PaymentMethod::VirtualAccount->value),
                Rule::prohibitedIf($this->input('method') === PaymentMethod::Qris->value),
                Rule::enum(VirtualAccountBank::class),
            ],
        ];
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->validated('method'));
    }

    public function bank(): ?VirtualAccountBank
    {
        return $this->enum('bank', VirtualAccountBank::class);
    }
}
