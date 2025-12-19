<?php

declare(strict_types=1);

class Aviary extends Enclosure
{
    private int $height;

    public function __construct(string $name, int $height, string $cleanliness = 'good', int $maxAnimals = 6, ?int $id = null)
    {
        parent::__construct($name, $cleanliness, $maxAnimals, $id);
        $this->height = $height;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function canAddAnimal(Animal $animal): bool
    {
        if (!($animal instanceof FlyingAnimal)) {
            return false;
        }

        return parent::canAddAnimal($animal);
    }

    public function maintain(): string
    {
        $base = parent::maintain();
        if ($this->getAnimalCount() === 0 && $base === 'Enclosure cleaned') {
            return $base . ' and top of cage checked';
        }
        return $base;
    }

    public function getData(): array
    {
        $data = parent::getData();
        $data['height'] = $this->height;
        $data['type']   = 'aviary';
        return $data;
    }
}
