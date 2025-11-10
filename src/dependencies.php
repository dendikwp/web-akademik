<?php

use Slim\App;
use Slim\Views\Twig;
use Slim\Views\TwigExtension;
use Slim\Flash\Messages;

return function (App $app) {
    $container = $app->getContainer();

    // view renderer
    $container['renderer'] = function ($c) {
        $settings = $c->get('settings')['renderer'];
        return new \Slim\Views\PhpRenderer($settings['template_path']);
    };

    // monolog
    $container['logger'] = function ($c) {
        $settings = $c->get('settings')['logger'];
        $logger = new \Monolog\Logger($settings['name']);
        $logger->pushProcessor(new \Monolog\Processor\UidProcessor());
        $logger->pushHandler(new \Monolog\Handler\StreamHandler($settings['path'], $settings['level']));
        return $logger;
    };

    // twig view
    $container['view'] = function ($c) {
        $view = new \Slim\Views\Twig('../templates');

        // Instantiate and add Slim specific extension
        $router = $c->get('router');
        $uri = $c->get('request')->getUri();
        $basePath = rtrim(str_ireplace('index.php', '', $uri->getBasePath()), '/');
        $view->addExtension(new \Slim\Views\TwigExtension($router, $basePath));

        return $view;
    };

    $container['db'] = function ($c) {
        $settings = $c->get('settings')['db'];
        $server = $settings['driver'] . ":host=" . $settings['host'] . ";dbname=" . $settings['dbname'];
        $db = new PDO($server, $settings["user"], $settings["pass"]);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return $db;
    };

    // Register provider
    $container['flash'] = function () {
        return new \Slim\Flash\Messages();
    };

    $app = new \Slim\App($container);
};
