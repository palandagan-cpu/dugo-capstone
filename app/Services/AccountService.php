<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DonorProfileModel;
use App\Models\OrganizationModel;
use App\Models\StaffProfileModel;
use App\Services\Concerns\WrapsDatabaseTransactions;
use CodeIgniter\Model;
use CodeIgniter\Shield\Exceptions\ValidationException;
use CodeIgniter\Shield\Models\UserModel;
use RuntimeException;

class AccountService
{
    use WrapsDatabaseTransactions;

    private UserModel $users;
    private AccountCredentialService $credentials;
    private CodeGeneratorService $codeGenerator;
    private StaffProfileModel $staffProfiles;
    private OrganizationModel $organizations;
    private DonorProfileModel $donorProfiles;

    public function __construct(
        ?UserModel $users = null,
        ?AccountCredentialService $credentials = null,
        ?CodeGeneratorService $codeGenerator = null,
        ?StaffProfileModel $staffProfiles = null,
        ?OrganizationModel $organizations = null,
        ?DonorProfileModel $donorProfiles = null,
    ) {
        $this->users = $users ?? new UserModel();
        $this->credentials = $credentials ?? new AccountCredentialService();
        $this->codeGenerator = $codeGenerator ?? new CodeGeneratorService();
        $this->staffProfiles = $staffProfiles ?? new StaffProfileModel();
        $this->organizations = $organizations ?? new OrganizationModel();
        $this->donorProfiles = $donorProfiles ?? new DonorProfileModel();
    }

    /**
     * Creates a user with the given role and optionally inserts a profile record.
     *
     * @param string              $group          Shield group name (admin, staff, donor, organization)
     * @param callable|int|null   $profileInsert  Either a callable that receives (int $userId) and returns void,
     *                                            or null to skip profile creation.
     */
    public function createWithRole(
        string $email,
        string $password,
        string $group,
        callable|int|null $profileInsert = null,
        bool $activate = true,
    ): int {
        return $this->transaction(function () use (
            $email,
            $password,
            $group,
            $profileInsert,
            $activate,
        ): int {
            if ($this->users->findByCredentials(["email" => $email]) !== null) {
                throw new RuntimeException("This email is already registered.");
            }

            $user = $this->users->createNewUser([
                "username" => null,
                "email" => $email,
                "password" => $password,
            ]);

            try {
                $this->users->save($user);
            } catch (ValidationException) {
                throw new RuntimeException(
                    implode(" ", $this->users->errors()),
                );
            }

            $user = $this->users->findById($this->users->getInsertID());

            if ($user === null) {
                throw new RuntimeException(
                    "Account could not be created. Please try again.",
                );
            }

            $user->addGroup($group);

            if ($activate) {
                $user->activate();
            }

            $userId = (int) $user->id;

            if (is_callable($profileInsert)) {
                $profileInsert($userId);
            }

            return $userId;
        });
    }

    /**
     * Creates a staff account with profile.
     */
    public function createStaffAccount(
        string $email,
        string $password,
        string $staffCode,
        ?string $position,
        ?string $contactNumber,
    ): int {
        return $this->createWithRole($email, $password, "staff", function (
            int $userId,
        ) use ($staffCode, $position, $contactNumber): void {
            $this->staffProfiles->insert([
                "user_id" => $userId,
                "staff_code" => $staffCode,
                "position" => $position,
                "contact_number" => $contactNumber,
            ]);
        });
    }

    /**
     * Creates an organization account with profile.
     */
    public function createOrganizationAccount(
        string $email,
        string $password,
        string $organizationCode,
        string $name,
        string $contactPerson,
        string $contactNumber,
        string $address,
    ): int {
        return $this->createWithRole(
            $email,
            $password,
            "organization",
            function (int $userId) use (
                $organizationCode,
                $name,
                $contactPerson,
                $contactNumber,
                $email,
                $address,
            ): void {
                $this->organizations->insert([
                    "user_id" => $userId,
                    "organization_code" => $organizationCode,
                    "name" => $name,
                    "contact_person" => $contactPerson,
                    "contact_number" => $contactNumber,
                    "email" => $email,
                    "address" => $address,
                ]);
            },
        );
    }

