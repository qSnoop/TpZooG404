<?php

declare(strict_types=1);

class Worker
{
    private ?int $id;
    private string $name;
    private int $age;
    private string $gender;

    public function __construct(string $name, int $age, string $gender, ?int $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->age = $age;
        $this->gender = $gender;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getData(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'age' => $this->age,
            'gender' => $this->gender,
        ];
    }

    public function examineEnclosure(Enclosure $enclosure): array
    {
        return [
            'enclosure' => $enclosure->getData(),
            'animals'   => array_map(fn(Animal $a) => $a->getAllData(), $enclosure->getAnimals()),
        ];
    }

    public function cleanEnclosure(Enclosure $enclosure): string
    {
        if ($enclosure->getAnimalCount() === 0 && $enclosure->getCleanliness() !== 'good') {
            return $enclosure->maintain();
        }

        return 'Enclosure cannot be cleaned now';
    }

    public function feedEnclosure(Enclosure $enclosure): string
    {
        foreach ($enclosure->getAnimals() as $animal) {
            if (!$animal->isSleeping()) {
                $animal->eat();
            }
        }
        return 'Animals in enclosure ' . $enclosure->getName() . ' have been fed';
    }

    public function addAnimalToEnclosure(Enclosure $enclosure, Animal $animal): string
    {
        if ($enclosure->addAnimal($animal)) {
            return 'Animal added to enclosure ' . $enclosure->getName();
        }
        return 'Cannot add animal to enclosure ' . $enclosure->getName();
    }

    public function removeAnimalFromEnclosure(Enclosure $enclosure, Animal $animal): string
    {
        if ($enclosure->removeAnimal($animal)) {
            return 'Animal removed from enclosure ' . $enclosure->getName();
        }
        return 'Animal not found in enclosure ' . $enclosure->getName();
    }

    public function transferAnimal(Enclosure $from, Enclosure $to, Animal $animal): string
    {
        if ($to->canAddAnimal($animal) && $from->removeAnimal($animal)) {
            $to->addAnimal($animal);
            return 'Animal transferred from ' . $from->getName() . ' to ' . $to->getName();
        }
        return 'Transfer failed';
    }
}
