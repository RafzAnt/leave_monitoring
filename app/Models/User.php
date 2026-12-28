<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'first_name', 'middle_name', 'last_name', 'username', 'email', 'password', 'role', 'employee_id', 'office', 'position', 'profile_photo_path', 'active', 'vacation_balance', 'sick_balance', 'special_balance'])]
#[Hidden(['password', 'admin_issued_password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Words that belong to the surname that follows them, such as "Dela" in "Dela Cruz".
     */
    private const SURNAME_PARTICLES = ['da', 'das', 'de', 'del', 'dela', 'delas', 'della', 'delos', 'den', 'der', 'di', 'dos', 'du', 'la', 'las', 'los', 'san', 'santa', 'santo', 'sta', 'sto', 'van', 'von'];

    private const NAME_SUFFIXES = ['jr', 'sr', 'ii', 'iii', 'iv', 'v'];

    /**
     * Keep the full name in step with the separate first, middle, and last names, so every
     * page that shows the full name stays correct after the name parts are edited.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty(['first_name', 'middle_name', 'last_name']) && filled($user->first_name) && filled($user->last_name)) {
                $user->name = collect([$user->first_name, $user->middle_name, $user->last_name])
                    ->map(fn (?string $namePart): string => trim((string) $namePart))
                    ->filter()
                    ->join(' ');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'admin_issued_password' => 'encrypted',
            'active' => 'boolean',
            'vacation_balance' => 'decimal:2',
            'sick_balance' => 'decimal:2',
            'special_balance' => 'decimal:2',
        ];
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function locationRecords(): HasMany
    {
        return $this->hasMany(EmployeeLocationRecord::class);
    }

    public function latestLocationRecord(): HasOne
    {
        return $this->hasOne(EmployeeLocationRecord::class)->latestOfMany('recorded_at');
    }

    /**
     * Suggest the next free DTI employee ID, one after the highest "DTI-0042"-style ID in use
     * (IDs written without the hyphen, like "DTI0042", count too). Other formats such as
     * "VII-BHL-147" are left alone, so the admin can still enter an existing official ID.
     */
    public static function nextEmployeeId(): string
    {
        $highestNumber = self::query()
            ->where('employee_id', 'like', 'DTI%')
            ->pluck('employee_id')
            ->map(fn (string $employeeId): ?int => preg_match('/^DTI-?(\d+)$/i', $employeeId, $matches) === 1 ? (int) $matches[1] : null)
            ->filter()
            ->max() ?? 0;

        do {
            $employeeId = sprintf('DTI-%04d', ++$highestNumber);
        } while (self::query()->where('employee_id', $employeeId)->exists());

        return $employeeId;
    }

    /**
     * The (Last) (First) (Middle) names for CS Form No. 6 and the name fields of the account forms.
     *
     * Accounts saved with separate first, middle, and last names use them as entered. Older
     * accounts that only have a full name have it split by {@see self::namePartsFromFullName()}.
     *
     * @return array{last: string, first: string, middle: string}
     */
    public function leaveFormNameParts(): array
    {
        if (filled($this->first_name) && filled($this->last_name)) {
            return [
                'last' => (string) $this->last_name,
                'first' => (string) $this->first_name,
                'middle' => (string) $this->middle_name,
            ];
        }

        return self::namePartsFromFullName((string) $this->name);
    }

    /**
     * Split a full name into last, first, and middle names.
     *
     * Names are written as "First [Second] Middle Last" (e.g. "Jerome John Jumawan Gabin"),
     * or as "Last, First Middle". Surname particles stay with their surname and suffixes
     * such as "Jr." stay with the first name.
     *
     * @return array{last: string, first: string, middle: string}
     */
    public static function namePartsFromFullName(string $name): array
    {
        $fullName = trim((string) preg_replace('/\s+/u', ' ', $name));
        $nameParts = ['last' => '', 'first' => '', 'middle' => ''];

        if ($fullName === '') {
            return $nameParts;
        }

        if (str_contains($fullName, ',')) {
            [$lastName, $givenNames] = array_map('trim', explode(',', $fullName, 2));
            $givenNameGroups = self::groupNameWords($givenNames);
            $nameParts['last'] = $lastName;
            $nameParts['middle'] = count($givenNameGroups) > 1 ? (string) array_pop($givenNameGroups) : '';
            $nameParts['first'] = implode(' ', $givenNameGroups);

            return $nameParts;
        }

        $nameGroups = self::groupNameWords($fullName);
        $suffixes = [];
        while (count($nameGroups) > 1 && self::isNameSuffix((string) end($nameGroups))) {
            array_unshift($suffixes, array_pop($nameGroups));
        }

        if (count($nameGroups) > 1) {
            $nameParts['last'] = (string) array_pop($nameGroups);
        }
        if (count($nameGroups) > 1) {
            $nameParts['middle'] = (string) array_pop($nameGroups);
        }
        $nameParts['first'] = implode(' ', [...$nameGroups, ...$suffixes]);

        return $nameParts;
    }

    /**
     * Break a name into words, keeping surname particles attached to the word that follows them.
     *
     * @return list<string>
     */
    private static function groupNameWords(string $name): array
    {
        $groups = [];
        $pendingParticles = [];

        foreach (preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (in_array(mb_strtolower(rtrim($word, '.')), self::SURNAME_PARTICLES, true)) {
                $pendingParticles[] = $word;

                continue;
            }

            $groups[] = implode(' ', [...$pendingParticles, $word]);
            $pendingParticles = [];
        }

        if ($pendingParticles !== []) {
            $groups[] = implode(' ', $pendingParticles);
        }

        return $groups;
    }

    private static function isNameSuffix(string $word): bool
    {
        return in_array(mb_strtolower(rtrim($word, '.')), self::NAME_SUFFIXES, true);
    }
}
