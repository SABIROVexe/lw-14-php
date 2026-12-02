<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\InventoryDrop;
use App\Entity\Item;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class GameAdminController extends AbstractController
{
    private function getUploadsDir(): string
    {
        $dir = $this->getParameter('kernel.project_dir') . '/public/uploads';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return $dir;
    }

    private function ensurePlaceholderExists(): void
    {
        $placeholderPath = $this->getUploadsDir() . '/placeholder.svg';
        if (!file_exists($placeholderPath)) {
            $svg = '<svg xmlns="http://w3.org" width="80" height="80" viewBox="0 0 80 80">'
                . '<rect width="80" height="80" fill="#cccccc"/>'
                . '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="12" fill="#333333">Нет фото</text>'
                . '</svg>';
            file_put_contents($placeholderPath, $svg);
        }
    }

    /**
     * @param array<int, string> $errors
     */
    private function handlePhotoUpload(?UploadedFile $file, ValidatorInterface $validator, array &$errors): ?string
    {
        if ($file === null) {
            return null;
        }

        $fileConstraint = new Assert\File(
            maxSize: '5M',
            mimeTypes: ['image/jpeg', 'image/png'],
            mimeTypesMessage: 'Допускаются только изображения формата JPG или PNG.',
        );

        $violations = $validator->validate($file, $fileConstraint);
        if (count($violations) > 0) {
            foreach ($violations as $violation) {
                $errors[] = (string) $violation->getMessage();
            }
            return null;
        }

        $extension = $file->guessExtension() ?? 'png';
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $filename = uniqid('img_', true) . '.' . $extension;
        $file->move($this->getUploadsDir(), $filename);

        return $filename;
    }

    private function deletePhotoFile(?string $filename): void
    {
        if ($filename === null || $filename === '' || $filename === 'placeholder.svg') {
            return;
        }

        $path = $this->getUploadsDir() . '/' . $filename;
        if (file_exists($path)) {
            unlink($path);
        }
    }

    #[Route('/', name: 'game_admin', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $this->ensurePlaceholderExists();

        return $this->render('game_admin/index.html.twig', [
            'players' => $em->getRepository(Player::class)->findBy([], ['level' => 'DESC']),
            'items' => $em->getRepository(Item::class)->findBy([], ['price' => 'DESC']),
            'drops' => $em->getRepository(InventoryDrop::class)->findBy([], ['id' => 'DESC']),
            'errors' => [],
        ]);
    }

    #[Route('/player/create', name: 'player_create', methods: ['POST'])]
    public function createPlayer(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $errors = [];
        $player = new Player();
        $player->setNickname(trim((string) $request->request->get('nickname', '')));
        $player->setLevel((int) $request->request->get('level', 1));

        /** @var UploadedFile|null $photoFile */
        $photoFile = $request->files->get('photo');
        $savedFilename = $this->handlePhotoUpload($photoFile, $validator, $errors);

        if ($savedFilename !== null) {
            $player->setPhoto($savedFilename);
        }

        $violations = $validator->validate($player);
        foreach ($violations as $violation) {
            $errors[] = (string) $violation->getMessage();
        }

        if (count($errors) > 0) {
            $this->deletePhotoFile($savedFilename);
            return $this->renderWithErrors($em, $errors);
        }

        $em->persist($player);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/player/{id}/photo/replace', name: 'player_photo_replace', methods: ['POST'])]
    public function replacePlayerPhoto(int $id, Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $player = $em->getRepository(Player::class)->find($id);
        if ($player === null) {
            throw $this->createNotFoundException('Игрок не найден.');
        }

        /** @var UploadedFile|null $photoFile */
        $photoFile = $request->files->get('photo');
        if ($photoFile === null) {
            return $this->renderWithErrors($em, ['Выберите файл JPG или PNG для замены фото игрока.']);
        }

        $errors = [];
        $newFilename = $this->handlePhotoUpload($photoFile, $validator, $errors);
        if (count($errors) > 0 || $newFilename === null) {
            return $this->renderWithErrors($em, $errors);
        }

        $this->deletePhotoFile($player->getPhoto());
        $player->setPhoto($newFilename);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/player/{id}/photo/delete', name: 'player_photo_delete', methods: ['POST'])]
    public function deletePlayerPhoto(int $id, EntityManagerInterface $em): Response
    {
        $player = $em->getRepository(Player::class)->find($id);
        if ($player === null) {
            throw $this->createNotFoundException('Игрок не найден.');
        }

        $this->deletePhotoFile($player->getPhoto());
        $player->setPhoto(null);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/item/create', name: 'item_create', methods: ['POST'])]
    public function createItem(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $errors = [];
        $item = new Item();
        $item->setName(trim((string) $request->request->get('name', '')));
        $item->setRarity((string) $request->request->get('rarity', 'Обычный'));
        $item->setPrice((int) $request->request->get('price', 0));

        /** @var UploadedFile|null $photoFile */
        $photoFile = $request->files->get('photo');
        $savedFilename = $this->handlePhotoUpload($photoFile, $validator, $errors);

        if ($savedFilename !== null) {
            $item->setPhoto($savedFilename);
        }

        $violations = $validator->validate($item);
        foreach ($violations as $violation) {
            $errors[] = (string) $violation->getMessage();
        }

        if (count($errors) > 0) {
            $this->deletePhotoFile($savedFilename);
            return $this->renderWithErrors($em, $errors);
        }

        $em->persist($item);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/item/{id}/photo/replace', name: 'item_photo_replace', methods: ['POST'])]
    public function replaceItemPhoto(int $id, Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $item = $em->getRepository(Item::class)->find($id);
        if ($item === null) {
            throw $this->createNotFoundException('Предмет не найден.');
        }

        /** @var UploadedFile|null $photoFile */
        $photoFile = $request->files->get('photo');
        if ($photoFile === null) {
            return $this->renderWithErrors($em, ['Выберите файл JPG или PNG для замены фото предмета.']);
        }

        $errors = [];
        $newFilename = $this->handlePhotoUpload($photoFile, $validator, $errors);
        if (count($errors) > 0 || $newFilename === null) {
            return $this->renderWithErrors($em, $errors);
        }

        $this->deletePhotoFile($item->getPhoto());
        $item->setPhoto($newFilename);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/item/{id}/photo/delete', name: 'item_photo_delete', methods: ['POST'])]
    public function deleteItemPhoto(int $id, EntityManagerInterface $em): Response
    {
        $item = $em->getRepository(Item::class)->find($id);
        if ($item === null) {
            throw $this->createNotFoundException('Предмет не найден.');
        }

        $this->deletePhotoFile($item->getPhoto());
        $item->setPhoto('');
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    #[Route('/inventory/give', name: 'inventory_give', methods: ['POST'])]
    public function giveItems(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $playerId = (int) $request->request->get('player_id', 0);
        $itemIds = $request->request->all('item_ids');

        $player = $em->getRepository(Player::class)->find($playerId);

        $drop = new InventoryDrop();
        $drop->setPlayer($player);

        foreach ($itemIds as $itemId) {
            $item = $em->getRepository(Item::class)->find((int) $itemId);
            if ($item !== null) {
                $drop->addItem($item);
            }
        }

        $violations = $validator->validate($drop);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = (string) $violation->getMessage();
            }
            return $this->renderWithErrors($em, $errors);
        }

        $em->persist($drop);
        $em->flush();

        return $this->redirectToRoute('game_admin');
    }
    #[Route('/seed', name: 'game_seed', methods: ['GET'])]
    public function seed(EntityManagerInterface $em): Response
    {
        $this->ensurePlaceholderExists();
        $samplePng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        file_put_contents($this->getUploadsDir() . '/sample_item.png', $samplePng);

        $em->createQuery('DELETE FROM App\Entity\InventoryDrop')->execute();
        $em->createQuery('DELETE FROM App\Entity\Item')->execute();
        $em->createQuery('DELETE FROM App\Entity\Player')->execute();

        $p1 = (new Player())->setNickname('ShadowHunter')->setLevel(42);
        $p2 = (new Player())->setNickname('LightMage')->setLevel(15);
        $p3 = (new Player())->setNickname('NoobMaster')->setLevel(1);

        $i1 = (new Item())->setName('Ржавый кинжал')->setRarity('Обычный')->setPrice(50)->setPhoto('sample_item.png');
        $i2 = (new Item())->setName('Эльфийский лук')->setRarity('Редкий')->setPrice(1200)->setPhoto('sample_item.png');
        $i3 = (new Item())->setName('Клинок Дракона')->setRarity('Легендарный')->setPrice(15000)->setPhoto('sample_item.png');
        $i4 = (new Item())->setName('Зелье маны')->setRarity('Обычный')->setPrice(100)->setPhoto('sample_item.png');

        foreach ([$p1, $p2, $p3, $i1, $i2, $i3, $i4] as $entity) {
            $em->persist($entity);
        }

        $drop1 = (new InventoryDrop())->setPlayer($p1)->addItem($i3)->addItem($i4);
        $drop2 = (new InventoryDrop())->setPlayer($p2)->addItem($i2)->addItem($i4);
        $drop3 = (new InventoryDrop())->setPlayer($p3)->addItem($i1);

        foreach ([$drop1, $drop2, $drop3] as $drop) {
            $em->persist($drop);
        }

        $em->flush();

        return $this->redirectToRoute('game_admin');
    }

    /**
     * @param array<int, string> $errors
     */
    private function renderWithErrors(EntityManagerInterface $em, array $errors): Response
    {
        $this->ensurePlaceholderExists();

        return $this->render('game_admin/index.html.twig', [
            'players' => $em->getRepository(Player::class)->findBy([], ['level' => 'DESC']),
            'items' => $em->getRepository(Item::class)->findBy([], ['price' => 'DESC']),
            'drops' => $em->getRepository(InventoryDrop::class)->findBy([], ['id' => 'DESC']),
            'errors' => $errors,
        ]);
    }
}


