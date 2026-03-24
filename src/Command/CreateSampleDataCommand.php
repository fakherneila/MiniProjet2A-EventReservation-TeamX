<?php
// src/Command/CreateSampleDataCommand.php
namespace App\Command;

use App\Entity\Event;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:create-sample-data')]
class CreateSampleDataCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }
    
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $events = [
            [
                'title' => 'Tech Conference 2026',
                'description' => 'Join us for the biggest tech conference of the year! Speakers from Google, Microsoft, and more.',
                'date' => new \DateTime('+30 days'),
                'location' => 'Tunis, Tunisia',
                'seats' => 100,
                'image' => 'https://via.placeholder.com/400x200?text=Tech+Conference'
            ],
            [
                'title' => 'Music Festival',
                'description' => 'Live music from top international artists. Three days of amazing performances!',
                'date' => new \DateTime('+45 days'),
                'location' => 'Sousse, Tunisia',
                'seats' => 500,
                'image' => 'https://via.placeholder.com/400x200?text=Music+Festival'
            ],
            [
                'title' => 'Art Exhibition',
                'description' => 'Modern art exhibition featuring works from local and international artists.',
                'date' => new \DateTime('+15 days'),
                'location' => 'Sfax, Tunisia',
                'seats' => 50,
                'image' => 'https://via.placeholder.com/400x200?text=Art+Exhibition'
            ]
        ];
        
        foreach ($events as $eventData) {
            $event = new Event();
            $event->setTitle($eventData['title']);
            $event->setDescription($eventData['description']);
            $event->setDate($eventData['date']);
            $event->setLocation($eventData['location']);
            $event->setSeats($eventData['seats']);
            $event->setImage($eventData['image']);
            
            $this->em->persist($event);
        }
        
        $this->em->flush();
        
        $output->writeln('Sample events created successfully!');
        
        return Command::SUCCESS;
    }
}