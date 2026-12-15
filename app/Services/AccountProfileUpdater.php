<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AcademicCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Applies the account/participant edit form as a strictly whitelisted change
 * set. The form is shared by CELP staff and the CSA Director, so authorization
 * and no-op detection must live on the server rather than in JavaScript only.
 */
class AccountProfileUpdater
{
    private const PROFILE_CONFLICT_MESSAGE = 'This participant profile was changed by another authorized user. Your changes were not saved. Review the latest values before trying again.';

    private const SLOW_OPERATION_MS = 3000;

    /**
     * Update an account profile and return the existing edit-screen redirect.
     * The route performs the page-level can_edit_account check before calling
     * this service; all field-level permissions are enforced here as well.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $startedAt = hrtime(true);
        $timings = [];
        $actor = $request->user();
        $canChangeEmail = can_change_account_identity($actor, $user);
        $canChangeName = can_change_account_identity($actor, $user);
        $canChangeContactNumber = can_change_contact_number($actor, $user);
        $canChangeOrganizationProfile = $user->role !== 'participant';
        $canChangeOrganizationLogo = in_array($user->role, User::ORGANIZATION_LOGO_ROLES, true);
        $canChangeOrganizationDescription = in_array($user->role, User::ORGANIZATION_PROFILE_ROLES, true);
        $editingAcademics = $user->role === 'participant'
            && $request->hasAny(array_merge(['academic_details'], AcademicCatalog::PROFILE_FIELDS));

        $trimBeforeValidation = [
            'email', 'email_confirmation', 'id_number', 'first_name', 'middle_name',
            'last_name', 'suffix', 'mobile_number', 'organization_name', 'org_acronym', 'office_acronym', 'org_description',
        ];
        $trimmedInput = [];
        foreach ($trimBeforeValidation as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $trimmedInput[$field] = trim($request->input($field));
            }
        }
        if ($trimmedInput !== []) {
            $request->merge($trimmedInput);
        }
        if ($user->role === 'student_org' && array_key_exists('org_acronym', $trimmedInput)) {
            $request->merge(['org_acronym' => strtoupper($trimmedInput['org_acronym'])]);
        }
        if (in_array($user->role, User::OFFICE_ACCOUNT_ROLES, true) && array_key_exists('office_acronym', $trimmedInput)) {
            $request->merge(['office_acronym' => strtoupper($trimmedInput['office_acronym'])]);
        }

        if ($editingAcademics) {
            abort_unless(AcademicCatalog::canManage($actor), 403, 'Only CELP staff can update participant academic details.');
            $request->merge(app(AcademicCatalog::class)->normalize($request->only(AcademicCatalog::PROFILE_FIELDS), $user));
        }

        $rules = [];
        if ($canChangeOrganizationProfile) {
            $rules += [
                'organization_name' => 'nullable|string|max:255',
                'org_acronym' => $user->role === 'student_org' ? [
                    'required', 'string', 'max:32',
                    Rule::unique('users', 'org_acronym')
                        ->where(fn ($query) => $query->where('role', 'student_org'))
                        ->ignore($user->id),
                ] : 'nullable|string|max:32',
                'office_acronym' => in_array($user->role, User::OFFICE_ACCOUNT_ROLES, true)
                    ? 'nullable|string|max:32' : 'prohibited',
            ];
        }
        $rules['org_description'] = $canChangeOrganizationDescription ? 'nullable|string|max:300' : 'prohibited';
        $rules += $canChangeOrganizationLogo
            ? [
                'org_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
                'remove_org_logo' => 'nullable|boolean',
            ]
            : [
                'org_logo' => 'prohibited',
                'remove_org_logo' => 'prohibited',
            ];
        if ($editingAcademics) {
            $rules += app(AcademicCatalog::class)->rules($request->all(), $user);
        }

        if ($user->role === 'participant') {
            $rules['id_number'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'id_number')->ignore($user->id),
            ];
        }

        if ($canChangeEmail) {
            $emailChanged = is_string($request->input('email'))
                && strcasecmp($user->email, trim($request->input('email'))) !== 0;
            $rules['email'] = [
                'required',
                $emailChanged ? 'email:rfc,dns' : 'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ];
            if ($emailChanged) {
                $rules['email'][] = 'confirmed';
            }
            if ($domains = allowed_account_email_domains()) {
                $rules['email'][] = 'ends_with:'.implode(',', array_map(fn ($domain) => '@'.$domain, $domains));
            }
        }

        if ($canChangeName) {
            $rules += [
                'first_name' => 'required|string|max:255',
                'middle_name' => 'nullable|string|max:255',
                'last_name' => 'nullable|string|max:255',
                'suffix' => 'nullable|string|max:50',
            ];
        }

        $rules['mobile_number'] = $canChangeContactNumber
            ? [
                'nullable',
                'string',
                'max:24',
                function ($attribute, $value, $fail) use ($user): void {
                    $raw = trim((string) $value);
                    if ($raw === '') {
                        return;
                    }

                    $normalized = app(MobileNumberVerificationService::class)->normalize($raw);
                    if (! $normalized) {
                        $fail('Enter a valid Philippine mobile number starting with 9.');

                        return;
                    }

                    if (User::query()
                        ->where('mobile_number', $normalized)
                        ->whereKeyNot($user->getKey())
                        ->exists()) {
                        $fail('This contact number is already associated with another account.');
                    }
                },
            ]
            : 'prohibited';

        $validationStartedAt = hrtime(true);
        $validated = $request->validate($rules, [
            'email.email' => 'Please enter a valid email address.',
            'email.confirmed' => 'The two email addresses do not match. Please retype it to confirm.',
            'email.ends_with' => 'This account must use an email address from an allowed domain.',
            'email.unique' => 'That email address is already registered to another account.',
            'id_number.required' => 'Please enter the participant’s institutional ID number.',
            'id_number.unique' => 'That ID number is already assigned to another account.',
            'participant_type.required' => 'Choose Participant.',
            'affiliation.in' => 'Choose a college, department or office from the academic list.',
            'program.in' => 'Choose a program belonging to the selected college or department.',
        ]);
        $timings['validation_ms'] = $this->elapsedMilliseconds($validationStartedAt);

        $profileVersion = trim((string) $request->input('_profile_version', ''));
        if ($profileVersion !== '' && $user->fresh()?->updated_at?->toISOString() !== $profileVersion) {
            return $this->conflictResponse($user);
        }

        $previousEmail = $user->email;
        $previousName = $user->name;
        $editableFields = [];
        $mobileNumberChanged = false;
        $trimmedOrNull = static function (mixed $value): ?string {
            $value = is_string($value) ? trim($value) : $value;

            return $value === null || $value === '' ? null : (string) $value;
        };

        if ($canChangeName) {
            $firstName = trim((string) $validated['first_name']);
            $middleName = array_key_exists('middle_name', $validated)
                ? $trimmedOrNull($validated['middle_name'])
                : $user->middle_name;
            $lastName = array_key_exists('last_name', $validated)
                ? $trimmedOrNull($validated['last_name'])
                : $user->last_name;
            $suffix = array_key_exists('suffix', $validated)
                ? $trimmedOrNull($validated['suffix'])
                : $user->suffix;
            $nameInputsChanged = $firstName !== trim((string) ($user->first_name ?: $user->name))
                || $middleName !== $trimmedOrNull($user->middle_name)
                || $lastName !== $trimmedOrNull($user->last_name)
                || $suffix !== $trimmedOrNull($user->suffix);
            $newName = implode(' ', array_filter(
                [$firstName, $middleName, $lastName, $suffix],
                static fn ($part) => $part !== null && $part !== ''
            ));

            if ($nameInputsChanged) {
                $user->fill([
                    'first_name' => $firstName,
                    'middle_name' => $middleName,
                    'last_name' => $lastName,
                    'suffix' => $suffix,
                    'name' => $newName,
                ]);
            }
            $editableFields = array_merge($editableFields, ['first_name', 'middle_name', 'last_name', 'suffix', 'name']);
        }

        if ($canChangeEmail && array_key_exists('email', $validated)) {
            $newEmail = trim($validated['email']);
            if (strcasecmp((string) $previousEmail, $newEmail) !== 0) {
                $user->email = $newEmail;
                $user->email_verified_at = null;
            }
            $editableFields[] = 'email';
        }

        if ($canChangeContactNumber && array_key_exists('mobile_number', $validated)) {
            $rawMobileNumber = trim((string) $validated['mobile_number']);
            $normalizedMobileNumber = $rawMobileNumber === ''
                ? null
                : app(MobileNumberVerificationService::class)->normalize($rawMobileNumber);

            $mobileNumberChanged = $normalizedMobileNumber !== $user->mobile_number;
            if ($mobileNumberChanged) {
                $user->mobile_number = $normalizedMobileNumber;
                $user->mobile_number_verified_at = null;
                $editableFields = array_merge($editableFields, ['mobile_number', 'mobile_number_verified_at']);
            }
        }

        if ($user->role === 'participant') {
            $user->id_number = trim($validated['id_number']);
            $editableFields[] = 'id_number';
        }

        if ($editingAcademics) {
            $user->fill(AcademicCatalog::profile($validated));
            $editableFields = array_merge($editableFields, AcademicCatalog::PROFILE_FIELDS);
        }

        if ($canChangeOrganizationProfile) {
            if ($request->has('organization_name')) {
                $user->organization_name = $trimmedOrNull($validated['organization_name'] ?? null);
                $editableFields[] = 'organization_name';
            }
            if ($request->has('org_acronym')) {
                $user->org_acronym = $trimmedOrNull($validated['org_acronym'] ?? null);
                $editableFields[] = 'org_acronym';
            }
            if (array_key_exists('office_acronym', $validated)) {
                $user->office_acronym = $trimmedOrNull($validated['office_acronym'] ?? null);
                $editableFields[] = 'office_acronym';
            }
            if ($canChangeOrganizationDescription && $request->has('org_description')) {
                $user->org_description = $trimmedOrNull($validated['org_description'] ?? null);
                $editableFields[] = 'org_description';
            }
        }

        $oldLogoPath = null;
        $newLogoPath = null;
        $hasLogoData = $canChangeOrganizationLogo && Schema::hasColumn('users', 'org_logo_data');
        if ($canChangeOrganizationLogo && $request->hasFile('org_logo')) {
            $oldLogoPath = $user->org_logo;
            if ($hasLogoData) {
                $user->org_logo = null;
                $user->org_logo_data = User::imageDatabaseValue($request->file('org_logo')->get());
                $user->org_logo_mime = $request->file('org_logo')->getMimeType();
                $editableFields = array_merge($editableFields, ['org_logo', 'org_logo_data', 'org_logo_mime']);
            } else {
                try {
                    $newLogoPath = $request->file('org_logo')->store('org_logos', 'public');
                } catch (Throwable $e) {
                    report($e);

                    return redirect()->route('users.edit', $user)
                        ->with('error', 'Unable to update participant profile. Please try again.');
                }
                if (! is_string($newLogoPath) || $newLogoPath === '') {
                    return redirect()->route('users.edit', $user)
                        ->with('error', 'Unable to update participant profile. Please try again.');
                }
                $user->org_logo = $newLogoPath;
                $editableFields[] = 'org_logo';
            }
        } elseif ($canChangeOrganizationLogo && $request->boolean('remove_org_logo')) {
            $hasExistingLogo = filled($user->org_logo)
                || ($hasLogoData && $user->org_logo_data !== null);
            if ($hasExistingLogo) {
                $oldLogoPath = $user->org_logo;
                $user->org_logo = null;
                if ($hasLogoData) {
                    $user->org_logo_data = null;
                    $user->org_logo_mime = null;
                    $editableFields = array_merge($editableFields, ['org_logo', 'org_logo_data', 'org_logo_mime']);
                } else {
                    $editableFields[] = 'org_logo';
                }
            }
        }

        $editableFields = array_values(array_unique($editableFields));
        if (! $user->isDirty($editableFields)) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }

            return redirect()->route('users.edit', $user)
                ->with('status', 'No changes detected.');
        }

        $dirtyBeforeSave = $user->getDirty();
        $dirtyEditable = array_intersect_key($dirtyBeforeSave, array_flip($editableFields));
        if ($dirtyEditable === []) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }

            return redirect()->route('users.edit', $user)
                ->with('status', 'No changes detected.');
        }

        $requestedValues = [];
        foreach (array_keys($dirtyEditable) as $field) {
            $requestedValues[$field] = $user->getAttribute($field);
        }

        $nameFields = ['name', 'first_name', 'middle_name', 'last_name', 'suffix'];
        $academicChanged = $editingAcademics && $user->isDirty(AcademicCatalog::PROFILE_FIELDS);
        $idNumberChanged = $user->role === 'participant' && $user->isDirty('id_number');
        $emailChanged = $canChangeEmail && $user->isDirty('email');
        $nameChanged = $canChangeName && $user->isDirty($nameFields);
        $mobileNumberChanged = $mobileNumberChanged && $user->isDirty('mobile_number');
        $sensitiveAuditFields = [
            'email', 'id_number', 'password', 'password_confirmation', 'remember_token',
            'mfa_secret', 'email_verified_at', 'org_logo', 'org_logo_data', 'org_logo_mime',
            'profile_photo_path', 'profile_photo_data', 'profile_photo_mime',
            'mobile_number', 'mobile_number_verified_at',
        ];
        $auditChanges = [];
        foreach (array_keys($dirtyEditable) as $field) {
            if (in_array($field, $sensitiveAuditFields, true)) {
                continue;
            }

            $auditChanges[$field] = [
                'previous' => $user->getRawOriginal($field),
                'updated' => $user->getAttribute($field),
            ];
        }

        $createAudit = static function (string $action, string $summary, User $subject, array $context = []) use ($actor): void {
            AuditLog::create([
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_role' => $actor->role,
                'action' => $action,
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'subject_label' => $subject->name,
                'summary' => $summary,
                'context' => $context ?: null,
            ]);
        };

        $transactionStartedAt = hrtime(true);
        try {
            DB::transaction(function () use (
                $user,
                $editableFields,
                $dirtyEditable,
                $auditChanges,
                $requestedValues,
                $profileVersion,
                $createAudit,
                $academicChanged,
                $idNumberChanged,
                $nameChanged,
                $emailChanged,
                $mobileNumberChanged,
                $nameFields,
                $previousName,
                &$timings,
            ): void {
                // Use the submitted timestamp as an optimistic concurrency
                // check. A blocking row lock can leave the browser waiting for
                // the database lock timeout when another request is open.
                $currentUser = User::query()->findOrFail($user->getKey());
                if ($profileVersion !== '' && $currentUser->updated_at?->toISOString() !== $profileVersion) {
                    throw new \RuntimeException(self::PROFILE_CONFLICT_MESSAGE);
                }

                $currentUser->fill($requestedValues);
                if ($emailChanged) {
                    $currentUser->email_verified_at = null;
                }
                if ($mobileNumberChanged) {
                    $currentUser->mobile_number_verified_at = null;
                }

                if ($mobileNumberChanged) {
                    $createAudit(
                        'account.mobile_number_changed',
                        "Changed the contact number for {$currentUser->name}.",
                        $currentUser,
                        ['verified' => false]
                    );
                }

                $profileSaveStartedAt = hrtime(true);
                if (! $currentUser->save()) {
                    throw new \RuntimeException('The participant profile could not be saved.');
                }
                $timings['profile_save_ms'] = $this->elapsedMilliseconds($profileSaveStartedAt);
                if (! $currentUser->wasChanged($editableFields)) {
                    throw new \RuntimeException('The participant profile was not changed.');
                }

                $auditStartedAt = hrtime(true);
                $profileAction = $currentUser->role === 'participant'
                    ? 'account.participant_profile_updated'
                    : 'account.profile_updated';
                $createAudit(
                    $profileAction,
                    $currentUser->role === 'participant'
                        ? "Updated the participant profile for {$currentUser->name}."
                        : "Updated the account profile for {$currentUser->name}.",
                    $currentUser,
                    [
                        'participant_id' => $currentUser->getKey(),
                        'modified_fields' => array_keys($dirtyEditable),
                        'changes' => $auditChanges,
                    ]
                );

                if ($academicChanged) {
                    $createAudit('account.academic_details_changed', 'Updated participant academic details for '.$currentUser->name.'.', $currentUser, [
                        'modified_fields' => array_values(array_intersect(AcademicCatalog::PROFILE_FIELDS, array_keys($dirtyEditable))),
                    ]);
                }

                if ($idNumberChanged) {
                    $createAudit(
                        'account.participant_id_changed',
                        "Updated the participant ID number for {$currentUser->name}.",
                        $currentUser,
                        ['role' => $currentUser->role]
                    );
                }

                if ($nameChanged) {
                    $createAudit(
                        'account.name_changed',
                        "Changed the account name from {$previousName} to {$currentUser->name}.",
                        $currentUser,
                        ['role' => $currentUser->role, 'modified_fields' => array_values(array_intersect($nameFields, array_keys($dirtyEditable)))]
                    );
                }

                if ($emailChanged) {
                    $createAudit(
                        'account.email_changed',
                        "Changed the sign-in email for {$currentUser->name}.",
                        $currentUser,
                        ['role' => $currentUser->role, 'modified_fields' => ['email']]
                    );
                }
                $timings['audit_ms'] = $this->elapsedMilliseconds($auditStartedAt);
            });
            $timings['transaction_ms'] = $this->elapsedMilliseconds($transactionStartedAt);
        } catch (Throwable $e) {
            if ($newLogoPath) {
                Storage::disk('public')->delete($newLogoPath);
            }
            if ($e instanceof \RuntimeException && $e->getMessage() === self::PROFILE_CONFLICT_MESSAGE) {
                return $this->conflictResponse($user);
            }
            report($e);
            $this->recordSlowOperation($startedAt, $timings, $actor, $user, count($dirtyEditable));

            return redirect()->route('users.edit', $user)
                ->with('error', 'Unable to update participant profile. Please try again.');
        }

        if ($oldLogoPath && ! preg_match('#^https?://#i', $oldLogoPath) && Storage::disk('public')->exists($oldLogoPath)) {
            try {
                Storage::disk('public')->delete($oldLogoPath);
            } catch (Throwable $e) {
                report($e);
            }
        }

        $status = $user->role === 'participant'
            ? 'Participant profile updated successfully.'
            : match (true) {
                $emailChanged && $nameChanged => 'Account name and email updated. The account holder must verify the new address at their next sign-in.',
                $emailChanged => 'Email updated. The account holder must verify the new address at their next sign-in.',
                $nameChanged => 'Account name updated successfully.',
                $idNumberChanged => 'Participant ID number updated successfully.',
                default => 'User profile updated successfully.',
            };
        $emailNotificationWarning = null;

        if ($emailChanged) {
            $notificationStartedAt = hrtime(true);
            try {
                Mail::raw(
                    "The sign-in email for your {$user->role} account was changed to {$user->email}. "
                        .'If you did not expect this change, please contact the CELP office.',
                    fn ($message) => $message->to($previousEmail)->subject('Your account email was changed')
                );
            } catch (Throwable $e) {
                report($e);
                $emailNotificationWarning = "The email was changed, but we couldn't notify the previous address ({$previousEmail}).";
            }
            $timings['notification_ms'] = $this->elapsedMilliseconds($notificationStartedAt);
        }

        $this->recordSlowOperation($startedAt, $timings, $actor, $user, count($dirtyEditable));

        if ($emailChanged && $actor->id === $user->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with(
                'status',
                $emailNotificationWarning ? $status.' '.$emailNotificationWarning : $status
            );
        }

        return redirect()->route('users.edit', $user)
            ->with('status', $status)
            ->with('email_change_warning', $emailNotificationWarning);
    }

    private function conflictResponse(User $user): RedirectResponse
    {
        return redirect()->route('users.edit', $user)
            ->withInput()
            ->with('conflict', self::PROFILE_CONFLICT_MESSAGE);
    }

    private function elapsedMilliseconds(int $startedAt): float
    {
        return round((hrtime(true) - $startedAt) / 1_000_000, 2);
    }

    private function recordSlowOperation(int $startedAt, array $timings, User $actor, User $user, int $fieldCount): void
    {
        $timings['total_ms'] = $this->elapsedMilliseconds($startedAt);
        if ($timings['total_ms'] < self::SLOW_OPERATION_MS) {
            return;
        }

        Log::warning('Slow account profile update', [
            'operation' => 'account_profile_update',
            'duration_ms' => $timings['total_ms'],
            'timings_ms' => $timings,
            'actor_role' => $actor->role,
            'target_role' => $user->role,
            'field_count' => $fieldCount,
        ]);
    }
}
