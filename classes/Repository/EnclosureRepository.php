<?php

declare(strict_types=1);

class EnclosureRepository
{
    public function __construct(private PDO $pdo, private AnimalRepository $animalRepository) {}

    /** @return Enclosure[] */
    public function findByZooId(int $zooId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM enclosure WHERE zoo_id = :zoo_id');
        $stmt->execute(['zoo_id' => $zooId]);

        $enclosures = [];

        while ($row = $stmt->fetch()) {
            $enclosures[] = $this->hydrateEnclosureWithAnimals($row);
        }

        return $enclosures;
    }

    private function hydrateEnclosureWithAnimals(array $row): Enclosure
    {
        $cleanliness = $row['cleanliness'];
        $maxAnimals = (int) $row['max_animals'];
        $id = (int) $row['id'];

        switch ($row['type']) {
            case 'aviary':
                $enclosure = new Aviary(
                    $row['name'],
                    (int) $row['height'],
                    $cleanliness,
                    $maxAnimals,
                    $id
                );
                break;

            case 'aquarium':
                $enclosure = new Aquarium(
                    $row['name'],
                    (float) $row['salinity'],
                    $cleanliness,
                    $maxAnimals,
                    $id
                );
                break;

            default:
                $enclosure = new Enclosure(
                    $row['name'],
                    $cleanliness,
                    $maxAnimals,
                    $id
                );
        }

        $animals = $this->animalRepository->findByEnclosureId($id);
        foreach ($animals as $animal) {
            $enclosure->addAnimal($animal);
        }

        return $enclosure;
    }

    public function setEnclosureClean(int $enclosureId): void
    {
        $stmt = $this->pdo->prepare('UPDATE enclosure SET cleanliness = "good" WHERE id = :id');
        $stmt->execute(['id' => $enclosureId]);
    }

    public function findOneById(int $id): ?Enclosure
    {
        $stmt = $this->pdo->prepare('SELECT * FROM enclosure WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $cleanliness = $row['cleanliness'];
        $maxAnimals  = (int) $row['max_animals'];

        return match ($row['type']) {
            'aviary' => new Aviary($row['name'], (int)$row['height'], $cleanliness, $maxAnimals, (int)$row['id']),
            'aquarium' => new Aquarium($row['name'], (float)$row['salinity'], $cleanliness, $maxAnimals, (int)$row['id']),
            default => new Enclosure($row['name'], $cleanliness, $maxAnimals, (int)$row['id']),
        };
    }

    public function createEnclosure(
        int $zooId,
        string $name,
        string $type,
        string $cleanliness,
        ?int $height,
        ?float $salinity,
        int $maxAnimals = 6
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO enclosure (zoo_id, name, cleanliness, type, height, salinity, max_animals)
             VALUES (:zoo_id, :name, :cleanliness, :type, :height, :salinity, :max_animals)'
        );

        if ($type !== 'aviary') {
            $height = null;
        }
        if ($type !== 'aquarium') {
            $salinity = null;
        }

        $stmt->execute([
            'zoo_id' => $zooId,
            'name' => $name,
            'cleanliness' => $cleanliness,
            'type' => $type,
            'height' => $height,
            'salinity' => $salinity,
            'max_animals' => $maxAnimals,
        ]);

        return (int)$this->pdo->lastInsertId();
    }
}
