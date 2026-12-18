<?php

namespace App\Models;

use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $staff_id
 * @property string $surname
 * @property string $first_name
 * @property string|null $other_names
 * @property string $gender
 * @property string $designation
 * @property string $grade_level
 * @property int $department_id
 * @property int|null $unit_id
 * @property string $employment_status
 * @property string|null $official_email
 * @property string|null $phone_number
 */
#[Fillable([
    'staff_id', 'surname', 'first_name', 'other_names', 'gender', 'designation',
    'grade_level', 'department_id', 'unit_id', 'employment_status',
    'official_email', 'phone_number',
])]
class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory;

    protected $table = 'staff';

    /**
     * Always store the staff ID trimmed and in capitals, so "nas/0042 "
     * and "NAS/0042" can never become two different records.
     *
     * @return Attribute<string, string>
     */
    protected function staffId(): Attribute
    {
        return Attribute::set(fn (string $value) => Str::upper(trim($value)));
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function fullName(): string
    {
        return trim("{$this->surname} {$this->first_name} {$this->other_names}");
    }
}
