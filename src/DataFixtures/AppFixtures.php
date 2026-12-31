<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[When(env: 'dev')]
#[When(env: 'test')]
class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Create Users
        $adminUser = new User();
        $adminUser->setEmail('admin@music.test');
        $adminUser->setFullName('Demo Admin');
        $adminUser->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $adminUser->setPassword(
            $this->passwordHasher->hashPassword($adminUser, 'DemoAdmin!42')
        );
        $manager->persist($adminUser);

        $regularUser = new User();
        $regularUser->setEmail('customer@music.test');
        $regularUser->setFullName('Demo Customer');
        $regularUser->setRoles(['ROLE_USER']);
        $regularUser->setPassword(
            $this->passwordHasher->hashPassword($regularUser, 'DemoShop!42')
        );
        $manager->persist($regularUser);

        // Create Categories with Products (3 per category, 1 out of stock)
        $categoriesData = [
            [
                'name' => 'String',
                'description' => 'String instruments including guitars, violins, cellos, and bass',
                'slug' => 'string',
                'image' => 'https://images.unsplash.com/photo-1510915361894-db8b60106cb1?w=800&h=600&fit=crop',
                'products' => [
                    [
                        'name' => 'Fender Stratocaster Electric Guitar',
                        'description' => 'Iconic electric guitar with versatile tone. Perfect for rock, blues, and pop. Features 3 single-coil pickups and smooth playability.',
                        'price' => '899.99',
                        'stock' => 15,
                        'slug' => 'fender-stratocaster-electric-guitar',
                        'featured' => true,
                        'images' => [
                            'https://images.unsplash.com/photo-1564186763535-ebb21ef5277f?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1516924962500-2b4b3b99ea02?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Yamaha Acoustic Violin 4/4',
                        'description' => 'Professional full-size violin with spruce top and maple body. Rich, warm tone suitable for classical and contemporary music.',
                        'price' => '549.99',
                        'stock' => 0, // OUT OF STOCK
                        'slug' => 'yamaha-acoustic-violin-44',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1612225330812-01a9c6b355ec?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1511192336575-5a79af67a629?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Ibanez 5-String Bass Guitar',
                        'description' => 'Modern 5-string bass with active pickups. Extended range for versatile playing styles. Comfortable slim neck profile.',
                        'price' => '699.99',
                        'stock' => 8,
                        'slug' => 'ibanez-5-string-bass-guitar',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1556449895-a33c9dba33dd?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1510915228340-29c85a43dcfe?w=800&h=600&fit=crop'
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Brass',
                'description' => 'Brass instruments including trumpets, trombones, tubas, and French horns',
                'slug' => 'brass',
                'image' => 'https://images.unsplash.com/photo-1511192336575-5a79af67a629?w=800&h=600&fit=crop',
                'products' => [
                    [
                        'name' => 'Bach Stradivarius Trumpet',
                        'description' => 'Professional Bb trumpet with .459" bore. Clear, brilliant tone with excellent projection. Gold brass bell for warm sound.',
                        'price' => '1899.99',
                        'stock' => 5,
                        'slug' => 'bach-stradivarius-trumpet',
                        'featured' => true,
                        'images' => [
                            'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'King Tenor Trombone',
                        'description' => 'Student model trombone with .525" bore. Durable construction perfect for beginners. Includes hard case and mouthpiece.',
                        'price' => '649.99',
                        'stock' => 12,
                        'slug' => 'king-tenor-trombone',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1519892300165-cb5542fb47c7?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1598343223506-02a45160e5c7?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Yamaha Double French Horn',
                        'description' => 'Professional F/Bb double horn with detachable bell. Rich, full tone across all registers. Nickel silver construction.',
                        'price' => '2499.99',
                        'stock' => 0, // OUT OF STOCK
                        'slug' => 'yamaha-double-french-horn',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1511192336575-5a79af67a629?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1612697260081-1e94d8e9e69f?w=800&h=600&fit=crop'
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Percussion',
                'description' => 'Drums, cymbals, xylophones, congas, and all percussion instruments',
                'slug' => 'percussion',
                'image' => 'https://images.unsplash.com/photo-1519892300165-cb5542fb47c7?w=800&h=600&fit=crop',
                'products' => [
                    [
                        'name' => 'Pearl Export 5-Piece Drum Kit',
                        'description' => 'Complete drum set with hardware and cymbals. Features poplar shells for punchy tone. Perfect for rock and pop music.',
                        'price' => '799.99',
                        'stock' => 6,
                        'slug' => 'pearl-export-5-piece-drum-kit',
                        'featured' => true,
                        'images' => [
                            'https://images.unsplash.com/photo-1519892300165-cb5542fb47c7?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1571327073757-71d13c24de30?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Zildjian A Custom Cymbal Set',
                        'description' => 'Professional cymbal pack including 14" hi-hats, 16" crash, and 20" ride. Bright, cutting tone with great stick definition.',
                        'price' => '899.99',
                        'stock' => 0, // OUT OF STOCK
                        'slug' => 'zildjian-custom-cymbal-set',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1460036521480-ff49c08c2781?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1614963326505-842a8a562b85?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'LP Aspire Congas Set',
                        'description' => 'Hand-carved 10" and 11" congas with natural rawhide heads. Authentic Latin sound with adjustable height stands.',
                        'price' => '449.99',
                        'stock' => 10,
                        'slug' => 'lp-aspire-congas-set',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1579954115545-a95591f28bfc?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1620503374956-c942862f0372?w=800&h=600&fit=crop'
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Woodwind',
                'description' => 'Flutes, clarinets, saxophones, oboes, and woodwind instruments',
                'slug' => 'woodwind',
                'image' => 'https://images.unsplash.com/photo-1510915228340-29c85a43dcfe?w=800&h=600&fit=crop',
                'products' => [
                    [
                        'name' => 'Yamaha Alto Saxophone YAS-280',
                        'description' => 'Student alto sax with excellent intonation and response. Durable lacquered brass body. Includes case and accessories.',
                        'price' => '1299.99',
                        'stock' => 8,
                        'slug' => 'yamaha-alto-saxophone-yas280',
                        'featured' => true,
                        'images' => [
                            'https://images.unsplash.com/photo-1519139270028-a41ead0e5e1b?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1551447662-6c4b9c14e933?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Pearl Quantz Concert Flute',
                        'description' => 'Intermediate flute with silver-plated head joint. Beautiful tone and responsive action. Perfect for advancing students.',
                        'price' => '549.99',
                        'stock' => 14,
                        'slug' => 'pearl-quantz-concert-flute',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1563412692661-61bbfd479351?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1516924962500-2b4b3b99ea02?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Buffet R13 Professional Clarinet',
                        'description' => 'World-renowned professional Bb clarinet. Grenadilla wood body with silver-plated keys. Exceptional tone and projection.',
                        'price' => '2799.99',
                        'stock' => 0, // OUT OF STOCK
                        'slug' => 'buffet-r13-professional-clarinet',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?w=800&h=600&fit=crop'
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Keyboard',
                'description' => 'Pianos, organs, synthesizers, and keyboard instruments',
                'slug' => 'keyboard',
                'image' => 'https://images.unsplash.com/photo-1520523839897-bd0b52f945a0?w=800&h=600&fit=crop',
                'products' => [
                    [
                        'name' => 'Yamaha P-125 Digital Piano',
                        'description' => '88-key weighted digital piano with Pure CF sound engine. Built-in speakers and rhythms. USB connectivity for recording.',
                        'price' => '649.99',
                        'stock' => 12,
                        'slug' => 'yamaha-p125-digital-piano',
                        'featured' => true,
                        'images' => [
                            'https://images.unsplash.com/photo-1520523839897-bd0b52f945a0?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1612697260081-1e94d8e9e69f?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Korg SV-2 Stage Piano',
                        'description' => 'Professional 88-key stage piano with vintage keyboard sounds. Includes electric pianos, organs, and acoustic pianos.',
                        'price' => '1999.99',
                        'stock' => 0, // OUT OF STOCK
                        'slug' => 'korg-sv2-stage-piano',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1511379938547-c1f69419868d?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Roland JUNO-DS61 Synthesizer',
                        'description' => '61-key portable synthesizer with 1000+ sounds. Perfect for live performance and studio work. USB audio interface included.',
                        'price' => '799.99',
                        'stock' => 9,
                        'slug' => 'roland-juno-ds61-synthesizer',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1563089145-599997674d42?w=800&h=600&fit=crop'
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Electronic',
                'description' => 'Electric guitars, drum machines, MIDI controllers, and electronic instruments',
                'slug' => 'electronic',
                'image' => 'https://images.unsplash.com/photo-1511379938547-c1f69419868d?w=800&h=600&fit=crop',
                'products' => [
                    [
                        'name' => 'Gibson Les Paul Studio Electric Guitar',
                        'description' => 'Classic rock guitar with mahogany body and maple top. Dual humbucking pickups for thick, powerful tone.',
                        'price' => '1499.99',
                        'stock' => 7,
                        'slug' => 'gibson-les-paul-studio',
                        'featured' => true,
                        'images' => [
                            'https://images.unsplash.com/photo-1516924962500-2b4b3b99ea02?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1510915228340-29c85a43dcfe?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Akai Professional MPC Live II',
                        'description' => 'Standalone drum machine and sampler. 16 velocity-sensitive pads, built-in speakers, and battery power for portability.',
                        'price' => '1299.99',
                        'stock' => 5,
                        'slug' => 'akai-mpc-live-ii',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1598653222000-6b7b7a552625?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1563089145-599997674d42?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Novation Launchkey 49 MIDI Controller',
                        'description' => '49-key MIDI controller with 16 pads and 8 knobs. Perfect for music production with Ableton Live integration.',
                        'price' => '229.99',
                        'stock' => 0, // OUT OF STOCK
                        'slug' => 'novation-launchkey-49-midi',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1511379938547-c1f69419868d?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1598653222000-6b7b7a552625?w=800&h=600&fit=crop'
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Vocal',
                'description' => 'Microphones, pop filters, stands, and vocal accessories',
                'slug' => 'vocal',
                'image' => 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=800&h=600&fit=crop',
                'products' => [
                    [
                        'name' => 'Shure SM58 Dynamic Microphone',
                        'description' => 'Industry-standard vocal microphone. Durable construction with built-in spherical filter. Perfect for live performance.',
                        'price' => '99.99',
                        'stock' => 25,
                        'slug' => 'shure-sm58-dynamic-microphone',
                        'featured' => true,
                        'images' => [
                            'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Audio-Technica AT2020 Condenser Mic',
                        'description' => 'Studio condenser microphone with cardioid polar pattern. Clear, natural sound for vocals and instruments.',
                        'price' => '99.99',
                        'stock' => 0, // OUT OF STOCK
                        'slug' => 'audio-technica-at2020-condenser',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1611532736597-de2d4265fba3?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1589003077984-894e133dabab?w=800&h=600&fit=crop'
                        ],
                    ],
                    [
                        'name' => 'Rode PSA1 Microphone Boom Arm',
                        'description' => 'Professional studio boom arm with 360° rotation. Supports microphones up to 2.4kg. Includes cable management.',
                        'price' => '109.99',
                        'stock' => 18,
                        'slug' => 'rode-psa1-boom-arm',
                        'featured' => false,
                        'images' => [
                            'https://images.unsplash.com/photo-1611532736597-de2d4265fba3?w=800&h=600&fit=crop',
                            'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=800&h=600&fit=crop'
                        ],
                    ],
                ],
            ],
        ];

        foreach ($categoriesData as $categoryData) {
            $category = new Category();
            $category->setName($categoryData['name']);
            $category->setDescription($categoryData['description']);
            $category->setSlug($categoryData['slug']);
            $category->setImage($categoryData['image']);
            $manager->persist($category);

            foreach ($categoryData['products'] as $productData) {
                $product = new Product();
                $product->setName($productData['name']);
                $product->setDescription($productData['description']);
                $product->setPrice($productData['price']);
                $product->setStock($productData['stock']);
                $product->setSlug($productData['slug']);
                $product->setFeatured($productData['featured']);
                $product->setCategory($category);
                $product->setImages($productData['images']);
                $manager->persist($product);
            }
        }

        $manager->flush();
    }
}
