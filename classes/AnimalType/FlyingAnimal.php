<?php

declare(strict_types=1);

abstract class FlyingAnimal extends Animal
{
    public function fly(): string
    {
        return $this->species . ' is flying';
    }
}
