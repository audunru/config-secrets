<?php

namespace audunru\ConfigSecrets\Tests\Fixtures;

use Closure;
use Error;
use Exception;
use Psr\Http\Message\StreamInterface;
use ReflectionClass;
use SensitiveParameterValue;
use Throwable;

/**
 * Collects every string that an error reporter can reach from a value: properties (also private),
 * stream contents, exception messages, previous exceptions and trace arguments.
 *
 * Frames of the tests and of PHPUnit are skipped, because a test method can have a credential as an
 * argument. The value in a SensitiveParameterValue is skipped, because it is hidden from reporters.
 */
class ReachableStrings
{
    private const MAX_DEPTH = 10;

    private array $strings = [];

    private array $seen = [];

    public static function from(mixed $value): array
    {
        $collector = new self;
        $collector->collect($value, 0);

        return $collector->strings;
    }

    private function collect(mixed $value, int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            return;
        }

        if (is_string($value)) {
            $this->strings[] = $value;

            return;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $this->collect($item, $depth + 1);
            }

            return;
        }

        if ($this->shouldVisit($value)) {
            $this->collectObject($value, $depth);
        }
    }

    private function shouldVisit(mixed $value): bool
    {
        return is_object($value)
            && ! $value instanceof Closure
            && ! $value instanceof SensitiveParameterValue
            && ! isset($this->seen[spl_object_id($value)]);
    }

    private function collectObject(object $value, int $depth): void
    {
        $this->seen[spl_object_id($value)] = true;

        if ($value instanceof Throwable) {
            $this->collectThrowable($value, $depth);
        }

        if ($value instanceof StreamInterface) {
            $this->strings[] = (string) $value;
        }

        for ($class = new ReflectionClass($value); $class !== false && ! $this->isBaseThrowable($class); $class = $class->getParentClass()) {
            $this->collectProperties($value, $class, $depth);
        }
    }

    private function collectThrowable(Throwable $throwable, int $depth): void
    {
        $this->strings[] = $throwable->getMessage();

        $frames = array_filter($throwable->getTrace(), fn (array $frame) => ! $this->isTestFrame($frame));
        $this->collect(array_map(fn (array $frame) => $frame['args'] ?? [], $frames), $depth + 1);
        $this->collect($throwable->getPrevious(), $depth + 1);
    }

    private function collectProperties(object $value, ReflectionClass $class, int $depth): void
    {
        foreach ($class->getProperties() as $property) {
            if ($property->isStatic() || $property->getDeclaringClass()->getName() !== $class->getName() || ! $property->isInitialized($value)) {
                continue;
            }

            $this->collect($property->getValue($value), $depth + 1);
        }
    }

    private function isBaseThrowable(ReflectionClass $class): bool
    {
        return in_array($class->getName(), [Exception::class, Error::class], true);
    }

    private function isTestFrame(array $frame): bool
    {
        $class = $frame['class'] ?? '';

        return str_starts_with($class, 'audunru\\ConfigSecrets\\Tests\\') || str_starts_with($class, 'PHPUnit\\');
    }
}
