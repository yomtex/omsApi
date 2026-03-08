<?php

namespace Database\Factories;

use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class KycVerificationFactory extends Factory
{
    protected $model = KycVerification::class;

    public function definition(): array
    {
        return [
            'id'                     => (string) Str::uuid(),
            'user_id'                => User::factory(),
            'email_verified'         => false,
            'phone_verified'         => false,
            'phone_number'           => null,
            'id_type'                => null,
            'id_number'              => null,
            'id_document_url'        => null,
            'id_verification_status' => 'pending',
            'id_verified_at'         => null,
            'id_rejected_reason'     => null,
            'selfie_url'             => null,
            'address_proof_url'      => null,
            'kyc_level'              => 0,
            'verified_by'            => null,
        ];
    }

    public function level1(): static
    {
        return $this->state([
            'email_verified' => true,
            'phone_verified' => true,
            'phone_number'   => fake()->phoneNumber(),
            'kyc_level'      => 1,
        ]);
    }

    public function level2(): static
    {
        return $this->level1()->state([
            'id_type'                => fake()->randomElement(['nin', 'bvn', 'passport', 'drivers_license']),
            'id_number'              => fake()->numerify('###########'),
            'id_document_url'        => fake()->imageUrl(),
            'id_verification_status' => 'approved',
            'id_verified_at'         => now(),
            'selfie_url'             => fake()->imageUrl(),
            'kyc_level'              => 2,
        ]);
    }

    public function level3(): static
    {
        return $this->level2()->state([
            'address_proof_url' => fake()->imageUrl(),
            'kyc_level'         => 3,
        ]);
    }
}
