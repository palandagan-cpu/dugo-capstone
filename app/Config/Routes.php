<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('faqs', 'FaqController::publicIndex');
$routes->post('chatbot/ask', 'ChatbotController::ask');
$routes->get('request-blood', 'Home::requestBlood');
$routes->post('request-blood', 'Home::submitBloodRequest');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::attemptRegister');
$routes->post('verify-email/cancel', 'Auth::cancelVerification');
$routes->get('forgot-password', '\CodeIgniter\Shield\Controllers\MagicLinkController::loginView', ['as' => 'forgot-password']);
$routes->post('forgot-password', '\CodeIgniter\Shield\Controllers\MagicLinkController::loginAction');

$routes->group('notifications', ['filter' => 'session'], static function (RouteCollection $routes): void {
    $routes->get('', 'Notifications::index');
    $routes->get('poll', 'Notifications::poll');
    $routes->post('mark-read/(:num)', 'Notifications::markRead/$1');
    $routes->post('mark-all-read', 'Notifications::markAllRead');
});

service('auth')->routes($routes, ['except' => ['register', 'login']]);

$routes->get('login', '\App\Controllers\LoginController::loginView', ['as' => 'login']);
$routes->post('login', '\App\Controllers\LoginController::loginAction');

$routes->group('', ['filter' => ['session', 'group:donor']], static function (RouteCollection $routes): void {

    $routes->get('dashboard', 'Donor\Dashboard::index');
    $routes->get('appointments', 'Donor\Appointments::index');
    $routes->get('appointments/json', 'Donor\Appointments::json');
    $routes->post('appointments/book', 'Donor\Appointments::book');
    $routes->post('appointments/(:num)/cancel', 'Donor\Appointments::cancel/$1');
    $routes->get('events', 'Donor\BloodDriveEvents::index');
    $routes->get('profile', 'Donor\Profile::show');
    $routes->post('profile', 'Donor\Profile::update');
    $routes->post('profile/password', 'Donor\Profile::updatePassword');
    $routes->get('profile/documents/(:num)', 'Donor\Profile::viewDocument/$1');
});

