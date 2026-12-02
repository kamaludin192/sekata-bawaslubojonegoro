<?php

namespace App\Contracts;

interface TransactionRunnerInterface
{
    /**
     * Run the given callback inside an atomic critical write transaction.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function run(callable $callback): mixed;
}
