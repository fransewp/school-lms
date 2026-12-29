<?php

namespace App\Support;

use App\Models\School;
use App\Models\SchoolBranding;
use App\Models\SchoolSetting;

class TenantContext
{
    private ?School $school = null;

    private ?SchoolBranding $branding = null;

    /** @var array<string, mixed>|null */
    private ?array $settings = null;

    public function setSchool(?School $school): void
    {
        $this->school = $school;
        $this->branding = null;
        $this->settings = null;
    }

    public function school(): ?School
    {
        return $this->school;
    }

    public function id(): ?int
    {
        return $this->school?->id ? (int) $this->school->id : null;
    }

    public function hasTenant(): bool
    {
        return $this->school !== null;
    }

    public function branding(): ?SchoolBranding
    {
        if (! $this->school) {
            return null;
        }

        if ($this->branding === null) {
            $this->branding = SchoolBranding::where('school_id', $this->school->id)->first();
        }

        return $this->branding;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        if (! $this->school) {
            return $default;
        }

        if ($this->settings === null) {
            $this->settings = SchoolSetting::where('school_id', $this->school->id)
                ->pluck('value', 'key')
                ->toArray();
        }

        return $this->settings[$key] ?? $default;
    }

    public function locale(): string
    {
        $locale = (string) $this->setting('locale', config('app.locale', 'id'));

        return in_array($locale, ['id', 'en'], true) ? $locale : 'id';
    }

    public function clear(): void
    {
        $this->school = null;
        $this->branding = null;
        $this->settings = null;
    }
}
