<?php
declare(strict_types=1);

namespace Serapha\Controller;

use Serapha\Routing\Response;
use Serapha\Routing\UrlGenerator;
use Serapha\Template\Template;
use carry0987\Sanite\Sanite;
use carry0987\I18n\I18n;

abstract class Controller
{
    protected Sanite $sanite;
    protected Template $template;
    protected I18n $i18n;

    public function __construct(Sanite $sanite, Template $template, I18n $i18n)
    {
        $this->sanite = $sanite;
        $this->template = $template;
        $this->i18n = $i18n;
    }

    protected function json(array|bool|int|string|null $data, int $status = 200): Response
    {
        $response = new Response($status, ['Content-Type' => 'application/json']);
        $response->getBody()->write(json_encode($data, JSON_THROW_ON_ERROR));

        return $response;
    }

    protected function redirect(string $uri, int $status = 302): Response
    {
        return (new Response())->withRedirect(UrlGenerator::to($uri), $status);
    }
}
