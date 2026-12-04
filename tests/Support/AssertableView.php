<?php

namespace Tests\Support;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View;
use PHPUnit\Framework\Assert as PHPUnit;

/**
 * Kleine hulp om in tests te kijken welke view een pagina toont en welke
 * gegevens de controller aan die view meegeeft, bijvoorbeeld:
 *
 *     $response->assertView(fn (AssertableView $page) => $page
 *         ->component('packages.index')
 *         ->has('packages.data', 1)
 *         ->where('packages.data.0.receiver_name', 'Jan'));
 *
 * De gegevens worden eerst naar gewone arrays omgezet (zoals JSON), zodat
 * bijvoorbeeld een paginator een 'data'-lijst heeft.
 */
class AssertableView
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private string $view, private array $data) {}

    /**
     * Registreer $response->assertView(...) voor alle tests.
     */
    public static function register(): void
    {
        TestResponse::macro('assertView', function (Closure $callback) {
            /** @var TestResponse $this */
            $view = $this->original;

            PHPUnit::assertInstanceOf(View::class, $view, 'De response is geen Blade-view.');

            $data = json_decode(json_encode($view->getData()), true);

            $callback(new AssertableView($view->name(), $data));

            return $this;
        });
    }

    /** Controleer welke view getoond wordt ("packages/index" mag ook). */
    public function component(string $name): static
    {
        PHPUnit::assertSame(str_replace('/', '.', $name), $this->view, 'Verkeerde view.');

        return $this;
    }

    /** De sleutel bestaat (en heeft eventueel precies $count items). */
    public function has(string $key, ?int $count = null): static
    {
        PHPUnit::assertTrue(Arr::has($this->data, $key), "[{$key}] ontbreekt in de view-gegevens.");

        if ($count !== null) {
            PHPUnit::assertCount($count, Arr::get($this->data, $key), "[{$key}] heeft niet {$count} items.");
        }

        return $this;
    }

    /** De sleutel bestaat niet. */
    public function missing(string $key): static
    {
        PHPUnit::assertFalse(Arr::has($this->data, $key), "[{$key}] zou niet in de view-gegevens mogen staan.");

        return $this;
    }

    /** De waarde is gelijk aan $expected, of $expected (een functie) geeft true. */
    public function where(string $key, mixed $expected): static
    {
        PHPUnit::assertTrue(Arr::has($this->data, $key), "[{$key}] ontbreekt in de view-gegevens.");

        $actual = Arr::get($this->data, $key);

        if ($expected instanceof Closure) {
            PHPUnit::assertTrue($expected($actual), "[{$key}] voldoet niet aan de controle.");
        } else {
            PHPUnit::assertSame($expected, $actual, "[{$key}] heeft een andere waarde.");
        }

        return $this;
    }
}