    /**
     * Registers a new donor: creates Shield user, assigns group, inserts profile.
     *
     * @return array{user_id: int, user: object}
     */
    public function registerDonor(
        string $email,
        string $password,
        string $firstName,
        string $lastName,
        string $bloodType,
        string $address,
        string $contact,
    ): array {
        $userId = $this->createWithRole(
            $email,
            $password,
            "donor",
            function (int $userId) use (
                $firstName,
                $lastName,
                $bloodType,
                $address,
                $contact,
            ): void {
                $this->donorProfiles->builder()->insert([
                    "user_id" => $userId,
                    "donor_code" => $this->codeGenerator->uniqueCode(
                        $this->donorProfiles,
                        "donor_code",
                        "DON",
                    ),
                    "qr_token" => null,
                    "qr_generated_at" => null,
                    "first_name" => $firstName,
                    "last_name" => $lastName,
                    "blood_type" =>
                        $bloodType === "Unknown" ? null : $bloodType,
                    "address" => $address,
                    "contact_number" => $contact,
                    "profile_status" => "incomplete",
                    "created_at" => date("Y-m-d H:i:s"),
                    "updated_at" => date("Y-m-d H:i:s"),
                ]);
            },
            false,
        );

        $user = $this->users->findById($userId);

        return [
            "user_id" => $userId,
            "user" => $user,
        ];
    }

    public function toggleUserActive(int $userId, bool $active): void
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new RuntimeException("Account not found.");
        }

        if ($active) {
            $user->unBan();
            $user->activate();
        } else {
            $user->ban(
                "This account has been deactivated by an administrator.",
            );
        }
    }

    /**
     * Toggle active status by looking up the entity's user_id.
     */
    public function toggleEntityActive(
        int $entityId,
        Model $model,
        bool $active,
    ): void {
        $entity = $model->find($entityId);

        if ($entity === null) {
            throw new RuntimeException("Entity not found.");
        }

        $this->toggleUserActive((int) $entity["user_id"], $active);
    }

    public function updateStaffProfile(
        int $userId,
        string $email,
        ?string $position,
        ?string $contactNumber,
    ): void {
        $this->credentials->updateEmail($userId, $email);
        $profile = $this->staffProfiles->where("user_id", $userId)->first();
        $payload = [
            "position" => $position,
            "contact_number" => $contactNumber,
        ];

        if ($profile === null) {
            $this->staffProfiles->insert(
                $payload + [
                    "user_id" => $userId,
                    "staff_code" => $this->codeGenerator->uniqueCode(
                        $this->staffProfiles,
                        "staff_code",
                        "STF",
                    ),
                ],
            );
        } else {
            $this->staffProfiles->update((int) $profile["id"], $payload);
        }
    }

    public function findOrCreateDonorProfile(
        string $donorMode,
        int $donorProfileId,
        string $firstName,
        string $lastName,
        string $bloodType,
        ?string $contactNumber,
        ?string $address,
    ): int {
        if ($donorMode === "existing") {
            $profile = $this->donorProfiles
                ->where("id", $donorProfileId)
                ->where("deleted_at", null)
                ->first();

            if ($profile === null) {
                throw new RuntimeException(
                    "Selected donor profile was not found.",
                );
            }

            return $donorProfileId;
        }

        $profileId = $this->donorProfiles->builder()->insert([
            "user_id" => null,
            "donor_code" => $this->codeGenerator->uniqueCode(
                $this->donorProfiles,
                "donor_code",
                "DNR",
            ),
            "qr_token" => null,
            "qr_generated_at" => null,
            "first_name" => $firstName,
            "last_name" => $lastName,
            "blood_type" => $bloodType,
            "contact_number" => $contactNumber,
            "address" => $address,
            "profile_status" => "complete",
            "created_at" => date("Y-m-d H:i:s"),
            "updated_at" => date("Y-m-d H:i:s"),
        ]);

        if ($profileId === false) {
            throw new RuntimeException("Donor profile could not be created.");
        }

        return (int) $profileId;
    }
}
