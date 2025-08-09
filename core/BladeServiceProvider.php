<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Illuminate\Filesystem\Filesystem;
use Illuminate\Events\Dispatcher;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\FileViewFinder;
use Illuminate\View\Factory;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Compilers\BladeCompiler;

class BladeServiceProvider
{
    private static $factory;

    public static function init()
    {
        $filesystem = new Filesystem();
        $resolver = new EngineResolver();
        $finder = new FileViewFinder($filesystem, [__DIR__ . '/../view']);
        $cachePath = __DIR__ . '/../cache';

        if (!is_dir($cachePath)) {
            mkdir($cachePath, 0777, true);
        }

        // Compiler Engine với BladeCompiler
        $resolver->register('blade', function () use ($filesystem, $cachePath) {
            return new CompilerEngine(new BladeCompiler($filesystem, $cachePath));
        });

        self::$factory = new Factory($resolver, $finder, new Dispatcher());
    }

    public static function render($view, $data = [], $title = null, $layout = null)
    {
        // First try to find a pure PHP file
        $phpViewPath = __DIR__ . '/../view/' . str_replace('.', '/', $view) . '.php';
        
        if (file_exists($phpViewPath)) {
            // Render pure PHP view
            self::renderPhpView($phpViewPath, $data, $title, $layout);
            return;
        }
        
        // Fall back to Blade rendering
        if (!self::$factory) {
            self::init();
        }

        if (!self::$factory->exists($view)) {
            die("View Error: View '$view' does not exist (neither .php nor .blade.php).");
        }

        echo self::$factory->make($view, $data)->render();
    }
    
    private static function renderPhpView($viewPath, $data = [], $title = null, $layout = null)
    {
        // Extract variables for use in the view
        extract($data);
        
        // Set title if provided
        if ($title) {
            $title = $title;
        }
        
        // Include the view file
        include $viewPath;
    }
}
