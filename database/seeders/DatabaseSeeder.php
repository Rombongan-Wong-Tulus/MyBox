<?php

namespace Database\Seeders;

use App\Enums\QrStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Item;
use App\Models\QrCode;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->akun('Super Admin', 'superadmin@mybox.test', Role::SuperAdmin, null);

            $qrCodes = collect(range(1, 10))->map(fn () => QrCode::create([
                'token' => Str::random(32),
                'batch_code' => 'BATCH-DEMO',
            ]));

            $divisions = [
                ['name' => 'Teknologi Informasi', 'code' => 'TI', 'item' => 'Proyektor Epson', 'category' => 'Elektronik'],
                ['name' => 'Keuangan', 'code' => 'KEU', 'item' => 'Lemari Arsip', 'category' => 'Furnitur'],
            ];

            foreach ($divisions as $index => $data) {
                $division = Division::create(['name' => $data['name'], 'code' => $data['code']]);
                $slug = strtolower($data['code']);

                $this->akun("Admin {$data['code']}", "admin.{$slug}@mybox.test", Role::Admin, $division->id);
                $user = $this->akun("User {$data['code']}", "user.{$slug}@mybox.test", Role::User, $division->id);

                $qr = $qrCodes[$index];
                $qr->forceFill([
                    'status' => QrStatus::Active,
                    'claimed_by' => $user->id,
                    'claimed_at' => now(),
                ])->save();

                $item = Item::forceCreate([
                    'qr_code_id' => $qr->id,
                    'division_id' => $division->id,
                    'created_by' => $user->id,
                    'code' => "{$data['code']}-0001",
                    'name' => $data['item'],
                    'category' => $data['category'],
                    'condition' => 'Baik',
                    'location' => "Ruang {$data['code']}",
                    'description' => 'Data contoh dari seeder.',
                ]);

                AuditLog::create([
                    'actor_user_id' => $user->id,
                    'action' => 'CLAIM',
                    'target_type' => 'item',
                    'target_id' => $item->id,
                    'after_json' => $item->toArray(),
                ]);
            }
        });
    }

    private function akun(string $name, string $email, Role $role, ?int $divisionId): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'password', // otomatis di-hash oleh cast
            'role' => $role,
            'division_id' => $divisionId,
        ]);
    }
}
