<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountVerificationEmailService;
use App\Services\ProfilePictureService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AccountProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        abort_unless($user && ($user->isStudent() || $user->isCounselor() || $user->isAdmin()), 403);

        if ($user->isStudent()) {
            return redirect()->to(route('student.settings').'#profile');
        }

        return view('account.profile.edit', compact('user'));
    }

    public function update(Request $request, ProfilePictureService $pictures)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user && ($user->isStudent() || $user->isCounselor() || $user->isAdmin()), 403);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
            'profile_picture' => [
                'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp', 'max:5120',
            ],
            'remove_profile_picture' => ['sometimes', 'boolean'],
        ];

        if (! $user->isStudent()) {
            $rules['specialization'] = ['nullable', 'string', 'max:160'];
            $rules['years_of_experience'] = ['nullable', 'integer', 'min:0', 'max:60'];
            $rules['availability_schedule'] = ['nullable', 'string', 'max:255'];
            $rules['professional_profile'] = ['nullable', 'array'];
            $rules['professional_profile.education'] = ['nullable', 'string', 'max:2000'];
            $rules['professional_profile.qualification_claims'] = ['nullable', 'string', 'max:1500'];
            $rules['professional_profile.department'] = ['nullable', 'string', 'max:160'];
            $rules['professional_profile.professional_contact_email'] = [
                'nullable', 'email:rfc', 'max:255', 'regex:/^[^@\s]+@minsu\.edu\.ph$/i',
            ];
            $rules['professional_profile.service_types'] = ['nullable', 'array', 'max:4'];
            $rules['professional_profile.service_types.*'] = ['string', 'in:academic_guidance,student_wellbeing,referral_support,appointment_consultation'];
            $rules['professional_profile.areas_of_support'] = ['nullable', 'string', 'max:640'];
            $rules['professional_profile.consultation_methods'] = ['nullable', 'array', 'max:3'];
            $rules['professional_profile.consultation_methods.*'] = ['string', 'in:in_person,secure_chat,scheduled_video'];
            $rules['professional_profile.scope_limitations'] = ['nullable', 'string', 'max:1200'];
        }

        $validated = $request->validate($rules, [
            'profile_picture.image' => 'Choose a valid JPEG, PNG, or WebP image.',
            'profile_picture.mimetypes' => 'Choose a valid JPEG, PNG, or WebP image.',
            'profile_picture.max' => 'Profile photos must be 5 MB or smaller.',
        ]);

        $newPath = null;
        if ($request->hasFile('profile_picture')) {
            try {
                $newPath = $pictures->store($request->file('profile_picture'), $user);
            } catch (ValidationException $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                report($exception);

                return back()->withErrors([
                    'profile_picture' => 'The photo could not be saved. Please try again.',
                ])->withInput();
            }
        }

        $previousPath = $user->profile_picture;
        $user->name = trim($validated['name']);
        $user->bio = filled($validated['bio'] ?? null) ? trim($validated['bio']) : null;

        if (! $user->isStudent()) {
            $user->specialization = filled($validated['specialization'] ?? null)
                ? trim($validated['specialization'])
                : null;
            $user->years_of_experience = $validated['years_of_experience'] ?? null;
            $user->availability_schedule = filled($validated['availability_schedule'] ?? null)
                ? trim($validated['availability_schedule'])
                : null;

            $previousProfessionalProfile = (array) ($user->professional_profile ?? []);
            $submittedProfessionalProfile = (array) ($validated['professional_profile'] ?? []);
            $professionalProfile = array_merge($previousProfessionalProfile, [
                'education' => filled($submittedProfessionalProfile['education'] ?? null) ? trim($submittedProfessionalProfile['education']) : null,
                'qualification_claims' => filled($submittedProfessionalProfile['qualification_claims'] ?? null) ? trim($submittedProfessionalProfile['qualification_claims']) : null,
                'department' => filled($submittedProfessionalProfile['department'] ?? null) ? trim($submittedProfessionalProfile['department']) : null,
                'professional_contact_email' => filled($submittedProfessionalProfile['professional_contact_email'] ?? null)
                    ? mb_strtolower(trim($submittedProfessionalProfile['professional_contact_email']))
                    : null,
                'service_types' => array_values(array_unique(array_filter((array) ($submittedProfessionalProfile['service_types'] ?? [])))),
                'areas_of_support' => array_values(array_unique(array_filter(array_map(
                    static fn ($area) => mb_substr(trim($area), 0, 80),
                    preg_split('/\R/u', (string) ($submittedProfessionalProfile['areas_of_support'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [],
                )))),
                'consultation_methods' => array_values(array_unique(array_filter((array) ($submittedProfessionalProfile['consultation_methods'] ?? [])))),
                'scope_limitations' => filled($submittedProfessionalProfile['scope_limitations'] ?? null) ? trim($submittedProfessionalProfile['scope_limitations']) : null,
            ]);
            // Staff may edit their own public profile text, but cannot add or alter a verified credential marker.
            $user->professional_profile = $professionalProfile;
        }

        if ($newPath !== null) {
            $user->profile_picture = $newPath;
        } elseif ($request->boolean('remove_profile_picture')) {
            $user->profile_picture = null;
        }

        try {
            $user->save();
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $pictures->delete($user, $newPath);
            }

            throw $exception;
        }

        if ($previousPath !== $user->profile_picture) {
            $pictures->delete($user, $previousPath);
        }

        return back()->with('success', 'Profile changes saved.');
    }

    /** Change only the private notification address; the institutional login stays untouched. */
    public function updateNotificationEmail(Request $request, AccountVerificationEmailService $emails)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user && ($user->isCounselor() || $user->isAdmin()), 403);

        $validated = $request->validate([
            'notification_email' => [
                'required', 'email:rfc', 'max:255',
                'regex:/^[^@\s]+@(?:gmail\.com|googlemail\.com)$/i',
            ],
            'notification_email_enabled' => ['sometimes', 'boolean'],
            'current_password' => ['required', 'current_password'],
        ], [
            'notification_email.regex' => 'Use a personal Gmail address ending in gmail.com or googlemail.com.',
        ]);

        $newEmail = mb_strtolower(trim($validated['notification_email']));
        if (mb_strtolower((string) $user->email) === $newEmail
            || mb_strtolower((string) $user->institutional_email) === $newEmail) {
            return back()->withErrors([
                'notification_email' => 'Use a separate personal Gmail address, not your institutional sign-in email.',
            ])->withInput($request->except('current_password'));
        }

        if (! $emails->transportConfigured()) {
            return back()->with('warning', 'Email delivery is not configured, so the address was not changed.');
        }

        $changed = false;
        DB::transaction(function () use ($user, $newEmail, $validated, &$changed): void {
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $changed = mb_strtolower((string) $locked->notification_email) !== $newEmail;

            if ($changed) {
                $locked->forceFill([
                    'notification_email' => $newEmail,
                    'notification_email_verified_at' => null,
                    'notification_email_enabled' => array_key_exists('notification_email_enabled', $validated)
                        ? (bool) $validated['notification_email_enabled']
                        : true,
                    'verification_email_delivery_status' => 'not_requested',
                ])->save();

                // A code issued for a prior destination must never verify the new one.
                $verification = $locked->verificationEmail()->lockForUpdate()->first();
                if ($verification) {
                    $verification->forceFill([
                        'code_hash' => null,
                        'expires_at' => null,
                        'attempts' => 0,
                        'last_sent_at' => null,
                        'verified_at' => null,
                    ])->save();
                }
            } elseif (array_key_exists('notification_email_enabled', $validated)) {
                $enabled = (bool) $validated['notification_email_enabled'];
                if ($enabled && ! $locked->notification_email_verified_at) {
                    throw ValidationException::withMessages([
                        'notification_email_enabled' => 'Verify this Gmail address before enabling email notifications.',
                    ]);
                }
                $locked->forceFill(['notification_email_enabled' => $enabled])->save();
            }
        });

        if ($changed) {
            $result = $emails->resendCode($user->fresh());
            return match ($result['status']) {
                'queued' => back()->with('success', 'A verification code was queued. Email notifications will start after you verify this Gmail address.'),
                'cooldown' => back()->with('warning', 'Please wait '.$result['retry_after'].' seconds before requesting another verification code.'),
                'not_configured' => back()->with('warning', 'Mail delivery is temporarily unavailable. The address is saved but remains unverified.'),
                default => back()->with('warning', 'The address is saved but the verification email could not be queued.'),
            };
        }

        return back()->with('success', 'Notification email preferences saved.');
    }

    public function picture(Request $request, User $user)
    {
        $actor = $request->user();
        $path = (string) $user->profile_picture;
        $ownedPattern = '#\Aprofile-pictures/'.preg_quote((string) $user->getKey(), '#').'/[0-9a-f-]{36}\.(?:jpg|png|webp)\z#i';

        abort_unless(preg_match($ownedPattern, $path) === 1, 404);
        $isOwner = (int) $actor->getKey() === (int) $user->getKey();
        $mayViewStaffPhoto = ! $user->isStudent()
            && (bool) $user->is_active
            && $user->isApproved();
        abort_unless($isOwner || $mayViewStaffPhoto, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => abort(404),
        };

        return response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store, max-age=0',
            'Vary' => 'Cookie',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
