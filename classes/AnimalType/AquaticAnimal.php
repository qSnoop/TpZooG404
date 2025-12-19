<?php

declare(strict_types=1);

abstract class AquaticAnimal extends Animal
{
    public function swim(): string
    {
        return $this->species . ' is swimming';
    }
}
