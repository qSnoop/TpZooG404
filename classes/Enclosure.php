<?php

declare(strict_types=1);

class Enclosure
{
    protected ?int $id;
    protected string $name;
    protected string $cleanliness;
    /** @var Animal[] */
    protected array $animals = [];
    protected int $maxAnimals = 6;

    public function __construct(string $name, string $cleanliness = 'good', int $maxAnimals = 6, ?int $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->cleanliness = $cleanliness;
        $this->maxAnimals = $maxAnimals;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCleanliness(): string
    {
        return $this->cleanliness;
    }

    public function setCleanliness(string $cleanliness): void
    {
        $this->cleanliness = $cleanliness;
    }

    /** @return Animal[] */
    public function getAnimals(): array
    {
        return $this->animals;
    }

    public function getAnimalCount(): int
    {
        return count($this->animals);
    }

    public function canAddAnimal(Animal $animal): bool
    {
        if ($this->getAnimalCount() >= $this->maxAnimals) {
            return false;
        }

        if ($this->getAnimalCount() === 0) {
            return true;
        }

        return $this->animals[0]->getSpecies() === $animal->getSpecies();
    }

    public function addAnimal(Animal $animal): bool
    {
        if (!$this->canAddAnimal($animal)) {
            return false;
        }

        $this->animals[] = $animal;
        return true;
    }

    public function removeAnimal(Animal $animal): bool
    {
        foreach ($this->animals as $index => $a) {
            if ($a === $animal) {
                array_splice($this->animals, $index, 1);
                return true;
            }
        }
        return false;
    }

    public function maintain(): string
    {
        if ($this->getAnimalCount() > 0) {
            return 'Enclosure is not empty';
        }

        $this->cleanliness = 'good';
        return 'Enclosure cleaned';
    }

    public function getData(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'cleanliness' => $this->cleanliness,
            'animalCount' => $this->getAnimalCount(),
            'type' => 'enclosure',
        ];
    }
}
