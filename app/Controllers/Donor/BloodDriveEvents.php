<?php

declare(strict_types=1);

namespace App\Controllers\Donor;

use App\Models\BloodDriveEventModel;
use CodeIgniter\HTTP\ResponseInterface;

class BloodDriveEvents extends BaseController
{
    private BloodDriveEventModel $bloodDriveEvents;

    public function __construct()
    {
        parent::__construct();
        $this->bloodDriveEvents = new BloodDriveEventModel();
    }

    private const PER_PAGE = 8;

    public function index(): ResponseInterface|string
    {
        $profile = $this->requireProfile();

        $page = max(1, (int) ($this->request->getGet('page') ?? 1));

        $builder = $this->bloodDriveEvents->activeEventsBuilder();
        $pager = $this->paginateBuilder($builder, $page, self::PER_PAGE);

        return view('donor/events', $this->context->viewData($profile) + [
            'events' => $pager['items'],
            'eventsPager' => $pager,
            'queryParams' => $this->request->getGet(),
        ]);
    }
}
