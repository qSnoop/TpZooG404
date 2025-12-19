<?php

declare(strict_types=1);

class WorkerRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findById(int $id): ?Worker
    {
        $stmt = $this->pdo->prepare('SELECT * FROM worker WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return new Worker(
            $row['name'],
            (int) $row['age'],
            $row['gender'],
            (int) $row['id']
        );
    }
}
