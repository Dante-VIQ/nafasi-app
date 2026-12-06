<?php

namespace App\Livewire\Profile;

use Livewire\Component;
use App\Models\UserPreference;

class PreferencesManager extends Component
{
    public string $preferred_language = 'sw';
    public bool $sms_notifications = true;
    public bool $email_notifications = false;
    public bool $push_notifications = true;
    public bool $location_tracking = false;
    public string $emergency_contact_name = '';
    public string $emergency_contact_phone = '';
    public string $preferred_facility_type = '';
    public bool $saved = false;

public function mount(): void
{
    $prefs = UserPreference::forUser(auth()->id());
    $this->preferred_language = $prefs->preferred_language ?? 'sw';
    $this->sms_notifications = (bool) ($prefs->sms_notifications ?? true);
    $this->email_notifications = (bool) ($prefs->email_notifications ?? false);
    $this->push_notifications = (bool) ($prefs->push_notifications ?? true);
    $this->location_tracking = (bool) ($prefs->location_tracking ?? false);
    $this->emergency_contact_name = $prefs->emergency_contact_name ?? '';
    $this->emergency_contact_phone = $prefs->emergency_contact_phone ?? '';
    $this->preferred_facility_type = $prefs->preferred_facility_type ?? '';
}

    protected $rules = [
        'preferred_language'     => 'required|in:sw,en,sheng',
        'emergency_contact_phone' => 'nullable|string|max:20',
        'emergency_contact_name'  => 'nullable|string|max:255',
    ];

    public function save(): void
    {
        $this->validate();

        UserPreference::forUser(auth()->id())->update([
            'preferred_language'      => $this->preferred_language,
            'sms_notifications'       => $this->sms_notifications,
            'email_notifications'     => $this->email_notifications,
            'push_notifications'      => $this->push_notifications,
            'location_tracking'       => $this->location_tracking,
            'emergency_contact_name'  => $this->emergency_contact_name ?: null,
            'emergency_contact_phone' => $this->emergency_contact_phone ?: null,
            'preferred_facility_type' => $this->preferred_facility_type ?: null,
        ]);

        $this->saved = true;
        session()->flash('message', 'Preferences saved.');
    }

    public function render()
    {
        return view('livewire.profile.preferences-manager');
    }
}