<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Dtos\PageDto;
use Inertia\Response;

class WelcomeController extends PageController
{
    public function __invoke(): Response
    {
        return $this->renderPage(new PageDto(
            component: 'modules/core/Pages/Welcome',
            title: 'Accueil',
        ));
    }
}
