<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps one default address per customer.
 *
 * Simple field updates can live in the controller. Default-flag changes touch
 * more than one row, so they belong in a transaction here.
 */
class AddressService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data): Address {
            // The first saved address is always the default. Later addresses
            // become default only when the form asks for it.
            $makeDefault = (bool) ($data['is_default'] ?? false)
                || ! $user->addresses()->exists();

            if ($makeDefault) {
                // Clear the previous default in the same transaction so the
                // customer never has two defaults, even if the insert fails.
                $this->clearDefault($user);
            }

            return $user->addresses()->create([
                ...$this->addressAttributes($data),
                'is_default' => $makeDefault,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Address $address, array $data): Address
    {
        return DB::transaction(function () use ($address, $data): Address {
            $makeDefault = (bool) ($data['is_default'] ?? false);

            if ($makeDefault) {
                $this->clearDefault($address->user, $address->id);
            }

            $address->update([
                ...$this->addressAttributes($data),
                // An unchecked box means "do not switch default to this row".
                // Keep the flag if this is the only address, or if it was already
                // default and the form did not choose another one.
                'is_default' => $makeDefault || ($address->is_default && ! $this->userHasOtherAddresses($address)),
            ]);

            // If this edit left the book with no default, promote another row.
            if (! $address->fresh()->is_default) {
                $this->ensureDefaultExists($address->user);
            }

            return $address->fresh();
        });
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $user = $address->user;
            $wasDefault = $address->is_default;

            $address->delete();

            // Checkout prefill uses the default address. Promote another row
            // when the deleted one was the default.
            if ($wasDefault) {
                $this->ensureDefaultExists($user);
            }
        });
    }

    public function setDefault(Address $address): Address
    {
        return DB::transaction(function () use ($address): Address {
            // Only one default is allowed, so the other rows are cleared first.
            $this->clearDefault($address->user, $address->id);
            $address->update(['is_default' => true]);

            return $address->fresh();
        });
    }

    /**
     * Save checkout fields into the address book when the shopper asked for it.
     *
     * @param  array<string, mixed>  $customer
     */
    public function saveFromCheckout(User $user, array $customer): ?Address
    {
        // Reuse a matching book entry instead of creating a duplicate when the
        // customer checks "Save this address" with details they already stored.
        $existing = $user->addresses()
            ->where('first_name', $customer['first_name'])
            ->where('last_name', $customer['last_name'])
            ->where('phone', $customer['phone'])
            ->where('address_line1', $customer['address_line1'])
            ->where('city', $customer['city'])
            ->where('postal_code', $customer['postal_code'])
            ->where('country', $customer['country'])
            ->first();

        if ($existing) {
            return $existing;
        }

        return $this->create($user, [
            'first_name' => $customer['first_name'],
            'last_name' => $customer['last_name'],
            'phone' => $customer['phone'],
            'address_line1' => $customer['address_line1'],
            'address_line2' => $customer['address_line2'] ?? null,
            'city' => $customer['city'],
            'state' => $customer['state'],
            'postal_code' => $customer['postal_code'],
            'country' => $customer['country'],
            'is_default' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function addressAttributes(array $data): array
    {
        return [
            'label' => $data['label'] ?? null,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'],
            'address_line1' => $data['address_line1'],
            'address_line2' => $data['address_line2'] ?? null,
            'city' => $data['city'],
            'state' => $data['state'],
            'postal_code' => $data['postal_code'],
            'country' => $data['country'],
        ];
    }

    private function clearDefault(User $user, ?int $exceptId = null): void
    {
        $user->addresses()
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->update(['is_default' => false]);
    }

    private function ensureDefaultExists(User $user): void
    {
        if ($user->addresses()->where('is_default', true)->exists()) {
            return;
        }

        // Prefer the newest remaining address when a default is missing.
        $next = $user->addresses()->latest('id')->first();
        $next?->update(['is_default' => true]);
    }

    private function userHasOtherAddresses(Address $address): bool
    {
        return $address->user->addresses()->where('id', '!=', $address->id)->exists();
    }
}
