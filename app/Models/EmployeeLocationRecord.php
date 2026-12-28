<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'recorded_at', 'location_type', 'location_name', 'address', 'activity_type', 'activity_title', 'activity_description', 'started_at', 'ended_at', 'latitude', 'longitude', 'entered_by', 'updated_by', 'deleted_by', 'source'])]
class EmployeeLocationRecord extends Model
{
    use SoftDeletes;

    /**
     * Where DTI Bohol staff carry out their work. Saved records keep these exact values,
     * so renaming one also needs a migration that updates the existing records.
     */
    public const LOCATION_TYPES = ['Office', 'Negosyo Center', 'Meeting Room', 'LGU / Government Office', 'Client Site', 'Training / Event Venue', 'Field Work', 'Other'];

    /**
     * DTI Bohol work activities shown in My Activity and the admin Staff Locator. Saved records
     * keep these exact values, so renaming one also needs a migration that updates the existing records.
     */
    public const ACTIVITY_TYPES = [
        'Meeting',
        'Client Meeting',
        'Travel',
        'Training / Seminar',
        'Business Counseling',
        'Business Name Registration',
        'Price and Supply Monitoring',
        'Fair Trade Enforcement',
        'Consumer Assistance',
        'Trade Fair / Exhibit',
        'MSME Project Monitoring',
        'Office Work',
        'Documentation',
        'Other',
    ];

    /**
     * Get the calendar color group for this record: travel (green), meeting (yellow), or other (blue).
     *
     * @return 'travel'|'meeting'|'other'
     */
    public function calendarCategory(): string
    {
        return match (true) {
            $this->activity_type === 'Travel' => 'travel',
            in_array($this->activity_type, ['Meeting', 'Client Meeting'], true), $this->location_type === 'Meeting Room' => 'meeting',
            default => 'other',
        };
    }

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
