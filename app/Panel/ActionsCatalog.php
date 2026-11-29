<?php

namespace App\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;

/**
 * Actions del panel (#115): qué hace cada una (su comentario), las reglas de
 * validación del Form Request que la alimenta (#180) y qué ficheros la usan.
 * El Form Request se lee del PHPDoc de sus métodos: «validado (XRequest)».
 */
class ActionsCatalog
{
    /**
     * @return list<array{class: string, domain: string, summary: string, methods: list<string>, rules: array<string, list<string>>, usedBy: list<string>}>
     */
    public static function all(): array
    {
        $sources = self::sources();
        $actions = [];

        foreach (Finder::create()->files()->in(app_path('Actions'))->name('*.php')->sortByName() as $file) {
            $class = 'App\\Actions\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (class_exists($class)) {
                $actions[] = self::describe($class, $sources);
            }
        }

        return $actions;
    }

    /**
     * @param  class-string  $class
     * @param  array<string, string>  $sources  ruta → código
     * @return array{class: string, domain: string, summary: string, methods: list<string>, rules: array<string, list<string>>, usedBy: list<string>}
     */
    private static function describe(string $class, array $sources): array
    {
        $reflection = new ReflectionClass($class);

        return [
            'class' => $reflection->getShortName(),
            'domain' => Str::of($class)->after('App\\Actions\\')->beforeLast('\\')->toString(),
            'summary' => self::summary((string) $reflection->getDocComment()),
            'methods' => array_values(array_map(
                fn (ReflectionMethod $m): string => $m->getName(),
                array_filter($reflection->getMethods(ReflectionMethod::IS_PUBLIC), fn (ReflectionMethod $m): bool => $m->class === $class && ! $m->isConstructor()),
            )),
            'rules' => self::rules($reflection),
            'usedBy' => array_keys(array_filter($sources, fn (string $code, string $path): bool => $path !== 'app/Actions/'.str_replace('\\', '/', Str::after($class, 'App\\Actions\\')).'.php' && str_contains($code, $class), ARRAY_FILTER_USE_BOTH)),
        ];
    }

    /** El comentario de la clase, sin asteriscos y en un solo párrafo */
    private static function summary(string $doc): string
    {
        $text = (string) preg_replace('/^\s*\/?\*+\/?\s?/m', '', $doc);
        $text = (string) preg_split('/^\s*@/m', $text)[0];

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return array<string, list<string>>
     */
    private static function rules(ReflectionClass $reflection): array
    {
        $request = self::formRequest($reflection);
        if ($request === null) {
            return [];
        }

        // Si las reglas dependen del contexto, rulesFor() sin argumentos da el juego completo
        $form = new ReflectionClass($request);
        $rules = $form->hasMethod('rulesFor')
            ? $form->getMethod('rulesFor')->invoke(null)
            : $form->getMethod('rules')->invoke($form->newInstance());
        if (! is_array($rules)) {
            return [];
        }

        return array_map(
            fn ($list): array => array_map(fn ($rule): string => is_string($rule) ? $rule : class_basename($rule), is_array($list) ? array_values($list) : explode('|', (string) $list)),
            $rules,
        );
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return class-string<FormRequest>|null
     */
    private static function formRequest(ReflectionClass $reflection): ?string
    {
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (preg_match('/validado \((\w+Request)\)/', (string) $method->getDocComment(), $m) !== 1) {
                continue;
            }
            foreach (Finder::create()->files()->in(app_path('Http/Requests'))->name($m[1].'.php') as $file) {
                $class = 'App\\Http\\Requests\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

                return is_subclass_of($class, FormRequest::class) ? $class : null;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private static function sources(): array
    {
        $sources = [];

        foreach (Finder::create()->files()->in([app_path(), base_path('routes')])->name('*.php') as $file) {
            $sources[Str::after($file->getPathname(), base_path().'/')] = $file->getContents();
        }

        ksort($sources);

        return $sources;
    }
}
