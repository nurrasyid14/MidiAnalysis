<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'MidiController::index');
$routes->post('midi/process', 'MidiController::process');
