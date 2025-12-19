<?php

declare(strict_types=1);

require __DIR__ . '/config/autoLoader.php';
require __DIR__ . '/config/database.php';

$pdo = getPDO();

$animalRepository = new AnimalRepository($pdo);
$workerRepository = new WorkerRepository($pdo);
$enclosureRepository = new EnclosureRepository($pdo, $animalRepository);
$zooRepository = new ZooRepository($pdo, $workerRepository, $enclosureRepository, $animalRepository);

$zoo = $zooRepository->findById(1);

foreach ($animalRepository->fetchAllAnimals() as $animal) {
    $zoo->main($animal);
}

if (!$zoo) {
    die('Zoo not found');
}

$worker = $zoo->getWorker();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if ($action === 'add_enclosure') {
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'enclosure';
        $cleanliness = $_POST['cleanliness'] ?? 'good';
        $height = $_POST['height'] !== '' ? (int)$_POST['height'] : null;
        $salinity = $_POST['salinity'] !== '' ? (float)$_POST['salinity'] : null;
        $maxAnimals = $_POST['max_animals'] !== '' ? (int)$_POST['max_animals'] : 6;

        if ($name === '') {
            $message = 'Enclosure name is required.';
        } else {
            $allowedTypes = ['enclosure', 'aviary', 'aquarium'];
            $allowedCleanliness = ['good', 'ok', 'bad'];

            if (!in_array($type, $allowedTypes, true)) {
                $type = 'enclosure';
            }
            if (!in_array($cleanliness, $allowedCleanliness, true)) {
                $cleanliness = 'good';
            }

            $zooId = $zoo->getId() ?? 1;

            $newId = $enclosureRepository->createEnclosure(
                $zooId,
                $name,
                $type,
                $cleanliness,
                $height,
                $salinity,
                $maxAnimals
            );

            $message = "New enclosure '{$name}' has been created (ID: {$newId}).";
        }

        $zoo = $zooRepository->findById(1);
        $worker = $zoo->getWorker();
    }
    if ($action === 'feed_enclosure') {
        $enclosureId = (int)($_POST['enclosure_id'] ?? 0);
        $enclosure = $enclosureRepository->findOneById($enclosureId);

        if ($enclosure) {
            $animalRepository->setAnimalsNotHungryByEnclosure($enclosureId);
            $message = "Animals in enclosure '{$enclosure->getName()}' have been fed.";
        } else {
            $message = 'Enclosure not found.';
        }

        $zoo = $zooRepository->findById(1);
        $worker = $zoo->getWorker();
    }
    if ($action === 'clean_enclosure') {
        $enclosureId = (int)($_POST['enclosure_id'] ?? 0);

        $zoo = $zooRepository->findById(1);
        $worker = $zoo->getWorker();

        $targetEnclosure = null;
        foreach ($zoo->getEnclosures() as $enc) {
            if ($enc->getId() === $enclosureId) {
                $targetEnclosure = $enc;
                break;
            }
        }

        if ($targetEnclosure) {
            $msg = $worker->cleanEnclosure($targetEnclosure);
            if (substr($msg, 0, 16) === 'Enclosure cleaned') {
                $enclosureRepository->setEnclosureClean($enclosureId);
            }

            $message = $msg;
        } else {
            $message = 'Enclosure not found.';
        }

        $zoo = $zooRepository->findById(1);
        $worker = $zoo->getWorker();
    }

    if ($action === 'transfer_animal') {
        $animalId = (int)($_POST['animal_id'] ?? 0);
        $fromEnclosureId = (int)($_POST['from_enclosure_id'] ?? 0);
        $toEnclosureId = (int)($_POST['to_enclosure_id'] ?? 0);

        if ($fromEnclosureId === $toEnclosureId) {
            $message = 'Source and target enclosure cannot be the same.';
        } else {
            $zoo = $zooRepository->findById(1);
            $worker = $zoo->getWorker();

            $fromEnclosure = null;
            $toEnclosure = null;
            $animalObj = null;

            foreach ($zoo->getEnclosures() as $enc) {
                if ($enc->getId() === $fromEnclosureId) {
                    $fromEnclosure = $enc;
                }
                if ($enc->getId() === $toEnclosureId) {
                    $toEnclosure = $enc;
                }
            }

            if ($fromEnclosure && $toEnclosure) {
                foreach ($fromEnclosure->getAnimals() as $a) {
                    if ($a->getId() === $animalId) {
                        $animalObj = $a;
                        break;
                    }
                }

                if ($animalObj) {
                    $msg = $worker->transferAnimal($fromEnclosure, $toEnclosure, $animalObj);

                    $expected = 'Animal transferred from ' . $fromEnclosure->getName() . ' to ' . $toEnclosure->getName();
                    if ($msg === $expected) {
                        $animalRepository->updateAnimalEnclosure($animalId, $toEnclosureId);
                    }

                    $message = $msg;
                } else {
                    $message = 'Animal not found in source enclosure.';
                }
            } else {
                $message = 'Enclosure not found.';
            }
        }

        $zoo = $zooRepository->findById(1);
        $worker = $zoo->getWorker();
    }
}

