<?php

declare(strict_types=1);

class AnimalRepository
{
    public function __construct(private PDO $pdo) {}

    /** @return Animal[] */
    public function findByEnclosureId(int $enclosureId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM animal WHERE enclosure_id = :enclosure_id');
        $stmt->execute(['enclosure_id' => $enclosureId]);

        $animals = [];

        while ($row = $stmt->fetch()) {
            $animals[] = $this->hydrateAnimal($row);
        }

        return $animals;
    }
    /** @return Animal[] */
    public function fetchAllAnimals(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM animal');
        $stmt->execute();

        $animals = [];


        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $animals[] = $this->hydrateAnimal($row);
        }

        return $animals;
    }

    private function hydrateAnimal(array $row): Animal
    {
        $isHungry = (bool) $row['is_hungry'];
        $isSleeping = (bool) $row['is_sleeping'];
        $isSick = (bool) $row['is_sick'];

        $commonArgs = [
            $row['species'],
            (int) $row['age'],
            (int) $row['weight'],
            (int) $row['size'],
            $isHungry,
            $isSleeping,
            $isSick,
            (int) $row['id'],
        ];

        return match ($row['class_type']) {
            'bear' => new Bear(...$commonArgs),
            'eagle' => new Eagle(...$commonArgs),
            'fish' => new Fish(...$commonArgs),
            'tiger' => new Tiger(...$commonArgs),
            default => new Bear(...$commonArgs),
        };
    }

    public function setAnimalsNotHungryByEnclosure(int $enclosureId): void
    {
        $stmt = $this->pdo->prepare('UPDATE animal SET is_hungry = 0 WHERE enclosure_id = :id');
        $stmt->execute(['id' => $enclosureId]);
    }

    public function updateAnimalEnclosure(int $animalId, int $enclosureId): void
    {
        $stmt = $this->pdo->prepare('UPDATE animal SET enclosure_id = :enclosure_id WHERE id = :id');
        $stmt->execute(['enclosure_id' => $enclosureId, 'id' => $animalId]);
    }
    public function updateState(Animal $animal): void
    {
        $stmt = $this->pdo->prepare('UPDATE animal SET is_hungry = :is_hungry, is_sleeping = :is_sleeping, is_sick = :is_sick WHERE id = :id');

        $stmt->execute([
            'is_hungry' => (int) $animal->isHungry(),
            'is_sleeping' => (int) $animal->isSleeping(),
            'is_sick' => (int) $animal->isSick(),
            'id' => $animal->getId(),
        ]);
    }
}
