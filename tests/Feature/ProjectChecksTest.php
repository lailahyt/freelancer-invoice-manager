<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Final checks of docs/PRD.md section 6 that can be read from the code itself:
 * which routes are public, whether every action on an invoice or client is authorized,
 * CSRF tokens on forms, unescaped output and the example environment files.
 */
class ProjectChecksTest extends TestCase
{
    /**
     * @return list<LaravelRoute>
     */
    private function appRoutes(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn(LaravelRoute $route) => ! str_starts_with($route->uri(), '_') && $route->uri() !== 'storage/{path}',
        ));
    }

    // ---- Routes ----

    public function test_only_the_login_pages_the_root_redirect_and_the_health_check_are_public(): void
    {
        $public = [];

        foreach ($this->appRoutes() as $route) {
            if (! in_array('auth', $route->gatherMiddleware(), true)) {
                $public[] = $route->uri();
            }
        }

        $allowed = ['/', 'login', 'register', 'demo-login', 'up'];

        $this->assertSame([], array_values(array_diff(array_unique($public), $allowed)), 'Unprotected route found.');
    }

    public function test_the_login_register_and_demo_routes_are_for_guests_only(): void
    {
        foreach ($this->appRoutes() as $route) {
            if (in_array($route->uri(), ['login', 'register', 'demo-login'], true)) {
                $this->assertContains('guest', $route->gatherMiddleware(), $route->uri());
            }
        }
    }

    public function test_every_action_on_an_invoice_or_a_client_is_authorized(): void
    {
        $checked = 0;

        foreach ($this->appRoutes() as $route) {
            $parameters = $route->parameterNames();

            if (array_intersect($parameters, ['invoice', 'client']) === [] && ! str_starts_with($route->uri(), 'invoices') && ! str_starts_with($route->uri(), 'clients')) {
                continue;
            }

            $class = $route->getControllerClass();
            $this->assertNotNull($class, $route->uri());

            $method = new ReflectionMethod($class, $route->getActionMethod());
            $source = implode('', array_slice(
                file($method->getFileName()),
                $method->getStartLine() - 1,
                $method->getEndLine() - $method->getStartLine() + 1,
            ));

            $authorized = str_contains($source, 'Gate::authorize(');

            // A form request that asks a policy (->can(...)) in its authorize() is also a check.
            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType()?->getName();

                if ($type !== null && is_subclass_of($type, FormRequest::class)) {
                    $request = new ReflectionMethod($type, 'authorize');
                    $requestSource = implode('', array_slice(
                        file($request->getFileName()),
                        $request->getStartLine() - 1,
                        $request->getEndLine() - $request->getStartLine() + 1,
                    ));

                    $authorized = $authorized || str_contains($requestSource, '->can(');
                }
            }

            $this->assertTrue($authorized, $route->uri() . ' (' . $route->getActionName() . ') does not ask a policy.');
            $checked++;
        }

        // 7 invoice routes + 3 status/pdf routes + 6 client routes.
        $this->assertGreaterThanOrEqual(16, $checked);
    }

    // ---- Views ----

    public function test_every_post_form_has_a_csrf_token(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        $forms = 0;

        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            $count = preg_match_all('/<form\b[^>]*method="POST"/i', $source);

            $forms += $count;
            $this->assertGreaterThanOrEqual($count, substr_count($source, '@csrf'), $file->getFilename());
        }

        $this->assertGreaterThan(5, $forms);
    }

    public function test_every_post_form_blocks_a_double_submit(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        $forms = 0;

        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            preg_match_all('/<form\b[^>]*>/is', file_get_contents($file->getPathname()), $tags);

            foreach ($tags[0] as $tag) {
                if (stripos($tag, 'method="POST"') === false) {
                    continue;
                }

                $forms++;
                $this->assertStringContainsString('data-prevent-double-submit', $tag, $file->getFilename());
            }
        }

        $this->assertGreaterThan(5, $forms);
    }

    public function test_unescaped_output_is_only_used_in_two_known_places(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        $found = [];

        foreach ($files as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php') && str_contains(file_get_contents($file->getPathname()), '{!!')) {
                $found[] = $file->getFilename();
            }
        }

        sort($found);

        // app.blade.php: the page title, filled from @section values that Blade has already escaped.
        // stat-card.blade.php: a data attribute that is escaped with e().
        $this->assertSame(['app.blade.php', 'stat-card.blade.php'], $found);
    }

    // ---- Environment files ----

    public function test_env_is_ignored_by_git_and_the_examples_hold_no_secrets(): void
    {
        $ignore = file(base_path('.gitignore'), FILE_IGNORE_NEW_LINES);
        $this->assertContains('.env', $ignore);

        foreach (['.env.example', '.env.production.example'] as $name) {
            $env = file_get_contents(base_path($name));

            $this->assertMatchesRegularExpression('/^APP_KEY=$/m', $env, $name);
            $this->assertMatchesRegularExpression('/^DB_PASSWORD=$/m', $env, $name);
        }
    }

    public function test_the_production_example_turns_debug_off(): void
    {
        $env = file_get_contents(base_path('.env.production.example'));

        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $env);
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $env);
        $this->assertMatchesRegularExpression('/^SESSION_SECURE_COOKIE=true$/m', $env);
    }
}
