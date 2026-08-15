<?php

declare(strict_types=1);

/**
 * This file is part of CodeIgniter Shield.
 *
 * (c) CodeIgniter Foundation <admin@codeigniter.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    /**
     * --------------------------------------------------------------------
     * Default Group
     * --------------------------------------------------------------------
     * The group that a newly registered user is added to.
     */
    public string $defaultGroup = 'donor';

    /**
     * --------------------------------------------------------------------
     * Groups
     * --------------------------------------------------------------------
     * An associative array of the available groups in the system, where the keys
     * are the group names and the values are arrays of the group info.
     *
     * Whatever value you assign as the key will be used to refer to the group
     * when using functions such as:
     *      $user->addGroup('superadmin');
     *
     * @var array<string, array<string, string>>
     *
     * @see https://codeigniter4.github.io/shield/quick_start_guide/using_authorization/#change-available-groups for more info
     */
    public array $groups = [
        'admin' => [
            'title'       => 'Administrator',
            'description' => 'Full system access',
        ],
        'staff' => [
            'title'       => 'Staff',
            'description' => 'Blood drive and donor operation access',
        ],
        'donor' => [
            'title'       => 'Donor',
            'description' => 'Registered blood donor',
        ],
        'organization' => [
            'title'       => 'Organization',
            'description' => 'Partner organization account',
        ],
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions
     * --------------------------------------------------------------------
     * The available permissions in the system.
     *
     * If a permission is not listed here it cannot be used.
     */
    public array $permissions = [
        'admin.access'        => 'Can access admin pages',
        'staff.access'        => 'Can access staff operations pages',
        'donor.access'        => 'Can access donor pages',
        'organization.access' => 'Can access organization pages',
        'users.create'        => 'Can create staff and organization users',
    ];

    /**
     * --------------------------------------------------------------------
     * Permissions Matrix
     * --------------------------------------------------------------------
     * Maps permissions to groups.
     *
     * This defines group-level permissions.
     */
    public array $matrix = [
        'admin' => [
            'admin.access',
            'users.create',
        ],
        'staff' => [
            'staff.access',
        ],
        'donor' => [
            'donor.access',
        ],
        'organization' => [
            'organization.access',
        ],
    ];
}
