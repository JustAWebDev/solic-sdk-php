<?php

namespace Solic;

use RuntimeException;
use Throwable;

class View
{
    /** Directory containing the plain PHP templates. */
    protected string $viewPath;

    public function __construct()
    {
        $this->viewPath = __DIR__.'/views';
    }

    public function render(string|object $data, string $action, string $content = '', bool $escapeContent = true): string
    {
        if (is_string($data)) {
            $data = json_decode($data);
        }

        return $this->renderTemplate('form', [
            'data' => $data->data[0],
            'action' => $action,
            'content' => $content,
            'escapeContent' => $escapeContent,
        ]);
    }

    /**
     * Escape a value for HTML output (same rules as Blade's {{ }}).
     */
    protected function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected function renderTemplate(string $name, array $variables): string
    {
        $path = $this->viewPath.'/'.$name.'.php';
        if (!is_file($path)) {
            throw new RuntimeException("View [{$name}] not found.");
        }

        $variables['e'] = fn (mixed $value): string => $this->escape($value);

        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__path, array $__variables): void {
                extract($__variables, EXTR_SKIP);
                include $__path;
            })($path, $variables);

            return (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
    }
}
