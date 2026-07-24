<?php

namespace App\Services\CompanyData;

/**
 * Normalized company registry data, independent of which provider answered.
 */
final readonly class CompanyData
{
    public function __construct(
        public string $legalName,
        public ?string $tradeName = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $zip = null,
        public ?string $street = null,
        public ?string $number = null,
        public ?string $complement = null,
        public ?string $district = null,
        public ?string $city = null,
        public ?string $state = null,
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->legalName,
            'display_name' => $this->tradeName,
            'email' => $this->email,
            'phone' => $this->phone,
            'address_zip' => $this->zip,
            'address_street' => $this->street,
            'address_number' => $this->number,
            'address_complement' => $this->complement,
            'address_district' => $this->district,
            'address_city' => $this->city,
            'address_state' => $this->state,
        ];
    }
}
