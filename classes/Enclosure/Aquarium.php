<?php

declare(strict_types=1);

class Aquarium extends Enclosure
{
    private float $salinity;

    public function __construct(string $name, float $salinity = 35.0, string $cleanliness = 'good', int $maxAnimals = 6, ?int $id = null)
    {
        parent::__construct($name, $cleanliness, $maxAnimals, $id);
        $this->salinity = $salinity;
    }

    public function getSalinity(): float
    {
        return $this->salinity;
    }

    public function setSalinity(float $salinity): void
    {
        $this->salinity = $salinity;
    }

    public function canAddAnimal(Animal $animal): bool
    {
        if (!($animal instanceof AquaticAnimal)) {
            return false;
        }

        return parent::canAddAnimal($animal);
    }

    public function maintain(): string
    {
        $base = parent::maintain();
        if ($this->getAnimalCount() === 0 && $base === 'Enclosure cleaned') {
            return $base . ' and water salinity checked';
        }
        return $base;
    }

    public function getData(): array
    {
        $data = parent::getData();
        $data['salinity'] = $this->salinity;
        $data['type'] = 'aquarium';
        return $data;
    }
}
