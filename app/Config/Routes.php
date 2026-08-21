<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Marketing site
$routes->get('/', 'Home::index');
$routes->get('templates', 'Templates::index');
$routes->get('templates/(:segment)/order', 'Templates::order/$1');
$routes->post('templates/checkout', 'Templates::checkout');

$routes->get('order/demo-pay/(:segment)', 'Order::demoPay/$1');
$routes->post('order/demo-pay/(:segment)/confirm', 'Order::demoConfirm/$1');
$routes->get('order/success', 'Order::success');
$routes->post('webhooks/stripe', 'Order::webhook');

// Public invitation (only if published)
$routes->get('i/(:segment)', 'Invite::show/$1');
$routes->post('i/(:segment)/rsvp', 'Invite::rsvp/$1');
$routes->post('i/(:segment)/gift', 'Invite::gift/$1');

// Couple auth
$routes->get('admin/login', 'Admin\Auth::login');
$routes->post('admin/login', 'Admin\Auth::attempt');
$routes->get('admin/forgot', 'Admin\Auth::forgot');
$routes->post('admin/forgot', 'Admin\Auth::sendReset');
$routes->get('admin/reset-password/(:segment)', 'Admin\Auth::resetForm/$1');
$routes->post('admin/reset-password/(:segment)', 'Admin\Auth::resetPassword/$1');
$routes->get('admin/register', 'Admin\Auth::register');
$routes->post('admin/register', 'Admin\Auth::store');
$routes->get('admin/logout', 'Admin\Auth::logout');

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('edit', 'Admin\InviteEditor::index');
    $routes->post('edit', 'Admin\InviteEditor::save');
    $routes->post('edit/photo/(:segment)', 'Admin\InviteEditor::uploadPhoto/$1');
    $routes->post('edit/music', 'Admin\InviteEditor::uploadMusic');
    $routes->post('edit/music/clear', 'Admin\InviteEditor::clearMusic');
    $routes->post('edit/stories', 'Admin\InviteEditor::addStory');
    $routes->post('edit/stories/(:num)', 'Admin\InviteEditor::updateStory/$1');
    $routes->post('edit/stories/(:num)/delete', 'Admin\InviteEditor::deleteStory/$1');
});

$routes->group('admin', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Admin\Dashboard::index');
    $routes->post('publish', 'Admin\Dashboard::publish');
    $routes->post('unpublish', 'Admin\Dashboard::unpublish');
    $routes->get('preview', 'Admin\Dashboard::preview');

    $routes->get('profile', 'Admin\Profile::index');
    $routes->post('profile', 'Admin\Profile::update');

    $routes->get('wedding', 'Admin\Wedding::edit');
    $routes->post('wedding', 'Admin\Wedding::update');
    $routes->get('events', 'Admin\Events::index');
    $routes->post('events', 'Admin\Events::store');
    $routes->post('events/(:num)/delete', 'Admin\Events::delete/$1');
    $routes->get('banks', 'Admin\Banks::index');
    $routes->post('banks', 'Admin\Banks::store');
    $routes->post('banks/(:num)/delete', 'Admin\Banks::delete/$1');
    $routes->get('gallery', 'Admin\Gallery::index');
    $routes->post('gallery/upload', 'Admin\Gallery::upload');
    $routes->post('gallery/delete', 'Admin\Gallery::deleteSelected');
    $routes->get('rsvps', 'Admin\Rsvps::index');
    $routes->get('gifts', 'Admin\Gifts::index');
    $routes->post('gifts/(:num)/confirm', 'Admin\Gifts::confirm/$1');
    $routes->post('gifts/(:num)/reject', 'Admin\Gifts::reject/$1');
});

// Platform owner (website admin)
$routes->get('owner/login', 'Owner\Auth::login');
$routes->post('owner/login', 'Owner\Auth::attempt');
$routes->get('owner/logout', 'Owner\Auth::logout');

$routes->group('owner', ['filter' => 'owner'], static function ($routes) {
    $routes->get('/', 'Owner\Dashboard::index');
    $routes->get('users', 'Owner\Users::index');
    $routes->get('orders', 'Owner\Orders::index');
    $routes->get('templates', 'Owner\Templates::index');
    $routes->post('templates', 'Owner\Templates::store');
    $routes->post('templates/(:num)/update', 'Owner\Templates::update/$1');
    $routes->post('templates/(:num)/delete', 'Owner\Templates::delete/$1');
    $routes->post('templates/(:num)/toggle', 'Owner\Templates::toggle/$1');
    $routes->get('activity', 'Owner\Activity::index');
    $routes->get('profile', 'Owner\Profile::index');
    $routes->post('profile', 'Owner\Profile::update');
});
