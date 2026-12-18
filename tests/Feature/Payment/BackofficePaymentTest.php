<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Payment\Domain\Models\Payment;

it('shows the gateway payload only on the payment detail', function () {
    $payment = Payment::factory()->create(['gateway_payload' => ['responseCode' => '2002700']]);
    $admin = User::factory()->withRole(Role::Admin)->create();

    $this->actingAsApi($admin)->getJson('/api/backoffice/v1/payments')
        ->assertOk()
        ->assertJsonMissingPath('data.0.gateway_payload');

    $this->actingAsApi($admin)->getJson("/api/backoffice/v1/payments/{$payment->public_id}")
        ->assertOk()
        ->assertJsonPath('data.gateway_payload.responseCode', '2002700');
});

it('does not expose another customer payment on the client API', function () {
    $payment = Payment::factory()->create();

    $this->actingAsApi(User::factory()->create())
        ->getJson("/api/v1/payments/{$payment->public_id}")
        ->assertForbidden();
});
