<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Enums\ProviderType;
use App\Enums\RecordStatus;
use App\Enums\SubscriptionStatus;
use App\Models\User;
use App\Models\Subscription;
use App\Support\Billing\SubscriptionScheduler;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::beginTransaction();

        try {
            /* 1) USERS (use Eloquent so the 'password' => 'hashed' cast runs) */
            $providerUser = User::updateOrCreate(
                ['email' => 'provider@example.com'],
                array_filter([
                    'uuid'              => $this->col('users','uuid') ? (string) Str::uuid() : null,
                    'name'              => 'Demo Provider Admin',
                    'password'          => 'password', // auto-hashed by cast
                    'email_verified_at' => now(),
                    'role'              => $this->col('users','role') ? 'provider' : null,
                ])
            );

            $staffUser = User::updateOrCreate(
                ['email' => 'staff@example.com'],
                array_filter([
                    'uuid'              => $this->col('users','uuid') ? (string) Str::uuid() : null,
                    'name'              => 'Clinic Staff',
                    'password'          => 'password', // auto-hashed by cast
                    'email_verified_at' => now(),
                    'role'              => $this->col('users','role') ? 'staff' : null,
                ])
            );

            $patientUser = User::updateOrCreate(
                ['email' => 'patient@example.com'],
                array_filter([
                    'uuid'              => $this->col('users','uuid') ? (string) Str::uuid() : null,
                    'name'              => 'John Patient',
                    'password'          => 'password', // auto-hashed by cast
                    'email_verified_at' => now(),
                    'role'              => $this->col('users','role') ? 'patient' : null,
                ])
            );

            $providerUserId = $providerUser->id;
            $staffUserId    = $staffUser->id;
            $patientUserId  = $patientUser->id;

            /* 2) PROVIDER */
            $providerId = $this->insertRow('providers', array_filter([
                'uuid'          => $this->col('providers','uuid') ? (string) Str::uuid() : null,
                'name'          => 'Demo Provider',
                'code'          => $this->col('providers','code') ? strtoupper(Str::random(6)) : null,
                'type'          => ProviderType::Organization,
                'status'        => RecordStatus::Active,
                'owner_user_id' => $this->col('providers','owner_user_id') ? $providerUserId : null,
                'meta'          => $this->col('providers','meta') ? [
                    'addr_line1' => '123 Health St',
                    'city'       => 'Mumbai',
                    'phone'      => '+91-9876543210',
                ] : null,
            ]));

            if ($this->col('users','provider_id')) {
                // attach provider to both provider/staff users
                DB::table('users')->whereIn('id', [$providerUserId, $staffUserId])->update(['provider_id' => $providerId]);
            }

            /* 3) LOCATION */
            $locationId = null;
            if (Schema::hasTable('locations')) {
                $locationId = $this->insertRow('locations', array_filter([
                    'uuid'        => $this->col('locations','uuid') ? (string) Str::uuid() : null,
                    'provider_id' => $this->col('locations','provider_id') ? $providerId : null,
                    'name'        => 'Main Store',
                    'line1'       => $this->col('locations','line1') ? '123 Health St' : null,
                    'line2'       => $this->col('locations','line2') ? 'Suite 10' : null,
                    'city'        => $this->col('locations','city') ? 'Mumbai' : null,
                    'state'       => $this->col('locations','state') ? 'MH' : null,
                    'postal_code' => $this->col('locations','postal_code') ? '400053' : null,
                    'country'     => $this->col('locations','country') ? 'IN' : null,
                    'status'      => $this->col('locations','status') ? RecordStatus::Active : null,
                    'meta'        => $this->col('locations','meta') ? ['is_default' => true] : null,
                ]));
            }

            /* 4) STAFF ASSIGNMENT */
            if (Schema::hasTable('staff_assignments')) {
                $this->insertRow('staff_assignments', array_filter([
                    'uuid'        => $this->col('staff_assignments','uuid') ? (string) Str::uuid() : null,
                    'user_id'     => $staffUserId,
                    'provider_id' => $providerId,
                    'location_id' => $this->col('staff_assignments','location_id') ? $locationId : null,
                    'is_active'   => $this->col('staff_assignments','is_active') ? true : null,
                    'meta'        => $this->col('staff_assignments','meta') ? ['note' => 'Demo assignment'] : null,
                ]));
            }

            /* 5) PATIENT */
            $patientId = $this->insertRow('patients', array_filter([
                'uuid'                => $this->col('patients','uuid') ? (string) Str::uuid() : null,
                'user_id'             => $patientUserId,
                'primary_provider_id' => $this->col('patients','primary_provider_id') ? $providerId : null,
                'gender'              => $this->col('patients','gender') ? \App\Enums\GenderType::Other : null,
                'dob'                 => $this->col('patients','dob') ? now()->subYears(30)->toDateString() : null,
                'surgery_date'        => $this->col('patients','surgery_date') ? now()->addDays(10)->toDateString() : null,
                'phone'               => $this->col('patients','phone') ? '9876543210' : null,
                'code'                => $this->col('patients','code') ? strtoupper(Str::random(8)) : null,
                'status'              => $this->col('patients','status') ? RecordStatus::Active : null,
                'meta'                => $this->col('patients','meta') ? ['surgery_phase' => 'preop'] : null,
                'ship_line1'          => $this->col('patients','ship_line1') ? '123 Health St' : null,
                'ship_city'           => $this->col('patients','ship_city') ? 'Mumbai' : null,
                'ship_state'          => $this->col('patients','ship_state') ? 'MH' : null,
                'ship_postal_code'    => $this->col('patients','ship_postal_code') ? '400053' : null,
                'ship_country_code'   => $this->col('patients','ship_country_code') ? 'IN' : null,
            ]));

            /* 6) PRODUCT */
            $productId = $this->insertRow('products', array_filter([
                'uuid'        => $this->col('products','uuid') ? (string) Str::uuid() : null,
                'name'        => 'Post-Op Supplement 30ct',
                'sku'         => $this->col('products','sku') ? 'SUPP-30' : null,
                'status'      => $this->col('products','status') ? RecordStatus::Active : null,
                'unit'        => $this->col('products','unit') ? 'bottle' : null,
                'provider_id' => $this->col('products','provider_id') ? $providerId : null,
                'meta'        => $this->col('products','meta') ? ['dosage' => '1 tab/day'] : null,
            ]));

            /* 7) INVENTORY */
            if (Schema::hasTable('inventories')) {
                $this->insertRow('inventories', array_filter([
                    'uuid'        => $this->col('inventories','uuid') ? (string) Str::uuid() : null,
                    'provider_id' => $this->col('inventories','provider_id') ? $providerId : null,
                    'product_id'  => $this->col('inventories','product_id') ? $productId : null,
                    'location_id' => $this->col('inventories','location_id') ? $locationId : null,
                    'on_hand'     => $this->col('inventories','on_hand') ? 5 : null,
                    'status'      => $this->col('inventories','status') ? RecordStatus::Active : null,
                    'meta'        => $this->col('inventories','meta') ? ['batch' => 'D-001'] : null,
                ]));
            }

            /* 8) SUBSCRIPTION */
            $surgeryDate    = now()->addDays(10)->toDateString();  // for demo
            $preopOffset    = 10;                                  // starts 10 days before surgery
            $durationMonths = 4;                                   // min 4; change as you like
            $cadenceMonths  = 1;

            $temp = new Subscription([
                'surgery_date'      => $surgeryDate,
                'preop_offset_days' => $preopOffset,
                'duration_months'   => $durationMonths,
                'cadence_months'    => $cadenceMonths,
            ]);

            $next = SubscriptionScheduler::computeNext($temp, now());
            
            $this->insertRow('subscriptions', array_filter([
                'uuid'                 => $this->col('subscriptions','uuid') ? (string) Str::uuid() : null,
                'patient_id'           => $patientId,
                'product_id'           => $this->col('subscriptions','product_id') ? $productId : null,
                'provider_id'          => $providerId,
                'surgery_date'         => $this->col('subscriptions','surgery_date') ? $surgeryDate : null,
                'preop_offset_days'    => $this->col('subscriptions','preop_offset_days') ? $preopOffset : null,
                'duration_months'      => $this->col('subscriptions','duration_months') ? $durationMonths : null,
                'cadence_months'       => $this->col('subscriptions','cadence_months') ? $cadenceMonths : null,
                'qty'                  => $this->col('subscriptions','qty') ? 1 : null,
                'unit_price_cents'     => $this->col('subscriptions','unit_price_cents') ? 1500 : null,
                'discount_type'        => $this->col('subscriptions','discount_type') ? null : null,
                'discount_value_cents' => $this->col('subscriptions','discount_value_cents') ? 0 : null,
                'discount_value_bps'   => $this->col('subscriptions','discount_value_bps') ? 0 : null,
                'next_renewal_at'      => $this->col('subscriptions','next_renewal_at') ? $next : null,
                'last_renewed_at'      => $this->col('subscriptions','last_renewed_at') ? null : null,
                'completed_at'         => $this->col('subscriptions','completed_at') ? null : null,
                'auto_renew'           => $this->col('subscriptions','auto_renew') ? true : null,
                'notifications_enabled'=> $this->col('subscriptions','notifications_enabled') ? true : null,
                'status'               => SubscriptionStatus::Active,
                'meta'                 => $this->col('subscriptions','meta') ? ['plan_label' => 'Monthly'] : null,
            ]));

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /* ---------------- helpers ---------------- */

    private function col(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }

    private function insertRow(string $table, array $data): int
    {
        // Convert enums & arrays
        foreach ($data as $k => $v) {
            if ($v instanceof \UnitEnum) $data[$k] = $v->value;
            elseif (is_array($v))       $data[$k] = json_encode($v);
        }

        // Defensive: if ever called for 'users', hash the password
        if ($table === 'users' && isset($data['password'])) {
            $pw = (string) $data['password'];
            // If not already a bcrypt hash, hash it
            if (!preg_match('/^\$2y\$\d{2}\$[A-Za-z0-9\.\/]{53}$/', $pw)) {
                $data['password'] = Hash::make($pw);
            }
        }

        $cols = Schema::getColumnListing($table);
        $filtered = array_intersect_key($data, array_flip($cols));

        $now = now();
        if (in_array('created_at', $cols) && !isset($filtered['created_at'])) $filtered['created_at'] = $now;
        if (in_array('updated_at', $cols) && !isset($filtered['updated_at'])) $filtered['updated_at'] = $now;

        return (int) DB::table($table)->insertGetId($filtered);
    }
}
