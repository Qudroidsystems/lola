<?php

namespace App\Imports;

use App\Models\BioModel;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithValidation;

/**
 * Bulk staff creation from the template (Full Name, Email, Role, Password).
 * Ported from csskabba-portal; the role column must be one the importer is allowed to assign.
 */
class StaffUsersImport implements ToModel, WithStartRow, WithValidation, SkipsOnFailure, SkipsOnError
{
    use Importable, SkipsFailures, SkipsErrors;

    protected int $rowCounter = 0;
    protected array $created = [];
    protected array $skipped = [];

    /** @param string[] $allowedRoles */
    public function __construct(protected array $allowedRoles)
    {
    }

    public function model(array $row)
    {
        $this->rowCounter++;
        $line = $this->rowCounter + 1;

        $name     = trim((string) ($row[0] ?? ''));
        $email    = strtolower(trim((string) ($row[1] ?? '')));
        $role     = trim((string) ($row[2] ?? ''));
        $password = trim((string) ($row[3] ?? ''));

        if ($name === '' && $email === '' && $password === '') {
            return null; // blank row
        }
        if ($name === '' || $email === '' || $password === '') {
            $this->skipped[] = "Row {$line}: Name, Email and Password are required.";
            return null;
        }
        $match = collect($this->allowedRoles)->first(fn ($r) => strcasecmp($r, $role) === 0);
        if (!$match) {
            $this->skipped[] = "Row {$line}: role '{$role}' does not exist or you can't assign it.";
            return null;
        }
        if (strlen($password) < 8) {
            $this->skipped[] = "Row {$line}: password must be at least 8 characters.";
            return null;
        }
        if (User::where('email', $email)->exists()) {
            $this->skipped[] = "Row {$line}: {$email} already has an account.";
            return null;
        }

        $user = User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
            'role'     => 'admin',
        ]);
        $user->syncRoles([$match]);
        BioModel::updateOrCreate(['user_id' => $user->id], [
            'firstname' => explode(' ', $name)[0] ?? $name,
            'lastname'  => explode(' ', $name, 2)[1] ?? '',
        ]);

        $this->created[] = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $match];
        Log::info('Staff user imported', ['email' => $email, 'user_id' => $user->id, 'role' => $match]);

        return $user;
    }

    public function rules(): array
    {
        return [
            '0' => 'nullable|string|max:255',
            '1' => 'nullable|email|max:255',
            '3' => 'nullable|max:100',
        ];
    }

    public function customValidationMessages()
    {
        return ['1.email' => 'Email must be a valid email address.'];
    }

    public function startRow(): int
    {
        return 2;
    }

    public function getCreated(): array
    {
        return $this->created;
    }

    public function getSkipped(): array
    {
        return $this->skipped;
    }
}
