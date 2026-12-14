<?php
declare(strict_types=1);

namespace Serapha\Template;

use Serapha\Core\Container;
use carry0987\Sanite\Sanite;
use carry0987\Redis\RedisTool;
use carry0987\Template\Template as TemplateEngine;
use carry0987\Template\Controller\DBController;
use carry0987\Template\Controller\RedisController;

final class Template
{
    private TemplateEngine $template;
    private array $data = [];

    public function __construct(Container $container)
    {
        // Initialize template engine
        $this->template = new TemplateEngine();

        // Set DB for template engine
        $db = new DBController($container->get(Sanite::class));
        $this->template->setDatabase($db);

        // Set Redis for template engine
        $redis = new RedisController($container->get(RedisTool::class));
        $this->template->setRedis($redis);
    }

    /**
     * Set data for the template engine.
     * @param array|string $data
     * @param mixed $value
     * @return self
     */
    public function setData(string|array $data, mixed $value = null): self
    {
        if (is_array($data)) {
            $this->data = array_merge($this->data, $data);
            return $this;
        }

        $this->data[$data] = $value;

        return $this;
    }

    /**
     * Get data from the template engine.
     * @param string|null $key
     * @return mixed
     */
    public function getData(?string $key = null): mixed
    {
        return $key ? $this->data[$key] : $this->data;
    }

    /**
     * Render one or more templates into a string.
     * @param array $templates
     * @param array $data
     * @return string
     * @throws \carry0987\Template\Exception\TemplateException
     */
    public function render(array $templates, array $data = []): string
    {
        $data = $this->setData($data)->getData();

        $templates = array_map(
            static fn(string $template): string => str_ends_with($template, '.html') ? $template : $template.'.html',
            $templates
        );

        return $this->template->render($templates, $data);
    }

    /**
     * Set options for the template engine.
     * @param array $options
     * @return self
     */
    public function setOption(array $options): self
    {
        $this->template->setOptions($options);

        return $this;
    }

    /**
     * Set the path to the assets.
     * @param callable $holder
     * @return self
     */
    public function assetPath(callable $holder): self
    {
        $this->template->assetPath($holder);

        return $this;
    }
}
