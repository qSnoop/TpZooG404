<?php

declare(strict_types=1);

abstract class TerrestrialAnimal extends Animal
{
    public function wander(): string
    {
        return $this->species . ' is wandering';
    }
}
