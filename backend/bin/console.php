<?php

declare(strict_types=1);

use App\Entity\Product;
use App\Entity\ProductAttribute;
use App\Entity\ProductImage;
use App\Entity\User;
use App\Kernel;
use App\Service\ImportDispatcher;
use App\Service\ImportParser;
use App\Service\ProductService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

require __DIR__ . '/../vendor/autoload.php';

$container = Kernel::container();
$app = new Application('product-import', '0.1');

$app->register('doctrine:schema:update')
    ->setCode(function (InputInterface $input, OutputInterface $output) use ($container): int {
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $tool = new SchemaTool($em);
        $classes = $em->getMetadataFactory()->getAllMetadata();
        $tool->updateSchema($classes);
        $output->writeln('Schema updated.');

        return Command::SUCCESS;
    });

$app->register('fixtures:admin')
    ->setCode(function (InputInterface $input, OutputInterface $output) use ($container): int {
        $settings = $container->get('settings');
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $existing = $em->getRepository(User::class)->findOneBy(['email' => $settings['admin_email']]);
        if ($existing === null) {
            $user = new User();
            $user->setEmail($settings['admin_email']);
            $user->setPasswordHash(password_hash($settings['admin_password'], PASSWORD_DEFAULT));
            $em->persist($user);
            $em->flush();
            $output->writeln('Admin created: ' . $settings['admin_email']);
        } else {
            $output->writeln('Admin already exists.');
        }

        return Command::SUCCESS;
    });

$app->register('fixtures:load')
    ->setCode(function (InputInterface $input, OutputInterface $output) use ($container): int {
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $product = $em->getRepository(Product::class)->findOneBy(['externalCode' => 'FIXTURE-1']);
        if ($product === null) {
            $product = new Product();
            $product->setExternalCode('FIXTURE-1');
        }
        $product->setName('Fixture tights');
        $product->setDescription('Seed product');
        $product->setPrice('1000.00');
        $product->setDiscount('20.00');
        $product->clearAttributes();
        $attr = new ProductAttribute();
        $attr->setKey('Цвет');
        $attr->setValue('Nero');
        $product->addAttribute($attr);
        $product->clearImages();
        $img = new ProductImage();
        $img->setUrl('https://example.com/seed.jpg');
        $img->setPath('/uploads/seed.jpg');
        $product->addImage($img);
        $em->persist($product);
        $em->flush();
        $output->writeln('Fixtures loaded.');

        return Command::SUCCESS;
    });

$app->register('import:file')
    ->addArgument('path')
    ->setCode(function (InputInterface $input, OutputInterface $output) use ($container): int {
        $path = (string) $input->getArgument('path');
        $parser = $container->get(ImportParser::class);
        $products = $container->get(ProductService::class);
        $rows = $parser->parse($path);
        $count = 0;
        foreach ($rows as $row) {
            if ($row['externalCode'] === '' || $row['name'] === '') {
                continue;
            }
            $products->upsert($row);
            $count++;
        }
        $output->writeln('Imported ' . $count);

        return Command::SUCCESS;
    });

$app->register('messenger:consume')
    ->setCode(function (InputInterface $input, OutputInterface $output) use ($container): int {
        $output->writeln('Consuming import queue...');
        $container->get(ImportDispatcher::class)->consume();

        return Command::SUCCESS;
    });

$app->run();