// Admin Routes
$routes->group('admin', ['filter' => ['session', 'group:admin']], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Admin\Dashboard::index');
    $routes->get('inventory', 'Inventory::index');
    $routes->post('inventory/movements', 'Inventory::recordMovement');
    $routes->get('donations', 'Donations::index');
    $routes->post('donations/record', 'Donations::record');
    $routes->post('donations/(:num)/status', 'Inventory::updateDonationStatus/$1');
    $routes->get('donors', 'Admin\Donors::index');
    $routes->get('recipients', 'RecipientRequests::index');
    $routes->get('recipients/documents/(:num)', 'RecipientRequests::document/$1');
    $routes->post('recipients/(:num)/review', 'RecipientRequests::openReview/$1');
    $routes->post('recipients/(:num)/status', 'RecipientRequests::updateStatus/$1');
    $routes->post('recipients/(:num)/fulfill', 'RecipientRequests::fulfill/$1');
    $routes->get('organizations', 'Admin\Organizations::index');
    $routes->post('organizations/(:num)', 'Admin\Organizations::update/$1');
    $routes->post('organizations/(:num)/toggle', 'Admin\Organizations::toggle/$1');
    $routes->post('donors/(:num)', 'Admin\Donors::update/$1');
    $routes->post('donors/(:num)/toggle', 'Admin\Donors::toggle/$1');
    $routes->get('donors/documents/(:num)', 'Admin\Donors::viewDocument/$1');
    $routes->get('accounts', 'Admin\Accounts::index');
    $routes->post('accounts/staff', 'Admin\Accounts::createStaff');
    $routes->post('accounts/staff/(:num)', 'Admin\Accounts::updateStaff/$1');
    $routes->post('accounts/organizations', 'Admin\Accounts::createOrganization');
    $routes->post('accounts/donors', 'Admin\Accounts::createDonor');
    $routes->post('accounts/admins', 'Admin\Accounts::createAdmin');
    $routes->post('accounts/admins/(:num)', 'Admin\Accounts::updateAdmin/$1');
    $routes->post('accounts/(:num)/toggle', 'Admin\Accounts::toggle/$1');
    $routes->get('profile', 'Admin\Profile::show');
    $routes->post('profile', 'Admin\Profile::update');
    $routes->post('profile/password', 'Admin\Profile::updatePassword');
    $routes->get('events', 'Admin\Events::index');
    $routes->get('events/json', 'Admin\Events::json');
    $routes->post('events', 'Admin\Events::create');
    $routes->post('events/(:num)', 'Admin\Events::update/$1');
    $routes->post('events/(:num)/status', 'Admin\Events::status/$1');
    $routes->post('events/(:num)/cancel', 'Admin\Events::cancel/$1');
    $routes->post('events/sync', 'Admin\Events::syncEvents');
    $routes->get('appointment-reviews', 'AppointmentReviews::index');
    $routes->get('appointment-reviews/documents/(:num)', 'AppointmentReviews::viewDocument/$1');
    $routes->post('appointment-reviews/(:num)/approve', 'AppointmentReviews::approve/$1');
    $routes->post('appointment-reviews/(:num)/reject', 'AppointmentReviews::reject/$1');
    $routes->post('appointment-reviews/(:num)/status', 'AppointmentReviews::updateStatus/$1');
    $routes->post('appointment-reviews/sync', 'AppointmentReviews::sync');
    $routes->get('questionnaires', 'Admin\Questionnaires::index');
    $routes->post('questionnaires/questions', 'Admin\Questionnaires::addQuestion');
    $routes->post('questionnaires/questions/(:num)', 'Admin\Questionnaires::updateQuestion/$1');
    $routes->post('questionnaires/questions/(:num)/delete', 'Admin\Questionnaires::deleteQuestion/$1');
    $routes->get('analytics', 'Admin\Analytics::index');
    $routes->get('analytics/calendar-json', 'Admin\Analytics::calendarJson');
    $routes->get('analytics/export/(:segment)/(:segment)', 'Admin\Analytics::export/$1/$2');
    $routes->get('faqs', 'Admin\FaqController::index');
    $routes->post('faqs/store', 'Admin\FaqController::store');
    $routes->post('faqs/update/(:num)', 'Admin\FaqController::update/$1');
    $routes->post('faqs/delete/(:num)', 'Admin\FaqController::delete/$1');
    $routes->post('faqs/reorder', 'Admin\FaqController::reorder');
    $routes->group('donor-portal', ['namespace' => 'App\Controllers\Donor'], static function (RouteCollection $routes): void {
        // Keeping compatibility helper group
    });
});

// Organization Routes
$routes->group('organization', ['filter' => ['session', 'group:organization']], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Organization\Dashboard::index');
    $routes->get('request-drive', 'Organization\DriveRequests::requestDrive');
    $routes->post('request-drive', 'Organization\DriveRequests::submitDriveRequest');
    $routes->get('request-drive/(:num)/edit', 'Organization\DriveRequests::editDriveRequest/$1');
    $routes->post('request-drive/(:num)', 'Organization\DriveRequests::updateDriveRequest/$1');
    $routes->get('profile', 'Organization\Profile::profile');
    $routes->post('profile', 'Organization\Profile::updateProfile');
    $routes->post('profile/password', 'Organization\Profile::updatePassword');
});

// Staff Routes
$routes->group('staff', ['filter' => ['session', 'group:staff']], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'Staff\Dashboard::index');
    $routes->get('profile', 'Staff\Profile::profile');
    $routes->post('profile', 'Staff\Profile::updateProfile');
    $routes->post('profile/password', 'Staff\Profile::updatePassword');
    $routes->get('donations', 'Donations::index');
    $routes->post('donations/record', 'Donations::record');
    $routes->get('scanner', 'Staff\Scanner::scanner');
    $routes->post('scanner/lookup', 'Staff\Scanner::lookup');
    $routes->post('check-in', 'Staff\Scanner::checkIn');
});
