<?php

namespace App\Nafasi;

use App\Models\User;
use App\Nafasi\Models\MissingCase;
use App\Nafasi\Sms\Sender;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Missing-child alerts. Only a signed-in police or child-protection officer can issue one.
 * The public can read an active alert and send an anonymous sighting that only the issuing officer sees.
 * When a case ends, the photos, names and sightings are deleted at once.
 */
class Missing
{
    public function __construct(private Sender $sms) {}

    public static function enabled(): bool
    {
        return (bool) config('nafasi.missing.enabled');
    }

    public function issue(User $officer, array $data, ?UploadedFile $photo, ?UploadedFile $personPhoto): MissingCase
    {
        $ref = $this->ref();
        $case = new MissingCase;
        $case->forceFill([
            'ref' => $ref, 'user_id' => $officer->id, 'agency' => $officer->agency,
            'child_name' => $data['child_name'], 'age' => $data['age'] ?? null, 'description' => $data['description'] ?? null,
            'last_seen_place' => $data['last_seen_place'], 'last_seen_at' => $data['last_seen_at'] ?? null,
            'contact_phone' => $data['contact_phone'],
            'person_authorised' => (bool) ($data['person_authorised'] ?? false),
            'person_description' => ! empty($data['person_authorised']) ? ($data['person_description'] ?? null) : null,
            'photo_path' => $photo ? $this->storePhoto($photo, "{$ref}-child") : null,
            'person_photo_path' => $personPhoto && ! empty($data['person_authorised']) ? $this->storePhoto($personPhoto, "{$ref}-person") : null,
            'expires_at' => now()->addDays(config('nafasi.missing.default_days')), 'created_at' => now(),
        ])->save();

        return $case;
    }

    /** Re-encode so any location or camera data inside the picture is dropped, and the file is small. */
    public function storePhoto(UploadedFile $file, string $name): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        abort_unless($image, 422, 'That picture could not be read.');

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 900 / max($width, $height));

        if ($scale < 1) {
            $image = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));
        }

        ob_start();
        imagejpeg($image, null, 82);
        $jpeg = ob_get_clean();

        $path = "missing/{$name}.jpg";
        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }

    public function extend(MissingCase $case): bool
    {
        $limit = $case->created_at->copy()->addDays(config('nafasi.missing.max_days'));
        $new = $case->expires_at->copy()->addDays(7);

        if (! $case->isActive() || $new->gt($limit)) {
            return false;
        }

        $case->update(['expires_at' => $new]);

        return true;
    }

    /** Found, closed by the officer, or lapsed: delete everything personal now. */
    public function close(MissingCase $case, string $status): void
    {
        foreach ([$case->photo_path, $case->person_photo_path] as $path) {
            $path && Storage::disk('local')->delete($path);
        }

        $case->sightings()->delete();
        $case->forceFill([
            'status' => $status, 'closed_at' => now(), 'child_name' => null, 'description' => null, 'last_seen_place' => null,
            'person_description' => null, 'photo_path' => null, 'person_photo_path' => null, 'contact_phone' => '',
        ])->save();
    }

    public function expireOld(): int
    {
        $old = MissingCase::where('status', 'active')->where('expires_at', '<=', now())->get();
        $old->each(fn ($case) => $this->close($case, 'expired'));

        return $old->count();
    }

    /** Anonymous: nothing about the sender is stored. The officer is texted at most every ten minutes per case. */
    public function sighting(MissingCase $case, array $data): void
    {
        $case->sightings()->create(['place' => $data['place'], 'seen_when' => $data['seen_when'] ?? null, 'note' => $data['note'] ?? null] + ['created_at' => now()]);

        $phone = PhoneNumber::normalize($case->contact_phone);

        if ($phone && Cache::add("missing-sms:{$case->id}", 1, 600)) {
            $this->sms->send($phone, "NAFASI {$case->ref}: new sighting reported near {$data['place']}. Sign in to Nafasi to read it. Public reports are unverified.");
        }
    }

    private function ref(): string
    {
        do {
            $ref = collect(range(1, 6))->map(fn () => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)])->implode('');
        } while (MissingCase::where('ref', $ref)->exists());

        return $ref;
    }
}
