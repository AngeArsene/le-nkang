<?php

namespace App\Console\Commands;

use Illuminate\Console\Concerns\CreatesMatchingTest;
use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:action', description: 'Create a new action class')]
/**
 * Generate Laravel action classes with optional matching tests.
 */
class MakeActionCommand extends GeneratorCommand
{
    use CreatesMatchingTest;

    /** Resource type reported by the generator command. */
    protected $type = 'Action';

    /**
     * Resolve the action class stub.
     */
    protected function getStub(): string
    {
        return base_path('stubs/action.stub');
    }

    /**
     * Resolve the default namespace for generated actions.
     *
     * @param  string  $rootNamespace
     * @return string
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Actions';
    }
}