$zooData = $zoo->getData();
$enclosures = $zoo->getEnclosures();
$workerData = $worker->getData();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($zooData['name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="min-h-screen bg-gradient-to-br from-emerald-50 via-sky-50 to-amber-50">
    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 opacity-40">
            <div class="absolute -top-20 -left-24 h-64 w-64 rounded-full bg-emerald-200 blur-3xl"></div>
            <div class="absolute top-32 -right-10 h-72 w-72 rounded-full bg-sky-200 blur-3xl"></div>
            <div class="absolute bottom-0 left-20 h-60 w-60 rounded-full bg-amber-200 blur-3xl"></div>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 py-8 lg:py-10">
            <header class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between mb-8">
                <div class="space-y-4">
                    <div
                        class="inline-flex items-center gap-2 rounded-full bg-emerald-100/80 px-3 py-1 text-xs font-semibold text-emerald-800 shadow-sm">
                        <span class="flex items-center gap-1">
                            <i class="fa-solid fa-paw"></i>
                            <span>Welcome to the zoo</span>
                        </span>
                        <span class="h-1 w-1 rounded-full bg-emerald-500"></span>
                        <span><?= $zooData['totalAnimals'] ?> animals</span>
                    </div>
                    <div>
                        <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 flex items-center gap-3">
                            <?= htmlspecialchars($zooData['name']) ?>
                            <span class="text-2xl text-emerald-600">
                                <i class="fa-solid fa-leaf"></i>
                            </span>
                        </h1>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-xs sm:text-sm text-slate-700">
                        <div
                            class="inline-flex items-center gap-2 rounded-full bg-white/70 px-3 py-1 shadow-sm border border-slate-100">
                            <span class="text-lg text-slate-800">
                                <i class="fa-solid fa-mountain-sun"></i>
                            </span>
                            <span>Habitats: <span class="font-semibold"><?= count($enclosures) ?></span></span>
                        </div>
                        <div
                            class="inline-flex items-center gap-2 rounded-full bg-white/70 px-3 py-1 shadow-sm border border-slate-100">
                            <span class="text-lg text-sky-700">
                                <i class="fa-solid fa-flask"></i>
                            </span>
                            <span>Health & care</span>
                        </div>
                    </div>
                </div>

                <div
                    class="w-full max-w-xs rounded-2xl bg-white/80 backdrop-blur border border-emerald-100 shadow-lg p-4 sm:p-5">
                    <div class="flex items-center gap-3 mb-3">
                        <div
                            class="h-11 w-11 flex items-center justify-center rounded-full bg-emerald-500 text-white text-xl">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Zoo keeper</p>
                            <p class="text-sm font-semibold text-slate-900"><?= htmlspecialchars($workerData['name']) ?></p>
                            <p class="text-xs text-slate-500">
                                Age <?= $workerData['age'] ?> • <?= htmlspecialchars($workerData['gender']) ?>
                            </p>
                        </div>
                    </div>
                    <dl class="space-y-2 text-xs text-slate-600">
                        <div class="flex justify-between">
                            <dt class="flex items-center gap-1">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Active enclosures
                            </dt>
                            <dd class="font-semibold text-slate-900"><?= count($enclosures) ?></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="flex items-center gap-1">
                                <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                                Animals in care
                            </dt>
                            <dd class="font-semibold text-slate-900"><?= $zooData['totalAnimals'] ?></dd>
                        </div>
                    </dl>
                </div>
            </header>

            <?php if (!empty($message)): ?>
                <div
                    class="mb-6 rounded-2xl border border-emerald-100 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-900 flex items-start gap-3 shadow-sm">
                    <span class="mt-0.5 text-emerald-500">
                        <i class="fa-solid fa-circle-info"></i>
                    </span>
                    <p><?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <!-- Add new enclosure form -->
            <section
                class="mb-8 rounded-3xl border border-dashed border-emerald-200 bg-white/70 backdrop-blur-sm p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100">
                                <i class="fa-solid fa-plus text-emerald-700"></i>
                            </span>
                            Add a new enclosure
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Create a new habitat and configure its properties.
                        </p>
                    </div>
                </div>

                <form method="post" class="grid gap-4 md:grid-cols-3 lg:grid-cols-4 text-xs sm:text-sm">
                    <input type="hidden" name="action" value="add_enclosure">

                    <div class="flex flex-col gap-1">
                        <label for="enc_name" class="font-medium text-slate-700">Name</label>
                        <input id="enc_name" name="name" type="text" required
                            class="rounded-xl border border-slate-200 bg-white/70 px-3 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400"
                            placeholder="Enclosure name">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="enc_type" class="font-medium text-slate-700">Type</label>
                        <select id="enc_type" name="type"
                            class="rounded-xl border border-slate-200 bg-white/70 px-3 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <option value="enclosure">Standard enclosure</option>
                            <option value="aviary">Aviary (birds)</option>
                            <option value="aquarium">Aquarium (fish)</option>
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="enc_cleanliness" class="font-medium text-slate-700">Cleanliness</label>
                        <select id="enc_cleanliness" name="cleanliness"
                            class="rounded-xl border border-slate-200 bg-white/70 px-3 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <option value="good">Good</option>
                            <option value="ok">Ok</option>
                            <option value="bad">Bad</option>
                        </select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="enc_max" class="font-medium text-slate-700">Max animals</label>
                        <input id="enc_max" name="max_animals" type="number" min="1" value="6"
                            class="rounded-xl border border-slate-200 bg-white/70 px-3 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="enc_height" class="font-medium text-slate-700">Height (aviary)</label>
                        <input id="enc_height" name="height" type="number" step="1"
                            class="rounded-xl border border-slate-200 bg-white/70 px-3 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400"
                            placeholder="e.g. 18">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="enc_salinity" class="font-medium text-slate-700">Salinity (aquarium)</label>
                        <input id="enc_salinity" name="salinity" type="number" step="0.1"
                            class="rounded-xl border border-slate-200 bg-white/70 px-3 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400"
                            placeholder="e.g. 32.5">
                    </div>

                    <div class="flex items-end md:col-span-2 lg:col-span-1">
                        <button type="submit"
                            class="inline-flex items-center justify-center w-full md:w-auto rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                            <i class="fa-solid fa-plus mr-2"></i>
                            Create enclosure
                        </button>
                    </div>
                </form>
            </section>

            <main class="space-y-6">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-xs sm:text-sm text-slate-600">
                        <span class="inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span>Hover each habitat with your eyes to inspect the residents. Use the controls to feed, clean or move animals.</span>
                    </div>
                </div>

                <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    <?php foreach ($enclosures as $enclosure): ?>
                        <?php
                        $encData = $enclosure->getData();
                        $animals = $enclosure->getAnimals();
                        $clean = strtolower($encData['cleanliness']);
                        $typeLabel = $encData['type'] ?? 'enclosure';

                        $badgeClasses = 'bg-slate-100 text-slate-700';
                        $ringClasses = 'ring-slate-100';
                        $iconClass = 'fa-solid fa-mountain-sun';

                        if ($typeLabel === 'aviary') {
                            $iconClass = 'fa-solid fa-dove';
                            $ringClasses = 'ring-sky-100';
                        } elseif ($typeLabel === 'aquarium') {
                            $iconClass = 'fa-solid fa-fish';
                            $ringClasses = 'ring-sky-100';
                        } elseif (str_contains(strtolower($encData['name']), 'bear')) {
                            $iconClass = 'fa-solid fa-paw';
                            $ringClasses = 'ring-amber-100';
                        }

                        if ($clean === 'good') {
                            $badgeClasses = 'bg-emerald-100 text-emerald-800';
                        } elseif ($clean === 'ok') {
                            $badgeClasses = 'bg-amber-100 text-amber-800';
                        } elseif ($clean === 'bad') {
                            $badgeClasses = 'bg-rose-100 text-rose-800';
                        }
                        ?>
                        <section class="relative group">
                            <div
                                class="absolute inset-0 rounded-3xl bg-gradient-to-br from-white/60 via-white/80 to-white/60 shadow-xl blur-sm opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            <div
                                class="relative h-full rounded-3xl border border-slate-100/80 bg-white/80 backdrop-blur-sm p-5 shadow-sm group-hover:shadow-xl transition-shadow flex flex-col">
                                <div class="flex items-start justify-between gap-3 mb-3">
                                    <div class="space-y-1">
                                        <div
                                            class="inline-flex items-center gap-1.5 rounded-full bg-slate-900 text-slate-50 text-[10px] font-semibold px-2.5 py-1 uppercase tracking-wide">
                                            <span><?= htmlspecialchars($typeLabel) ?></span>
                                            <span class="opacity-70">zone</span>
                                        </div>
                                        <h2 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                                            <span><?= htmlspecialchars($encData['name']) ?></span>
                                        </h2>
                                    </div>
                                    <div class="flex flex-col items-end gap-2">
                                        <div
                                            class="h-10 w-10 flex items-center justify-center rounded-2xl bg-gradient-to-tr from-emerald-500/80 via-sky-500/80 to-amber-400/80 text-xl ring-4 <?= $ringClasses ?>">
                                            <i class="<?= $iconClass ?> text-white"></i>
                                        </div>
                                        <span
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $badgeClasses ?>">
                                            Cleanliness: <?= htmlspecialchars($encData['cleanliness']) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between text-xs text-slate-600 mb-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5">
                                            <span class="text-[10px] uppercase tracking-wide">Animals</span>
                                            <span
                                                class="text-xs font-semibold text-slate-900"><?= $encData['animalCount'] ?></span>
                                        </span>
                                        <?php if (isset($encData['height'])): ?>
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-sky-700">
                                                <span class="text-[10px] uppercase tracking-wide">Height</span>
                                                <span class="text-xs font-semibold"><?= $encData['height'] ?> m</span>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (isset($encData['salinity'])): ?>
                                            <span
                                                class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700">
                                                <span class="text-[10px] uppercase tracking-wide">Salinity</span>
                                                <span class="text-xs font-semibold"><?= $encData['salinity'] ?> g/L</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="hidden sm:flex gap-1 text-[10px] text-slate-400">
                                        <span>Tap to manage</span>
                                        <span>Feed • Clean • Move</span>
                                    </div>
                                </div>

                                <!-- Action buttons: Feed / Clean -->
                                <div class="flex flex-wrap gap-2 mb-3 text-[11px]">
                                    <form method="post">
                                        <input type="hidden" name="action" value="feed_enclosure">
                                        <input type="hidden" name="enclosure_id"
                                            value="<?= $enclosure->getId() ?>">
                                        <button type="submit"
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-600/90 px-3 py-1 font-semibold text-white hover:bg-emerald-700">
                                            <i class="fa-solid fa-bone"></i>
                                            <span>Feed animals</span>
                                        </button>
                                    </form>

                                    <form method="post">
                                        <input type="hidden" name="action" value="clean_enclosure">
                                        <input type="hidden" name="enclosure_id"
                                            value="<?= $enclosure->getId() ?>">
                                        <button type="submit"
                                            class="inline-flex items-center gap-1 rounded-full bg-sky-600/90 px-3 py-1 font-semibold text-white hover:bg-sky-700">
                                            <i class="fa-solid fa-broom"></i>
                                            <span>Clean enclosure</span>
                                        </button>
                                    </form>
                                </div>

                                <div class="mt-2 border-t border-dashed border-slate-200 pt-3 flex-1">
                                    <?php if (empty($animals)): ?>
                                        <p class="text-sm text-slate-500 italic">No animals in this habitat yet.</p>
                                    <?php else: ?>
                                        <ul class="space-y-2">
                                            <?php foreach ($animals as $animal): ?>
                                                <?php $a = $animal->getAllData(); ?>
                                                <li
                                                    class="rounded-2xl border border-slate-100 bg-slate-50/70 px-3 py-2 flex flex-col gap-1">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <div class="flex items-center gap-2">
                                                            <?php
                                                            $speciesIcon = 'fa-solid fa-paw';
                                                            if (strtolower($a['species']) === 'bear') {
                                                                $speciesIcon = 'fa-solid fa-paw';
                                                            } elseif (strtolower($a['species']) === 'eagle') {
                                                                $speciesIcon = 'fa-solid fa-dove';
                                                            } elseif (strtolower($a['species']) === 'fish') {
                                                                $speciesIcon = 'fa-solid fa-fish';
                                                            } elseif (strtolower($a['species']) === 'tiger') {
                                                                $speciesIcon = 'fa-solid fa-cat';
                                                            }
                                                            ?>
                                                            <span class="text-base text-slate-800">
                                                                <i class="<?= $speciesIcon ?>"></i>
                                                            </span>
                                                            <span class="text-sm font-semibold text-slate-900">
                                                                <?= htmlspecialchars($a['species']) ?>
                                                            </span>
                                                        </div>
                                                        <div class="flex flex-wrap gap-1.5">
                                                            <span
                                                                class="inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[10px] font-medium text-slate-700">
                                                                <?= $a['age'] ?> yrs
                                                            </span>
                                                            <span
                                                                class="inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[10px] font-medium text-slate-700">
                                                                <?= $a['weight'] ?> kg
                                                            </span>
                                                            <span
                                                                class="inline-flex items-center rounded-full bg-white px-2 py-0.5 text-[10px] font-medium text-slate-700">
                                                                <?= $a['size'] ?> cm
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="flex flex-wrap gap-2 text-[11px]">
                                                        <span
                                                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 bg-amber-50 text-amber-700">
                                                            <span>Hungry</span>
                                                            <span class="font-semibold">
                                                                <?= $a['isHungry'] ? 'yes' : 'no' ?>
                                                            </span>
                                                        </span>
                                                        <span
                                                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 bg-sky-50 text-sky-700">
                                                            <span>Sleeping</span>
                                                            <span class="font-semibold">
                                                                <?= $a['isSleeping'] ? 'yes' : 'no' ?>
                                                            </span>
                                                        </span>
                                                        <span
                                                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 bg-rose-50 text-rose-700">
                                                            <span>Sick</span>
                                                            <span class="font-semibold">
                                                                <?= $a['isSick'] ? 'yes' : 'no' ?>
                                                            </span>
                                                        </span>
                                                    </div>

                                                    <!-- Transfer animal form -->
                                                    <div class="mt-2 pt-2 border-t border-dashed border-slate-200">
                                                        <form method="post"
                                                            class="flex flex-wrap items-center gap-2 text-[11px]">
                                                            <input type="hidden" name="action"
                                                                value="transfer_animal">
                                                            <input type="hidden" name="animal_id"
                                                                value="<?= $animal->getId() ?>">
                                                            <input type="hidden" name="from_enclosure_id"
                                                                value="<?= $enclosure->getId() ?>">

                                                            <label class="text-slate-500">
                                                                Move to:
                                                            </label>
                                                            <select name="to_enclosure_id"
                                                                class="rounded-full border border-slate-200 bg-white px-2 py-0.5 focus:outline-none focus:ring-1 focus:ring-emerald-400">
                                                                <?php foreach ($enclosures as $targetEnc): ?>
                                                                    <?php if ($targetEnc->getId() === $enclosure->getId()) continue; ?>
                                                                    <option
                                                                        value="<?= $targetEnc->getId() ?>">
                                                                        <?= htmlspecialchars($targetEnc->getName()) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <button type="submit"
                                                                class="inline-flex items-center gap-1 rounded-full bg-indigo-600 px-3 py-0.5 font-semibold text-white hover:bg-indigo-700">
                                                                <i class="fa-solid fa-arrow-right-arrow-left"></i>
                                                                <span>Transfer</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>
</body>

</html>