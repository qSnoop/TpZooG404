<?php

declare(strict_types=1);

class ZooRepository
{
    public function __construct(
        private PDO $pdo,
        private WorkerRepository $workerRepository,
        private EnclosureRepository $enclosureRepository,
        private AnimalRepository $animalRepository,
    ) {}

    public function findById(int $id): ?Zoo
    {
        $stmt = $this->pdo->prepare('SELECT * FROM zoo WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $worker = $this->workerRepository->findById((int)$row['worker_id']);
        if (!$worker) {
            return null;
        }

        $zoo = new Zoo(
            $row['name'],
            $worker,
            $this->animalRepository,
            (int)$row['max_enclosures'],
            (int)$row['id']
        );

        $enclosures = $this->enclosureRepository->findByZooId((int)$row['id']);
        foreach ($enclosures as $enclosure) {
            $zoo->addEnclosure($enclosure);
        }

        return $zoo;
    }
}
