<?php

declare(strict_types=1);

namespace App\Controllers\Donor;

use App\Controllers\BaseController as AppBaseController;
use App\Libraries\DonorPortalContext;
use CodeIgniter\HTTP\Exceptions\RedirectException;

abstract class BaseController extends AppBaseController
{
    protected DonorPortalContext $context;

    public function __construct()
    {
        $this->context = new DonorPortalContext();
    }

    /**
     * @return array<string, mixed>
     */
    protected function requireProfile(): array
    {
        $profile = $this->context->profile();

        if ($profile === null) {
            session()->setFlashdata('error', 'We could not find your donor profile. Please contact support or register again.');
            throw new RedirectException('/profile');
        }

        return $profile;
    }
}
