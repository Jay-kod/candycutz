<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Shared\Enums\UserRole;
use App\Models\Barber;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class CreateBarber
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Barber
    {
        Gate::authorize('manage-barber-accounts');

        $password = ! empty($data['password']) ? $data['password'] : 'BarberPass123!';
        $email = $data['email'];

        $existing = User::where('email', $email)->first();
        if ($existing) {
            abort(409, 'A user with this email already exists');
        }

        return DB::transaction(function () use ($data, $email, $password): Barber {
            $user = new User([
                'name' => $data['name'],
                'email' => $email,
                'password' => Hash::make($password),
                'phone' => $data['phone'] ?? null,
            ]);
            $user->role = UserRole::barber;
            $user->is_active = true;
            $user->save();

            $specialties = $data['specialties'] ?? [];
            if (is_string($specialties)) {
                $specialties = array_filter(array_map('trim', explode(',', $specialties)));
            }

            $barber = Barber::create([
                'user_id' => $user->id,
                'bio' => $data['bio'] ?? null,
                'specialties' => $specialties,
                'years_experience' => $data['experience_years'] ?? 3,
                'status' => $data['status'] ?? 'active',
                'bank_name' => $data['bank_name'] ?? null,
                'account_name' => $data['account_name'] ?? null,
                'account_number' => $data['account_number'] ?? null,
                'is_available' => true,
                'rating' => 5.0,
            ]);

            for ($d = 0; $d < 7; $d++) {
                WorkingHour::create([
                    'barber_id' => $barber->id,
                    'day_of_week' => $d,
                    'open_time' => '08:00:00',
                    'close_time' => '19:00:00',
                    'is_closed' => false,
                ]);
            }

            return $barber->load(['user', 'workingHours']);
        });
    }
}
