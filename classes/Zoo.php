<?php

declare(strict_types=1);

class Zoo
{
    private ?int $id;
    private string $name;
    private Worker $worker;
    private AnimalRepository $animalRepository;
    /** @var Enclosure[] */
    private array $enclosures = [];
    private int $maxEnclosures;

    public function __construct(string $name, Worker $worker, AnimalRepository $animalRepository, int $maxEnclosures = 10, ?int $id = null)
    {
        $this->id = $id;
        $this->name = $name;
        $this->worker = $worker;
        $this->animalRepository = $animalRepository;
        $this->maxEnclosures = $maxEnclosures;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getWorker(): Worker
    {
        return $this->worker;
    }

    public function addEnclosure(Enclosure $enclosure): bool
    {
        if (count($this->enclosures) >= $this->maxEnclosures) {
            return false;
        }
        $this->enclosures[] = $enclosure;
        return true;
    }

    /** @return Enclosure[] */
    public function getEnclosures(): array
    {
        return $this->enclosures;
    }

    public function getTotalAnimals(): int
    {
        $total = 0;
        foreach ($this->enclosures as $enclosure) {
            $total += $enclosure->getAnimalCount();
        }
        return $total;
    }

    public function getData(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'worker' => $this->worker->getData(),
            'totalAnimals' => $this->getTotalAnimals(),
        ];
    }
    public function main(Animal $animal): void
    {
        $rdmNumber = mt_rand(1, 3);

        switch ($rdmNumber) {
            case 1:
                $animal->sleep();
                break;

            case 2:
                $animal->setHungry();
                break;

            case 3:
                $animal->setSickness();
                break;
        }

        $this->animalRepository->updateState($animal);
    }
}
