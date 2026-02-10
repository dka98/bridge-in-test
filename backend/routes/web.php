<?php

/** @var \Laravel\Lumen\Routing\Router $router */

$router->get('/', function () use ($router) {
    return $router->app->version();
});

// Public (no auth)
$router->post('auth/register', 'AuthController@register');
$router->post('auth/login', 'AuthController@login');

$router->get('report/link/{token}', 'ReportController@linkInfo');
$router->post('report/submit', ['middleware' => 'throttle.report', 'uses' => 'ReportController@submit']);

// Protected (manager)
$router->group(['middleware' => 'auth'], function () use ($router) {
    $router->get('auth/me', 'AuthController@me');

    $router->get('magic-links', 'MagicLinkController@index');
    $router->post('magic-links', 'MagicLinkController@store');
    $router->get('magic-links/{id}', 'MagicLinkController@show');
    $router->delete('magic-links/{id}', 'MagicLinkController@destroy');

    $router->get('reports', 'ReportController@index');
    $router->get('reports/{id}', 'ReportController@show');
    $router->get('reports/{id}/attachment', 'ReportController@downloadAttachment');
    $router->patch('reports/{id}/status', 'ReportController@updateStatus');
});
