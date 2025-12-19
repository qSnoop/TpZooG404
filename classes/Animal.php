<?php

declare(strict_types=1);

abstract class Animal
{
    protected ?int $id;
    protected string $species;
    protected int $age;
    protected int $weight;
    protected int $size;
    protected bool $isHungry;
    protected bool $isSleeping;
    protected bool $isSick;

    public function __construct(
        string $species,
        int $age,
        int $weight,
        int $size,
        bool $isHungry = true,
        bool $isSleeping = false,
        bool $isSick = false,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->species = $species;
        $this->age = $age;
        $this->weight = $weight;
        $this->size = $size;
        $this->isHungry = $isHungry;
        $this->isSleeping = $isSleeping;
        $this->isSick = $isSick;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSpecies(): string
    {
        return $this->species;
    }

    public function getAge(): int
    {
        return $this->age;
    }

    public function getWeight(): int
    {
        return $this->weight;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function isHungry(): bool
    {
        return $this->isHungry;
    }

    public function isSleeping(): bool
    {
        return $this->isSleeping;
    }

    public function isSick(): bool
    {
        return $this->isSick;
    }

    public function getAllData(): array
    {
        return [
            'id' => $this->id,
            'species' => $this->species,
            'age' => $this->age,
            'weight' => $this->weight,
            'size' => $this->size,
            'isHungry' => $this->isHungry,
            'isSleeping' => $this->isSleeping,
            'isSick' => $this->isSick,
        ];
    }

    public function eat(): void
    {
        $this->isHungry = false;
    }

    public function heal(): void
    {
        $this->isSick = false;
    }

    public function sleep(): void
    {
        $this->isSleeping = true;
    }

    public function setSickness(): void
    {
        $this->isSick = true;
    }

    public function setHungry(): void
    {
        $this->isHungry = true;
    }

    public function wakeUp(): void
    {
        $this->isSleeping = false;
    }

    abstract public function makeSound(): string;
}
