<?php

use Slim\App;
use Slim\Http\Request;
use Slim\Http\Response;
use App\Controllers\HomeController;
use App\Controllers\PengumumanController;
use App\Controllers\AkreditasiController;
use App\Controllers\AuthController;
use App\Controllers\KalenderController;
use App\Controllers\SKController;
use App\Controllers\UnduhanController;
use App\Middlewares\AuthMiddlewares;

return function (App $app) {
    //  landing page 
    $app->get('/', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new HomeController($app->getContainer()->get('view'), $this->get('db'));
        return $controller->home($request, $response, $args);
    });
    $app->get('/pengumuman-all', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new PengumumanController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->lpPengumuman($request, $response, $args);
    });
    $app->get('/detail-pengumuman-{id}', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new PengumumanController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->detailPengumuman($request, $response, $args);
    });
    $app->get('/surat-keputusan', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new SKController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->lpSK($request, $response, $args);
    });
    // end landing page 

    // action login
    $app->get('/login-page', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new AuthController($app->getContainer()->get('view'), $this->get('db'));
        return $controller->loginPage($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isAuth($request, $response, $next);
        }
    );
    $app->post('/signIn', function ($request, $response, $args) {
        $controller = new AuthController($this->get('view'), $this->get('db'));
        return $controller->signIn($request, $response, $args);
    });
    $app->get('/logOut', function ($request, $response, $args) {
        $controller = new AuthController($this->get('view'), $this->get('db'));
        return $controller->logOut($request, $response, $args);
    });
    // end login action 

    // surat keputusan action 
    $app->get('/keputusan', function ($request, $response, $args) {
        $controller = new SKController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->adminSK($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/addSK', function ($request, $response, $args) {
        $controller = new SKController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->addSK($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/updateSK', function ($request, $response, $args) {
        $controller = new SKController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->updateSK($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/deleteSK', function ($request, $response, $args) {
        $controller = new SKController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->deleteSK($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    // end surat keputusan action 

    // unduhan action 
    $app->get('/unduhan', function ($request, $response, $args) {
        $controller = new UnduhanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->adminUnduhan($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/addUnduhan', function ($request, $response, $args) {
        $controller = new UnduhanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->addUnduhan($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/updateUnduhan', function ($request, $response, $args) {
        $controller = new UnduhanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->updateUnduhan($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/deleteUnduhan', function ($request, $response, $args) {
        $controller = new UnduhanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->deleteUnduhan($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    // end unduhan action

    //akreditasi action 
    $app->get('/akreditasi', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new AkreditasiController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->lpAkreditasi($request, $response, $args);
    });
    $app->get('/akreditasi-prodi', function ($request, $response, $args) {
        $controller = new AkreditasiController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->adminAkreditasi($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/addAkreditasi', function ($request, $response, $args) {
        $controller = new AkreditasiController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->addAkreditasi($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/updateAkreditasi', function ($request, $response, $args) {
        $controller = new AkreditasiController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->updateAkreditasi($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/hidden-akre', function ($request, $response, $args) {
        $controller = new AkreditasiController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->hiddenAkreditasi($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/deleteAkreditasi', function ($request, $response, $args) {
        $controller = new AkreditasiController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->deleteAkreditasi($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    //end akreditasi action

    // pengumuman action 
    $app->get('/pengumuman', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new PengumumanController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->adminPengumuman($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/addPengumuman', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new PengumumanController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->addPengumuman($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/updatePengumuman', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new PengumumanController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->updatePengumuman($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/hidden-pengumuman', function ($request, $response, $args) {
        $controller = new PengumumanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->hiddenPengumuman($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/deletePengumuman', function ($request, $response, $args) {
        $controller = new PengumumanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->deletePengumuman($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/pengumuman-add', function ($request, $response, $args) {
        $controller = new PengumumanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->addPagePengumuman($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/pengumuman-edit', function ($request, $response, $args) {
        $controller = new PengumumanController($this->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->editPagePengumuman($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    // end pengumuman action 

    // kalender action 
    $app->get('/kalender', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new KalenderController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->AdminKalender($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/addKalender', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new KalenderController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->addKalender($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->post('/updateKalender', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new KalenderController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->updateKalender($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    $app->get('/deleteKalender', function (Request $request, Response $response, array $args) use ($app) {
        $controller = new KalenderController($app->getContainer()->get('view'), $this->get('db'), $this->get('flash'));
        return $controller->deleteKalender($request, $response, $args);
    })->setName('admin')->add(
        function ($request, $response, $next) {
            $middlewares = new AuthMiddlewares();
            return $middlewares->isValidToken($request, $response, $next);
        }
    );
    // end kalender action 
};
